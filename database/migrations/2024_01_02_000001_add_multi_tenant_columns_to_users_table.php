<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'workshop'])->default('workshop')->after('name');
            $table->string('shop_name')->nullable()->after('role');
            $table->string('phone')->nullable()->after('shop_name');
            $table->string('address')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('address');
            $table->timestamp('subscription_ends_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'shop_name', 'phone', 'address', 'is_active', 'subscription_ends_at']);
        });
    }
};
