<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->after('category');
            $table->enum('status', ['available', 'sold_out', 'pre_order'])
                ->default('sold_out')
                ->after('stock');
        });

        DB::table('menus')->where('is_available', false)->update(['status' => 'sold_out']);
        DB::table('menus')->where('is_available', true)->update(['status' => 'available']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['stock', 'status']);
        });
    }
};
