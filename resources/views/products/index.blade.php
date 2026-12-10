@extends('layouts.app')
@section('title', 'Products')
@section('heading', 'Product catalog')
@section('content')
<div class="mb-5 flex items-center justify-between">
    <p class="text-sm text-slate-500">Product names and prices are snapshotted when an order is submitted.</p>
    @if(auth()->user()->hasPermissionTo('products.manage'))<a href="{{ route('products.create') }}" class="rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Add product</a>@endif
</div>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">SKU</th><th class="px-5 py-3">Product</th><th class="px-5 py-3">Unit price</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($products as $product)
            <tr><td class="px-5 py-4 font-mono text-xs">{{ $product->sku }}</td><td class="px-5 py-4"><div class="font-medium">{{ $product->name }}</div><div class="text-xs text-slate-500">{{ $product->unit }}</div></td><td class="px-5 py-4">฿{{ number_format((float) $product->unit_price, 2) }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span></td><td class="px-5 py-4 text-right">@if(auth()->user()->hasPermissionTo('products.manage'))<a href="{{ route('products.edit', $product) }}" class="text-cyan-700">Edit</a>@if($product->is_active)<form method="POST" action="{{ route('products.destroy', $product) }}" class="mt-2" onsubmit="return confirm('Archive this product? It will no longer be available for new orders.')">@csrf @method('DELETE')<button class="text-xs text-rose-700">Archive</button></form>@endif @endif</td></tr>
        @empty
            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No products configured.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
