@extends('layouts.app')
@section('title', 'Orders')
@section('heading', 'Orders')
@section('content')
<div class="mb-5 flex items-center justify-between">
    <p class="text-sm text-slate-500">Order totals are calculated from catalog prices at submission and preserved historically.</p>
    @if(auth()->user()->hasPermissionTo('orders.submit'))<a href="{{ route('orders.create') }}" class="rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Create order</a>@endif
</div>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Order</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Salesperson</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($orders as $order)
            <tr><td class="px-5 py-4"><a href="{{ route('orders.show', $order) }}" class="font-medium text-cyan-700 hover:underline">{{ $order->code }}</a></td><td class="px-5 py-4">{{ $order->customer->name }}</td><td class="px-5 py-4">{{ $order->salesperson->name }}</td><td class="px-5 py-4">{{ $order->ordered_at->format('d M Y') }}</td><td class="px-5 py-4">฿{{ number_format((float) $order->total, 2) }}</td><td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ ucfirst($order->status) }}</span></td></tr>
        @empty
            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No orders found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
