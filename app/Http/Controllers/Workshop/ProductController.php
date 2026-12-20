<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::where('branch_id', session('active_branch_id'))
            ->latest()
            ->paginate(15);

        return view('workshop.products.index', compact('products'));
    }

    public function create()
    {
        return view('workshop.products.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0.01',
            'sku' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'stock_quantity' => 'nullable|integer|min:0',
            'track_stock' => 'boolean',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['branch_id'] = session('active_branch_id');
        $validated['is_active'] = $request->has('is_active');
        $validated['track_stock'] = $request->has('track_stock');
        $initialStock = (int) ($validated['stock_quantity'] ?? 0);
        $validated['stock_quantity'] = 0; // هنضيفها عن طريق addStock

        $product = Product::create($validated);

        // تسجيل حركة مخزون ابتدائية لو فيه كمية
        if ($product->track_stock && $initialStock > 0) {
            $product->addStock($initialStock, 'purchase', null, 'مخزون ابتدائي');
        }

        return redirect()->route('workshop.products.index')
            ->with('success', 'تم إضافة المنتج بنجاح');
    }

    public function show(Product $product)
    {
        $this->authorizeProduct($product);
        $product->load('invoiceItems.invoice.customer');

        return view('workshop.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $this->authorizeProduct($product);

        return view('workshop.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($product);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0.01',
            'sku' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'track_stock' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['track_stock'] = $request->has('track_stock');

        $product->update($validated);

        return redirect()->route('workshop.products.index')
            ->with('success', 'تم تحديث المنتج بنجاح');
    }

    public function destroy(Product $product)
    {
        $this->authorizeProduct($product);
        $product->delete();

        return redirect()->route('workshop.products.index')
            ->with('success', 'تم حذف المنتج بنجاح');
    }

    public function addStock(Request $request, Product $product)
    {
        $this->authorizeProduct($product);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|in:purchase,return,adjustment',
            'notes' => 'nullable|string',
        ]);

        $product->addStock(
            $validated['quantity'],
            $validated['reason'],
            null,
            $validated['notes'] ?? null
        );

        return redirect()->route('workshop.products.show', $product)
            ->with('success', 'تم إضافة ' . $validated['quantity'] . ' وحدة للمخزون');
    }

    private function authorizeProduct(Product $product): void
    {
        if ($product->branch_id !== (int) session('active_branch_id')) {
            abort(403);
        }
    }
}
