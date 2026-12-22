<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('salary_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('changed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('previous_amount', 10, 2)->nullable();
            $table->decimal('new_amount', 10, 2);
            $table->date('effective_date');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_changes');
    }
};
