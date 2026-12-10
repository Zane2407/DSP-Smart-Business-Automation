@extends('layouts.app')
@section('title', 'Create order')
@section('heading', 'Create order')
@section('content')
<form method="POST" action="{{ route('orders.store') }}" class="space-y-6">
    @csrf
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="mb-4 font-semibold">Order details</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="text-sm font-medium">Customer
                <select name="customer_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Select a customer</option>
                    @foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }} · {{ $customer->code }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium">Order date<input name="ordered_at" type="date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium md:col-span-2">Notes<textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></label>
        </div>
    </section>
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4 flex items-center justify-between"><h2 class="font-semibold">Products</h2><button id="add-order-line" type="button" class="text-sm font-semibold text-cyan-700">Add line</button></div>
        <div id="order-lines">
            <div data-order-line class="mb-3 grid gap-3 border-b border-slate-100 pb-3 sm:grid-cols-[1fr_180px_auto]">
                <label class="text-sm font-medium">Product
                    <select name="items[0][product_id]" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Select a product</option>
                        @foreach($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }} (฿{{ number_format((float) $product->unit_price, 2) }}/{{ $product->unit }})</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-medium">Quantity
                    <input name="items[0][quantity]" type="number" step="0.001" min="0.001" max="1000000" required value="1" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <button type="button" data-remove-order-line class="self-end pb-2 text-sm text-rose-700">Remove</button>
            </div>
        </div>
        <p class="text-xs text-slate-500">Displayed catalog prices are informational. The server reloads prices and calculates totals at submission.</p>
    </section>
    <div class="flex gap-3"><button class="rounded-lg bg-cyan-700 px-5 py-2.5 font-semibold text-white">Submit for approval</button><a href="{{ route('orders.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5">Cancel</a></div>
</form>
<template id="order-line-template">
    <div data-order-line class="mb-3 grid gap-3 border-b border-slate-100 pb-3 sm:grid-cols-[1fr_180px_auto]">
        <label class="text-sm font-medium">Product
            <select name="items[__INDEX__][product_id]" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Select a product</option>
                @foreach($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }} (฿{{ number_format((float) $product->unit_price, 2) }}/{{ $product->unit }})</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">Quantity
            <input name="items[__INDEX__][quantity]" type="number" step="0.001" min="0.001" max="1000000" required value="1" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <button type="button" data-remove-order-line class="self-end pb-2 text-sm text-rose-700">Remove</button>
    </div>
</template>
<script>
    const orderLines = document.getElementById('order-lines');
    document.getElementById('add-order-line')?.addEventListener('click', () => {
        const index = orderLines.querySelectorAll('[data-order-line]').length;
        if (index >= 50) return;
        orderLines.insertAdjacentHTML('beforeend', document.getElementById('order-line-template').innerHTML.replaceAll('__INDEX__', String(index)));
    });
    orderLines.addEventListener('click', event => {
        if (event.target.closest('[data-remove-order-line]') && orderLines.querySelectorAll('[data-order-line]').length > 1) {
            event.target.closest('[data-order-line]').remove();
            [...orderLines.querySelectorAll('[data-order-line]')].forEach((row, index) => {
                row.querySelectorAll('[name]').forEach(input => input.name = input.name.replace(/items\[\d+\]/, `items[${index}]`));
            });
        }
    });
</script>
@endsection
