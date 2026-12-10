<?php

namespace App\Http\Controllers;

use App\Exports\SalesReportExport;
use App\Models\Lead;
use App\Models\Order;
use App\Models\SystemSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $orders = $this->visibleOrders();
        $leadQuery = Lead::query();
        if (auth()->user()->hasRole('Sales')) {
            $leadQuery->where('assigned_to', auth()->id());
        }

        $approved = (clone $orders)->where('status', 'approved');
        $rangeQuery = (clone $approved)->whereBetween('ordered_at', [
            $dates['from'] ?? now()->startOfMonth()->toDateString(),
            $dates['to'] ?? now()->endOfMonth()->toDateString(),
        ]);

        return view('reports.index', [
            'filters' => $dates,
            'dailySales' => (clone $approved)->whereDate('ordered_at', today())->sum('total'),
            'monthlySales' => (clone $approved)->whereBetween('ordered_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('total'),
            'rangeSales' => $rangeQuery->sum('total'),
            'pendingOrders' => (clone $orders)->where('status', 'submitted')->count(),
            'approvedOrders' => (clone $orders)->where('status', 'approved')->count(),
            'overdueLeads' => (clone $leadQuery)->whereNotNull('follow_up_at')->where('follow_up_at', '<', now())->whereNotIn('status', ['converted', 'lost'])->count(),
            'accountingStatuses' => (clone $approved)->select('accounting_status', DB::raw('COUNT(*) as order_count'))
                ->groupBy('accounting_status')->get(),
            'salesBySalesperson' => (clone $rangeQuery)->join('users', 'users.id', '=', 'orders.salesperson_id')
                ->select('users.name', DB::raw('SUM(orders.total) as sales_total'), DB::raw('COUNT(orders.id) as order_count'))
                ->groupBy('users.name')->orderBy('users.name')->get(),
            'salesByCustomer' => (clone $rangeQuery)->join('customers', 'customers.id', '=', 'orders.customer_id')
                ->select('customers.name', DB::raw('SUM(orders.total) as sales_total'), DB::raw('COUNT(orders.id) as order_count'))
                ->groupBy('customers.name')->orderByDesc('sales_total')->limit(20)->get(),
        ]);
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $dates = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $orders = $this->visibleOrders()->where('status', 'approved')
            ->whereBetween('ordered_at', [$dates['from'] ?? now()->startOfMonth()->toDateString(), $dates['to'] ?? now()->endOfMonth()->toDateString()])
            ->with(['customer', 'salesperson'])->orderBy('ordered_at')->get();

        return Excel::download(new SalesReportExport($orders), 'dsp-sales-report.xlsx');
    }

    public function pdf(Request $request): Response
    {
        $dates = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $orders = $this->visibleOrders()->where('status', 'approved')
            ->whereBetween('ordered_at', [$dates['from'] ?? now()->startOfMonth()->toDateString(), $dates['to'] ?? now()->endOfMonth()->toDateString()])
            ->with(['customer', 'salesperson'])->orderBy('ordered_at')->get();

        return Pdf::loadView('reports.pdf', ['orders' => $orders, 'dates' => $dates])
            ->setPaper('a4', 'landscape')->download('dsp-sales-report.pdf');
    }

    public function dailyDownload(): BinaryFileResponse
    {
        $path = SystemSetting::valueFor('last_daily_sales_report_path');
        abort_unless($path && Storage::disk('private_documents')->exists($path), 404, 'No prepared daily report is available yet.');

        return Storage::disk('private_documents')->download($path, basename($path));
    }

    private function visibleOrders()
    {
        return Order::query()
            ->when(auth()->user()->hasRole('Sales'), fn ($query) => $query->where('salesperson_id', auth()->id()))
            ->when(auth()->user()->hasRole('Accounting'), fn ($query) => $query->where('status', 'approved'));
    }
}
