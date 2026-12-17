<?php

namespace Tests\Feature\Api;

use App\Models\ManyToManyRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_standard_user_and_returns_a_bearer_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'role' => 'Admin',
        ])->assertCreated()
            ->assertJsonPath('user.name', 'Jamie Lee')
            ->assertJsonPath('user.roles.0', 'Standard User')
            ->assertJsonPath('user.is_admin', false)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'roles', 'is_admin']]);

        $user = User::where('email', 'jamie@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('SecurePassword123!', $user->password));
        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => ManyToManyRole::where('name', 'Standard User')->value('id'),
        ]);
    }

    public function test_valid_credentials_return_a_token_that_can_be_revoked(): void
    {
        $user = User::create([
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => Hash::make('SecurePassword123!'),
        ]);

        $token = $this->postJson('/api/login', [
            'email' => 'jamie@example.com',
            'password' => 'SecurePassword123!',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_invalid_credentials_return_a_generic_validation_error(): void
    {
        User::create([
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => Hash::make('SecurePassword123!'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'jamie@example.com',
            'password' => 'incorrect',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');
    }

    public function test_protected_user_endpoint_returns_401_without_a_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
