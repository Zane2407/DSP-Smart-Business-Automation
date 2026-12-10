<?php

namespace App\Events;

use App\Models\Document;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class DocumentRejected implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Document $document) {}
}
