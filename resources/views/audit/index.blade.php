@extends('layouts.app')
@section('title', 'Audit logs')
@section('heading', 'Audit logs')
@section('content')
<form method="GET" class="mb-5 flex gap-2"><input name="action" value="{{ $action }}" maxlength="64" placeholder="Filter action..." class="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2"><button class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">When</th><th class="px-5 py-3">User</th><th class="px-5 py-3">Action</th><th class="px-5 py-3">Subject</th><th class="px-5 py-3">Details</th></tr></thead>
        <tbody class="divide-y divide-slate-100">@forelse($logs as $log)<tr><td class="whitespace-nowrap px-5 py-4">{{ $log->created_at->format('Y-m-d H:i:s') }}</td><td class="px-5 py-4">{{ $log->user?->name ?? 'System' }}</td><td class="px-5 py-4 font-mono text-xs">{{ $log->action }}</td><td class="px-5 py-4">{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td><td class="px-5 py-4"><span class="max-w-xs break-words text-xs">{{ json_encode($log->metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span></td></tr>@empty<tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No audit entries found.</td></tr>@endforelse</tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
