<?php

namespace App\Enums;

enum Permission: string
{
    case ViewPlatform = 'platform.view';
    case ManagePlatform = 'platform.manage';

    case ManageRestaurant = 'restaurant.manage';
    case ManageSubscription = 'subscription.manage';
    case ManageTeam = 'team.manage';
    case ManageMenu = 'menu.manage';
    case ToggleDish = 'dish.toggle';
    case ManageTables = 'tables.manage';
    case ViewStats = 'stats.view';
    case ViewAmounts = 'amounts.view';

    case ViewOrders = 'orders.view';
    case TakeOrders = 'orders.take';
    case AdvanceOrders = 'orders.advance';
    case CancelOrders = 'orders.cancel';
    case RefundOrders = 'orders.refund';
    case CollectCash = 'orders.cash';
    case ManageCashSession = 'cash.session';
    case AnswerCalls = 'calls.answer';
    case ManageReservations = 'reservations.manage';
}
