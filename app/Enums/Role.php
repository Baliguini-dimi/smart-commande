<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Support = 'support';
    case Owner = 'proprietaire';
    case Manager = 'gerant';
    case Cashier = 'caissier';
    case Waiter = 'serveur';
    case Kitchen = 'cuisine';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur',
            self::Support => 'Support',
            self::Owner => 'Propriétaire',
            self::Manager => 'Gérant',
            self::Cashier => 'Caissier',
            self::Waiter => 'Serveur',
            self::Kitchen => 'Cuisine',
        };
    }

    public function isPlatform(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Support], true);
    }

    /** @return array<int, Permission> */
    public function permissions(): array
    {
        $service = [
            Permission::ViewOrders, Permission::ViewAmounts, Permission::TakeOrders,
            Permission::AdvanceOrders, Permission::AnswerCalls, Permission::ManageReservations,
        ];
        $cashier = [...$service, Permission::CollectCash, Permission::ManageCashSession, Permission::CancelOrders];
        $manager = [
            ...$cashier, Permission::RefundOrders, Permission::ManageRestaurant, Permission::ManageTeam,
            Permission::ManageMenu, Permission::ToggleDish, Permission::ManageTables, Permission::ViewStats,
        ];

        return match ($this) {
            self::SuperAdmin => [Permission::ViewPlatform, Permission::ManagePlatform],
            self::Support => [Permission::ViewPlatform],
            self::Owner => [...$manager, Permission::ManageSubscription],
            self::Manager => $manager,
            self::Cashier => $cashier,
            self::Waiter => $service,
            self::Kitchen => [Permission::ViewOrders, Permission::AdvanceOrders, Permission::ToggleDish],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * Roles this one may give or remove inside a restaurant.
     *
     * @return array<int, self>
     */
    public function manageableRoles(): array
    {
        return match ($this) {
            self::Owner => [self::Manager, self::Cashier, self::Waiter, self::Kitchen],
            self::Manager => [self::Cashier, self::Waiter, self::Kitchen],
            default => [],
        };
    }

    /**
     * Next status this role may give to an order.
     *
     * @return array<int, OrderStatus>
     */
    public function allowedStatuses(): array
    {
        return match ($this) {
            self::Kitchen => [OrderStatus::Preparing, OrderStatus::Ready],
            self::Waiter, self::Cashier, self::Manager, self::Owner => [
                OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Served,
            ],
            default => [],
        };
    }
}
