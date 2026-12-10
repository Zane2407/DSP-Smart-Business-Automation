<?php

namespace App\Jobs;

use App\Exports\SalesReportExport;
use App\Models\Order;
use App\Models\SystemSetting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class PrepareDailySalesReport implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $date = now()->subDay()->toDateString();
        $path = 'Reports/Daily-Sales-'.$date.'.xlsx';
        $orders = Order::query()->where('status', 'approved')->whereDate('ordered_at', $date)
            ->with(['customer', 'salesperson'])->orderBy('ordered_at')->get();

        Excel::store(new SalesReportExport($orders), $path, 'private_documents');
        SystemSetting::updateOrCreate(
            ['key' => 'last_daily_sales_report_path'],
            ['value' => $path],
        );
    }
}
