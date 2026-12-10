@extends('layouts.app')
@section('title', 'Employees')
@section('heading', 'Employee management')
@section('content')
<details class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
    <summary class="cursor-pointer font-semibold">Create employee account</summary>
    <form method="POST" action="{{ route('employees.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">@csrf
        <label class="text-sm font-medium">Name<input name="name" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Company email<input name="email" type="email" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Department<input name="department" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Role<select name="role_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">@foreach($roles as $role)@if(auth()->user()->hasRole('IT Admin') || (auth()->user()->hasRole('Admin') && $role->name !== 'IT Admin') || (auth()->user()->hasRole('Manager') && in_array($role->name, ['Sales','Accounting'], true)))<option value="{{ $role->id }}">{{ $role->name }}</option>@endif @endforeach</select></label>
        <label class="text-sm font-medium">Temporary password<input name="password" type="password" minlength="12" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-medium">Confirm password<input name="password_confirmation" type="password" minlength="12" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <button class="w-fit rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white">Create account</button>
    </form>
</details>
<div class="space-y-4">
@foreach($employees as $employee)
    <details class="rounded-xl border border-slate-200 bg-white p-5">
        <summary class="flex cursor-pointer list-none items-center justify-between"><span><span class="font-semibold">{{ $employee->name }}</span><span class="ml-2 text-sm text-slate-500">{{ $employee->email }} · {{ $employee->role?->name ?? 'Unassigned' }}</span></span><span class="rounded-full px-2.5 py-1 text-xs {{ $employee->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $employee->is_active ? 'Active' : 'Inactive' }}</span></summary>
        <form method="POST" action="{{ route('employees.update', $employee) }}" class="mt-5 grid gap-4 border-t border-slate-100 pt-4 md:grid-cols-2">@csrf @method('PUT')
            <label class="text-sm font-medium">Name<input name="name" required value="{{ $employee->name }}" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium">Department<input name="department" value="{{ $employee->department }}" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium">Role<select name="role_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">@foreach($roles as $role)@if(auth()->user()->hasRole('IT Admin') || (auth()->user()->hasRole('Admin') && $role->name !== 'IT Admin') || (auth()->user()->hasRole('Manager') && in_array($role->name, ['Sales','Accounting'], true)))<option value="{{ $role->id }}" @selected($employee->role_id === $role->id)>{{ $role->name }}</option>@endif @endforeach</select></label>
            <label class="flex items-center gap-2 self-end text-sm"><input type="hidden" name="is_active" value="0"><input name="is_active" type="checkbox" value="1" @checked($employee->is_active)> Active</label>
            <label class="text-sm font-medium">New password (leave blank to keep current)<input name="password" type="password" minlength="12" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium">Confirm new password<input name="password_confirmation" type="password" minlength="12" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <button class="w-fit rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Save employee</button>
        </form>
    </details>
@endforeach
</div>
<div class="mt-4">{{ $employees->links() }}</div>
@endsection
