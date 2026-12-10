<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        return view('employees.index', [
            'employees' => User::query()->with('role')->orderBy('name')->paginate(25),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'department' => ['nullable', 'string', 'max:100'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
        ]);
        $role = Role::findOrFail($validated['role_id']);
        abort_unless($this->mayAssignRole($request->user(), $role->name), 403);

        $employee = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);
        $auditLogger->record('employee.created', $employee, ['role' => $role->name]);

        return back()->with('success', 'Employee account created.');
    }

    public function update(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($this->mayManageTarget($request->user(), $user), 403);
        if ($user->is($request->user()) && ! $request->boolean('is_active')) {
            return back()->withErrors(['is_active' => 'You cannot deactivate your own account.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:100'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        $role = Role::findOrFail($validated['role_id']);
        abort_unless($this->mayAssignRole($request->user(), $role->name), 403);
        abort_if($user->role?->name === 'IT Admin' && ! $request->user()->hasRole('IT Admin'), 403);

        $user->fill([
            'name' => $validated['name'],
            'department' => $validated['department'] ?: null,
            'role_id' => $role->id,
            'is_active' => $validated['is_active'],
        ]);
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();
        $auditLogger->record('employee.updated', $user, ['role' => $role->name, 'is_active' => $user->is_active]);

        return back()->with('success', 'Employee account updated.');
    }

    private function mayAssignRole(User $actor, string $role): bool
    {
        if ($actor->hasRole('IT Admin')) {
            return true;
        }
        if ($actor->hasRole('Admin')) {
            return $role !== 'IT Admin';
        }
        if ($actor->hasRole('Manager')) {
            return in_array($role, ['Sales', 'Accounting'], true);
        }

        return false;
    }

    private function mayManageTarget(User $actor, User $target): bool
    {
        if ($target->hasRole('IT Admin')) {
            return $actor->hasRole('IT Admin');
        }
        if ($target->hasRole(['Admin', 'Manager'])) {
            return $actor->hasRole(['Admin', 'IT Admin']);
        }

        return $actor->hasPermissionTo('employees.manage');
    }
}
