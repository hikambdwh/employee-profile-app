<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mpp_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('mpp_batches')->restrictOnDelete();
            $table->uuid('position_key');
            $table->string('action', 30);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['batch_id', 'position_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpp_change_logs');
    }
};
