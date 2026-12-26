<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_nobody_can_hand_out_a_role_of_the_platform_or_their_own(): void
    {
        foreach (Role::cases() as $role) {
            foreach ($role->isPlatform() ? [] : $role->manageableRoles() as $given) {
                $this->assertFalse($given->isPlatform(), "{$role->value} can give {$given->value}");
                $this->assertNotSame($role, $given);
            }
        }

        $this->assertNotEmpty(Role::cases());
    }
}
