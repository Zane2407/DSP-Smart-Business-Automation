<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->hasPermissionTo('leads.view')
            && ($user->hasRole(['Admin', 'Manager', 'IT Admin']) || $lead->assigned_to === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('leads.manage_assigned');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->hasPermissionTo('leads.manage_assigned')
            && ($user->hasPermissionTo('leads.manage_all') || $lead->assigned_to === $user->id);
    }
}
