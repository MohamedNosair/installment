<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;

class InvoiceShareController extends Controller
{
    public function show(string $token)
    {
        $invoice = Invoice::where('share_token', $token)
            ->with(['customer', 'items', 'installments', 'user'])
            ->firstOrFail();

        return view('invoices.public', compact('invoice'));
    }

    public function customerStatement(string $token)
    {
        $customer = Customer::where('share_token', $token)
            ->with(['invoices.items', 'installments.payments', 'user'])
            ->firstOrFail();

        $payments = $customer->installments
            ->flatMap(fn($inst) => $inst->payments)
            ->sortBy('payment_date');

        $totalInvoices = $customer->invoices->sum('subtotal');
        $totalPaid = $customer->invoices->sum('down_payment') + $payments->sum('amount');
        $totalRemaining = $totalInvoices - $totalPaid;

        return view('customers.statement', compact('customer', 'payments', 'totalInvoices', 'totalPaid', 'totalRemaining'));
    }
}
