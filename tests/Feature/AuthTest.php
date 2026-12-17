<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $data = [
        'name' => 'Ana', 'email' => 'Ana@Example.com',
        'password' => 'Segura123', 'password_confirmation' => 'Segura123',
    ];

    public function test_register_hashes_password_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', $this->data)->assertCreated()
            ->assertJsonPath('data.user.email', 'ana@example.com')
            ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at']]);

        $this->assertTrue(Hash::check('Segura123', User::firstOrFail()->password));
        $this->assertStringNotContainsString('password', $response->getContent());
    }

    public function test_register_validates_duplicate_weak_and_unconfirmed(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/register', $this->data)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/auth/register', ['name' => 'B', 'email' => 'b@example.com', 'password' => 'abc', 'password_confirmation' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_login(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'password' => 'Segura123']);

        $this->postJson('/api/auth/login', ['email' => 'ana@example.com', 'password' => 'Segura123'])
            ->assertOk()->assertJsonStructure(['data' => ['token']]);
        $this->postJson('/api/auth/login', ['email' => 'ana@example.com', 'password' => 'mala'])->assertUnauthorized();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'mala']);
        }

        $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'mala'])->assertTooManyRequests();
    }

    public function test_me_and_logout_revoke_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $first = $user->createToken('a')->plainTextToken;
        $second = $user->createToken('b')->plainTextToken;

        $this->withToken($first)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($first)->postJson('/api/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($first)->getJson('/api/auth/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/auth/me')->assertOk();
    }

    public function test_protected_routes_require_authentication(): void
    {
        foreach (['/api/auth/me', '/api/babies'] as $url) {
            $this->get($url)->assertUnauthorized()->assertExactJson(['message' => 'No autenticado.']);
        }
    }
}
