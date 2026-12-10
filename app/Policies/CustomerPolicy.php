<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->hasPermissionTo('customers.view')
            && ($user->hasRole(['Admin', 'Manager', 'IT Admin'])
                || $customer->salesperson_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('customers.manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->hasPermissionTo('customers.manage')
            && ($user->hasRole(['Admin', 'Manager']) || $customer->salesperson_id === $user->id);
    }
}
