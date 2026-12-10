<!doctype html>
<html lang="en"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#1e293b}h1{font-size:18px}table{width:100%;border-collapse:collapse;margin-top:18px}th,td{border:1px solid #cbd5e1;padding:7px;text-align:left}th{background:#f1f5f9}.total{text-align:right}</style></head>
<body>
<h1>DSP Sales Report</h1>
<p>Period: {{ $dates['from'] ?? 'Start' }} to {{ $dates['to'] ?? 'End' }}</p>
<table><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Salesperson</th><th>Accounting</th><th class="total">Total (THB)</th></tr></thead>
<tbody>@forelse($orders as $order)<tr><td>{{ $order->code }}</td><td>{{ $order->ordered_at->format('Y-m-d') }}</td><td>{{ $order->customer->name }}</td><td>{{ $order->salesperson->name }}</td><td>{{ $order->accounting_status }}</td><td class="total">{{ number_format((float) $order->total, 2) }}</td></tr>@empty<tr><td colspan="6">No approved orders for the selected period.</td></tr>@endforelse</tbody></table>
<p class="total">Generated {{ now()->format('Y-m-d H:i') }}</p>
</body></html>
