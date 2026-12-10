<?php

namespace App\Http\Controllers;

use App\Exports\CustomerTemplateExport;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerImportController extends Controller
{
    public function index(): View
    {
        return view('imports.index', [
            'batches' => ImportBatch::query()->with('user')->latest()->paginate(15),
            'headers' => null,
            'previewRows' => null,
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new CustomerTemplateExport(), 'dsp-customer-import-template.xlsx');
    }

    public function preview(Request $request): View
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:xlsx,csv'],
        ]);

        $file = $validated['file'];
        $sourceName = basename($file->getClientOriginalName());
        $path = $file->storeAs('Imports', Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'private_documents');
        if (! $path) {
            abort(500, 'The import file could not be stored.');
        }

        $rows = $this->readRows($path);
        abort_if($rows->isEmpty(), 422, 'The spreadsheet is empty.');
        $headers = array_map(fn ($header) => trim((string) $header), array_values($rows->first()->toArray()));
        abort_if(count(array_filter($headers)) === 0, 422, 'The first row must contain column headers.');
        abort_if($rows->count() > 10001, 422, 'Imports are limited to 10,000 data rows.');

        $request->session()->put('customer_import', ['path' => $path, 'source_name' => $sourceName]);

        return view('imports.index', [
            'batches' => ImportBatch::query()->with('user')->latest()->paginate(15),
            'headers' => $headers,
            'previewRows' => $rows->skip(1)->take(8)->map(fn ($row) => array_values($row->toArray())),
        ]);
    }

    public function confirm(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $source = $request->session()->get('customer_import');
        abort_unless(is_array($source) && isset($source['path'], $source['source_name']), 409, 'Upload a source file before confirming the import.');
        abort_unless(Storage::disk('private_documents')->exists($source['path']), 410, 'The previewed source file is no longer available.');

        $rows = $this->readRows($source['path']);
        abort_if($rows->count() > 10001, 422, 'Imports are limited to 10,000 data rows.');
        $headers = array_map(fn ($header) => trim((string) $header), array_values($rows->first()->toArray()));
        $mapping = $request->validate([
            'mapping.name' => ['required', 'integer', 'min:0', 'max:'.(count($headers) - 1)],
            'mapping.phone' => ['nullable', 'integer', 'min:0', 'max:'.(count($headers) - 1)],
            'mapping.email' => ['nullable', 'integer', 'min:0', 'max:'.(count($headers) - 1)],
            'mapping.address' => ['nullable', 'integer', 'min:0', 'max:'.(count($headers) - 1)],
        ])['mapping'];

        $selectedColumns = array_filter($mapping, fn ($value) => $value !== null && $value !== '');
        if (count($selectedColumns) !== count(array_unique($selectedColumns))) {
            throw ValidationException::withMessages(['mapping' => 'Each customer field must map to a different source column.']);
        }

        $result = DB::transaction(function () use ($rows, $mapping, $source, $request, $auditLogger) {
            $rejected = [];
            $imported = 0;
            $seenPhones = [];

            foreach ($rows->skip(1)->values() as $offset => $row) {
                $values = array_values($row->toArray());
                if (count(array_filter($values, fn ($value) => $value !== null && trim((string) $value) !== '')) === 0) {
                    continue;
                }

                $data = [];
                foreach (['name', 'phone', 'email', 'address'] as $field) {
                    $column = $mapping[$field] ?? null;
                    $data[$field] = $column === null || $column === '' ? null : trim((string) ($values[(int) $column] ?? ''));
                }
                $data['phone'] = $data['phone'] ?: null;
                $data['email'] = $data['email'] ?: null;
                $data['address'] = $data['address'] ?: null;

                $validator = Validator::make($data, [
                    'name' => ['required', 'string', 'max:255'],
                    'phone' => ['nullable', 'string', 'max:40'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'address' => ['nullable', 'string', 'max:5000'],
                ]);
                $errors = $validator->errors()->all();
                if ($data['phone'] && (isset($seenPhones[$data['phone']]) || Customer::where('phone', $data['phone'])->exists())) {
                    $errors[] = 'Duplicate customer phone number.';
                }
                if ($errors !== []) {
                    $rejected[] = ['row' => $offset + 2, 'reason' => implode(' ', $errors), 'data' => $data];
                    continue;
                }

                Customer::create([
                    'code' => 'CUS-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                    ...$data,
                ]);
                if ($data['phone']) {
                    $seenPhones[$data['phone']] = true;
                }
                $imported++;
            }

            $batch = ImportBatch::create([
                'uploaded_by' => $request->user()->id,
                'source_name' => $source['source_name'],
                'source_path' => $source['path'],
                'status' => count($rejected) ? ($imported ? 'partial' : 'rejected') : 'completed',
                'rows_total' => max(0, $rows->count() - 1),
                'rows_imported' => $imported,
                'rows_rejected' => count($rejected),
                'rejected_rows' => $rejected,
            ]);
            $auditLogger->record('customer_import.completed', $batch, [
                'rows_imported' => $imported,
                'rows_rejected' => count($rejected),
            ]);

            return $batch;
        });

        $request->session()->forget('customer_import');

        return redirect()->route('imports.index')->with('success', "Import finished: {$result->rows_imported} imported, {$result->rows_rejected} rejected.");
    }

    public function rejectedRows(ImportBatch $batch): StreamedResponse
    {
        abort_unless(auth()->user()->hasPermissionTo('imports.manage'), 403);

        return response()->streamDownload(function () use ($batch) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Source row', 'Reason', 'Data']);
            foreach ($batch->rejected_rows ?? [] as $row) {
                fputcsv($stream, [$row['row'] ?? '', $row['reason'] ?? '', json_encode($row['data'] ?? [], JSON_UNESCAPED_UNICODE)]);
            }
            fclose($stream);
        }, 'import-rejections-'.$batch->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function readRows(string $path): Collection
    {
        return Excel::toCollection(new class implements ToCollection
        {
            public function collection(Collection $rows): void {}
        }, $path, 'private_documents')->first() ?? collect();
    }
}
