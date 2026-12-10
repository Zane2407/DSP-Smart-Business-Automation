<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('products.index', [
            'products' => Product::query()->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('products.form', ['product' => new Product()]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $this->validated($request);
        $product = Product::create($validated);
        $auditLogger->record('product.created', $product);

        return redirect()->route('products.index')->with('success', 'Product added.');
    }

    public function edit(Product $product): View
    {
        return view('products.form', compact('product'));
    }

    public function update(Request $request, Product $product, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $this->validated($request, $product);
        $product->update($validated);
        $auditLogger->record('product.updated', $product);

        return redirect()->route('products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product, AuditLogger $auditLogger): RedirectResponse
    {
        $product->delete();
        $auditLogger->record('product.archived', $product);

        return back()->with('success', 'Product archived.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        abort_unless($request->user()->hasPermissionTo('products.manage'), 403);

        return $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'unit' => ['required', 'string', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
