@extends('layouts.app')
@section('title', 'Accounting review')
@section('heading', 'Accounting review')
@section('content')
<p class="mb-5 text-sm text-slate-500">Only manager-approved orders are available for accounting review.</p>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Order</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Salesperson</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Accounting status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($orders as $order)
            <tr><td class="px-5 py-4"><a class="font-medium text-cyan-700" href="{{ route('orders.show', $order) }}">{{ $order->code }}</a></td><td class="px-5 py-4">{{ $order->customer->name }}</td><td class="px-5 py-4">{{ $order->salesperson->name }}</td><td class="px-5 py-4">฿{{ number_format((float) $order->total, 2) }}</td><td class="px-5 py-4">
                <form method="POST" action="{{ route('accounting.update', $order) }}" class="flex flex-wrap items-center gap-2">@csrf @method('PUT')
                    <select name="accounting_status" class="rounded-md border border-slate-300 px-2 py-1 text-xs"><option value="cleared" @selected($order->accounting_status === 'cleared')>Cleared</option><option value="on_hold" @selected($order->accounting_status === 'on_hold')>On hold</option></select>
                    <input name="comment" maxlength="2000" placeholder="Comment" class="max-w-40 rounded-md border border-slate-300 px-2 py-1 text-xs">
                    <button class="text-xs font-semibold text-cyan-700">Save</button>
                </form>
            </td></tr>
        @empty
            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No approved orders found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
