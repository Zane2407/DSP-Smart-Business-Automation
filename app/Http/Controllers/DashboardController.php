<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();
        $salesScope = $user->hasRole('Sales');

        $customers = Customer::query();
        $leads = Lead::query();
        $orders = Order::query();

        if ($salesScope) {
            $customers->where('salesperson_id', $user->id);
            $leads->where('assigned_to', $user->id);
            $orders->where('salesperson_id', $user->id);
        }

        return view('dashboard', [
            'customerCount' => (clone $customers)->count(),
            'newLeadCount' => (clone $leads)->where('status', 'new')->count(),
            'overdueLeadCount' => (clone $leads)->whereNotNull('follow_up_at')
                ->where('follow_up_at', '<', now())->whereNotIn('status', ['converted', 'lost'])->count(),
            'pendingOrderCount' => (clone $orders)->where('status', 'submitted')->count(),
            'approvedOrderCount' => (clone $orders)->where('status', 'approved')->count(),
            'monthlySales' => (clone $orders)->where('status', 'approved')
                ->whereBetween('ordered_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('total'),
            'recentOrders' => (clone $orders)->with(['customer', 'salesperson'])->latest()->limit(8)->get(),
            'dueLeads' => (clone $leads)->with('assignee')->whereNotNull('follow_up_at')
                ->where('follow_up_at', '<=', now())->whereNotIn('status', ['converted', 'lost'])
                ->orderBy('follow_up_at')->limit(8)->get(),
        ]);
    }
}
