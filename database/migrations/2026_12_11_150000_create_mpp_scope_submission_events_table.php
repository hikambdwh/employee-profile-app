<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Old per-user submissions cannot identify which shared group was approved.
        if (DB::table('mpp_submissions')->where('status', 'SUBMITTED')->exists()) {
            throw new \RuntimeException('Legacy submitted MPP records exist. Review their group approvals before migrating.');
        }

        Schema::create('mpp_scope_submission_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('mpp_batches')->restrictOnDelete();
            $table->string('scope_type', 10);
            $table->string('scope_name', 150);
            $table->string('action', 20);
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->unsignedInteger('position_count');
            $table->unsignedInteger('december_headcount');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['batch_id', 'scope_type', 'scope_name', 'id'], 'mpp_scope_event_lookup');
        });
    }

    public function down(): void
    {
        if (DB::table('mpp_scope_submission_events')->exists()) {
            throw new \RuntimeException('Cannot discard MPP submission activity. Review a rollback plan first.');
        }
        Schema::dropIfExists('mpp_scope_submission_events');
    }
};
