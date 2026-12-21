<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Invoice;
use App\Models\Product;

class DashboardController extends Controller
{
    public function index()
    {
        $branchId = session('active_branch_id');

        $stats = [
            'customers_count' => Customer::where('branch_id', $branchId)->count(),
            'products_count' => Product::where('branch_id', $branchId)->count(),
            'invoices_count' => Invoice::where('branch_id', $branchId)->count(),
            'total_amount' => Installment::where('branch_id', $branchId)->sum('total_amount'),
            'paid_amount' => Installment::where('branch_id', $branchId)->sum('paid_amount'),
            'remaining_amount' => Installment::where('branch_id', $branchId)->sum('total_amount') - Installment::where('branch_id', $branchId)->sum('paid_amount'),
        ];

        $activeInvoices = Invoice::with('customer')
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->latest()
            ->take(10)
            ->get();

        $recentInvoices = Invoice::with('customer')
            ->where('branch_id', $branchId)
            ->latest()
            ->take(10)
            ->get();

        $statusCounts = Invoice::where('branch_id', $branchId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats['collection_rate'] = $stats['total_amount'] > 0
            ? round($stats['paid_amount'] / $stats['total_amount'] * 100)
            : 0;

        return view('workshop.dashboard', compact('stats', 'activeInvoices', 'recentInvoices', 'statusCounts'));
    }
}
