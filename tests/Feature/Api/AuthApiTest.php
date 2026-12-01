<?php

namespace Tests\Feature\Api;

use App\Models\Gender;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthApiTest extends ApiTestCase
{
    private function payload(array $override = []): array
    {
        return array_merge([
            'fio' => 'Ivanov Ivan',
            'email' => 'ivanov@ivan.kz',
            'password' => 'asdf1234',
            'birthday' => '2006-04-15',
            'gender_id' => Gender::factory()->create()->id,
        ], $override);
    }

    public function test_signup_creates_user_and_returns_token(): void
    {
        $this->postJson('/api/v1/auth/signup', $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('fio', 'Ivanov Ivan')
            ->assertJsonStructure(['status', 'token', 'id', 'fio']);

        $this->assertDatabaseHas('users', ['email' => 'ivanov@ivan.kz']);
        $this->assertTrue(Hash::check(
            'asdf1234',
            User::where('email', 'ivanov@ivan.kz')->value('password')
        ));
    }

    public function test_signup_requires_all_fields(): void
    {
        $this->postJson('/api/v1/auth/signup', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fio', 'email', 'password', 'birthday', 'gender_id']);
    }

    public function test_signup_validates_values(): void
    {
        $this->postJson('/api/v1/auth/signup', $this->payload([
            'fio' => 'I',
            'email' => 'not-an-email',
            'password' => 'abc',
            'birthday' => 'not-a-date',
            'gender_id' => 9999,
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fio', 'email', 'password', 'birthday', 'gender_id']);
    }

    public function test_signup_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'ivanov@ivan.kz']);

        $this->postJson('/api/v1/auth/signup', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_signup_allows_email_of_deleted_user(): void
    {
        $old = User::factory()->create(['email' => 'ivanov@ivan.kz']);
        $old->delete();

        $this->postJson('/api/v1/auth/signup', $this->payload())
            ->assertCreated();
    }

    public function test_signin_returns_token_that_works(): void
    {
        $user = User::factory()->create([
            'email' => 'ivanov@ivan.kz',
            'password' => 'asdf1234',
        ]);

        $response = $this->postJson('/api/v1/auth/signin', [
            'email' => 'ivanov@ivan.kz',
            'password' => 'asdf1234',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('fio', $user->fio)
            ->assertJsonStructure(['status', 'token', 'id', 'fio']);

        $this->getJson('/api/v1/users/' . $user->id, [
            'Authorization' => 'Bearer ' . $response->json('token'),
        ])->assertOk();
    }

    public function test_signin_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'ivanov@ivan.kz', 'password' => 'asdf1234']);

        $this->postJson('/api/v1/auth/signin', [
            'email' => 'ivanov@ivan.kz',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['status' => 'invalid', 'message' => 'Wrong email or password']);
    }

    public function test_signin_fails_with_unknown_email(): void
    {
        $this->postJson('/api/v1/auth/signin', [
            'email' => 'nobody@nowhere.kz',
            'password' => 'asdf1234',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['status' => 'invalid', 'message' => 'Wrong email or password']);
    }

    public function test_signin_fails_for_deleted_user(): void
    {
        $user = User::factory()->create(['email' => 'ivanov@ivan.kz', 'password' => 'asdf1234']);
        $user->delete();

        $this->postJson('/api/v1/auth/signin', [
            'email' => 'ivanov@ivan.kz',
            'password' => 'asdf1234',
        ])->assertUnauthorized();
    }

    public function test_signin_validates_input(): void
    {
        $this->postJson('/api/v1/auth/signin', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_signout_deletes_current_token(): void
    {
        $user = User::factory()->create();
        $headers = $this->authHeader($user);

        $this->postJson('/api/v1/auth/signout', [], $headers)
            ->assertOk()
            ->assertExactJson(['status' => 'success']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_signout_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/signout')->assertUnauthorized();
    }
}