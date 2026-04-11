<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'tenant_name'           => 'Test Corp',
            'name'                  => 'John Doe',
            'email'                 => 'john@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'email', 'role', 'tenant_id'],
                'tenant' => ['id', 'name', 'slug'],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'john@test.com']);
        $this->assertDatabaseHas('tenants', ['name' => 'Test Corp']);
    }

    public function test_user_can_login(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Corp',
            'slug' => 'test-corp',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'John Doe',
            'email'     => 'john@test.com',
            'password'  => bcrypt('password123'),
            'role'      => 'admin',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'john@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'user']);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email'    => 'wrong@test.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_get_profile(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Corp',
            'slug' => 'test-corp',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'John Doe',
            'email'     => 'john@test.com',
            'password'  => bcrypt('password123'),
            'role'      => 'admin',
        ]);

        $token = auth('api')->login($user);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}",
        ])->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonFragment(['email' => 'john@test.com']);
    }

    public function test_unauthenticated_user_cannot_access_protected_routes(): void
    {
        $response = $this->getJson('/api/workflows');
        $response->assertStatus(401);
    }
}
