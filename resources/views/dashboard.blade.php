@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach([
        ['Customers', number_format($customerCount), 'customers.index'],
        ['New leads', number_format($newLeadCount), 'leads.index'],
        ['Overdue follow-ups', number_format($overdueLeadCount), 'leads.index'],
        ['Orders pending approval', number_format($pendingOrderCount), auth()->user()->hasPermissionTo('orders.approve') ? 'approvals.index' : 'orders.index'],
        ['Approved orders', number_format($approvedOrderCount), 'orders.index'],
        ['Sales this month', '฿'.number_format((float) $monthlySales, 2), 'reports.index'],
    ] as [$label, $value, $routeName])
        <a href="{{ route($routeName) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-cyan-300">
            <div class="text-sm font-medium text-slate-500">{{ $label }}</div>
            <div class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">{{ $value }}</div>
            <div class="mt-3 text-xs font-medium text-cyan-700">View details →</div>
        </a>
    @endforeach
</div>
<div class="mt-8 grid gap-6 xl:grid-cols-2">
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold">Recent orders</h2><a class="text-sm text-cyan-700" href="{{ route('orders.index') }}">All orders</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Order</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($recentOrders as $order)
                    <tr><td class="px-5 py-3 font-medium">{{ $order->code }}</td><td class="px-5 py-3">{{ $order->customer->name }}</td><td class="px-5 py-3">฿{{ number_format((float) $order->total, 2) }}</td><td class="px-5 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ ucfirst($order->status) }}</span></td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No orders yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold">Follow-ups due</h2><a class="text-sm text-cyan-700" href="{{ route('leads.index') }}">All leads</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($dueLeads as $lead)
                <div class="flex items-center justify-between px-5 py-4">
                    <div><div class="font-medium">{{ $lead->company_name }}</div><div class="mt-1 text-xs text-slate-500">{{ $lead->code }} · {{ $lead->assignee->name }}</div></div>
                    <span class="text-sm text-rose-700">{{ $lead->follow_up_at->format('d M') }}</span>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500">No follow-ups due.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
