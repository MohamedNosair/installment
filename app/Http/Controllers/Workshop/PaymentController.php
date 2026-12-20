<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'installment_id' => 'nullable|exists:installments,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        // لو اختار قسط معين - ادفع فيه مباشرة
        if (!empty($validated['installment_id'])) {
            $installment = Installment::where('id', $validated['installment_id'])
                ->where('branch_id', session('active_branch_id'))
                ->firstOrFail();

            $remaining = $installment->total_amount - $installment->paid_amount;
            if ($validated['amount'] > $remaining) {
                return back()->withErrors(['amount' => 'المبلغ أكبر من المتبقي (' . number_format($remaining, 2) . ')']);
            }

            Payment::create($validated);

            $installment->paid_amount += $validated['amount'];
            if ($installment->paid_amount >= $installment->total_amount) {
                $installment->status = 'paid';
            }
            $installment->save();

            $this->updateInvoiceStatus($installment);

            if ($request->filled('redirect_to_customer')) {
                return redirect()->route('workshop.customers.show', $request->redirect_to_customer)
                    ->with('success', 'تم تسجيل الدفعة بنجاح');
            }

            if ($request->filled('redirect_to_invoice')) {
                $inv = Invoice::find($request->redirect_to_invoice);
                return redirect()->route('workshop.customers.show', $inv->customer_id)
                    ->with('success', 'تم تسجيل الدفعة بنجاح');
            }

            return back()->with('success', 'تم تسجيل الدفعة بنجاح');
        }

        // لو ما اختارش قسط - وزّع المبلغ على الأقساط المفتوحة (الأقدم الأول)
        $invoiceId = $request->input('redirect_to_invoice');
        $customerId = $request->input('redirect_to_customer');

        if (!$customerId && !$invoiceId) {
            return back()->withErrors(['installment_id' => 'اختر قسط أو ادفع من صفحة العميل أو الفاتورة']);
        }

        $branchId = session('active_branch_id');
        $query = Installment::where('branch_id', $branchId)
            ->where('status', '!=', 'paid')
            ->orderBy('due_date');

        if ($invoiceId) {
            // توزيع على أقساط فاتورة معينة
            $invoice = Invoice::where('id', $invoiceId)->where('branch_id', $branchId)->firstOrFail();
            $query->where('invoice_id', $invoiceId);
        } else {
            // توزيع على كل أقساط العميل
            $query->where('customer_id', $customerId);
        }

        $installments = $query->get();

        if ($installments->isEmpty()) {
            return back()->withErrors(['amount' => 'مفيش أقساط مفتوحة']);
        }

        $totalRemaining = $installments->sum(fn ($i) => $i->total_amount - $i->paid_amount);
        if ($validated['amount'] > $totalRemaining) {
            return back()->withErrors(['amount' => 'المبلغ أكبر من إجمالي المتبقي (' . number_format($totalRemaining, 2) . ')']);
        }

        $amountLeft = $validated['amount'];

        foreach ($installments as $installment) {
            if ($amountLeft <= 0) break;

            $remaining = $installment->total_amount - $installment->paid_amount;
            $payAmount = min($amountLeft, $remaining);

            Payment::create([
                'installment_id' => $installment->id,
                'amount' => $payAmount,
                'payment_date' => $validated['payment_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $installment->paid_amount += $payAmount;
            if ($installment->paid_amount >= $installment->total_amount) {
                $installment->status = 'paid';
            }
            $installment->save();

            $this->updateInvoiceStatus($installment);

            $amountLeft -= $payAmount;
        }

        if ($invoiceId) {
            $inv = Invoice::find($invoiceId);
            return redirect()->route('workshop.customers.show', $inv->customer_id)
                ->with('success', 'تم تسجيل الدفعة بنجاح');
        }

        return redirect()->route('workshop.customers.show', $customerId)
            ->with('success', 'تم تسجيل الدفعة بنجاح');
    }

    private function updateInvoiceStatus(Installment $installment): void
    {
        if (!$installment->invoice_id) {
            return;
        }

        $invoice = $installment->invoice;
        $allPaid = $invoice->installments()->where('status', '!=', 'paid')->count() === 0;

        if ($allPaid && $invoice->status !== 'paid') {
            $invoice->update(['status' => 'paid']);
        }
    }
}
