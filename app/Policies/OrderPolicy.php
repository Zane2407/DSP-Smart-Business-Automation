<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->hasPermissionTo('accounting.review') && $order->status === 'approved') {
            return true;
        }

        return $user->hasPermissionTo('orders.view')
            && ($user->hasRole(['Admin', 'Manager', 'IT Admin']) || $order->salesperson_id === $user->id);
    }

    public function approve(User $user, Order $order): bool
    {
        return $user->hasPermissionTo('orders.approve')
            && $order->salesperson_id !== $user->id
            && $order->status === 'submitted';
    }

    public function reviewAccounting(User $user, Order $order): bool
    {
        return $user->hasPermissionTo('accounting.review') && $order->status === 'approved';
    }
}
