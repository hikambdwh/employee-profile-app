<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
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
    private User $hodC;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['office.allowed_ips' => ['127.0.0.1', '::1']]);
        $this->hrod = $this->account('hrod');
        $this->hodA = $this->account('hod');
        $this->hodB = $this->account('hod');
        $this->hodC = $this->account('hod');
        $this->batch = Batch::create(['name' => 'MPP test', 'year' => 2027, 'status' => Batch::HROD_PREPARATION, 'created_by' => $this->hrod->id]);
        $import = MppImport::create(['batch_id' => $this->batch->id, 'original_filename' => 'sample.xlsx', 'file_path' => 'test.xlsx', 'status' => 'SUCCESS', 'uploaded_by' => $this->hrod->id]);
        foreach ([
            ['Division A', 'COACH', 'HO Employee', false, 'HO'],
            ['Division A', 'COACH', 'Store Employee A', false, 'STORE'],
            ['Division B', 'coach', 'VACANT', true, 'STORE'],
            ['Division A', 'ADIDAS', 'Store Employee B', false, 'STORE'],
        ] as [$division, $brand, $name, $vacant, $type]) {
            Position::create([
                'batch_id' => $this->batch->id, 'position_key' => (string) Str::uuid(),
                'position_type' => $type, 'division' => $division, 'brand' => $brand,
                'employee_name' => $name, 'is_vacant' => $vacant, 'december' => true, 'january' => null,
                'import_id' => $import->id, 'created_by' => $this->hrod->id,
            ]);
        }
    }

    private function account(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'employee_id' => fake()->unique()->numerify('########')]);
        UserRole::create(['user_id' => $user->id, 'role' => $role]);
        return $user;
    }

    private function payload(array $ho, array $coach, array $adidas): array
    {
        return ['assignments' => [
            ['scope_type' => 'HO', 'scope_name' => 'DIVISION A', 'user_ids' => $ho],
            ['scope_type' => 'STORE', 'scope_name' => 'COACH', 'user_ids' => $coach],
            ['scope_type' => 'STORE', 'scope_name' => 'ADIDAS', 'user_ids' => $adidas],
        ]];
    }

    public function test_incomplete_groups_prevent_publication(): void
    {
        $this->actingAs($this->hrod)->put(route('mpp.assignments.save', $this->batch),
            $this->payload([$this->hodA->id], [$this->hodB->id], []))->assertRedirect();
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertSessionHasErrors('assignments');
        $this->assertDatabaseCount('mpp_baseline_positions', 0);
        $this->assertSame(Batch::HROD_PREPARATION, $this->batch->fresh()->status);
        $this->get(route('mpp.dashboard'))->assertSeeInOrder(['data-state="active"', 'data-state="upcoming"'], false);
    }

    public function test_non_hod_and_fake_scope_are_rejected(): void
    {
        $this->actingAs($this->hrod)->put(route('mpp.assignments.save', $this->batch),
            $this->payload([$this->hrod->id], [$this->hodB->id], [$this->hodC->id]))->assertSessionHasErrors('assignments');
        $payload = $this->payload([$this->hodA->id], [$this->hodB->id], [$this->hodC->id]);
        $payload['assignments'][1]['scope_name'] = 'Unknown';
        $this->put(route('mpp.assignments.save', $this->batch), $payload)->assertSessionHasErrors('assignments');
        $this->assertDatabaseCount('mpp_hod_assignments', 0);
    }

    public function test_publish_links_snapshot_and_shared_scope_without_duplicate_positions(): void
    {
        $payload = $this->payload([$this->hodA->id], [$this->hodA->id, $this->hodB->id, $this->hodB->id], [$this->hodC->id]);
        $this->actingAs($this->hrod)->get(route('mpp.assignments.index', $this->batch))->assertOk()->assertSee('COACH');
        $this->put(route('mpp.assignments.save', $this->batch), $payload)->assertRedirect();
        $this->assertDatabaseCount('mpp_hod_assignments', 4);
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertRedirect(route('mpp.batches.show', $this->batch));
        $this->assertDatabaseCount('mpp_positions', 4);
        $this->assertDatabaseCount('mpp_baseline_positions', 4);
        $this->assertDatabaseCount('mpp_submissions', 3);
        $this->get(route('mpp.dashboard'))->assertSeeInOrder(['data-state="completed"', 'data-state="active"'], false);
        $this->assertSame(Batch::HOD_UPDATE, $this->batch->fresh()->status);
        foreach ($this->batch->positions as $p) {
            $this->assertNotNull($p->baseline_position_id);
            $this->assertSame($p->position_key, $p->baseline->position_key);
            $this->assertSame($p->employee_name, $p->baseline->employee_name);
            $this->assertTrue($p->baseline->december);
            $this->assertNull($p->baseline->january);
            $this->assertNull($p->hod_assignment_id);
        }
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertStatus(409);
        $this->put(route('mpp.assignments.save', $this->batch), $payload)->assertStatus(409);
        $this->actingAs($this->hodA)->get(route('mpp.hod.batches.show', $this->batch))->assertOk()
            ->assertSee('HO Employee')->assertDontSee('Store Employee A')->assertDontSee('Store Employee B');
        $this->get(route('mpp.hod.batches.show', [$this->batch, 'type' => 'STORE']))->assertOk()
            ->assertSee('Store Employee A')->assertSee('VACANT')->assertDontSee('HO Employee')->assertDontSee('Store Employee B');
        $this->actingAs($this->hodB)->get(route('mpp.hod.batches.show', $this->batch))->assertOk()
            ->assertSee('Store Employee A')->assertSee('VACANT')->assertDontSee('HO Employee')->assertDontSee('Store Employee B');
        $other = HodAssignment::where('user_id', $this->hodC->id)->firstOrFail();
        $this->get(route('mpp.hod.batches.show', [$this->batch, 'assignment' => $other->id]))->assertNotFound();
        $this->get(route('mpp.hod.batches.show', [$this->batch, 'division' => 'DIVISION A']))->assertNotFound();
        $this->get(route('mpp.assignments.index', $this->batch))->assertForbidden();
        $this->actingAs($this->hodC)->get(route('mpp.hod.batches.show', $this->batch))->assertOk()
            ->assertSee('Store Employee B')->assertDontSee('Store Employee A')->assertDontSee('HO Employee');
    }

    public function test_store_assignment_catalog_excludes_ho_only_brands(): void
    {
        $this->batch->positions()->where('position_type', 'HO')->update(['brand' => 'SHARED SERVICES']);
        $scopes = app(\App\Services\Mpp\PreparationService::class)->scopes($this->batch);
        $this->assertSame(['HO|DIVISION A', 'STORE|ADIDAS', 'STORE|COACH'], array_keys($scopes));
        $this->assertSame(2, $scopes['STORE|COACH']['total']);
        $this->assertSame(2, $scopes['STORE|COACH']['december']);
        $this->actingAs($this->hrod)->get(route('mpp.assignments.index', $this->batch))
            ->assertOk()->assertDontSee('SHARED SERVICES');
        $payload = $this->payload([$this->hodA->id], [$this->hodB->id], [$this->hodC->id]);
        $payload['assignments'][] = ['scope_type' => 'STORE', 'scope_name' => 'SHARED SERVICES', 'user_ids' => [$this->hodB->id]];
        $this->put(route('mpp.assignments.save', $this->batch), $payload)->assertSessionHasErrors('assignments');
        $this->assertDatabaseCount('mpp_hod_assignments', 0);
    }

    public function test_missing_store_brand_blocks_publication(): void
    {
        $this->batch->positions()->where('employee_name', 'Store Employee B')->update(['brand' => null]);
        $this->actingAs($this->hrod)->put(route('mpp.assignments.save', $this->batch), ['assignments' => [
            ['scope_type' => 'HO', 'scope_name' => 'DIVISION A', 'user_ids' => [$this->hodA->id]],
            ['scope_type' => 'STORE', 'scope_name' => 'COACH', 'user_ids' => [$this->hodB->id]],
        ]])->assertRedirect();
        $this->post(route('mpp.batches.publish', $this->batch), ['acknowledge' => 1])->assertSessionHasErrors('assignments');
        $this->assertDatabaseCount('mpp_baseline_positions', 0);
    }
}
