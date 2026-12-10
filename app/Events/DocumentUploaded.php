<?php

namespace App\Events;

use App\Models\Document;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class DocumentUploaded implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Document $document) {}
}
