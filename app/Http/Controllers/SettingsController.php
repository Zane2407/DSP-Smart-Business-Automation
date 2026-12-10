<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'companyName' => SystemSetting::valueFor('company_name', 'Doctor Sarun Pharma'),
            'documentPath' => config('filesystems.disks.private_documents.root'),
            'queueConnection' => config('queue.default'),
            'databaseDriver' => config('database.default'),
        ]);
    }

    public function update(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate(['company_name' => ['required', 'string', 'max:120']]);
        SystemSetting::updateOrCreate(['key' => 'company_name'], ['value' => trim($validated['company_name'])]);
        $auditLogger->record('settings.branding_updated', null, ['company_name' => trim($validated['company_name'])]);

        return back()->with('success', 'Company display name updated.');
    }
}
