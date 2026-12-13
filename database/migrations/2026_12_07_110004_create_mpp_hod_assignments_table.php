<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mpp_hod_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('mpp_batches')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('division', 150);
            $table->timestamps();
            $table->unique(['batch_id', 'division']);
            $table->index(['batch_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpp_hod_assignments');
    }
};
