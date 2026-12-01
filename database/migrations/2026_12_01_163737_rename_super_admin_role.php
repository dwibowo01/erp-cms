<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table(config('permission.table_names.roles'))
            ->where('name', 'SuperAdmin')
            ->update(['name' => 'Super Admin']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table(config('permission.table_names.roles'))
            ->where('name', 'Super Admin')
            ->update(['name' => 'SuperAdmin']);
    }
};
