@extends('layouts.app')
@section('title', 'Leads')
@section('heading', 'Lead management')
@section('content')
@can('create', \App\Models\Lead::class)
<details class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
    <summary class="cursor-pointer font-semibold">Register a lead</summary>
    <form method="POST" action="{{ route('leads.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
        @csrf
        <label class="text-sm font-medium">Company name<input name="company_name" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Contact name<input name="contact_name" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Phone<input name="phone" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Email<input name="email" type="email" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Follow-up at<input name="follow_up_at" type="datetime-local" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        @if(auth()->user()->hasPermissionTo('leads.manage_all'))
            <label class="text-sm font-medium">Assign salesperson<select name="assigned_to" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Myself</option>@foreach($salespeople as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label>
        @endif
        <label class="text-sm font-medium md:col-span-2">Notes<textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></label>
        <button class="w-fit rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Save lead</button>
    </form>
</details>
@endcan
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Lead</th><th class="px-5 py-3">Contact</th><th class="px-5 py-3">Assigned to</th><th class="px-5 py-3">Follow-up</th><th class="px-5 py-3">Status / actions</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($leads as $lead)
            <tr>
                <td class="px-5 py-4"><div class="font-medium">{{ $lead->company_name }}</div><div class="mt-1 text-xs text-slate-500">{{ $lead->code }}</div></td>
                <td class="px-5 py-4">{{ $lead->contact_name ?? '—' }}<div class="text-xs text-slate-500">{{ $lead->phone }}</div></td>
                <td class="px-5 py-4">{{ $lead->assignee->name }}</td>
                <td class="px-5 py-4">{{ $lead->follow_up_at?->format('d M Y H:i') ?? '—' }}</td>
                <td class="px-5 py-4">
                    @can('update', $lead)
                        <form method="POST" action="{{ route('leads.update', $lead) }}" class="flex flex-wrap items-center gap-2">@csrf @method('PUT')
                            <select name="status" class="rounded-md border border-slate-300 px-2 py-1 text-xs">@foreach(['new', 'contacted', 'qualified', 'lost'] as $status)<option value="{{ $status }}" @selected($lead->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                            <input type="datetime-local" name="follow_up_at" value="{{ $lead->follow_up_at?->format('Y-m-d\TH:i') }}" class="rounded-md border border-slate-300 px-2 py-1 text-xs">
                            <button class="text-xs font-semibold text-cyan-700">Update</button>
                        </form>
                        @if($lead->status === 'qualified')
                            <form method="POST" action="{{ route('leads.convert', $lead) }}" class="mt-2" onsubmit="return confirm('Convert this qualified lead into a customer?')">@csrf<button class="text-xs font-semibold text-emerald-700">Convert to customer</button></form>
                        @endif
                    @else
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ ucfirst($lead->status) }}</span>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No leads found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $leads->links() }}</div>
@endsection
