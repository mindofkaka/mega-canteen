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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nis', 50)->nullable()->after('name');
            $table->string('email')->nullable()->change();
        });

        DB::table('users')
            ->whereNull('nis')
            ->orderBy('id')
            ->each(function (object $user): void {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['nis' => 'user-'.$user->id]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nis', 50)->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nis']);
            $table->dropColumn('nis');
            $table->string('email')->nullable(false)->change();
        });
    }
};
