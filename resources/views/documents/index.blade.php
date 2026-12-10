@extends('layouts.app')
@section('title', 'Documents')
@section('heading', 'Document management')
@section('content')
@can('create', \App\Models\Document::class)
<form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
    @csrf
    <h2 class="mb-4 font-semibold">Upload a private document</h2>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <label class="text-sm font-medium">File<input name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.txt" class="mt-1 w-full text-sm"></label>
        <label class="text-sm font-medium">Category<select name="category" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">@foreach($categories as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
        <label class="text-sm font-medium">Customer<select name="customer_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Select customer</option>@foreach(\App\Models\Customer::query()->orderBy('name')->limit(500)->get() as $customer)@if(auth()->user()->hasRole(['Admin','Manager']) || $customer->salesperson_id === auth()->id())<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endif @endforeach</select></label>
        <label class="text-sm font-medium">Order (optional)<select name="order_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Select order if applicable</option>@foreach(\App\Models\Order::query()->where('status', 'approved')->latest()->limit(500)->get() as $order)@if(auth()->user()->hasRole(['Admin','Manager']) || $order->salesperson_id === auth()->id())<option value="{{ $order->id }}">{{ $order->code }}</option>@endif @endforeach</select></label>
    </div>
    <p class="mt-3 text-xs text-slate-500">Maximum 10 MB. Files are stored privately and downloaded through an authorized route.</p>
    <button class="mt-4 rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Upload file</button>
</form>
@endcan
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Document</th><th class="px-5 py-3">Linked record</th><th class="px-5 py-3">Uploaded by</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($documents as $document)
            <tr><td class="px-5 py-4"><div class="font-medium">{{ $document->original_name }}</div><div class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $document->category)) }} · {{ number_format($document->size / 1024, 0) }} KB</div></td><td class="px-5 py-4">{{ $document->order?->code ?? $document->customer?->name ?? '—' }}</td><td class="px-5 py-4">{{ $document->uploader->name }}</td><td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ ucfirst($document->status) }}</span></td><td class="px-5 py-4 text-right">
                @can('view', $document)<a href="{{ route('documents.download', $document) }}" class="font-medium text-cyan-700">Download</a>@endcan
                @if(auth()->user()->hasPermissionTo('documents.approve') && $document->status === 'pending')
                    <form method="POST" action="{{ route('documents.review', $document) }}" class="mt-2 flex justify-end gap-2" onsubmit="return confirm('Record this document review?')">@csrf @method('PUT')
                        <button name="decision" value="approved" class="text-xs font-semibold text-emerald-700">Approve</button>
                        <button name="decision" value="rejected" class="text-xs font-semibold text-rose-700">Reject</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No documents found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $documents->links() }}</div>
@endsection
