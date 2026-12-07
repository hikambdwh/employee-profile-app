<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mpp_baseline_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('mpp_batches')->restrictOnDelete();
            $table->uuid('position_key');
            $table->string('position_type', 10);
            $table->string('hod_name', 150)->nullable();
            $table->string('job_code', 100)->nullable();
            $table->string('employment_type', 50)->nullable();
            $table->string('cost_center', 150)->nullable();
            $table->string('pnl_mapping', 100)->nullable();
            $table->string('employee_name', 200);
            $table->string('employee_id', 20)->nullable();
            $table->date('join_date')->nullable();
            $table->string('division', 150);
            $table->string('department', 150)->nullable();
            $table->string('brand', 150)->nullable();
            $table->string('job_grade', 100)->nullable();
            $table->string('reporting_manager', 200)->nullable();
            $table->text('remarks')->nullable();
            $table->string('store_code', 100)->nullable();
            $table->string('store_status', 50)->nullable();
            $table->string('mall', 200)->nullable();
            $table->string('employee_status', 50)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->boolean('is_vacant')->default(false);
            $table->boolean('january')->nullable();
            $table->boolean('february')->nullable();
            $table->boolean('march')->nullable();
            $table->boolean('april')->nullable();
            $table->boolean('may')->nullable();
            $table->boolean('june')->nullable();
            $table->boolean('july')->nullable();
            $table->boolean('august')->nullable();
            $table->boolean('september')->nullable();
            $table->boolean('october')->nullable();
            $table->boolean('november')->nullable();
            $table->boolean('december')->nullable();
            $table->unique(['batch_id', 'position_key']);
            $table->index(['batch_id', 'division', 'position_type'], 'mpp_baseline_division_type_idx');
            $table->foreignId('import_id')->nullable()->constrained('mpp_imports')->restrictOnDelete();
            $table->unsignedInteger('source_row')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpp_baseline_positions');
    }
};
