<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    private function order(Restaurant $restaurant, array $data = [], string $url = ''): TestResponse
    {
        return $this->postJson($url ?: "/menu/{$restaurant->slug}/table/1/order", $data + [
            'items' => [['dish_id' => $this->dishOf($restaurant)->id, 'quantity' => 2]],
            'payment_method' => 'cash',
        ]);
    }

    public function test_options_are_priced_by_the_server_and_checked(): void
    {
        $restaurant = $this->createRestaurant();
        $dish = $this->dishOf($restaurant);
        $group = $dish->optionGroups()->create(['name' => 'Accompagnement', 'min_choices' => 1, 'max_choices' => 1]);
        $alloco = $group->options()->create(['name' => 'Alloco', 'extra_price' => 500]);
        $frites = $group->options()->create(['name' => 'Frites', 'extra_price' => 700]);
        $other = $this->dishOf($this->createRestaurant())->optionGroups()->create(['name' => 'X'])->options()->create(['name' => 'Y']);
        $send = fn (array $options) => $this->order($restaurant, [
            'items' => [['dish_id' => $dish->id, 'quantity' => 2, 'options' => $options]],
        ]);

        $send([])->assertUnprocessable();
        $send([$alloco->id, $frites->id])->assertUnprocessable();
        $send([$alloco->id, $other->id])->assertUnprocessable();
        $send([$alloco->id])->assertOk()->assertJson(['total' => 7000]);

        $alloco->update(['name' => 'Autre', 'extra_price' => 9000]);
        $this->assertSame('Alloco', Order::sole()->orderItems()->sole()->options[0]['name']);
    }

    public function test_delivery_uses_the_restaurant_fee_and_needs_contact_details(): void
    {
        $restaurant = $this->createRestaurant(['accepts_delivery' => true]);
        $zone = $restaurant->deliveryZones()->create(['name' => 'Cocody', 'fee' => 1500]);
        $foreign = $this->createRestaurant()->deliveryZones()->create(['name' => 'Yopougon', 'fee' => 0]);
        $url = "/r/{$restaurant->slug}/order";
        $contact = ['customer_name' => 'Awa', 'customer_phone' => '07 00 00 00 00', 'delivery_address' => 'Riviera 2'];

        $this->order($restaurant, ['type' => 'takeaway'] + $contact, $url)->assertJsonValidationErrors('type');
        $this->order($restaurant, ['type' => 'dine_in'] + $contact, $url)->assertJsonValidationErrors('type');
        $this->order($restaurant, ['type' => 'delivery', 'delivery_zone_id' => $zone->id], $url)
            ->assertJsonValidationErrors(['customer_name', 'customer_phone', 'delivery_address']);
        $this->order($restaurant, ['type' => 'delivery', 'delivery_zone_id' => $foreign->id] + $contact, $url)
            ->assertJsonValidationErrors('delivery_zone_id');
        $this->order($restaurant, ['type' => 'delivery', 'delivery_zone_id' => $zone->id, 'delivery_fee' => 0] + $contact, $url)
            ->assertOk()->assertJson(['total' => 7500]);
    }

    public function test_paused_restaurant_refuses_orders(): void
    {
        $this->order($this->createRestaurant(['is_taking_orders' => false]))->assertUnprocessable();
    }

    public function test_order_moves_forward_according_to_the_role(): void
    {
        $restaurant = $this->createRestaurant();
        $order = $this->createOrder($restaurant);
        $send = fn (string $status) => $this->patchJson("/dashboard/orders/{$order->id}/status", ['status' => $status]);

        $this->actingAs($this->createMember($restaurant, Role::Kitchen));
        $send('preparing')->assertOk();
        $send('ready')->assertOk();
        $send('served')->assertUnprocessable();
        $send('preparing')->assertUnprocessable();
        $send('cancelled')->assertUnprocessable();

        $this->actingAs($this->createMember($restaurant, Role::Waiter));
        $send('served')->assertOk();
        $this->assertNotNull($order->refresh()->ready_at);
        $this->assertNotNull($order->served_at);
    }

    public function test_waiter_takes_an_order_but_never_touches_money(): void
    {
        $restaurant = $this->createRestaurant();
        $waiter = $this->createMember($restaurant, Role::Waiter);
        $this->actingAs($waiter);

        $this->order($restaurant, ['type' => 'dine_in', 'table_id' => $restaurant->tables()->value('id')], '/dashboard/orders')->assertCreated();
        $foreignTable = $this->createRestaurant()->tables()->value('id');
        $this->order($restaurant, ['type' => 'dine_in', 'table_id' => $foreignTable], '/dashboard/orders')->assertNotFound();

        $order = Order::sole();
        $this->assertSame($waiter->id, $order->taken_by);
        $this->patch("/dashboard/orders/{$order->id}/pay", ['method' => 'cash'])->assertForbidden();
        $this->patch("/dashboard/orders/{$order->id}/cancel", ['reason' => 'Erreur'])->assertForbidden();
        $this->post('/dashboard/cash/open', ['opening_float' => 0])->assertForbidden();
    }

    public function test_cash_session_counts_payments_and_refunds(): void
    {
        $restaurant = $this->createRestaurant();
        $restaurant->cashSessions()->delete();
        [$first, $second, $third] = [$this->createOrder($restaurant), $this->createOrder($restaurant), $this->createOrder($restaurant)];
        $cashier = $this->createMember($restaurant, Role::Cashier);
        $manager = $this->createMember($restaurant, Role::Manager);
        $pay = fn (Order $order, string $method) => $this->patch("/dashboard/orders/{$order->id}/pay", ['method' => $method]);

        $this->actingAs($cashier);
        $pay($first, 'cash')->assertSessionHasErrors('order');
        $this->post('/dashboard/cash/open', ['opening_float' => 10000])->assertSessionHasNoErrors();
        $this->post('/dashboard/cash/open', ['opening_float' => 10000])->assertSessionHasErrors('opening_float');
        $pay($first, 'cash')->assertSessionHasNoErrors();
        $pay($second, 'cash')->assertSessionHasNoErrors();
        $pay($third, 'wave')->assertSessionHasNoErrors();

        // A cashier cannot give money back, a manager can.
        $this->patch("/dashboard/orders/{$first->id}/cancel", ['reason' => 'Plat froid'])->assertSessionHasErrors('order');
        $this->assertFalse($first->refresh()->isCancelled());
        $this->actingAs($manager)->patch("/dashboard/orders/{$first->id}/cancel", ['reason' => 'Plat froid'])->assertSessionHasNoErrors();
        $this->assertSame('refunded', $first->refresh()->payment_status);
        $this->assertTrue($first->isCancelled());
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.refunded', 'user_id' => $manager->id]);

        $this->actingAs($cashier)->post('/dashboard/cash/close', ['counted_amount' => 12500])->assertSessionHasNoErrors();
        $session = $restaurant->cashSessions()->sole();
        $this->assertSame(13000, $session->expected_amount);
        $this->assertSame(-500, $session->difference());
    }

    public function test_cancelled_order_cannot_be_paid(): void
    {
        $restaurant = $this->createRestaurant();
        $order = $this->createOrder($restaurant);
        $this->actingAs($restaurant->user);

        $this->patch("/dashboard/orders/{$order->id}/cancel", ['reason' => 'Client parti'])->assertSessionHasNoErrors();
        $this->patch("/dashboard/orders/{$order->id}/pay", ['method' => 'cash'])->assertSessionHasErrors('order');
        $this->assertSame(0, $order->payments()->count());
    }

    public function test_reservation_is_received_and_handled_by_its_restaurant_only(): void
    {
        $restaurant = $this->createRestaurant(['accepts_reservations' => true]);
        $url = "/r/{$restaurant->slug}/reservation";
        $data = ['name' => 'Awa', 'phone' => '+225 0700000000', 'guests' => 4, 'reserved_at' => now()->addDay()->toDateTimeString()];

        $this->postJson($url, ['reserved_at' => now()->subHour()->toDateTimeString()] + $data)->assertJsonValidationErrors('reserved_at');
        $this->postJson($url, $data)->assertOk();
        $this->postJson('/r/'.$this->createRestaurant()->slug.'/reservation', $data)->assertForbidden();

        $reservation = $restaurant->reservations()->sole();
        $this->actingAs($this->createRestaurant()->user)->patch("/dashboard/reservations/{$reservation->id}", ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($restaurant->user)->patch("/dashboard/reservations/{$reservation->id}", ['status' => 'confirmed'])->assertRedirect();
        $this->assertSame('confirmed', $reservation->refresh()->status);
    }

    public function test_manager_edits_a_dish_and_its_choices(): void
    {
        $restaurant = $this->createRestaurant();
        $dish = $this->dishOf($restaurant);
        $this->actingAs($restaurant->user);

        $this->put("/dashboard/dishes/{$dish->id}", ['name' => 'Garba royal', 'price' => 3500, 'is_featured' => 1])->assertSessionHasNoErrors();
        $this->post("/dashboard/dishes/{$dish->id}/option-groups", [
            'name' => 'Piment', 'min_choices' => 0, 'max_choices' => 1, 'options' => [['name' => 'Doux'], ['name' => 'Fort']],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Garba royal', $dish->refresh()->name);
        $this->assertTrue($dish->is_featured);
        $this->assertSame(['Doux', 'Fort'], $dish->optionGroups()->sole()->options()->pluck('name')->all());
        $this->actingAs($this->createRestaurant()->user)->delete('/dashboard/option-groups/'.$dish->optionGroups()->value('id'))->assertForbidden();
    }
}
