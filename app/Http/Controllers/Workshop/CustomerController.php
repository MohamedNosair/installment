<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::where('branch_id', session('active_branch_id'))
            ->withCount('installments');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $customers = $query->latest()->paginate(15);

        return view('workshop.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('workshop.customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['branch_id'] = session('active_branch_id');
        $validated['share_token'] = Str::random(24);

        $customer = Customer::create($validated);

        // Added from the invoice page (quick-add modal): hand the new customer back so the invoice can carry on.
        if ($request->wantsJson()) {
            return response()->json([
                'customer' => $customer->only(['id', 'name', 'phone', 'address']),
                'message' => 'تم إضافة العميل ' . $customer->name,
            ], 201);
        }

        return redirect()->route('workshop.customers.index')
            ->with('success', 'تم إضافة العميل بنجاح');
    }

    public function show(Customer $customer)
    {
        $this->authorizeCustomer($customer);
        $customer->load(['invoices.items', 'invoices.installments.payments', 'installments.payments', 'installments.invoice']);

        return view('workshop.customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        $this->authorizeCustomer($customer);

        return view('workshop.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeCustomer($customer);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
        ]);

        $customer->update($validated);

        return redirect()->route('workshop.customers.index')
            ->with('success', 'تم تحديث بيانات العميل بنجاح');
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeCustomer($customer);
        $customer->delete();

        return redirect()->route('workshop.customers.index')
            ->with('success', 'تم حذف العميل بنجاح');
    }

    private function authorizeCustomer(Customer $customer): void
    {
        if ($customer->branch_id !== (int) session('active_branch_id')) {
            abort(403);
        }
    }
}
