<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class WorkshopController extends Controller
{
    public function index()
    {
        $workshops = User::where('role', 'workshop')
            ->latest()
            ->paginate(15);

        return view('admin.workshops.index', compact('workshops'));
    }

    public function create()
    {
        return view('admin.workshops.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'shop_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'subscription_days' => 'required|integer|min:1',
        ]);

        User::create([
            'name' => $validated['name'],
            'shop_name' => $validated['shop_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'workshop',
            'is_active' => true,
            'subscription_ends_at' => now()->addDays($validated['subscription_days']),
        ]);

        return redirect()->route('admin.workshops.index')
            ->with('success', 'تم إضافة الورشة بنجاح');
    }

    public function show(User $workshop)
    {
        $workshop->load(['customers', 'products', 'subscriptions' => function ($q) {
            $q->latest()->take(10);
        }]);

        $stats = [
            'customers_count' => $workshop->customers()->count(),
            'products_count' => $workshop->products()->count(),
            'installments_count' => $workshop->installments()->count(),
        ];

        return view('admin.workshops.show', compact('workshop', 'stats'));
    }

    public function edit(User $workshop)
    {
        return view('admin.workshops.edit', compact('workshop'));
    }

    public function update(Request $request, User $workshop)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'shop_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $workshop->id,
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $workshop->update($validated);

        return redirect()->route('admin.workshops.index')
            ->with('success', 'تم تحديث بيانات الورشة بنجاح');
    }

    public function toggleStatus(User $workshop)
    {
        $workshop->update(['is_active' => !$workshop->is_active]);

        $status = $workshop->is_active ? 'تفعيل' : 'تعليق';

        return redirect()->route('admin.workshops.index')
            ->with('success', "تم {$status} الورشة بنجاح");
    }
}
