<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerDirectory extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showForm = false;
    public ?int $customerId = null;
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public ?int $salespersonId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', Customer::class);
        $this->resetForm();
        $this->salespersonId = auth()->id();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $customer = Customer::findOrFail($id);
        $this->authorize('update', $customer);

        $this->customerId = $customer->id;
        $this->name = $customer->name;
        $this->phone = $customer->phone ?? '';
        $this->email = $customer->email ?? '';
        $this->address = $customer->address ?? '';
        $this->salespersonId = $customer->salesperson_id;
        $this->showForm = true;
    }

    public function save(AuditLogger $auditLogger): void
    {
        $customer = $this->customerId ? Customer::findOrFail($this->customerId) : null;
        $this->authorize($customer ? 'update' : 'create', $customer ?? Customer::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('customers', 'phone')->ignore($customer?->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:5000'],
            'salespersonId' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ]);

        $ownerId = auth()->user()->hasRole(['Admin', 'Manager'])
            ? ($validated['salespersonId'] ?: auth()->id())
            : auth()->id();
        $attributes = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?: null,
            'email' => $validated['email'] ?: null,
            'address' => $validated['address'] ?: null,
            'salesperson_id' => $ownerId,
        ];

        if ($customer) {
            $customer->update($attributes);
        } else {
            $attributes['code'] = 'CUS-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
            $customer = Customer::create($attributes);
        }

        $auditLogger->record($this->customerId ? 'customer.updated' : 'customer.created', $customer);
        $this->resetForm();
        session()->flash('success', 'Customer saved successfully.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function render()
    {
        $this->authorize('viewAny', Customer::class);

        $customers = Customer::query()->with('salesperson')->withCount('orders')
            ->when(! auth()->user()->hasRole(['Admin', 'Manager', 'IT Admin']), fn ($query) => $query->where('salesperson_id', auth()->id()))
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('phone', 'like', '%'.$this->search.'%')
                    ->orWhere('code', 'like', '%'.$this->search.'%');
            }))
            ->latest()
            ->paginate(15);

        return view('livewire.customer-directory', [
            'customers' => $customers,
            'salespeople' => User::query()->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('name', 'Sales'))->orderBy('name')->get(),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'customerId', 'name', 'phone', 'email', 'address', 'salespersonId']);
        $this->resetValidation();
    }
}
