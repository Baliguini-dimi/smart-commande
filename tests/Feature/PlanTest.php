<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    private const MAQUIS = ['name' => 'Maquis', 'price_monthly' => 5000, 'max_tables' => 10, 'max_menus' => 1];

    private const RESTAURANT = ['name' => 'Restaurant', 'price_monthly' => 15000, 'max_tables' => 30, 'max_menus' => 3];

    public function test_a_new_installation_gets_its_plans_from_the_dashboard(): void
    {
        $this->get('/')->assertOk()->assertDontSee('essai gratuit');
        $this->actingAs($this->createAdmin())->get('/admin')->assertOk()->assertSee('Aucun forfait.');

        $this->post('/admin/plans', self::MAQUIS)->assertSessionHasNoErrors();
        $this->post('/admin/plans', self::RESTAURANT)->assertSessionHasNoErrors();

        $this->assertSame('Restaurant', Plan::forTrial()->name);
        $this->get('/admin')->assertOk()->assertDontSee('Aucun forfait.')->assertSee("Donné pendant l'essai", false);
        $this->get('/')->assertSee('Maquis')->assertSee('essai gratuit');
        $this->assertDatabaseHas('activity_logs', ['action' => 'plan.created']);
    }

    public function test_only_an_administrator_changes_the_plans(): void
    {
        $plan = Plan::create(self::MAQUIS);
        $owner = $this->createRestaurant()->user;
        $support = $this->createAdmin();
        $support->forceFill(['role' => Role::Support])->save();

        $this->actingAs($support)->get('/admin')->assertOk()->assertSee('Maquis')->assertDontSee('Ajouter un forfait');

        foreach ([$support, $owner] as $user) {
            $this->actingAs($user);
            $this->post('/admin/plans', self::RESTAURANT)->assertForbidden();
            $this->put("/admin/plans/{$plan->id}", self::RESTAURANT)->assertForbidden();
            $this->patch("/admin/plans/{$plan->id}/toggle")->assertForbidden();
        }

        $this->assertSame('Maquis', Plan::sole()->name);
        $this->assertTrue($plan->refresh()->is_active);
    }

    public function test_wrong_values_are_refused_and_do_not_fill_the_other_forms(): void
    {
        $plan = Plan::create(self::MAQUIS);
        $this->actingAs($this->createAdmin());

        $this->post('/admin/plans', self::MAQUIS)->assertSessionHasErrors(['name' => 'Un forfait porte déjà ce nom.'])->assertSessionMissing('_old_input');
        $this->post('/admin/plans', ['name' => ''] + self::RESTAURANT)->assertSessionHasErrors('name');
        $this->post('/admin/plans', ['price_monthly' => 0, 'max_tables' => 0, 'max_menus' => 'x'] + self::RESTAURANT)
            ->assertSessionHasErrors(['price_monthly', 'max_tables', 'max_menus']);
        $this->put("/admin/plans/{$plan->id}", ['name' => ''] + self::MAQUIS)->assertSessionHasErrors('name');

        $this->assertSame(1, Plan::count());
        $this->assertSame('Maquis', $plan->refresh()->name);
    }

    public function test_a_plan_can_be_renamed_and_keep_its_own_name(): void
    {
        $plan = Plan::create(self::MAQUIS);
        $this->actingAs($this->createAdmin());

        $this->put("/admin/plans/{$plan->id}", ['price_monthly' => 6000] + self::MAQUIS)->assertSessionHasNoErrors();
        $this->put("/admin/plans/{$plan->id}", ['name' => 'Petit maquis'] + self::MAQUIS)->assertSessionHasNoErrors();

        $this->assertSame('Petit maquis', $plan->refresh()->name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'plan.updated', 'description' => 'Forfait Petit maquis : 5000 FCFA, 10 tables, 1 menus, ancien nom Maquis']);
    }

    public function test_a_withdrawn_plan_is_no_longer_sold_but_keeps_its_restaurants(): void
    {
        $maquis = Plan::create(self::MAQUIS);
        Plan::create(self::RESTAURANT);
        $restaurant = $this->createRestaurant(['plan_id' => $maquis->id]);
        $end = $restaurant->subscription_expires_at;
        $admin = $this->createAdmin();

        $this->actingAs($admin)->patch("/admin/plans/{$maquis->id}/toggle")->assertSessionHasNoErrors();

        $this->assertFalse($maquis->refresh()->is_active);
        $this->assertTrue($restaurant->refresh()->hasActiveSubscription());
        $this->assertTrue($end->equalTo($restaurant->subscription_expires_at));
        $this->assertSame($maquis->id, $restaurant->plan_id);
        $this->get('/')->assertDontSee('10 tables');
        $this->get('/admin')->assertSee('Retiré de la vente');
        $this->actingAs($restaurant->user)->get('/dashboard/subscription')->assertOk()->assertDontSee('10 tables');
        $this->postJson("/dashboard/subscription/{$maquis->id}", ['months' => 1, 'method' => 'wave'])->assertNotFound();

        $this->actingAs($admin)->patch("/admin/plans/{$maquis->id}/toggle")->assertSessionHasNoErrors();
        $this->assertTrue($maquis->refresh()->is_active);
    }

    public function test_the_last_plan_on_sale_stays(): void
    {
        $maquis = Plan::create(self::MAQUIS);
        Plan::create(['is_active' => false] + self::RESTAURANT);

        $this->actingAs($this->createAdmin())->patch("/admin/plans/{$maquis->id}/toggle")->assertSessionHasErrors('plan');
        $this->assertTrue($maquis->refresh()->is_active);
    }
}
