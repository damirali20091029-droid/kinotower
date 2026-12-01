<?php

namespace Tests\Feature\Api;

use App\Models\Gender;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;

class UserApiTest extends ApiTestCase
{
    private function payload(User $user, array $override = []): array
    {
        return array_merge([
            'fio' => 'Petrov Petr',
            'email' => 'petrov@petr.kz',
            'birthday' => '2000-01-01',
            'gender_id' => $user->gender_id,
        ], $override);
    }

    public function test_show_returns_user_profile(): void
    {
        $user = User::factory()->create([
            'fio' => 'Ivanov Ivan',
            'email' => 'ivanov@ivan.kz',
            'birthday' => '2006-04-15',
        ]);
        Review::factory()->count(2)->create(['user_id' => $user->id]);
        Rating::factory()->count(3)->create(['user_id' => $user->id]);

        $this->getJson('/api/v1/users/' . $user->id, $this->authHeader($user))
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('fio', 'Ivanov Ivan')
            ->assertJsonPath('email', 'ivanov@ivan.kz')
            ->assertJsonPath('birthday', '2006-04-15')
            ->assertJsonPath('gender.id', $user->gender_id)
            ->assertJsonPath('reviewCount', 2)
            ->assertJsonPath('ratingCount', 3)
            ->assertJsonStructure([
                'id', 'fio', 'email', 'birthday',
                'gender' => ['id', 'name'],
                'reviewCount', 'ratingCount',
            ]);
    }

    public function test_show_requires_authentication(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/users/' . $user->id)->assertUnauthorized();
    }

    public function test_show_forbids_other_users_profile(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->getJson('/api/v1/users/' . $other->id, $this->authHeader($user))
            ->assertForbidden();
    }

    public function test_show_returns_404_for_unknown_user(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/users/9999', $this->authHeader($user))
            ->assertNotFound()
            ->assertExactJson(['message' => 'User not found']);
    }

    public function test_update_changes_profile(): void
    {
        $user = User::factory()->create();
        $gender = Gender::factory()->create();

        $this->putJson(
            '/api/v1/users',
            $this->payload($user, ['gender_id' => $gender->id]),
            $this->authHeader($user)
        )
            ->assertOk()
            ->assertExactJson(['status' => 'success']);

        $user->refresh();

        $this->assertSame('Petrov Petr', $user->fio);
        $this->assertSame('petrov@petr.kz', $user->email);
        $this->assertSame('2000-01-01', $user->birthday->format('Y-m-d'));
        $this->assertSame($gender->id, $user->gender_id);
    }

    public function test_update_allows_keeping_own_email(): void
    {
        $user = User::factory()->create(['email' => 'same@mail.kz']);

        $this->putJson(
            '/api/v1/users',
            $this->payload($user, ['email' => 'same@mail.kz']),
            $this->authHeader($user)
        )->assertOk();
    }

    public function test_update_rejects_email_of_another_user(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['email' => 'taken@mail.kz']);

        $this->putJson(
            '/api/v1/users',
            $this->payload($user, ['email' => 'taken@mail.kz']),
            $this->authHeader($user)
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_update_validates_input(): void
    {
        $user = User::factory()->create();

        $this->putJson('/api/v1/users', [], $this->authHeader($user))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fio', 'email', 'birthday', 'gender_id']);
    }

    public function test_update_requires_authentication(): void
    {
        $this->putJson('/api/v1/users', [])->assertUnauthorized();
    }

    public function test_destroy_deletes_account_and_tokens(): void
    {
        $user = User::factory()->create();

        $this->deleteJson('/api/v1/users', [], $this->authHeader($user))
            ->assertNoContent();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_destroy_requires_authentication(): void
    {
        $this->deleteJson('/api/v1/users')->assertUnauthorized();
    }
}