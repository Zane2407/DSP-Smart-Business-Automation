<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $orders = Order::query()->with(['customer', 'salesperson'])
            ->when($user->hasRole('Sales'), fn ($query) => $query->where('salesperson_id', $user->id))
            ->when($user->hasRole('Accounting'), fn ($query) => $query->where('status', 'approved'))
            ->latest()->paginate(20);

        return view('orders.index', compact('orders'));
    }

    public function create(): View
    {
        $user = auth()->user();
        $customers = Customer::query()->where('salesperson_id', $user->id)->orderBy('name')->get();

        if ($user->hasRole(['Admin', 'Manager'])) {
            $customers = Customer::query()->orderBy('name')->get();
        }

        return view('orders.create', [
            'customers' => $customers,
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'ordered_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:1000000', 'decimal:0,3'],
        ]);

        $order = $workflow->submit($request->user(), $validated);

        return redirect()->route('orders.show', $order)->with('success', 'Order '.$order->code.' submitted for approval.');
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        return view('orders.show', [
            'order' => $order->load(['customer', 'salesperson', 'items', 'approvalHistory.user', 'documents']),
        ]);
    }
}
