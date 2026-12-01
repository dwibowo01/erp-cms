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
        Schema::create('tenant_user', function (Blueprint $table) {
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['tenant_id', 'user_id']);
        });

        $modelHasRoles = config('permission.table_names.model_has_roles');

        if (Schema::hasColumn($modelHasRoles, 'tenant_id')) {
            $memberships = DB::table($modelHasRoles)
                ->where('model_type', 'App\Models\User')
                ->whereNotNull('tenant_id')
                ->distinct()
                ->get(['tenant_id', 'model_id'])
                ->map(fn (object $row): array => [
                    'tenant_id' => $row->tenant_id,
                    'user_id' => $row->model_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->all();

            DB::table('tenant_user')->insert($memberships);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_user');
    }
};
