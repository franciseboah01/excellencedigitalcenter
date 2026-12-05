<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Awa Traoré',
            'email' => 'AWA@example.com',
            'password' => 'Password-123',
            'password_confirmation' => 'Password-123',
            'accepted_terms' => true,
            'role' => 'admin',
            'is_active' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Awa Traoré')
            ->assertJsonPath('data.email', 'awa@example.com')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'created_at'],
                'token',
            ])
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', [
            'email' => 'awa@example.com',
            'role' => 'client',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => 1]);
        $this->assertTrue(Hash::check('Password-123', User::query()->firstOrFail()->password));
    }

    public function test_registration_validates_input_and_rejects_duplicate_emails(): void
    {
        User::factory()->create(['email' => 'client@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'name' => '',
            'email' => 'client@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_user_can_log_in_and_receive_a_token(): void
    {
        User::factory()->create([
            'email' => 'client@example.com',
            'password' => 'password-123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'CLIENT@example.com',
            'password' => 'password-123',
        ])->assertOk()
            ->assertJsonPath('data.email', 'client@example.com')
            ->assertJsonStructure(['data' => ['id', 'name', 'email'], 'token']);
    }

    public function test_login_rejects_incorrect_credentials(): void
    {
        User::factory()->create(['email' => 'client@example.com']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'client@example.com',
            'password' => 'incorrect-password',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Les identifiants fournis sont incorrects.');
    }

    public function test_suspended_accounts_cannot_start_an_api_session(): void
    {
        $user = User::factory()->create([
            'email' => 'suspended@example.com',
            'password' => 'password-123',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password-123',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Les identifiants fournis sont incorrects.');
    }

    public function test_profile_requires_a_token_and_logout_revokes_it(): void
    {
        $this->getJson('/api/v1/user')->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'created_at'],
            ])
            ->assertJsonMissingPath('data.password');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/user')
            ->assertUnauthorized();
    }
}
