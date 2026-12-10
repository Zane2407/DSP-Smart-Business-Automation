@extends('layouts.app')
@section('title', 'Reports')
@section('heading', 'Sales and operations reports')
@section('content')
<form method="GET" action="{{ route('reports.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <label class="text-sm font-medium">From<input name="from" type="date" value="{{ $filters['from'] ?? now()->startOfMonth()->toDateString() }}" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2"></label>
    <label class="text-sm font-medium">To<input name="to" type="date" value="{{ $filters['to'] ?? now()->endOfMonth()->toDateString() }}" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2"></label>
    <button class="rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Apply</button>
    <a href="{{ route('reports.excel', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm">Export XLSX</a>
    <a href="{{ route('reports.pdf', request()->query()) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm">Export PDF</a>
    <a href="{{ route('reports.daily') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm">Download prepared daily XLSX</a>
</form>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach([['Sales today', $dailySales], ['Sales this month', $monthlySales], ['Sales in selected range', $rangeSales]] as [$label, $amount])
        <div class="rounded-xl border border-slate-200 bg-white p-5"><div class="text-sm text-slate-500">{{ $label }}</div><div class="mt-2 text-2xl font-semibold">฿{{ number_format((float) $amount, 2) }}</div></div>
    @endforeach
</div>
<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Sales by salesperson</h2><div class="mt-4 divide-y divide-slate-100">@forelse($salesBySalesperson as $row)<div class="flex justify-between py-3 text-sm"><span>{{ $row->name }} <span class="text-slate-400">({{ $row->order_count }} orders)</span></span><strong>฿{{ number_format((float) $row->sales_total, 2) }}</strong></div>@empty<p class="py-4 text-sm text-slate-500">No approved sales in this range.</p>@endforelse</div></section>
    <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Sales by customer</h2><div class="mt-4 divide-y divide-slate-100">@forelse($salesByCustomer as $row)<div class="flex justify-between py-3 text-sm"><span>{{ $row->name }} <span class="text-slate-400">({{ $row->order_count }} orders)</span></span><strong>฿{{ number_format((float) $row->sales_total, 2) }}</strong></div>@empty<p class="py-4 text-sm text-slate-500">No approved sales in this range.</p>@endforelse</div></section>
    <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Order and follow-up status</h2><div class="mt-4 space-y-3 text-sm"><div class="flex justify-between"><span>Pending orders</span><strong>{{ $pendingOrders }}</strong></div><div class="flex justify-between"><span>Approved orders</span><strong>{{ $approvedOrders }}</strong></div><div class="flex justify-between"><span>Overdue leads</span><strong>{{ $overdueLeads }}</strong></div></div></section>
    <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Accounting status</h2><div class="mt-4 divide-y divide-slate-100">@forelse($accountingStatuses as $row)<div class="flex justify-between py-3 text-sm"><span>{{ ucfirst(str_replace('_', ' ', $row->accounting_status)) }}</span><strong>{{ $row->order_count }} orders</strong></div>@empty<p class="py-4 text-sm text-slate-500">No approved orders.</p>@endforelse</div></section>
</div>
@endsection
