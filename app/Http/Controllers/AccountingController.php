<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()->where('status', 'approved')
            ->with(['customer', 'salesperson'])->latest()->paginate(20);

        return view('accounting.index', compact('orders'));
    }

    public function update(Request $request, Order $order, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('reviewAccounting', $order);
        $validated = $request->validate([
            'accounting_status' => ['required', Rule::in(['cleared', 'on_hold'])],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update(['accounting_status' => $validated['accounting_status']]);
        $auditLogger->record('accounting.'.$validated['accounting_status'], $order, ['comment' => $validated['comment'] ?? null]);

        return back()->with('success', 'Accounting status updated.');
    }
}
