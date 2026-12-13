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

    public function test_monthly_summaries_and_submission_count_every_planned_position(): void
    {
        $additional = $this->position->replicate(['baseline_position_id']);
        $additional->position_key = (string) Str::uuid();
        $additional->save();

        $this->actingAs($this->a)->get(route('mpp.hod.batches.show', $this->batch))
            ->assertOk()->assertViewHas('stats', fn ($stats) => (int) $stats->december === 2);
        $this->post(route('mpp.hod.submissions.submit', [$this->batch, $this->assignment]),
            ['expected_event_id' => 0, 'acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseHas('mpp_scope_submission_events', ['batch_id' => $this->batch->id, 'december_headcount' => 2]);

        $this->actingAs($this->hrod)->get(route('mpp.batches.changes', $this->batch))
            ->assertOk()->assertViewHas('working', fn ($working) => (int) $working->december === 2)
            ->assertViewHas('baseline', fn ($baseline) => (int) $baseline->december === 1);
    }

    public function test_activity_is_limited_to_current_memberships(): void
    {
        $this->actingAs($this->a)->post(route('mpp.hod.submissions.submit', [$this->batch, $this->assignment]),
            ['expected_event_id' => 0, 'acknowledge' => 1])->assertRedirect();
        $url = route('mpp.hod.batches.show', [$this->batch, 'section' => 'activity']);
        $this->actingAs($this->b)->get($url)->assertOk()
            ->assertViewHas('events', fn ($events) => $events->total() === 1 && $events->first()->scope_name === 'COACH');
        $this->actingAs($this->other)->get($url)->assertOk()
            ->assertViewHas('events', fn ($events) => $events->total() === 0);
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

    public function test_one_hod_submission_locks_shared_group_but_not_other_assignments(): void
    {
        $otherGroup = HodAssignment::create(['batch_id' => $this->batch->id, 'scope_type' => 'HO', 'division' => 'COACH', 'user_id' => $this->a->id]);
        $submit = route('mpp.hod.submissions.submit', [$this->batch, $this->assignment]);
        $this->actingAs($this->a)->post($submit, ['expected_event_id' => 0, 'acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseHas('mpp_scope_submission_events', ['scope_type' => 'STORE', 'scope_name' => 'COACH', 'action' => 'SUBMITTED', 'performed_by' => $this->a->id, 'position_count' => 1, 'december_headcount' => 1]);
        $this->assertDatabaseHas('mpp_submissions', ['user_id' => $this->a->id, 'status' => Submission::IN_PROGRESS]);
        $this->assertDatabaseHas('mpp_submissions', ['user_id' => $this->b->id, 'status' => Submission::SUBMITTED]);
        $this->actingAs($this->b)->get(route('mpp.hod.batches.show', [$this->batch, 'section' => 'submission']))->assertOk()->assertSee('SUBMITTED')->assertSee($this->a->name);
        $this->put(route('mpp.hod.positions.monthly', [$this->batch, $this->position]), $this->months('N') + ['revision' => $this->revision()])->assertStatus(409);
        $this->actingAs($this->a)->delete(route('mpp.hod.positions.destroy', [$this->batch, $this->position]), ['revision' => $this->revision(), 'reason' => 'Test', 'acknowledge' => 1])->assertStatus(409);
        $this->post($submit, ['expected_event_id' => 0, 'acknowledge' => 1])->assertStatus(409);
        $this->post(route('mpp.hod.positions.store', $this->batch), $this->months() + ['assignment_id' => $this->assignment->id, 'holder_status' => 'vacant', 'division' => 'Division A', 'store_code' => 'S01', 'job_title' => 'SA'])->assertStatus(409);
        $this->post(route('mpp.hod.positions.store', $this->batch), $this->months() + ['assignment_id' => $otherGroup->id, 'holder_status' => 'vacant', 'job_code' => 'HO-001'])->assertRedirect();
        $this->assertDatabaseHas('mpp_positions', ['position_type' => 'HO', 'division' => 'COACH']);
        $this->assertDatabaseCount('mpp_scope_submission_events', 1);
        $this->actingAs($this->other)->post($submit, ['expected_event_id' => 0, 'acknowledge' => 1])->assertNotFound();
    }

    public function test_reopen_and_resubmit_keep_original_actor_history(): void
    {
        $submit = route('mpp.hod.submissions.submit', [$this->batch, $this->assignment]);
        $this->actingAs($this->a)->post($submit, ['expected_event_id' => 0, 'acknowledge' => 1])->assertRedirect();
        $first = \App\Models\Mpp\ScopeSubmissionEvent::firstOrFail();
        $reopen = route('mpp.batches.submissions.reopen', [$this->batch, $this->assignment]);
        $this->post($reopen, ['expected_event_id' => $first->id, 'reason' => 'Review'])->assertForbidden();
        $this->actingAs($this->hrod)->get(route('mpp.batches.submissions', $this->batch))->assertOk()->assertSee($this->a->name);
        $this->post($reopen, ['expected_event_id' => $first->id])->assertSessionHasErrors('reason');
        $this->post($reopen, ['expected_event_id' => $first->id, 'reason' => 'Review required'])->assertRedirect();
        $second = \App\Models\Mpp\ScopeSubmissionEvent::latest('id')->firstOrFail();
        $this->assertSame('REOPENED', $second->action);
        $this->assertSame($this->hrod->id, $second->performed_by);
        $bAssignment = $this->batch->assignments()->where('user_id', $this->b->id)->firstOrFail();
        $this->actingAs($this->b)->put(route('mpp.hod.positions.monthly', [$this->batch, $this->position]), $this->months('N') + ['revision' => $this->revision()])->assertRedirect();
        $bSubmit = route('mpp.hod.submissions.submit', [$this->batch, $bAssignment]);
        $this->post($bSubmit, ['expected_event_id' => 0, 'acknowledge' => 1])->assertStatus(409);
        $this->post($bSubmit, ['expected_event_id' => $second->id, 'acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseCount('mpp_scope_submission_events', 3);
        $this->assertDatabaseHas('mpp_scope_submission_events', ['id' => $first->id, 'performed_by' => $this->a->id]);
        $this->assertDatabaseHas('mpp_scope_submission_events', ['action' => 'SUBMITTED', 'performed_by' => $this->b->id, 'december_headcount' => 0]);
        $this->assertDatabaseCount('mpp_baseline_positions', 1);
        $this->assertSame(Batch::HOD_UPDATE, $this->batch->fresh()->status);
    }
}
