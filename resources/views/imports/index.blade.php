@extends('layouts.app')
@section('title', 'Customer imports')
@section('heading', 'Customer data import')
@section('content')
<section class="rounded-xl border border-slate-200 bg-white p-5">
    <h2 class="font-semibold">Upload and preview source workbook</h2>
    <p class="mt-1 text-sm text-slate-500">XLSX and CSV only · max 20 MB · source file is retained privately without modification.</p>
    <a href="{{ route('imports.template') }}" class="mt-3 inline-block text-sm font-semibold text-cyan-700">Download customer template</a>
    <form method="POST" action="{{ route('imports.preview') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3">@csrf
        <label class="text-sm font-medium">Customer spreadsheet<input name="file" type="file" required accept=".xlsx,.csv" class="mt-1 block w-full text-sm"></label>
        <button class="rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Preview columns</button>
    </form>
</section>
@if($headers)
    <section class="mt-6 rounded-xl border border-cyan-200 bg-white p-5">
        <h2 class="font-semibold">Map columns and confirm import</h2>
        <p class="mt-1 text-sm text-slate-500">Review the sample rows below, map the source columns, then explicitly confirm.</p>
        <form method="POST" action="{{ route('imports.confirm') }}" class="mt-5">@csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach(['name' => 'Customer name (required)', 'phone' => 'Phone (optional)', 'email' => 'Email (optional)', 'address' => 'Address (optional)'] as $field => $label)
                    <label class="text-sm font-medium">{{ $label }}<select name="mapping[{{ $field }}]" {{ $field === 'name' ? 'required' : '' }} class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">@if($field !== 'name')<option value="">Not mapped</option>@endif @foreach($headers as $index => $header)<option value="{{ $index }}">{{ $header !== '' ? $header : 'Column '.($index + 1) }}</option>@endforeach</select></label>
                @endforeach
            </div>
            <div class="mt-5 overflow-x-auto"><table class="w-full text-left text-xs"><thead class="bg-slate-50"><tr>@foreach($headers as $header)<th class="px-3 py-2">{{ $header }}</th>@endforeach</tr></thead><tbody class="divide-y divide-slate-100">@foreach($previewRows as $row)<tr>@foreach($headers as $index => $header)<td class="px-3 py-2">{{ $row[$index] ?? '' }}</td>@endforeach</tr>@endforeach</tbody></table></div>
            <button onclick="return confirm('Confirm import after reviewing the column mapping?')" class="mt-5 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white">Confirm customer import</button>
        </form>
    </section>
@endif
<section class="mt-8">
    <h2 class="mb-3 font-semibold">Import history</h2>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Date / source</th><th class="px-5 py-3">By</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Imported</th><th class="px-5 py-3">Rejected</th><th class="px-5 py-3"></th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($batches as $batch)<tr><td class="px-5 py-4">{{ $batch->created_at->format('Y-m-d H:i') }}<div class="text-xs text-slate-500">{{ $batch->source_name }}</div></td><td class="px-5 py-4">{{ $batch->user->name }}</td><td class="px-5 py-4">{{ ucfirst($batch->status) }}</td><td class="px-5 py-4">{{ $batch->rows_imported }}</td><td class="px-5 py-4">{{ $batch->rows_rejected }}</td><td class="px-5 py-4">@if($batch->rows_rejected)<a class="text-cyan-700" href="{{ route('imports.rejections', $batch) }}">Rejected rows CSV</a>@endif</td></tr>
        @empty<tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No imports yet.</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $batches->links() }}</div>
</section>
@endsection
