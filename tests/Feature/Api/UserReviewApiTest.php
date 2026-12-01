<?php

namespace Tests\Feature\Api;

use App\Models\Film;
use App\Models\Review;
use App\Models\User;

class UserReviewApiTest extends ApiTestCase
{
    public function test_store_creates_unapproved_review(): void
    {
        $user = User::factory()->create();
        $film = Film::factory()->create(['name' => 'Black Mirror']);

        $this->postJson("/api/v1/users/{$user->id}/reviews", [
            'film_id' => $film->id,
            'message' => 'Very Good!',
        ], $this->authHeader($user))
            ->assertCreated()
            ->assertJsonPath('film.id', $film->id)
            ->assertJsonPath('film.name', 'Black Mirror')
            ->assertJsonPath('message', 'Very Good!')
            ->assertJsonPath('is_approved', 0)
            ->assertJsonStructure(['id', 'film' => ['id', 'name'], 'message', 'is_approved', 'created_at']);

        $this->assertDatabaseHas('reviews', [
            'film_id' => $film->id,
            'user_id' => $user->id,
            'message' => 'Very Good!',
            'is_approved' => 0,
        ]);
    }

    public function test_store_validates_input(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/v1/users/{$user->id}/reviews", [
            'film_id' => 9999,
            'message' => 'abc',
        ], $this->authHeader($user))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['film_id', 'message']);
    }

    public function test_store_requires_authentication(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/v1/users/{$user->id}/reviews", [])->assertUnauthorized();
    }

    public function test_store_forbids_other_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $film = Film::factory()->create();

        $this->postJson("/api/v1/users/{$other->id}/reviews", [
            'film_id' => $film->id,
            'message' => 'Very Good!',
        ], $this->authHeader($user))->assertForbidden();
    }

    public function test_store_returns_404_for_unknown_user(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/users/9999/reviews', [], $this->authHeader($user))
            ->assertNotFound()
            ->assertExactJson(['message' => 'User not found']);
    }

    public function test_index_returns_only_own_reviews(): void
    {
        $user = User::factory()->create();
        Review::factory()->count(2)->create(['user_id' => $user->id]);
        Review::factory()->create();

        $this->getJson("/api/v1/users/{$user->id}/reviews", $this->authHeader($user))
            ->assertOk()
            ->assertJsonCount(2, 'reviews')
            ->assertJsonStructure([
                'reviews' => ['*' => ['id', 'film' => ['id', 'name'], 'message', 'is_approved', 'created_at']],
            ]);
    }

    public function test_index_returns_404_for_unknown_user(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v1/users/9999/reviews', $this->authHeader($user))
            ->assertNotFound()
            ->assertExactJson(['message' => 'User not found']);
    }

    public function test_destroy_deletes_own_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $user->id]);

        $this->deleteJson("/api/v1/users/{$user->id}/reviews/{$review->id}", [], $this->authHeader($user))
            ->assertNoContent();

        $this->assertSoftDeleted('reviews', ['id' => $review->id]);
    }

    public function test_destroy_returns_404_for_unknown_review(): void
    {
        $user = User::factory()->create();

        $this->deleteJson("/api/v1/users/{$user->id}/reviews/9999", [], $this->authHeader($user))
            ->assertNotFound()
            ->assertExactJson(['message' => 'Review not found']);
    }

    public function test_destroy_does_not_delete_review_of_another_user(): void
    {
        $user = User::factory()->create();
        $foreign = Review::factory()->create();

        $this->deleteJson("/api/v1/users/{$user->id}/reviews/{$foreign->id}", [], $this->authHeader($user))
            ->assertNotFound()
            ->assertExactJson(['message' => 'Review not found']);

        $this->assertNotSoftDeleted('reviews', ['id' => $foreign->id]);
    }

    public function test_destroy_returns_404_for_unknown_user(): void
    {
        $user = User::factory()->create();

        $this->deleteJson('/api/v1/users/9999/reviews/1', [], $this->authHeader($user))
            ->assertNotFound()
            ->assertExactJson(['message' => 'User not found']);
    }
}