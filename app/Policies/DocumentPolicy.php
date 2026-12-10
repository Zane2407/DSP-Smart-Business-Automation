<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        if ($user->hasRole(['Admin', 'Manager', 'IT Admin'])) {
            return $user->hasPermissionTo('documents.view');
        }

        if ($user->hasPermissionTo('accounting.review')) {
            return $document->status === 'approved' && $document->order?->status === 'approved';
        }

        return $user->hasPermissionTo('documents.view')
            && ($document->uploaded_by === $user->id
                || $document->customer?->salesperson_id === $user->id
                || $document->order?->salesperson_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('documents.upload');
    }
}
