<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\BaselinePosition;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\Position;
use App\Models\Mpp\Submission;
use App\Models\Mpp\UserRole;
use App\Models\User;
use App\Services\Mpp\HodPositionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HodUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $a;
    private User $b;
    private User $other;
    private User $hrod;
    private Batch $batch;
    private Position $position;
    private HodAssignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['office.allowed_ips' => ['127.0.0.1', '::1']]);
        $this->hrod = $this->account('hrod');
        $this->a = $this->account('hod');
        $this->b = $this->account('hod');
        $this->other = $this->account('hod');
        $this->batch = Batch::create(['name' => 'MPP test', 'year' => 2027, 'status' => Batch::HOD_UPDATE, 'published_at' => now(), 'created_by' => $this->hrod->id]);
        foreach ([[$this->a, 'COACH'], [$this->b, 'COACH'], [$this->other, 'ADIDAS']] as [$user, $brand]) {
            $membership = HodAssignment::create(['batch_id' => $this->batch->id, 'scope_type' => 'STORE', 'division' => $brand, 'user_id' => $user->id]);
            if ($user->id === $this->a->id) $this->assignment = $membership;
            Submission::create(['batch_id' => $this->batch->id, 'user_id' => $user->id, 'status' => Submission::PENDING]);
        }
        $data = ['batch_id' => $this->batch->id, 'position_key' => (string) Str::uuid(), 'position_type' => 'STORE', 'division' => 'Division A', 'brand' => 'COACH', 'employee_name' => 'Original Employee', 'employee_id' => '1234', 'store_code' => 'S01', 'job_title' => 'SA', 'is_vacant' => false, 'december' => true];
        $baseline = BaselinePosition::create($data);
        $this->position = Position::create($data + ['created_by' => $this->hrod->id, 'baseline_position_id' => $baseline->id]);
    }

    private function account(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'employee_id' => fake()->unique()->numerify('########')]);
        UserRole::create(['user_id' => $user->id, 'role' => $role]);
        return $user;
    }

    private function revision(): string
    {
        return app(HodPositionService::class)->revision($this->position->fresh());
    }

    private function months(string $value = 'Y'): array
    {
        return array_fill_keys(Position::MONTHS, $value);
    }

    public function test_shared_hod_replacement_and_stale_edit_are_safe(): void
    {
        $revision = $this->revision();
        $route = route('mpp.hod.positions.replace', [$this->batch, $this->position]);
        $this->actingAs($this->a)->get(route('mpp.hod.positions.edit', [$this->batch, $this->position]))->assertOk();
        $this->put($route, ['revision' => $revision, 'holder_status' => 'filled', 'employee_name' => 'Replacement', 'employee_id' => '2345'])->assertRedirect();
        $this->assertSame('Replacement', $this->position->fresh()->employee_name);
        $this->assertSame('Original Employee', $this->position->baseline->employee_name);
        $this->assertTrue($this->position->fresh()->december);
        $this->assertDatabaseCount('mpp_change_logs', 1);
        $this->actingAs($this->b)->get(route('mpp.hod.batches.show', $this->batch))->assertOk()->assertSee('Replacement');
        $this->put($route, ['revision' => $revision, 'holder_status' => 'filled', 'employee_name' => 'Stale update'])->assertStatus(409);
        $this->assertDatabaseCount('mpp_change_logs', 1);
    }

    public function test_other_brand_cannot_read_modify_or_delete_position(): void
    {
        $this->actingAs($this->other)->get(route('mpp.hod.positions.edit', [$this->batch, $this->position]))->assertNotFound();
        $this->put(route('mpp.hod.positions.replace', [$this->batch, $this->position]), ['revision' => $this->revision(), 'holder_status' => 'vacant'])->assertNotFound();
        $this->delete(route('mpp.hod.positions.destroy', [$this->batch, $this->position]), ['revision' => $this->revision(), 'reason' => 'Test', 'acknowledge' => 1])->assertNotFound();
        $this->assertDatabaseCount('mpp_change_logs', 0);
    }

    public function test_add_vacancy_derives_brand_and_has_no_baseline(): void
    {
        $payload = $this->months() + ['assignment_id' => $this->assignment->id, 'holder_status' => 'vacant', 'brand' => 'ADIDAS', 'division' => 'Division A', 'store_code' => 'S01', 'job_title' => 'SA'];
        $this->actingAs($this->a)->post(route('mpp.hod.positions.store', $this->batch), $payload)->assertRedirect();
        $new = $this->batch->positions()->where('is_vacant', true)->firstOrFail();
        $this->assertSame('COACH', $new->brand);
        $this->assertSame('VACANT', $new->employee_name);
        $this->assertNull($new->baseline_position_id);
        $this->assertTrue($new->december);
        $this->assertDatabaseCount('mpp_baseline_positions', 1);
        $this->assertDatabaseHas('mpp_change_logs', ['action' => 'ADD', 'performed_by' => $this->a->id]);
        $payload['assignment_id'] = $this->batch->assignments()->where('user_id', $this->other->id)->value('id');
        $this->post(route('mpp.hod.positions.store', $this->batch), $payload)->assertNotFound();
    }

    public function test_monthly_and_delete_keep_baseline_and_audit(): void
    {
        $this->actingAs($this->a)->put(route('mpp.hod.positions.monthly', [$this->batch, $this->position]), $this->months('N') + ['revision' => $this->revision()])->assertRedirect();
        $this->assertFalse($this->position->fresh()->december);
        $this->assertTrue($this->position->baseline->december);
        $route = route('mpp.hod.positions.destroy', [$this->batch, $this->position]);
        $this->delete($route, ['revision' => $this->revision(), 'acknowledge' => 1])->assertSessionHasErrors('reason');
        $this->delete($route, ['revision' => $this->revision(), 'reason' => 'Position removed', 'acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseCount('mpp_positions', 0);
        $this->assertDatabaseCount('mpp_baseline_positions', 1);
        $log = $this->batch->changeLogs()->where('action', 'DELETE')->firstOrFail();
        $this->assertSame('Original Employee', $log->old_values['employee_name']);
        $this->assertNull($log->new_values);
        $this->assertDatabaseHas('mpp_submissions', ['user_id' => $this->a->id, 'status' => Submission::IN_PROGRESS]);
        $this->get(route('mpp.batches.changes', $this->batch))->assertForbidden();
        $this->actingAs($this->hrod)->get(route('mpp.batches.changes', $this->batch))->assertOk()->assertSee('Position removed');
    }

    public function test_submitted_shared_group_blocks_writes(): void
    {
        $this->batch->submissions()->where('user_id', $this->b->id)->update(['status' => Submission::SUBMITTED]);
        $this->actingAs($this->a)->put(route('mpp.hod.positions.monthly', [$this->batch, $this->position]), $this->months('N') + ['revision' => $this->revision()])->assertStatus(409);
        $this->assertDatabaseCount('mpp_change_logs', 0);
    }
}
