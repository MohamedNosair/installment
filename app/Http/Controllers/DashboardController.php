<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Installment;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'customers_count' => Customer::count(),
            'total_amount' => Installment::sum('total_amount'),
            'paid_amount' => Installment::sum('paid_amount'),
            'remaining_amount' => Installment::sum('total_amount') - Installment::sum('paid_amount'),
        ];

        $overdueInstallments = Installment::with('customer')
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now())
            ->latest('due_date')
            ->take(10)
            ->get();

        $recentInstallments = Installment::with('customer')
            ->latest()
            ->take(10)
            ->get();

        return view('dashboard', compact('stats', 'overdueInstallments', 'recentInstallments'));
    }
}
