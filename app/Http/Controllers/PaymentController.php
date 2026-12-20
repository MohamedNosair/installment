<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'installment_id' => 'required|exists:installments,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $installment = Installment::findOrFail($validated['installment_id']);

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

        return redirect()->route('installments.show', $installment)
            ->with('success', 'تم تسجيل الدفعة بنجاح');
    }
}
