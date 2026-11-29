<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    use DatabaseTransactions;

    private function fromSpa(): static
    {
        return $this->withHeader('Origin', 'http://127.0.0.1:5173')
            ->withHeader('Referer', 'http://127.0.0.1:5173/account');
    }

    public function test_registration_creates_hashed_user_and_starts_authenticated_session(): void
    {
        $response = $this->fromSpa()->postJson('/api/register', [
            'name' => 'Test Player',
            'email' => 'PLAYER@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);

        $response->assertCreated()->assertJsonPath('user.name', 'Test Player')->assertJsonPath('user.email', 'player@example.test');
        $this->assertDatabaseHas('users', ['email' => 'player@example.test']);
        $this->assertTrue(Hash::check('secure-password', User::where('email', 'player@example.test')->firstOrFail()->password));

        $this->fromSpa()->getJson('/api/user')->assertOk()->assertJsonPath('user.email', 'player@example.test');
    }

    public function test_registration_validates_required_fields_and_unique_email(): void
    {
        User::factory()->create(['email' => 'player@example.test']);

        $this->fromSpa()->postJson('/api/register', [
            'name' => 'Test Player',
            'email' => 'player@example.test',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_rejects_bad_credentials_and_allows_valid_session(): void
    {
        User::factory()->create(['email' => 'player@example.test', 'password' => 'secure-password']);

        $this->fromSpa()->postJson('/api/login', [
            'email' => 'player@example.test', 'password' => 'incorrect-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->fromSpa()->postJson('/api/login', [
            'email' => 'PLAYER@example.test', 'password' => 'secure-password',
        ])->assertOk()->assertJsonPath('user.email', 'player@example.test');

        $this->fromSpa()->getJson('/api/user')->assertOk()->assertJsonPath('user.email', 'player@example.test');
    }

    public function test_duplicate_email_with_different_case_returns_a_validation_error(): void
    {
        User::factory()->create(['email' => 'player@example.test']);

        $this->fromSpa()->postJson('/api/register', [
            'name' => 'Test Player',
            'email' => 'PLAYER@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_registration_rejects_passwords_that_bcrypt_cannot_safely_hash(): void
    {
        foreach ([str_repeat('é', 37), "safe\0password"] as $password) {
            $this->fromSpa()->postJson('/api/register', [
                'name' => 'Test Player',
                'email' => 'invalid-password@example.test',
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertUnprocessable()->assertJsonValidationErrors('password');
        }

        $this->assertDatabaseMissing('users', ['email' => 'invalid-password@example.test']);
    }

    public function test_account_endpoint_and_logout_require_authentication(): void
    {
        $this->fromSpa()->getJson('/api/user')->assertUnauthorized();
        $this->fromSpa()->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_public_authentication_writes_require_a_stateful_session(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Test Player',
            'email' => 'no-session@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertStatus(419);

        $this->postJson('/api/login', [
            'email' => 'no-session@example.test',
            'password' => 'secure-password',
        ])->assertStatus(419);

        $this->assertDatabaseMissing('users', ['email' => 'no-session@example.test']);
    }

    public function test_logout_ends_authenticated_session(): void
    {
        User::factory()->create(['email' => 'player@example.test', 'password' => 'secure-password']);

        $this->fromSpa()->postJson('/api/login', [
            'email' => 'player@example.test', 'password' => 'secure-password',
        ])->assertOk();

        $this->fromSpa()->postJson('/api/logout')->assertOk()->assertJsonPath('message', 'You have been signed out.');
        Auth::forgetGuards();
        $this->fromSpa()->getJson('/api/user')->assertUnauthorized();
    }
}
