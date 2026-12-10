<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Notifications\BusinessWorkflowNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendLeadFollowUpReminders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Lead::query()->with('assignee')
            ->whereNotNull('follow_up_at')
            ->where('follow_up_at', '<=', now())
            ->whereNotIn('status', ['converted', 'lost'])
            ->each(function (Lead $lead): void {
                if ($lead->assignee?->is_active) {
                    $lead->assignee->notify(new BusinessWorkflowNotification(
                        'Lead follow-up due',
                        'Follow up with '.$lead->company_name.' ('.$lead->code.').',
                        route('leads.index'),
                    ));
                }
            });
    }
}
