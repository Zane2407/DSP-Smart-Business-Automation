<?php

namespace App\Listeners;

use App\Events\DocumentApproved;
use App\Events\DocumentRejected;
use App\Events\DocumentUploaded;
use App\Models\Role;
use App\Notifications\BusinessWorkflowNotification;

class NotifyDocumentActivity
{
    public function handle(DocumentUploaded|DocumentApproved|DocumentRejected $event): void
    {
        $document = $event->document;
        $approved = $event instanceof DocumentApproved;

        if ($approved || $event instanceof DocumentRejected) {
            $document->uploader?->notify(new BusinessWorkflowNotification(
                $approved ? 'Document approved' : 'Document rejected',
                'Your document '.$document->original_name.' was '.($approved ? 'approved' : 'rejected').'.',
                route('documents.index'),
            ));

            return;
        }

        Role::query()->whereIn('name', ['Admin', 'Manager'])->with('users')
            ->get()->flatMap->users
            ->where('is_active', true)
            ->each(fn ($user) => $user->notify(new BusinessWorkflowNotification(
                'Document uploaded',
                'A document is awaiting review.',
                route('documents.index'),
            )));
    }
}
