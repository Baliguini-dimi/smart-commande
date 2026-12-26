<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    /** @return array<string, array{Role, array<string, bool>}> */
    public static function access(): array
    {
        $pages = ['/orders', '/menus', '/tables', '/analytics', '/restaurant/edit', '/subscription'];
        $row = fn (Role $role, array $open) => [$role, array_combine($pages, array_map(fn ($page) => in_array($page, $open, true), $pages))];

        return [
            'manager' => $row(Role::Manager, ['/orders', '/menus', '/tables', '/analytics', '/restaurant/edit']),
            'cashier' => $row(Role::Cashier, ['/orders']),
            'waiter' => $row(Role::Waiter, ['/orders']),
            'kitchen' => $row(Role::Kitchen, ['/orders']),
        ];
    }

    #[DataProvider('access')]
    public function test_each_role_only_opens_its_pages(Role $role, array $pages): void
    {
        $this->actingAs($this->createMember($this->createRestaurant(), $role));

        foreach ($pages as $page => $open) {
            $this->get('/dashboard'.$page)->assertStatus($open ? 200 : 403);
        }

        $this->get('/admin')->assertForbidden();
    }

    public function test_support_reads_but_changes_nothing(): void
    {
        $restaurant = $this->createRestaurant();
        $support = User::factory()->create()->forceFill(['role' => Role::Support]);
        $support->save();
        $this->actingAs($support);

        $this->get('/admin/restaurants')->assertOk();
        $this->patch("/admin/restaurants/{$restaurant->id}/toggle")->assertForbidden();
        $this->post("/admin/restaurants/{$restaurant->id}/subscription")->assertForbidden();
        $this->get('/dashboard')->assertRedirect('/admin');
        $this->assertTrue($restaurant->refresh()->is_active);
    }

    public function test_team_management_cannot_raise_its_own_rights(): void
    {
        $restaurant = $this->createRestaurant();
        $manager = $this->createMember($restaurant, Role::Manager);
        $new = ['name' => 'Awa', 'email' => 'awa@example.test', 'password' => 'password-for-test'];
        $this->actingAs($manager);

        foreach (['super_admin', 'support', 'proprietaire', 'gerant'] as $role) {
            $this->post('/dashboard/team', $new + ['role' => $role])->assertSessionHasErrors('role');
        }

        $this->post('/dashboard/team', $new + ['role' => 'serveur', 'restaurant_id' => 999])->assertSessionHasNoErrors();
        $awa = User::where('email', 'awa@example.test')->sole();
        $this->assertSame($restaurant->id, $awa->restaurant_id);

        $this->patch("/dashboard/team/{$awa->id}", ['role' => 'gerant'])->assertSessionHasErrors('role');
        $this->patch("/dashboard/team/{$manager->id}", ['role' => 'caissier'])->assertForbidden();
        $this->patch("/dashboard/team/{$restaurant->user_id}", ['is_active' => 0])->assertForbidden();
        $this->patch('/dashboard/team/'.$this->createMember($this->createRestaurant(), Role::Waiter)->id, ['is_active' => 0])->assertForbidden();
    }

    public function test_deactivated_member_is_signed_out(): void
    {
        $restaurant = $this->createRestaurant();
        $waiter = $this->createMember($restaurant, Role::Waiter);
        $this->actingAs($restaurant->user)->patch("/dashboard/team/{$waiter->id}", ['is_active' => 0]);

        $this->actingAs($waiter->fresh())->get('/dashboard/orders')->assertRedirect('/login');
        $this->assertGuest();
    }
}
