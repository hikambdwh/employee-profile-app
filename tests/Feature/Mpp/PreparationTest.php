<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\BaselinePosition;
use App\Models\Mpp\MppImport;
use App\Models\Mpp\Position;
use App\Models\Mpp\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PreparationTest extends TestCase
{
    use RefreshDatabase;

    private User $hrod;
    private User $hodA;
    private User $hodB;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['office.allowed_ips' => ['127.0.0.1', '::1']]);
        $this->hrod = $this->account('hrod');
        $this->hodA = $this->account('hod');
        $this->hodB = $this->account('hod');
        $this->batch = Batch::create(['name' => 'MPP test', 'year' => 2027, 'status' => Batch::HROD_PREPARATION, 'created_by' => $this->hrod->id]);
        $import = MppImport::create(['batch_id' => $this->batch->id, 'original_filename' => 'sample.xlsx', 'file_path' => 'test.xlsx', 'status' => 'SUCCESS', 'uploaded_by' => $this->hrod->id]);
        foreach ([['Division A', 'Employee A', false, 'HO'], ['Division A', 'VACANT', true, 'STORE'], ['Division B', 'Employee B', false, 'STORE']] as [$division, $name, $vacant, $type]) {
            Position::create([
                'batch_id' => $this->batch->id, 'position_key' => (string) Str::uuid(),
                'position_type' => $type, 'division' => $division, 'employee_name' => $name,
                'is_vacant' => $vacant, 'december' => true, 'january' => null,
                'import_id' => $import->id, 'created_by' => $this->hrod->id,
            ]);
        }
    }

    private function account(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        UserRole::create(['user_id' => $user->id, 'role' => $role]);
        return $user;
    }

    private function saveAssignments(?int $second): void
    {
        $this->actingAs($this->hrod)->put(route('mpp.assignments.save', $this->batch), ['assignments' => [
            ['division' => 'Division A', 'user_id' => $this->hodA->id],
            ['division' => 'Division B', 'user_id' => $second],
        ]])->assertRedirect();
    }

    public function test_incomplete_assignments_prevent_publication(): void
    {
        $this->saveAssignments(null);
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertSessionHasErrors('assignments');
        $this->assertDatabaseCount('mpp_baseline_positions', 0);
        $this->assertSame(Batch::HROD_PREPARATION, $this->batch->fresh()->status);
    }

    public function test_non_hod_account_cannot_be_assigned(): void
    {
        $this->actingAs($this->hrod)->put(route('mpp.assignments.save', $this->batch), ['assignments' => [
            ['division' => 'Division A', 'user_id' => $this->hrod->id],
            ['division' => 'Division B', 'user_id' => $this->hodB->id],
        ]])->assertSessionHasErrors('assignments');
        $this->assertDatabaseCount('mpp_hod_assignments', 0);
    }

    public function test_publish_copies_positions_once_and_isolates_divisions(): void
    {
        $this->saveAssignments($this->hodB->id);
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertRedirect(route('mpp.batches.show', $this->batch));
        $this->assertDatabaseCount('mpp_baseline_positions', 3);
        $this->assertDatabaseCount('mpp_submissions', 2);
        $this->assertSame(Batch::HOD_UPDATE, $this->batch->fresh()->status);
        foreach ($this->batch->positions as $position) {
            $this->assertSame($position->position_key, $position->baseline->position_key);
            $this->assertSame($position->employee_name, $position->baseline->employee_name);
            $this->assertSame($position->december, $position->baseline->december);
            $this->assertNull($position->baseline->january);
            $this->assertNotNull($position->hod_assignment_id);
        }
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertStatus(409);
        $this->put(route('mpp.assignments.save', $this->batch), ['assignments' => [
            ['division' => 'Division A', 'user_id' => $this->hodA->id],
            ['division' => 'Division B', 'user_id' => $this->hodB->id],
        ]])->assertStatus(409);
        $this->actingAs($this->hodA)->get(route('mpp.hod.batches.show', $this->batch))->assertOk()
            ->assertSee('Employee A')->assertSee('VACANT')->assertDontSee('Employee B');
        $this->get(route('mpp.hod.batches.show', [$this->batch, 'division' => 'Division B']))->assertNotFound();
        $this->get(route('mpp.assignments.index', $this->batch))->assertForbidden();
        $this->actingAs($this->hodB)->get(route('mpp.hod.batches.show', $this->batch))->assertOk()
            ->assertSee('Employee B')->assertDontSee('Employee A');
    }

    public function test_same_hod_can_own_two_divisions_with_one_submission(): void
    {
        $this->saveAssignments($this->hodA->id);
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseCount('mpp_hod_assignments', 2);
        $this->assertDatabaseCount('mpp_submissions', 1);
        $this->actingAs($this->hodB)->get(route('mpp.hod.batches.show', $this->batch))->assertNotFound();
    }
}
