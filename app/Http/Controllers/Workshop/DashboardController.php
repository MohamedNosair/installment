<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $branchId = session('active_branch_id');

        // All the headline numbers in one round trip (the database is far from the web server, so each query costs).
        $row = DB::selectOne('
            select
                (select count(*) from customers where branch_id = ?) as customers_count,
                (select count(*) from products where branch_id = ?) as products_count,
                (select coalesce(sum(total_amount), 0) from installments where branch_id = ?) as total_amount,
                (select coalesce(sum(paid_amount), 0) from installments where branch_id = ?) as paid_amount
        ', array_fill(0, 4, $branchId));

        $statusCounts = Invoice::where('branch_id', $branchId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'customers_count' => (int) $row->customers_count,
            'products_count' => (int) $row->products_count,
            'invoices_count' => (int) $statusCounts->sum(),
            'total_amount' => (float) $row->total_amount,
            'paid_amount' => (float) $row->paid_amount,
        ];
        $stats['remaining_amount'] = $stats['total_amount'] - $stats['paid_amount'];
        $stats['collection_rate'] = $stats['total_amount'] > 0
            ? round($stats['paid_amount'] / $stats['total_amount'] * 100)
            : 0;

        // Installments are loaded with the invoices, so "remaining" doesn't cost one query per invoice.
        $activeInvoices = Invoice::with(['customer', 'installments'])
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->latest()
            ->take(10)
            ->get();

        $recentInvoices = Invoice::with(['customer', 'installments'])
            ->where('branch_id', $branchId)
            ->latest()
            ->take(10)
            ->get();

        return view('workshop.dashboard', compact('stats', 'activeInvoices', 'recentInvoices', 'statusCounts'));
    }
}
