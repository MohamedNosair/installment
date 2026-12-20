<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Installment;
use Illuminate\Http\Request;

class InstallmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Installment::with('customer')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $installments = $query->paginate(15);
        $customers = Customer::orderBy('name')->get();

        return view('installments.index', compact('installments', 'customers'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();
        return view('installments.create', compact('customers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'total_amount' => 'required|numeric|min:0.01',
            'installment_amount' => 'required|numeric|min:0.01',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $validated['paid_amount'] = 0;
        $validated['status'] = 'pending';

        Installment::create($validated);

        return redirect()->route('installments.index')
            ->with('success', 'تم إضافة القسط بنجاح');
    }

    public function show(Installment $installment)
    {
        $installment->load(['customer', 'payments']);
        return view('installments.show', compact('installment'));
    }

    public function edit(Installment $installment)
    {
        $customers = Customer::orderBy('name')->get();
        return view('installments.edit', compact('installment', 'customers'));
    }

    public function update(Request $request, Installment $installment)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'total_amount' => 'required|numeric|min:0.01',
            'installment_amount' => 'required|numeric|min:0.01',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $installment->update($validated);

        return redirect()->route('installments.index')
            ->with('success', 'تم تحديث القسط بنجاح');
    }

    public function destroy(Installment $installment)
    {
        $installment->delete();

        return redirect()->route('installments.index')
            ->with('success', 'تم حذف القسط بنجاح');
    }
}
