<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('branch_id', session('active_branch_id'));

        // Free-text search: product name, code (SKU) or description.
        if ($request->filled('search')) {
            $term = '%' . mb_strtolower(trim($request->search)) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$term]);
            });
        }

        $products = $query->latest()->paginate(15)->withQueryString();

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

        // One row per invoice (an invoice can hold the product on several lines).
        $invoices = $product->invoiceItems
            ->filter(fn ($item) => $item->invoice)
            ->groupBy('invoice_id')
            ->map(fn ($items) => (object) [
                'invoice' => $items->first()->invoice,
                'quantity' => $items->sum('quantity'),
                'amount' => $items->sum('line_total'),
            ])
            ->sortByDesc(fn ($row) => $row->invoice->invoice_date . $row->invoice->id)
            ->values();

        $sales = [
            'quantity' => $invoices->sum('quantity'),
            'amount' => $invoices->sum('amount'),
            'invoices' => $invoices->count(),
        ];

        // Latest movements with the stock balance right after each one (walk back from the current stock).
        $movements = collect();
        if ($product->track_stock) {
            $balance = (int) $product->stock_quantity;
            $movements = $product->stockMovements()->latest()->latest('id')->take(20)->get()
                ->map(function ($m) use (&$balance) {
                    $m->balance_after = $balance;
                    $balance -= $m->type === 'in' ? $m->quantity : -$m->quantity;
                    return $m;
                });
        }

        return view('workshop.products.show', compact('product', 'invoices', 'sales', 'movements'));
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

        $message = 'تم إضافة ' . $validated['quantity'] . ' وحدة لمخزون ' . $product->name
            . ' (المخزون الحالي: ' . $product->fresh()->stock_quantity . ')';

        // Added from the products list: go back there (keeps search and page).
        if ($request->boolean('return_back')) {
            return back()->with('success', $message);
        }

        return redirect()->route('workshop.products.show', $product)
            ->with('success', $message);
    }

    private function authorizeProduct(Product $product): void
    {
        if ($product->branch_id !== (int) session('active_branch_id')) {
            abort(403);
        }
    }
}
