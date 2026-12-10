<?php

namespace App\Http\Controllers;

use App\Events\LeadCreated;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Lead::class);
        $user = auth()->user();

        $leads = Lead::query()->with('assignee', 'convertedCustomer')
            ->when(! $user->hasPermissionTo('leads.manage_all'), fn ($query) => $query->where('assigned_to', $user->id))
            ->latest()->paginate(15);

        return view('leads.index', [
            'leads' => $leads,
            'salespeople' => User::query()->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('name', 'Sales'))->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('create', Lead::class);
        $user = $request->user();
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'follow_up_at' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)->where('role_id', Role::where('name', 'Sales')->value('id'))],
        ]);

        $phone = trim((string) ($validated['phone'] ?? ''));
        if ($phone !== '' && Lead::where('phone', $phone)->whereNotIn('status', ['converted', 'lost'])->exists()) {
            throw ValidationException::withMessages(['phone' => 'An active lead already uses this phone number.']);
        }

        $validated['phone'] = $phone !== '' ? $phone : null;
        $assignedTo = $user->hasPermissionTo('leads.manage_all')
            ? ($validated['assigned_to'] ?? User::query()->where('is_active', true)->whereHas('role', fn ($query) => $query->where('name', 'Sales'))->orderBy('name')->value('id'))
            : $user->id;
        if (! $assignedTo) {
            throw ValidationException::withMessages(['assigned_to' => 'An active salesperson is required to own a lead.']);
        }

        $lead = Lead::create([
            ...$validated,
            'code' => 'LED-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
            'assigned_to' => $assignedTo,
            'created_by' => $user->id,
            'status' => 'new',
        ]);
        $auditLogger->record('lead.created', $lead);
        event(new LeadCreated($lead->load('assignee')));

        return back()->with('success', 'Lead registered.');
    }

    public function update(Request $request, Lead $lead, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $lead);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'lost'])],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $lead->update($validated);
        $auditLogger->record('lead.updated', $lead, ['status' => $lead->status]);

        return back()->with('success', 'Lead updated.');
    }

    public function convert(Lead $lead, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $lead);
        abort_unless($lead->status === 'qualified' && ! $lead->converted_customer_id, 409);

        $customer = DB::transaction(function () use ($lead, $auditLogger) {
            if ($lead->phone && Customer::where('phone', $lead->phone)->exists()) {
                throw ValidationException::withMessages(['phone' => 'A customer already uses this phone number. Review the customer record before converting.']);
            }

            $customer = Customer::create([
                'code' => 'CUS-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'name' => $lead->company_name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'salesperson_id' => $lead->assigned_to,
            ]);
            $lead->update(['status' => 'converted', 'converted_customer_id' => $customer->id]);
            $auditLogger->record('lead.converted', $lead, ['customer_id' => $customer->id]);

            return $customer;
        });

        return back()->with('success', 'Lead converted to customer '.$customer->code.'.');
    }
}
