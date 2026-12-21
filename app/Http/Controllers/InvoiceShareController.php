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
            ->with(['invoices.items', 'invoices.installments.payments', 'user', 'branch'])
            ->firstOrFail();

        $invoices = $customer->invoices->sortBy([['invoice_date', 'asc'], ['id', 'asc']])->values();

        // Every payment, tagged with the invoice it belongs to.
        $payments = $invoices->flatMap(fn ($inv) => $inv->installments->flatMap(
            fn ($inst) => $inst->payments->map(fn ($p) => tap($p, fn ($p) => $p->invoice_number = $inv->invoice_number))
        ))->sortBy('payment_date')->values();

        $totalInvoices = $invoices->sum('subtotal');
        $totalPaid = $invoices->sum('down_payment') + $payments->sum('amount');
        $totalRemaining = max($totalInvoices - $totalPaid, 0);

        // Account ledger: invoices add to the balance, down payments and payments take from it.
        $entries = collect();
        foreach ($invoices as $inv) {
            $entries->push(['date' => $inv->invoice_date, 'inv' => $inv->id, 'order' => 0, 'label' => 'فاتورة ' . $inv->invoice_number, 'debit' => (float) $inv->subtotal, 'credit' => 0]);
            if ($inv->down_payment > 0) {
                $entries->push(['date' => $inv->invoice_date, 'inv' => $inv->id, 'order' => 1, 'label' => 'مقدم فاتورة ' . $inv->invoice_number, 'debit' => 0, 'credit' => (float) $inv->down_payment]);
            }
            foreach ($inv->installments->flatMap->payments as $p) {
                // A payment can't come before its invoice: one typed with an earlier date is shown on the invoice day.
                $date = $p->payment_date->lt($inv->invoice_date) ? $inv->invoice_date : $p->payment_date;
                $note = $p->notes && !str_contains($p->notes, $inv->invoice_number) ? ' · ' . $p->notes : '';
                $entries->push(['date' => $date, 'inv' => $inv->id, 'order' => 2, 'label' => 'قسط فاتورة ' . $inv->invoice_number . $note, 'debit' => 0, 'credit' => (float) $p->amount]);
            }
        }
        $balance = 0;
        // By date, then invoice by invoice (invoice, its down payment, its payments) so the balance reads naturally.
        $ledger = $entries->sortBy([
                fn ($a, $b) => $a['date']->format('Y-m-d') <=> $b['date']->format('Y-m-d'),
                fn ($a, $b) => $a['inv'] <=> $b['inv'],
                fn ($a, $b) => $a['order'] <=> $b['order'],
            ])
            ->values()
            ->map(function ($e) use (&$balance) {
                $balance += $e['debit'] - $e['credit'];
                return $e + ['balance' => $balance];
            });

        // Installments still to be paid, soonest first.
        $upcoming = $invoices->flatMap(fn ($inv) => $inv->installments
            ->filter(fn ($i) => $i->status !== 'paid' && $i->total_amount - $i->paid_amount > 0)
            ->map(fn ($i) => tap($i, fn ($i) => $i->invoice_number = $inv->invoice_number)))
            ->sortBy('due_date')->values();

        return view('customers.statement', compact(
            'customer', 'invoices', 'payments', 'ledger', 'upcoming', 'totalInvoices', 'totalPaid', 'totalRemaining'
        ));
    }
}
