<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_registration_creates_a_user_and_returns_a_sanctum_token(): void
    {
        $response = $this->signedApi('POST', '/api/auth/register', [
            'email' => 'Buyer@Example.com',
            'name' => 'Buyer',
            'device_name' => 'iPhone 16',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Signed in.')
            ->assertJsonPath('data.user.name', 'Buyer')
            ->assertJsonPath('data.user.email', 'buyer@example.com')
            ->assertJsonPath('errors', null);

        $token = $response->json('data.token');
        $this->assertIsString($token);
        $this->assertMatchesRegularExpression('/^\d+\|.+/', $token);

        $user = User::query()->where('email', 'buyer@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Reguler, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'iPhone 16',
            'tokenable_id' => $user->id,
        ]);
        $this->assertDatabaseCount('social_accounts', 0);

        $this->withToken($token)
            ->signedApi('POST', '/api/user/profile/update', [
                'name' => 'Buyer Lengkap',
                'phone' => '081234567890',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Buyer Lengkap')
            ->assertJsonPath('data.phone', '6281234567890');
    }

    public function test_repeat_email_registration_returns_the_same_user_without_changing_the_name(): void
    {
        $this->signedApi('POST', '/api/auth/register', [
            'email' => 'buyer@example.com',
            'name' => 'Buyer',
        ])->assertOk();

        $this->travel(1)->seconds();

        $this->signedApi('POST', '/api/auth/register', [
            'email' => 'buyer@example.com',
            'name' => 'Someone Else',
        ])->assertOk()
            ->assertJsonPath('data.user.name', 'Buyer')
            ->assertJsonPath('data.user.email', 'buyer@example.com');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'mobile',
        ]);
    }

    public function test_email_registration_signs_in_an_existing_user_with_the_same_email(): void
    {
        $existing = User::factory()->marketing()->create([
            'name' => 'Existing',
            'email' => 'Buyer@Example.com',
        ]);

        $this->signedApi('POST', '/api/auth/register', [
            'email' => 'buyer@example.com',
            'name' => 'Buyer',
        ])->assertOk()
            ->assertJsonPath('data.user.id', $existing->id)
            ->assertJsonPath('data.user.name', 'Existing')
            ->assertJsonPath('data.user.email', 'Buyer@Example.com');

        $existing->refresh();

        $this->assertSame(UserRole::Marketing, $existing->role);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_email_registration_returns_422_when_email_and_name_are_missing(): void
    {
        $this->signedApi('POST', '/api/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email is required.')
            ->assertJsonPath('errors.name.0', 'The name is required.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_registration_returns_422_when_the_email_is_invalid(): void
    {
        $this->signedApi('POST', '/api/auth/register', [
            'email' => 'not-an-email',
            'name' => 'Buyer',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email must be a valid email address.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_registration_returns_401_when_the_request_is_not_signed(): void
    {
        $this->postJson('/api/auth/register', [
            'email' => 'buyer@example.com',
            'name' => 'Buyer',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'The X-Client-ID header is required.');

        $this->assertDatabaseCount('users', 0);
    }
}
