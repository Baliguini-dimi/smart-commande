<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    private function newAdmin(): User
    {
        $admin = User::factory()->create()->forceFill(['role' => Role::SuperAdmin]);
        $admin->save();

        return $admin;
    }

    private function codeFor(User $user): string
    {
        return (new Google2FA)->getCurrentOtp($user->refresh()->two_factor_secret);
    }

    public function test_a_platform_account_must_set_it_up_before_anything_else(): void
    {
        $admin = $this->newAdmin();
        $this->actingAs($admin);

        $this->get('/admin')->assertRedirect('/two-factor/setup');
        $this->get('/profile')->assertRedirect('/two-factor/setup');
        $this->get('/two-factor/setup')->assertOk();
        $this->post('/two-factor/setup', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor/setup', ['code' => $this->codeFor($admin)])->assertOk()->assertSee('codes de secours');
        $this->get('/admin')->assertOk();

        // The secret is not readable in the database.
        $stored = $admin->refresh()->getRawOriginal('two_factor_secret');
        $this->assertNotSame($admin->two_factor_secret, $stored);
    }

    public function test_the_code_is_asked_at_each_login_and_works_once(): void
    {
        $admin = $this->newAdmin();
        $this->actingAs($admin)->get('/two-factor/setup');
        $code = $this->codeFor($admin);
        $this->post('/two-factor/setup', ['code' => $code]);

        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/home');
        $this->get('/admin')->assertRedirect('/two-factor');
        $this->patch('/profile', ['name' => 'Autre', 'email' => $admin->email])->assertRedirect('/two-factor');
        $this->put('/password', [])->assertRedirect('/two-factor');

        $this->post('/two-factor', ['code' => $code])->assertSessionHasErrors('code');
        $this->travel(60)->seconds();
        // The library reads the real clock, so the next step is asked for explicitly.
        $google = new Google2FA;
        $next = $google->oathTotp($admin->refresh()->two_factor_secret, $google->getTimestamp() + 1);
        $this->post('/two-factor', ['code' => $next])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $admin = $this->newAdmin();
        $this->actingAs($admin)->get('/two-factor/setup');
        $codes = $this->post('/two-factor/setup', ['code' => $this->codeFor($admin)])->viewData('codes');
        $this->assertCount(8, $codes);

        foreach ([true, false] as $accepted) {
            $this->flushSession();
            $this->actingAs($admin->refresh());
            $response = $this->post('/two-factor', ['code' => $codes[0]]);
            $accepted ? $response->assertRedirect('/home') : $response->assertSessionHasErrors('code');
        }
    }

    public function test_guesses_are_limited(): void
    {
        $admin = $this->newAdmin();
        $this->actingAs($admin)->get('/two-factor/setup');

        foreach (range(1, 5) as $try) {
            $this->post('/two-factor/setup', ['code' => '000000'])->assertRedirect();
        }

        $this->post('/two-factor/setup', ['code' => '000000'])->assertStatus(429);
    }

    public function test_it_is_optional_for_a_restaurant_and_mandatory_for_the_platform(): void
    {
        $owner = $this->createRestaurant()->user;
        $this->actingAs($owner)->get('/dashboard')->assertOk();
        $this->get('/two-factor/setup');
        $this->post('/two-factor/setup', ['code' => $this->codeFor($owner)])->assertOk();
        $this->delete('/two-factor', ['current_password' => 'wrong'])->assertSessionHasErrorsIn('twoFactor', 'current_password');
        $this->delete('/two-factor', ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertNull($owner->refresh()->two_factor_secret);

        $this->actingAs($this->createAdmin())->delete('/two-factor', ['current_password' => 'password'])->assertForbidden();
    }
}
