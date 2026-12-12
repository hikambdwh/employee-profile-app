<?php

namespace Tests\Feature\Mpp;

use App\Models\Mpp\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.recaptcha.enabled' => false]);
    }

    private function account(?string $mppRole = null): User
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'employee_id' => fake()->unique()->numerify('########'),
        ]);

        if ($mppRole !== null) {
            UserRole::create(['user_id' => $user->id, 'role' => $mppRole]);
        }

        return $user;
    }

    private function credentials(User $user): array
    {
        return ['employee_id' => $user->employee_id, 'password' => 'password'];
    }

    public function test_guest_mpp_routes_redirect_to_mpp_login(): void
    {
        $this->get('/mpp')->assertRedirect(route('mpp.login'));
        $this->get('/mpp/batches/create')->assertRedirect(route('mpp.login'));
        $this->get('/form')->assertRedirect(route('login'));
        $this->get('/mpp/login')->assertOk()->assertSee('Log in to MPP');
    }

    public function test_mpp_guest_form_is_isolated_and_only_exposes_public_captcha_configuration(): void
    {
        config(['services.recaptcha.enabled' => true, 'services.recaptcha.site_key' => 'mpp-public-key',
            'services.recaptcha.secret_key' => 'mpp-private-secret']);
        $this->get(route('mpp.login'))->assertOk()->assertViewIs('mpp.auth.login')
            ->assertSee('mpp-guest-form')->assertSee(route('mpp.login.store'))
            ->assertSee('name="employee_id"', false)->assertSee('name="g-recaptcha-response"', false)
            ->assertSee('mpp-public-key')->assertDontSee('mpp-private-secret');
        $this->get(route('login'))->assertOk()->assertDontSee('mpp-guest-form');
    }

    public function test_hrod_can_login_to_mpp(): void
    {
        $user = $this->account(UserRole::HROD);
        $this->post(route('mpp.login.store'), $this->credentials($user))
            ->assertRedirect(route('mpp.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_hod_can_login_to_hod_workspace(): void
    {
        $user = $this->account(UserRole::HOD);
        $this->post(route('mpp.login.store'), $this->credentials($user))
            ->assertRedirect(route('mpp.hod.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_account_without_mpp_role_is_rejected_and_logged_out(): void
    {
        $user = $this->account();
        $this->post(route('mpp.login.store'), $this->credentials($user))
            ->assertRedirect(route('mpp.login'))->assertSessionHasErrors('employee_id');
        $this->assertGuest();
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = $this->account(UserRole::HOD);
        $this->from(route('mpp.login'))->post(route('mpp.login.store'), [
            'employee_id' => $user->employee_id, 'password' => 'incorrect',
        ])->assertRedirect(route('mpp.login'))->assertSessionHasErrors('employee_id');
        $this->assertGuest();
    }

    public function test_profile_login_preserves_original_redirect_for_dual_access_account(): void
    {
        $user = $this->account(UserRole::HROD);
        $this->post(route('login'), $this->credentials($user))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_mpp_logout_returns_to_mpp_login(): void
    {
        $user = $this->account(UserRole::HROD);
        $this->actingAs($user)->post(route('mpp.logout'))->assertRedirect(route('mpp.login'));
        $this->assertGuest();
    }

    public function test_authenticated_profile_user_can_switch_account(): void
    {
        $user = $this->account();
        $this->actingAs($user)->get(route('mpp.login'))->assertOk()
            ->assertSee('MPP access unavailable');
    }

    public function test_existing_mpp_session_redirects_from_login(): void
    {
        $user = $this->account(UserRole::HROD);
        $this->actingAs($user)->get(route('mpp.login'))->assertRedirect(route('mpp.dashboard'));
    }
}
