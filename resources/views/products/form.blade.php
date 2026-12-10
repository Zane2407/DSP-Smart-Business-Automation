@extends('layouts.app')
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('heading', $product->exists ? 'Edit product' : 'Add product')
@section('content')
<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="max-w-3xl rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if($product->exists)@method('PUT')@endif
    <div class="grid gap-5 md:grid-cols-2">
        <label class="text-sm font-medium">SKU<input name="sku" required maxlength="64" value="{{ old('sku', $product->sku) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Product name<input name="name" required maxlength="255" value="{{ old('name', $product->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Unit price (THB)<input name="unit_price" type="number" step="0.01" min="0" required value="{{ old('unit_price', $product->unit_price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Unit<input name="unit" required maxlength="32" value="{{ old('unit', $product->unit ?: 'unit') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium md:col-span-2">Description<textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description', $product->description) }}</textarea></label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input name="is_active" type="checkbox" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))> Active and available for new orders</label>
    </div>
    <div class="mt-6 flex gap-3"><button class="rounded-lg bg-cyan-700 px-4 py-2.5 font-semibold text-white">Save product</button><a href="{{ route('products.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5">Cancel</a></div>
</form>
@endsection
