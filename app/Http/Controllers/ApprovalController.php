<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()->where('status', 'submitted')
            ->with(['customer', 'salesperson'])->latest()->paginate(20);

        return view('approvals.index', compact('orders'));
    }

    public function decide(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected,returned'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $workflow->decide($request->user(), $order, $validated['decision'], $validated['comment'] ?? null);

        return back()->with('success', 'Order '.$order->code.' '.$validated['decision'].'.');
    }
}
