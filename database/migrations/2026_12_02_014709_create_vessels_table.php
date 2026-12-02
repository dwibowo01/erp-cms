<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('imo_number', 7)->nullable();
            $table->string('call_sign', 20)->nullable();
            $table->string('type')->nullable();
            $table->string('flag')->nullable();
            $table->string('classification_society')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->decimal('length_overall', 8, 2)->nullable();
            $table->decimal('breadth', 8, 2)->nullable();
            $table->decimal('depth', 8, 2)->nullable();
            $table->decimal('draft', 8, 2)->nullable();
            $table->decimal('gross_tonnage', 12, 2)->nullable();
            $table->decimal('deadweight', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();

            $table->unique(['tenant_id', 'imo_number']);
            $table->index(['tenant_id', 'name']);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vessels');
    }
};
