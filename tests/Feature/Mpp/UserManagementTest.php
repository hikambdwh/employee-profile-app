<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $hrod;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['office.allowed_ips' => ['127.0.0.1', '::1']]);
        $this->hrod = $this->account('hrod');
    }

    private function account(?string $role = null): User
    {
        $user = User::factory()->create(['role' => 'admin', 'employee_id' => fake()->unique()->numerify('########')]);
        if ($role) {
            UserRole::create(['user_id' => $user->id, 'role' => $role]);
        }
        return $user;
    }

    public function test_only_hrod_can_manage_accounts(): void
    {
        $hod = $this->account('hod');
        $this->actingAs($hod)->get(route('mpp.users.index'))->assertForbidden();
        $this->post(route('mpp.users.store'), [])->assertForbidden();
        $this->post(route('mpp.users.grant', $hod), ['role' => 'hrod'])->assertForbidden();
        $this->delete(route('mpp.users.revoke', [$this->hrod, 'hrod']))->assertForbidden();
        $this->actingAs($this->account())->get(route('mpp.users.index'))->assertForbidden();
    }

    public function test_hrod_can_find_and_grant_existing_account_without_changing_original_role(): void
    {
        $user = $this->account();
        $this->actingAs($this->hrod)->get(route('mpp.users.index', ['q' => $user->employee_id]))->assertOk()->assertSee($user->name);
        $this->post(route('mpp.users.grant', $user), ['role' => 'hod'])->assertRedirect();
        $this->post(route('mpp.users.grant', $user), ['role' => 'hod'])->assertRedirect();
        $this->assertSame(1, UserRole::where('user_id', $user->id)->where('role', 'hod')->count());
        $this->assertSame('admin', $user->fresh()->role);
        $this->post(route('mpp.users.grant', $user), ['role' => 'finance'])->assertSessionHasErrors('role');
    }

    public function test_mpp_only_account_uses_hashed_password_and_separate_role(): void
    {
        $password = 'Testing-only-73!';
        $payload = ['name' => 'MPP Test User', 'employee_id' => 'MPP-TEST-01', 'email' => 'mpp-test@example.test', 'password' => $password, 'password_confirmation' => $password, 'role' => 'hod'];
        $this->actingAs($this->hrod)->post(route('mpp.users.store'), $payload)->assertRedirect(route('mpp.users.index'));
        $user = User::where('employee_id', 'MPP-TEST-01')->firstOrFail();
        $this->assertSame('mpp_only', $user->role);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseHas('mpp_user_roles', ['user_id' => $user->id, 'role' => 'hod']);
        $this->post(route('mpp.users.store'), $payload)->assertSessionHasErrors(['employee_id', 'email']);
    }

    public function test_revocation_preserves_user_and_blocks_self_removal(): void
    {
        $hod = $this->account('hod');
        $this->actingAs($this->hrod)->delete(route('mpp.users.revoke', [$this->hrod, 'hrod']))->assertSessionHasErrors('role');
        $this->delete(route('mpp.users.revoke', [$hod, 'hod']))->assertRedirect();
        $this->assertDatabaseMissing('mpp_user_roles', ['user_id' => $hod->id, 'role' => 'hod']);
        $this->assertDatabaseHas('users', ['id' => $hod->id, 'role' => 'admin']);
    }

    public function test_assigned_hod_cannot_lose_role_in_open_batch(): void
    {
        $hod = $this->account('hod');
        $batch = Batch::create(['name' => 'MPP test', 'year' => 2027, 'status' => Batch::HOD_UPDATE, 'created_by' => $this->hrod->id]);
        HodAssignment::create(['batch_id' => $batch->id, 'division' => 'Division A', 'user_id' => $hod->id]);
        $this->actingAs($this->hrod)->delete(route('mpp.users.revoke', [$hod, 'hod']))->assertSessionHasErrors('role');
        $this->assertDatabaseHas('mpp_user_roles', ['user_id' => $hod->id, 'role' => 'hod']);
    }
}
