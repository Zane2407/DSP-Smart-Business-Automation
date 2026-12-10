<?php

namespace App\Listeners;

use App\Events\OrderSubmitted;
use App\Models\User;
use App\Notifications\BusinessWorkflowNotification;

class NotifyOrderSubmitted
{
    public function handle(OrderSubmitted $event): void
    {
        User::query()->whereHas('role', fn ($query) => $query->where('name', 'Manager'))
            ->where('is_active', true)
            ->each(fn (User $manager) => $manager->notify(new BusinessWorkflowNotification(
                'Order submitted for approval',
                'Order '.$event->order->code.' is waiting for your review.',
                route('approvals.index'),
            )));
    }
}
