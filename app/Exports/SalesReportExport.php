<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesReportExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly Collection $orders) {}

    public function collection(): Collection
    {
        return $this->orders;
    }

    public function headings(): array
    {
        return ['Order', 'Date', 'Customer', 'Salesperson', 'Total (THB)', 'Accounting status'];
    }

    public function map($order): array
    {
        return [
            $order->code,
            $order->ordered_at->format('Y-m-d'),
            $order->customer->name,
            $order->salesperson->name,
            $order->total,
            $order->accounting_status,
        ];
    }
}
