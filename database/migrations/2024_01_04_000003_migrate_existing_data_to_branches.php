<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // لكل يوزر ورشة: إنشاء فرع افتراضي من بيانات الورشة
        $workshopUsers = DB::table('users')->where('role', 'workshop')->get();

        foreach ($workshopUsers as $user) {
            $branchId = DB::table('branches')->insertGetId([
                'user_id' => $user->id,
                'name' => $user->shop_name ?? 'الفرع الرئيسي',
                'phone' => $user->phone,
                'address' => $user->address,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // تحديث كل الداتا المرتبطة بالفرع الجديد
            DB::table('customers')->where('user_id', $user->id)->update(['branch_id' => $branchId]);
            DB::table('products')->where('user_id', $user->id)->update(['branch_id' => $branchId]);
            DB::table('invoices')->where('user_id', $user->id)->update(['branch_id' => $branchId]);
            DB::table('installments')->where('user_id', $user->id)->update(['branch_id' => $branchId]);

            // تعيين الفرع كفرع نشط لليوزر
            DB::table('users')->where('id', $user->id)->update(['active_branch_id' => $branchId]);
        }
    }

    public function down(): void
    {
        // إرجاع كل الـ branch_id لـ null
        DB::table('customers')->update(['branch_id' => null]);
        DB::table('products')->update(['branch_id' => null]);
        DB::table('invoices')->update(['branch_id' => null]);
        DB::table('installments')->update(['branch_id' => null]);
        DB::table('users')->update(['active_branch_id' => null]);

        // حذف كل الفروع
        DB::table('branches')->delete();
    }
};
