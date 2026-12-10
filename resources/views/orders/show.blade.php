@extends('layouts.app')
@section('title', $order->code)
@section('heading', 'Order '.$order->code)
@section('content')
<div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex items-start justify-between border-b border-slate-100 p-5">
            <div><h2 class="font-semibold">{{ $order->customer->name }}</h2><p class="mt-1 text-sm text-slate-500">{{ $order->ordered_at->format('d M Y') }} · {{ $order->salesperson->name }}</p></div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs">{{ ucfirst($order->status) }}</span>
        </div>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Product</th><th class="px-5 py-3">Qty</th><th class="px-5 py-3">Unit price</th><th class="px-5 py-3">Line total</th></tr></thead>
            <tbody class="divide-y divide-slate-100">@foreach($order->items as $item)<tr><td class="px-5 py-3">{{ $item->product_name }}<div class="text-xs text-slate-500">{{ $item->product_sku }}</div></td><td class="px-5 py-3">{{ $item->quantity }}</td><td class="px-5 py-3">฿{{ number_format((float) $item->unit_price, 2) }}</td><td class="px-5 py-3">฿{{ number_format((float) $item->line_total, 2) }}</td></tr>@endforeach</tbody>
        </table></div>
        <div class="space-y-2 border-t border-slate-100 p-5 text-right text-sm"><div>Subtotal: ฿{{ number_format((float) $order->subtotal, 2) }}</div><div>Tax: ฿{{ number_format((float) $order->tax_amount, 2) }}</div><div class="text-base font-semibold">Total: ฿{{ number_format((float) $order->total, 2) }}</div></div>
        @if($order->notes)<div class="border-t border-slate-100 px-5 py-4 text-sm"><strong>Notes:</strong> {{ $order->notes }}</div>@endif
    </section>
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-semibold">Approval history</h2>
        <div class="mt-4 space-y-4">
            @foreach($order->approvalHistory as $history)
                <div class="border-l-2 border-cyan-200 pl-3"><div class="text-sm font-medium">{{ ucfirst($history->action) }}</div><div class="mt-1 text-xs text-slate-500">{{ $history->user->name }} · {{ $history->created_at->format('d M Y H:i') }}</div>@if($history->comment)<p class="mt-1 text-sm">{{ $history->comment }}</p>@endif</div>
            @endforeach
        </div>
        <div class="mt-6 border-t border-slate-100 pt-4 text-sm"><div>Accounting status: <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $order->accounting_status)) }}</span></div></div>
    </section>
</div>
@endsection
