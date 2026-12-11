<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Never reinterpret existing published permissions without explicit review.
        if (DB::table('mpp_hod_assignments')->join('mpp_batches', 'mpp_batches.id', '=', 'mpp_hod_assignments.batch_id')
            ->where(function ($q) {
                $q->whereNotNull('mpp_batches.published_at')->orWhereNotIn('mpp_batches.status', ['DRAFT', 'HROD_PREPARATION']);
            })->exists()) {
            throw new \RuntimeException('Published legacy MPP assignments exist. Stop and review a migration plan before changing their permissions.');
        }

        Schema::table('mpp_hod_assignments', function (Blueprint $table) {
            $table->string('scope_type', 10)->default('HO');
            // Add the replacement index first: MySQL may use the old unique index for the batch FK.
            $table->unique(['batch_id', 'scope_type', 'division', 'user_id'], 'mpp_scope_user_unique');
        });
        Schema::table('mpp_hod_assignments', function (Blueprint $table) {
            $table->dropUnique(['batch_id', 'division']);
        });

        // The old division column is retained as the scope name (HO division or Store brand).
        // Preserve matching HO assignments; never infer Store access from old division assignments.
        DB::transaction(function () {
            DB::table('mpp_positions')->whereNotNull('hod_assignment_id')->update(['hod_assignment_id' => null]);
            DB::table('mpp_hod_assignments')->orderBy('id')->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $name = mb_strtoupper(trim($row->division));
                    $matchesHo = DB::table('mpp_positions')->where('batch_id', $row->batch_id)
                        ->where('position_type', 'HO')->whereRaw('UPPER(TRIM(division)) = ?', [$name])->exists();
                    if (!$matchesHo) {
                        DB::table('mpp_hod_assignments')->where('id', $row->id)->delete();
                    }
                }
            });
        });
    }

    public function down(): void
    {
        if (DB::table('mpp_hod_assignments')->exists()) {
            throw new \RuntimeException('Cannot safely roll back multi-HOD permissions while assignments exist. Restore a verified backup or review a migration plan.');
        }
        Schema::table('mpp_hod_assignments', function (Blueprint $table) {
            $table->unique(['batch_id', 'division']);
        });
        Schema::table('mpp_hod_assignments', function (Blueprint $table) {
            $table->dropUnique('mpp_scope_user_unique');
            $table->dropColumn('scope_type');
        });
    }
};
