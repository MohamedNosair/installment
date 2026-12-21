<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $branchId = session('active_branch_id');
        $query = Invoice::where('branch_id', $branchId)
            ->with(['customer', 'installments']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Free-text search: customer name or phone, or invoice number.
        if ($request->filled('search')) {
            $term = '%' . mb_strtolower(trim($request->search)) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(invoice_number) LIKE ?', [$term])
                    ->orWhereHas('customer', fn ($c) => $c
                        ->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhere('phone', 'like', $term));
            });
        }

        $invoices = $query->latest()->paginate(15);
        $customers = Customer::where('branch_id', $branchId)->orderBy('name')->get();

        return view('workshop.invoices.index', compact('invoices', 'customers'));
    }

    public function create(Request $request)
    {
        $branchId = session('active_branch_id');
        $customers = Customer::where('branch_id', $branchId)->orderBy('name')->get();
        $products = Product::where('branch_id', $branchId)->where('is_active', true)->orderBy('name')->get();
        $selectedCustomerId = $request->query('customer_id');

        return view('workshop.invoices.create', compact('customers', 'products', 'selectedCustomerId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'invoice_date' => 'required|date',
            'payment_method' => 'required|in:installments',
            'down_payment' => 'nullable|numeric|min:0',
            'num_months' => 'required|integer|min:1|max:60',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0.01',
        ]);

        $branchId = session('active_branch_id');

        // التحقق من ملكية العميل
        $customer = Customer::where('id', $validated['customer_id'])
            ->where('branch_id', $branchId)
            ->firstOrFail();

        // حساب المجموع
        $subtotal = 0;
        foreach ($validated['items'] as $item) {
            $subtotal += $item['unit_price'] * $item['quantity'];
        }

        $downPayment = $validated['down_payment'] ?? 0;

        // التحقق إن المقدم مش أكبر من المجموع
        if ($downPayment >= $subtotal) {
            return back()->withInput()->withErrors(['down_payment' => 'المقدم لازم يكون أقل من إجمالي الفاتورة']);
        }

        $totalAmount = $subtotal - $downPayment;

        // التحقق من المخزون المتاح لكل منتج
        foreach ($validated['items'] as $index => $item) {
            $product = Product::find($item['product_id']);
            if ($product && $product->track_stock && $item['quantity'] > $product->stock_quantity) {
                return back()->withInput()->withErrors([
                    "items.{$index}.quantity" => "الكمية المطلوبة ({$item['quantity']}) أكبر من المتاح ({$product->stock_quantity}) للمنتج: {$product->name}",
                ]);
            }
        }

        $invoice = DB::transaction(function () use ($validated, $customer, $subtotal, $downPayment, $totalAmount, $branchId) {
            $userId = auth()->id();

            // إنشاء الفاتورة
            $invoice = Invoice::create([
                'user_id' => $userId,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'invoice_number' => Invoice::generateInvoiceNumber($branchId),
                'invoice_date' => $validated['invoice_date'],
                'subtotal' => $subtotal,
                'down_payment' => $downPayment,
                'total_amount' => $totalAmount,
                'payment_method' => 'installments',
                'num_months' => $validated['num_months'],
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
                'share_token' => Str::random(24),
            ]);

            // إنشاء أصناف الفاتورة + خصم المخزون
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['unit_price'] * $item['quantity'],
                ]);

                // خصم المخزون لو المنتج بنتابع مخزونه
                if ($product->track_stock) {
                    $product->deductStock(
                        $item['quantity'],
                        'sale',
                        $invoice->invoice_number
                    );
                }
            }

            // توليد الأقساط
            $invoiceDate = \Carbon\Carbon::parse($validated['invoice_date']);

            // توليد الأقساط: N قسط شهري
                $numMonths = $validated['num_months'];
                $monthlyAmount = round($totalAmount / $numMonths, 2);

                for ($i = 1; $i <= $numMonths; $i++) {
                    $amount = $monthlyAmount;

                    // آخر قسط ياخد الباقي (عشان مشاكل التقريب)
                    if ($i === $numMonths) {
                        $amount = $totalAmount - ($monthlyAmount * ($numMonths - 1));
                        $amount = round($amount, 2);
                    }

                    Installment::create([
                        'user_id' => $userId,
                        'branch_id' => $branchId,
                        'invoice_id' => $invoice->id,
                        'customer_id' => $customer->id,
                        'total_amount' => $amount,
                        'installment_amount' => $amount,
                        'paid_amount' => 0,
                        'due_date' => $invoiceDate->copy()->addMonths($i),
                        'status' => 'pending',
                    ]);
                }


            return $invoice;
        });

        $redirectTo = $request->input('redirect_back', route('workshop.customers.show', $invoice->customer_id));

        return redirect($redirectTo)
            ->with('success', 'تم إنشاء الفاتورة بنجاح');
    }

    public function destroy(Invoice $invoice)
    {
        $this->authorizeInvoice($invoice);

        // منع الحذف لو في دفعات
        $hasPayments = $invoice->installments()->whereHas('payments')->exists();
        if ($hasPayments) {
            return back()->with('warning', 'لا يمكن حذف فاتورة عليها دفعات مسجلة');
        }

        $invoice->delete();

        return redirect()->route('workshop.invoices.index')
            ->with('success', 'تم حذف الفاتورة بنجاح');
    }

    private function authorizeInvoice(Invoice $invoice): void
    {
        if ($invoice->branch_id !== (int) session('active_branch_id')) {
            abort(403);
        }
    }
}
