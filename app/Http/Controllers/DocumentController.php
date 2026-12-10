<?php

namespace App\Http\Controllers;

use App\Events\DocumentApproved;
use App\Events\DocumentUploaded;
use App\Events\DocumentRejected;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    private const CATEGORIES = [
        'customer' => 'Customers',
        'lead' => 'Leads',
        'order' => 'Orders',
        'quotation' => 'Quotations',
        'purchase_order' => 'Purchase-Orders',
        'invoice' => 'Invoices',
        'other' => 'Other',
    ];

    public function index(): View
    {
        $user = auth()->user();
        $documents = Document::query()->with(['customer', 'order', 'uploader'])
            ->when($user->hasRole('Sales'), fn ($query) => $query->where(function ($query) use ($user) {
                $query->where('uploaded_by', $user->id)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('salesperson_id', $user->id))
                    ->orWhereHas('order', fn ($order) => $order->where('salesperson_id', $user->id));
            }))
            ->when($user->hasRole('Accounting'), fn ($query) => $query->whereHas('order', fn ($order) => $order->where('status', 'approved')))
            ->latest()->paginate(20);

        return view('documents.index', ['documents' => $documents, 'categories' => self::CATEGORIES]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('create', Document::class);
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'order_id' => ['nullable', 'integer', Rule::exists('orders', 'id')],
        ]);

        $customer = isset($validated['customer_id']) ? Customer::findOrFail($validated['customer_id']) : null;
        $order = isset($validated['order_id']) ? Order::findOrFail($validated['order_id']) : null;
        if ($customer) {
            $this->authorize('view', $customer);
        }
        if ($order) {
            $this->authorize('view', $order);
        }
        abort_if(! $customer && ! $order, 422, 'Link the document to a customer or order.');
        abort_if($customer && $order && $customer->id !== $order->customer_id, 422, 'The selected customer does not match the order.');

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $folder = self::CATEGORIES[$validated['category']];
        $path = $file->storeAs($folder, Str::uuid().'.'.$extension, 'private_documents');
        if (! $path) {
            abort(500, 'The document could not be stored.');
        }

        try {
            $document = Document::create([
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'storage_path' => $path,
                'mime_type' => $mime,
                'size' => $file->getSize(),
                'category' => $validated['category'],
                'status' => 'pending',
                'customer_id' => $customer?->id ?? $order?->customer_id,
                'order_id' => $order?->id,
                'uploaded_by' => $request->user()->id,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('private_documents')->delete($path);
            throw $exception;
        }

        $auditLogger->record('document.uploaded', $document);
        event(new DocumentUploaded($document));

        return back()->with('success', 'Document uploaded for review.');
    }

    public function download(Document $document)
    {
        $this->authorize('view', $document);

        abort_unless(Storage::disk('private_documents')->exists($document->storage_path), 404);

        return Storage::disk('private_documents')->download($document->storage_path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, Document $document, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermissionTo('documents.approve'), 403);
        abort_unless($document->status === 'pending', 409);
        $validated = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])]]);
        $decision = $validated['decision'];
        $previousPath = $document->storage_path;
        $newPath = ($decision === 'approved' ? 'Approved/' : 'Rejected/').basename($previousPath);
        abort_unless(Storage::disk('private_documents')->move($previousPath, $newPath), 500, 'The document could not be moved to its reviewed folder.');

        try {
            DB::transaction(function () use ($document, $decision, $newPath, $auditLogger): void {
                $document->update(['status' => $decision, 'storage_path' => $newPath]);
                $auditLogger->record('document.'.$decision, $document);
            });
        } catch (\Throwable $exception) {
            Storage::disk('private_documents')->move($newPath, $previousPath);
            throw $exception;
        }

        if ($decision === 'approved') {
            event(new DocumentApproved($document->load('uploader')));
        } else {
            event(new DocumentRejected($document->load('uploader')));
        }

        return back()->with('success', 'Document '.$decision.'.');
    }
}
