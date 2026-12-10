<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class OrderSubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Order $order) {}
}
