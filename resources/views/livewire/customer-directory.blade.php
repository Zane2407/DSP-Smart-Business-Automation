<div>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search customers..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 sm:max-w-sm">
        @can('create', \App\Models\Customer::class)
            <button wire:click="create" class="rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-cyan-800">Add customer</button>
        @endcan
    </div>
    @if($showForm)
        <form wire:submit="save" class="mb-6 rounded-xl border border-cyan-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">{{ $customerId ? 'Edit customer' : 'Register customer' }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-sm font-medium">Customer / company name
                    <input wire:model="name" required maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('name')<span class="text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">Phone
                    <input wire:model="phone" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('phone')<span class="text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">Email
                    <input wire:model="email" type="email" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('email')<span class="text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                @if(auth()->user()->hasRole(['Admin', 'Manager']))
                    <label class="text-sm font-medium">Assigned salesperson
                        <select wire:model="salespersonId" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Unassigned</option>
                            @foreach($salespeople as $salesperson)<option value="{{ $salesperson->id }}">{{ $salesperson->name }}</option>@endforeach
                        </select>
                    </label>
                @endif
                <label class="text-sm font-medium md:col-span-2">Address
                    <textarea wire:model="address" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </label>
            </div>
            <div class="mt-4 flex gap-2">
                <button type="submit" class="rounded-lg bg-cyan-700 px-4 py-2 text-sm font-semibold text-white">Save customer</button>
                <button type="button" wire:click="cancel" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
            </div>
        </form>
    @endif
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Phone</th><th class="px-5 py-3">Salesperson</th><th class="px-5 py-3">Orders</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($customers as $customer)
                <tr>
                    <td class="px-5 py-4"><div class="font-medium">{{ $customer->name }}</div><div class="mt-1 text-xs text-slate-500">{{ $customer->code }}{{ $customer->email ? ' · '.$customer->email : '' }}</div></td>
                    <td class="px-5 py-4">{{ $customer->phone ?? '—' }}</td>
                    <td class="px-5 py-4">{{ $customer->salesperson?->name ?? 'Unassigned' }}</td>
                    <td class="px-5 py-4">{{ $customer->orders_count }}</td>
                    <td class="px-5 py-4 text-right">@can('update', $customer)<button wire:click="edit({{ $customer->id }})" class="font-medium text-cyan-700 hover:underline">Edit</button>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No customers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</div>
