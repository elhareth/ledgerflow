<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test suite for Api Auth functionality.
 *
 * @package Tests\Feature
 */
class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test: Login returns token.
     *
     * @return void
     */
    public function test_login_returns_token()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    /**
     * Test: Login returns token using username.
     *
     * @return void
     */
    public function test_login_returns_token_using_username()
    {
        $user = User::factory()->create([
            'username' => 'testuser',
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'testuser',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    /**
     * Test: Login rejects invalid credentials.
     *
     * @return void
     */
    public function test_login_rejects_invalid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'test@example.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(401)
            ->assertJson(['code' => 'UNAUTHORIZED']);
    }

    /**
     * Test: Logout invalidates token.
     *
     * @return void
     */
    public function test_logout_invalidates_token()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/auth/logout');

        $response->assertStatus(204);
        $this->assertCount(0, $user->tokens);
    }
}
