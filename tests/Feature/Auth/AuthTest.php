<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpPassport;
use Tests\TestCase;

/**
 *
 */
class AuthTest extends TestCase
{
    use RefreshDatabase, SetsUpPassport;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPassport();
    }

    /**
     * @return void
     */
    public function test_user_can_log_in_and_receives_oauth_tokens(): void
    {
        User::factory()->create(['email' => 'jane@example.com', 'password' => 'Secret123']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'Secret123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'refresh_token', 'token_type', 'expires_in'])
            ->assertJsonPath('token_type', 'bearer');
    }

    /**
     * @return void
     */
    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'jane@example.com', 'password' => 'Secret123']);

        $this->postJson('/api/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_login_validates_input(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    /**
     * @return void
     */
    public function test_registration_is_not_available(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'Secret123',
        ])->assertNotFound();
    }

    /**
     * @return void
     */
    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_me_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);
        $token = $this->login($user->email, 'Secret123')['access_token'];

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password');
    }

    /**
     * @return void
     */
    public function test_refresh_token_returns_a_new_token_pair(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);
        $tokens = $this->login($user->email, 'Secret123');

        $response = $this->postJson('/api/auth/refresh', ['refresh_token' => $tokens['refresh_token']])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'refresh_token', 'token_type', 'expires_in']);

        $this->assertNotSame($tokens['access_token'], $response->json('access_token'));
        $this->assertNotSame($tokens['refresh_token'], $response->json('refresh_token'));
    }

    /**
     * @return void
     */
    public function test_a_refresh_token_can_only_be_used_once(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);
        $tokens = $this->login($user->email, 'Secret123');

        $this->postJson('/api/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertOk();

        $this->postJson('/api/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_refresh_fails_with_an_invalid_refresh_token(): void
    {
        $this->postJson('/api/auth/refresh', ['refresh_token' => 'garbage'])->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_logout_revokes_the_access_and_refresh_tokens(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);
        $tokens = $this->login($user->email, 'Secret123');

        $this->withToken($tokens['access_token'])->postJson('/api/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($tokens['access_token'])->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertUnauthorized();
    }

    /**
     * @return array{access_token: string, refresh_token: string}
     */
    private function login(string $email, string $password): array
    {
        return $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ])->assertOk()->json();
    }
}
