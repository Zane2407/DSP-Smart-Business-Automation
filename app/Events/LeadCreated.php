<?php

namespace App\Events;

use App\Models\Lead;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class LeadCreated implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Lead $lead) {}
}
