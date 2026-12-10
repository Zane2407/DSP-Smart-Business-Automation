@extends('layouts.app')
@section('title', 'Order approvals')
@section('heading', 'Order approvals')
@section('content')
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Order</th><th class="px-5 py-3">Salesperson</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Decision</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($orders as $order)
            <tr><td class="px-5 py-4"><a class="font-medium text-cyan-700" href="{{ route('orders.show', $order) }}">{{ $order->code }}</a><div class="text-xs text-slate-500">{{ $order->ordered_at->format('d M Y') }}</div></td><td class="px-5 py-4">{{ $order->salesperson->name }}</td><td class="px-5 py-4">{{ $order->customer->name }}</td><td class="px-5 py-4">฿{{ number_format((float) $order->total, 2) }}</td><td class="px-5 py-4">
                @can('approve', $order)
                    <form method="POST" action="{{ route('approvals.decide', $order) }}" class="flex flex-col gap-2">@csrf
                        <input name="comment" maxlength="2000" placeholder="Comment (optional)" class="rounded-md border border-slate-300 px-2 py-1 text-xs">
                        <div class="flex flex-wrap gap-2"><button name="decision" value="approved" class="rounded-md bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white" onclick="return confirm('Approve this order?')">Approve</button><button name="decision" value="rejected" class="rounded-md bg-rose-700 px-2.5 py-1.5 text-xs font-semibold text-white" onclick="return confirm('Reject this order?')">Reject</button><button name="decision" value="returned" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" onclick="return confirm('Return this order to sales?')">Return</button></div>
                    </form>
                @else
                    <span class="text-xs text-slate-500">Your own orders cannot be approved.</span>
                @endcan
            </td></tr>
        @empty
            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No orders are waiting for approval.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
