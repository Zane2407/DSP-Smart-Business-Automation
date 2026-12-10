@extends('layouts.app')
@section('title', 'Settings')
@section('heading', 'System settings')
@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('settings.update') }}" class="rounded-xl border border-slate-200 bg-white p-5">@csrf @method('PUT')
        <h2 class="font-semibold">Company branding</h2>
        <p class="mt-1 text-sm text-slate-500">Display name only. No official logo is configured.</p>
        <label class="mt-5 block text-sm font-medium">Company name<input name="company_name" required maxlength="120" value="{{ old('company_name', $companyName) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <button class="mt-4 rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Save branding</button>
    </form>
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-semibold">Local system configuration</h2>
        <dl class="mt-4 space-y-3 text-sm"><div class="flex justify-between gap-4"><dt class="text-slate-500">Database driver</dt><dd class="font-medium">{{ $databaseDriver }}</dd></div><div class="flex justify-between gap-4"><dt class="text-slate-500">Queue backend</dt><dd class="font-medium">{{ $queueConnection }}</dd></div><div><dt class="text-slate-500">Private document directory</dt><dd class="mt-1 break-all font-mono text-xs">{{ $documentPath }}</dd></div></dl>
        <p class="mt-5 rounded-lg bg-amber-50 p-3 text-xs text-amber-900">Infrastructure paths and credentials are managed in environment configuration by IT. Changing them requires a reviewed deployment and administrator approval.</p>
    </section>
</div>
@endsection
