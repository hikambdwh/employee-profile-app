<?php

namespace Tests\Feature\Auth;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecaptchaLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // These tests never need the application's database.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.recaptcha.enabled' => true,
            'services.recaptcha.site_key' => 'public-test-key',
            'services.recaptcha.secret_key' => 'private-test-key',
            'services.recaptcha.min_score' => 0.5,
            'services.recaptcha.hostnames' => ['employees.example.com'],
        ]);
        $guard = Auth::guard();
        Auth::shouldReceive('guard')->andReturn($guard);
        Http::preventStrayRequests();
    }

    public function test_login_page_exposes_only_the_public_key(): void
    {
        $this->withoutVite()->get('/login')
            ->assertOk()
            ->assertSee('public-test-key')
            ->assertSee('g-recaptcha-response')
            ->assertDontSee('private-test-key');
    }

    public function test_missing_token_blocks_credentials_check(): void
    {
        Auth::shouldReceive('attempt')->never();
        Http::fake();

        $this->post('/login', $this->credentials())
            ->assertRedirect()
            ->assertSessionHasErrors('g-recaptcha-response');

        Http::assertNothingSent();
    }

    #[DataProvider('rejectedResponses')]
    public function test_invalid_verification_blocks_credentials_check(array $overrides): void
    {
        Auth::shouldReceive('attempt')->never();
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(
            array_merge($this->validResponse(), $overrides)
        )]);

        $this->post('/login', $this->credentials() + ['g-recaptcha-response' => 'test-token'])
            ->assertSessionHasErrors('g-recaptcha-response');
    }

    public static function rejectedResponses(): array
    {
        return [
            'rejected or expired token' => [['success' => false]],
            'low score' => [['score' => 0.49]],
            'wrong action' => [['action' => 'register']],
            'wrong hostname' => [['hostname' => 'attacker.example.com']],
            'missing hostname' => [['hostname' => null]],
            'missing score' => [['score' => null]],
            'invalid score' => [['score' => 'invalid']],
            'score out of range' => [['score' => 1.5]],
        ];
    }

    public function test_valid_token_allows_credentials_check_and_sends_secret_to_google(): void
    {
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response($this->validResponse())]);
        Auth::shouldReceive('attempt')->once()->with([
            'employee_id' => '12345',
            'password' => 'test-password',
        ], false)->andReturn(false);

        $this->post('/login', $this->credentials() + ['g-recaptcha-response' => 'test-token'])
            ->assertSessionHasErrors('employee_id')
            ->assertSessionDoesntHaveErrors('g-recaptcha-response');

        Http::assertSent(fn ($request) =>
            $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'private-test-key'
            && $request['response'] === 'test-token'
        );
    }

    public function test_google_connection_failure_blocks_login(): void
    {
        Auth::shouldReceive('attempt')->never();
        Http::fake(fn () => throw new ConnectionException('Timed out'));

        $this->post('/login', $this->credentials() + ['g-recaptcha-response' => 'test-token'])
            ->assertSessionHasErrors('g-recaptcha-response');
    }

    public function test_google_server_error_blocks_login(): void
    {
        Auth::shouldReceive('attempt')->never();
        Http::fake(['*' => Http::response($this->validResponse(), 500)]);

        $this->post('/login', $this->credentials() + ['g-recaptcha-response' => 'test-token'])
            ->assertSessionHasErrors('g-recaptcha-response');
    }

    public function test_enabled_but_missing_secret_blocks_login(): void
    {
        config(['services.recaptcha.secret_key' => null]);
        Auth::shouldReceive('attempt')->never();
        Http::fake();

        $this->post('/login', $this->credentials() + ['g-recaptcha-response' => 'test-token'])
            ->assertSessionHasErrors('g-recaptcha-response');

        Http::assertNothingSent();
    }

    public function test_disabled_recaptcha_preserves_existing_login_flow(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();
        Auth::shouldReceive('attempt')->once()->andReturn(false);

        $this->post('/login', $this->credentials())
            ->assertSessionHasErrors('employee_id')
            ->assertSessionDoesntHaveErrors('g-recaptcha-response');

        Http::assertNothingSent();
    }

    private function credentials(): array
    {
        return ['employee_id' => '12345', 'password' => 'test-password'];
    }

    private function validResponse(): array
    {
        return [
            'success' => true,
            'action' => 'login',
            'score' => 0.5,
            'hostname' => 'employees.example.com',
        ];
    }
}
