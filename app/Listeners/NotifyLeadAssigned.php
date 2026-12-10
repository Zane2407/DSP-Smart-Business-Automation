<?php

namespace App\Listeners;

use App\Events\LeadCreated;
use App\Notifications\BusinessWorkflowNotification;

class NotifyLeadAssigned
{
    public function handle(LeadCreated $event): void
    {
        $event->lead->assignee?->notify(new BusinessWorkflowNotification(
            'Lead assigned',
            $event->lead->code.' · '.$event->lead->company_name.' was assigned to you.',
            route('leads.index'),
        ));
    }
}
