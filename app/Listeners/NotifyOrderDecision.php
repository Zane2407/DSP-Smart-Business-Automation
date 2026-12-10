<?php

namespace App\Listeners;

use App\Events\OrderDecisionRecorded;
use App\Notifications\BusinessWorkflowNotification;

class NotifyOrderDecision
{
    public function handle(OrderDecisionRecorded $event): void
    {
        $event->order->salesperson?->notify(new BusinessWorkflowNotification(
            'Order '.$event->action,
            'Order '.$event->order->code.' was '.$event->action.'.',
            route('orders.show', $event->order),
        ));
    }
}
