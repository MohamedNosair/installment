<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index()
    {
        $branches = Branch::where('user_id', auth()->id())
            ->withCount(['customers', 'products', 'invoices'])
            ->withSum('invoices', 'subtotal')
            ->orderBy('created_at')
            ->get();

        $activeBranchId = session('active_branch_id');

        return view('workshop.branches.index', compact('branches', 'activeBranchId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $validated['user_id'] = auth()->id();

        Branch::create($validated);

        return redirect()->route('workshop.branches.index')
            ->with('success', 'تم إضافة الفرع بنجاح');
    }

    public function switch(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
        ]);

        $branch = Branch::where('id', $validated['branch_id'])
            ->where('user_id', auth()->id())
            ->firstOrFail();

        session(['active_branch_id' => $branch->id]);
        auth()->user()->update(['active_branch_id' => $branch->id]);

        return redirect()->route('workshop.dashboard')
            ->with('success', 'تم التبديل لفرع: ' . $branch->name);
    }

    public function update(Request $request, Branch $branch)
    {
        if ($branch->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $branch->update($validated);

        return redirect()->route('workshop.branches.index')
            ->with('success', 'تم تحديث بيانات الفرع بنجاح');
    }

    public function destroy(Branch $branch)
    {
        if ($branch->user_id !== auth()->id()) {
            abort(403);
        }

        // منع حذف الفرع لو فيه داتا
        $hasData = $branch->customers()->exists()
            || $branch->products()->exists()
            || $branch->invoices()->exists();

        if ($hasData) {
            return back()->with('warning', 'لا يمكن حذف فرع يحتوي على بيانات (عملاء أو منتجات أو فواتير)');
        }

        // منع حذف آخر فرع
        $branchCount = Branch::where('user_id', auth()->id())->count();
        if ($branchCount <= 1) {
            return back()->with('warning', 'لا يمكن حذف الفرع الوحيد');
        }

        // لو الفرع المحذوف هو النشط، بدّل لفرع تاني
        if (session('active_branch_id') == $branch->id) {
            $otherBranch = Branch::where('user_id', auth()->id())
                ->where('id', '!=', $branch->id)
                ->first();

            session(['active_branch_id' => $otherBranch->id]);
            auth()->user()->update(['active_branch_id' => $otherBranch->id]);
        }

        $branch->delete();

        return redirect()->route('workshop.branches.index')
            ->with('success', 'تم حذف الفرع بنجاح');
    }
}
