<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Plan;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    public function test_everyone_lands_on_the_screen_of_their_job(): void
    {
        $restaurant = $this->createRestaurant();
        $this->createOrder($restaurant);

        foreach ([[Role::Kitchen, '/dashboard/cuisine'], [Role::Cashier, '/dashboard/cash'], [Role::Waiter, '/dashboard/orders']] as [$role, $page]) {
            $this->actingAs($this->createMember($restaurant, $role))->get('/dashboard')->assertRedirect($page);
            $this->get($page)->assertOk()->assertSee('Table 1');
        }

        $this->actingAs($this->createMember($restaurant, Role::Manager))->get('/dashboard')->assertOk()->assertSee('Encaissé');
    }

    public function test_the_kitchen_never_reads_an_amount(): void
    {
        $restaurant = $this->createRestaurant();
        $this->createOrder($restaurant);
        $this->actingAs($this->createMember($restaurant, Role::Kitchen));

        foreach (['/dashboard/cuisine', '/dashboard/orders'] as $page) {
            $this->get($page)->assertOk()->assertSee('Garba')->assertDontSee('FCFA')->assertDontSeeText("3\u{202F}000");
        }

        foreach (['/dashboard/cash', '/dashboard/analytics', '/dashboard/team', '/dashboard/journal', '/dashboard/orders/create'] as $page) {
            $this->get($page)->assertForbidden();
        }
    }

    public function test_public_pages(): void
    {
        $restaurant = $this->createRestaurant(['accepts_takeaway' => true, 'accepts_reservations' => true, 'story' => "Un.\n\nDeux."]);
        $closed = $this->createRestaurant(['name' => 'Fermé', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Maquis Test')->assertDontSee('Fermé');
        $this->get("/r/{$restaurant->slug}")->assertOk()->assertSee('Garba')->assertSee('Réserver');
        $this->get("/r/{$restaurant->slug}/commander")->assertOk()->assertSee('À emporter');
        $this->get("/r/{$closed->slug}")->assertNotFound();
        $this->get("/menu/{$restaurant->slug}/table/1")->assertOk()->assertSee('Table 1');

        $order = $this->createOrder($restaurant);
        $this->get("/commande/{$order->public_id}")->assertOk()->assertSee('Garba');
        $this->get("/commande/{$order->id}")->assertNotFound();
    }

    public function test_names_written_by_people_cannot_run_code(): void
    {
        $restaurant = $this->createRestaurant(['name' => '</script><script>alert(1)</script>']);
        $this->dishOf($restaurant)->update(['name' => '</script><img src=x onerror=alert(2)>']);

        foreach (['/', "/r/{$restaurant->slug}", "/menu/{$restaurant->slug}/table/1"] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert', $html);
            $this->assertStringNotContainsString('<img src=x', $html);
        }
    }

    public function test_figures_of_a_period(): void
    {
        $this->travelTo(now()->setTime(15, 0));
        $restaurant = $this->createRestaurant();
        $cashier = $this->createMember($restaurant, Role::Cashier);
        $payments = app(PaymentService::class);

        $payments->recordAtCounter($this->createOrder($restaurant), PaymentMethod::Cash, $cashier);
        $payments->recordAtCounter($this->createOrder($restaurant), PaymentMethod::Wave, $cashier);
        $this->createOrder($restaurant);

        $stats = app(StatsService::class);
        $summary = $stats->summary($restaurant, CarbonImmutable::today(), CarbonImmutable::now());
        $this->assertSame(['sales' => 6000, 'orders' => 2, 'basket' => 3000], $summary);

        foreach ([7, 30, 90, 365] as $days) {
            $report = $stats->report($restaurant, $days);
            $this->assertSame(6000, $report['sales']->sum('value'), "$days days");
            $this->assertEqualsCanonicalizing([3000, 3000], $report['methods']->pluck('value')->all());
        }

        $this->assertSame(3, $report['hours']->firstWhere('label', '15 h')['value']);
        $this->assertSame(['label' => 'Garba', 'value' => 3, 'amount' => 9000], $report['dishes'][0]);
        $this->assertSame(50, StatsService::change(150, 100));
        $this->assertNull(StatsService::change(150, 0));
    }

    public function test_platform_team_and_plans(): void
    {
        $restaurant = $this->createRestaurant();
        $plan = Plan::create(['name' => 'Starter', 'price_monthly' => 5000, 'max_tables' => 5, 'max_menus' => 1]);
        $this->actingAs($admin = $this->createAdmin());

        $this->get('/admin/users?q=test')->assertOk();
        $this->post('/admin/users', ['name' => 'Aide', 'email' => 'aide@example.test', 'password' => 'long-test-password', 'role' => 'super_admin'])->assertSessionHasNoErrors();
        $this->assertSame(Role::Support, User::where('email', 'aide@example.test')->sole()->role);
        $this->put("/admin/plans/{$plan->id}", ['price_monthly' => 7000, 'max_tables' => 8, 'max_menus' => 2])->assertSessionHasNoErrors();
        $this->assertEquals(7000, $plan->refresh()->price_monthly);
        $this->patch("/admin/users/{$admin->id}/toggle")->assertForbidden();
        $this->patch("/admin/users/{$restaurant->user_id}/toggle")->assertRedirect();
        $this->assertFalse($restaurant->user->refresh()->is_active);
    }
}
