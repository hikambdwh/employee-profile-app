<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['office.allowed_ips' => ['127.0.0.1', '::1']]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        UserRole::create(['user_id' => $user->id, 'role' => $role]);
        return $user;
    }

    public function test_legacy_admin_without_mpp_role_cannot_access_mpp(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
        $this->get('/mpp')->assertForbidden();
    }

    public function test_hrod_can_create_batch_without_publishing_it(): void
    {
        $hrod = $this->userWithRole(UserRole::HROD);
        $this->actingAs($hrod)->get('/')->assertOk()->assertSee('Application Portal');
        $this->get('/mpp/batches/create')->assertOk();
        $this->post('/mpp/batches', [
            'name' => 'MPP 2027', 'year' => 2027, 'start_date' => '2026-12-07',
            'due_date' => '2026-12-31', 'status' => Batch::HOD_UPDATE,
        ])->assertRedirect();
        $this->assertDatabaseHas('mpp_batches', [
            'name' => 'MPP 2027', 'status' => Batch::HROD_PREPARATION,
            'created_by' => $hrod->id, 'published_at' => null,
        ]);
    }

    public function test_hod_cannot_create_or_read_hrod_batch_details(): void
    {
        $hod = $this->userWithRole(UserRole::HOD);
        $batch = Batch::create(['name' => 'Private batch', 'year' => 2027, 'created_by' => $hod->id]);
        $this->actingAs($hod)->get('/mpp/batches/create')->assertForbidden();
        $this->post('/mpp/batches', [])->assertForbidden();
        $this->get('/mpp/batches/'.$batch->id)->assertForbidden();
    }

    public function test_hod_only_sees_assigned_published_batches(): void
    {
        $hod = $this->userWithRole(UserRole::HOD);
        $other = $this->userWithRole(UserRole::HOD);
        $published = Batch::create(['name' => 'Assigned plan', 'year' => 2027, 'created_by' => $hod->id, 'status' => Batch::HOD_UPDATE, 'published_at' => now()]);
        $hidden = Batch::create(['name' => 'Other division plan', 'year' => 2027, 'created_by' => $hod->id, 'status' => Batch::HOD_UPDATE, 'published_at' => now()]);
        $draft = Batch::create(['name' => 'Unpublished plan', 'year' => 2027, 'created_by' => $hod->id]);
        foreach ([[$published, $hod], [$hidden, $other], [$draft, $hod]] as [$batch, $user]) {
            HodAssignment::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'division' => 'Division A']);
        }
        $this->actingAs($hod)->get('/mpp/hod')->assertOk()
            ->assertViewHas('batches', fn ($list) => $list->pluck('id')->all() === [$published->id])
            ->assertSee('Assigned plan')->assertSee('Other division plan')->assertSee('Unpublished plan')
            ->assertDontSee(route('mpp.hod.batches.show', $hidden))
            ->assertDontSee(route('mpp.hod.batches.show', $draft));
        $this->get(route('mpp.hod.batches.show', $hidden))->assertNotFound();
        $this->get(route('mpp.hod.batches.show', $draft))->assertNotFound();
    }

    public function test_mpp_office_network_is_enforced(): void
    {
        $hrod = $this->userWithRole(UserRole::HROD);
        config(['office.allowed_ips' => []]);
        $this->actingAs($hrod)->get('/mpp')->assertForbidden();
    }
}
