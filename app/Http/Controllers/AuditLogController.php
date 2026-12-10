<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['action' => ['nullable', 'string', 'max:64']]);

        return view('audit.index', [
            'logs' => AuditLog::query()->with('user')
                ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', 'like', '%'.$action.'%'))
                ->latest()->paginate(30)->withQueryString(),
            'action' => $filters['action'] ?? '',
        ]);
    }
}
