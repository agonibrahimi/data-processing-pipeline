<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticateTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::factory()->create([
            'username' => 'agon',
            'email' => 'agon@example.com',
            'password' => 'secret-password',
        ]);
    }

    public function test_user_can_authenticate_with_email(): void
    {
        $this->createUser();

        $response = $this->postJson('/api/authenticate', [
            'login' => 'agon@example.com',
            'password' => 'secret-password',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'username', 'email'],
                ],
            ])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.username', 'agon');
    }

    public function test_user_can_authenticate_with_username(): void
    {
        $this->createUser();

        $response = $this->postJson('/api/authenticate', [
            'login' => 'agon',
            'password' => 'secret-password',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.user.email', 'agon@example.com');
    }

    public function test_authentication_fails_with_wrong_password(): void
    {
        $this->createUser();

        $response = $this->postJson('/api/authenticate', [
            'login' => 'agon',
            'password' => 'wrong-password',
        ]);

        $response
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_authentication_fails_for_unknown_user(): void
    {
        $response = $this->postJson('/api/authenticate', [
            'login' => 'nobody',
            'password' => 'irrelevant',
        ]);

        $response->assertUnauthorized();
    }

    public function test_login_and_password_are_required(): void
    {
        $response = $this->postJson('/api/authenticate', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_issued_token_grants_access_to_protected_routes(): void
    {
        $this->createUser();

        $token = $this->postJson('/api/authenticate', [
            'login' => 'agon',
            'password' => 'secret-password',
        ])->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'agon@example.com');
    }

    public function test_protected_routes_reject_missing_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_unauthenticated_api_requests_get_json_401_even_without_accept_header(): void
    {
        // redirected to a login page — the API always answers in JSON.
        $this->get('/api/user')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }
}
