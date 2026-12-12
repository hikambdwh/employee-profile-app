<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\BaselinePosition;
use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\ScopeSubmissionEvent;
use App\Models\Mpp\UserRole;
use App\Models\User;
use App\Services\Mpp\WorkflowProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkflowProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $hod;
    private User $hrod;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['office.allowed_ips' => ['127.0.0.1']]);
        $this->hod = User::factory()->create();
        $this->hrod = User::factory()->create();
        UserRole::create(['user_id' => $this->hod->id, 'role' => 'hod']);
        UserRole::create(['user_id' => $this->hrod->id, 'role' => 'hrod']);
        $this->batch = Batch::create(['name' => 'Autumn planning', 'year' => 2027, 'status' => Batch::HROD_PREPARATION,
            'created_by' => $this->hrod->id, 'description' => 'Restricted notes']);
    }

    private function states(): array
    {
        return app(WorkflowProgressService::class)->resolve($this->batch->fresh());
    }

    private function publishFixture(): void
    {
        $this->batch->update(['published_at' => now(), 'status' => Batch::HOD_UPDATE]);
        BaselinePosition::create(['batch_id' => $this->batch->id, 'position_key' => (string) Str::uuid(),
            'position_type' => 'HO', 'division' => 'Shared', 'employee_name' => 'Private employee']);
    }

    private function event(string $type, string $action): void
    {
        ScopeSubmissionEvent::create(['batch_id' => $this->batch->id, 'scope_type' => $type, 'scope_name' => 'SHARED',
            'action' => $action, 'performed_by' => $this->hod->id, 'position_count' => 0, 'december_headcount' => 0]);
    }

    public function test_overview_is_global_but_workspace_remains_private(): void
    {
        $other = Batch::create(['name' => 'Later batch', 'year' => 2028, 'status' => 'UNKNOWN', 'created_by' => $this->hrod->id]);
        $this->actingAs($this->hod)->get('/mpp?workflow_batch='.$this->batch->id)
            ->assertRedirect(route('mpp.hod.index', ['workflow_batch' => $this->batch->id]));
        $this->get('/mpp/hod')->assertSee('Workflow status unavailable');
        foreach ([[$this->hod, '/mpp/hod'], [$this->hrod, '/mpp']] as [$user, $url]) {
            $this->actingAs($user)->get($url.'?workflow_batch='.$this->batch->id)->assertOk()
                ->assertSeeInOrder(['data-state="active"', 'data-state="upcoming"', 'data-state="locked"', 'data-state="locked"'], false)
                ->assertDontSee('Restricted notes');
        }
        UserRole::create(['user_id' => $this->hod->id, 'role' => 'hrod']);
        $this->actingAs($this->hod)->get('/mpp?workflow_batch='.$this->batch->id)->assertSee('aria-current="step"', false);
        $this->get('/mpp/hod?workflow_batch='.$other->id)->assertSee('Workflow status unavailable');
        $this->get('/mpp/hod?workflow_batch[]=1')->assertNotFound();
        $this->get(route('mpp.hod.batches.show', $this->batch))->assertNotFound();
    }

    public function test_distinct_assigned_groups_latest_event_and_reopening_drive_completion(): void
    {
        $this->publishFixture();
        foreach ([['HO', ' Shared ', $this->hod], ['HO', 'SHARED', $this->hrod], ['STORE', 'Shared', $this->hod]] as [$type, $name, $user]) {
            HodAssignment::create(['batch_id' => $this->batch->id, 'scope_type' => $type, 'division' => $name, 'user_id' => $user->id]);
        }
        $this->event('HO', 'SUBMITTED');
        $this->assertSame(['completed','active','locked','locked'], $this->states());
        $this->event('STORE', 'SUBMITTED');
        $this->assertSame(['completed','review','awaiting','locked'], $this->states());
        $this->actingAs($this->hod)->get('/mpp/hod')->assertSee('Awaiting C&B')->assertDontSee('Private employee');
        $this->event('HO', 'REOPENED');
        $this->assertSame('reopened', $this->states()[1]);
        $this->event('HO', 'SUBMITTED');
        $this->assertSame('review', $this->states()[1]);
        $this->assertSame(Batch::HOD_UPDATE, $this->batch->fresh()->status);
    }

    public function test_empty_inconsistent_closed_and_future_states(): void
    {
        $this->assertSame('No planning batch available', app(WorkflowProgressService::class)->resolve(null)[0]);
        $this->batch->update(['status' => Batch::HOD_UPDATE]);
        $this->assertSame('Workflow status unavailable', $this->states()[0]);
        $this->publishFixture();
        $this->assertSame('Workflow status unavailable', $this->states()[0]);
        $this->batch->update(['closed_at' => now()]);
        $this->assertSame('Batch closed', $this->states()[0]);
        foreach (['CB_UPDATE' => ['completed','completed','active','locked'],
            'FINANCE_VERIFICATION' => ['completed','completed','completed','active'],
            'COMPLETED' => array_fill(0, 4, 'completed')] as $status => $expected) {
            $this->batch->update(['closed_at' => null, 'status' => $status]);
            $this->assertSame($expected, $this->states());
        }
    }

    public function test_overview_enforces_mpp_and_office_gates(): void
    {
        $url = '/mpp/hod?workflow_batch='.$this->batch->id;
        $this->get($url)->assertRedirect(route('mpp.login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden()->assertDontSee($this->batch->name);
        config(['office.allowed_ips' => []]);
        $this->actingAs($this->hod)->get($url)->assertForbidden()->assertDontSee($this->batch->name);
    }
}
