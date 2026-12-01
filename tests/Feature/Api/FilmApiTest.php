<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;

class FilmApiTest extends ApiTestCase
{
    public function test_index_returns_first_page_with_defaults(): void
    {
        Film::factory()->count(12)->create();

        $this->getJson('/api/v1/films')
            ->assertOk()
            ->assertJsonPath('page', 1)
            ->assertJsonPath('size', 10)
            ->assertJsonPath('total', 12)
            ->assertJsonCount(10, 'films')
            ->assertJsonStructure([
                'page', 'size', 'total',
                'films' => ['*' => [
                    'id', 'name', 'duration', 'year_of_issue', 'age',
                    'link_img', 'link_kinopoisk', 'link_video', 'created_at',
                    'country' => ['id', 'name'],
                    'categories',
                    'ratingAvg', 'reviewCount',
                ]],
            ]);
    }

    public function test_index_respects_size_and_page(): void
    {
        Film::factory()->count(5)->create();

        $this->getJson('/api/v1/films?size=2&page=3')
            ->assertOk()
            ->assertJsonPath('page', 3)
            ->assertJsonPath('size', 1)
            ->assertJsonPath('total', 5)
            ->assertJsonCount(1, 'films');
    }

    public function test_index_filters_by_category(): void
    {
        $category = Category::factory()->create();
        $inCategory = Film::factory()->create();
        Film::factory()->create();
        $inCategory->categories()->attach($category->id);

        $this->getJson('/api/v1/films?category=' . $category->id)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('films.0.id', $inCategory->id)
            ->assertJsonPath('films.0.categories.0.id', $category->id);
    }

    public function test_index_filters_by_country(): void
    {
        $country = Country::factory()->create();
        $film = Film::factory()->create(['country_id' => $country->id]);
        Film::factory()->create();

        $this->getJson('/api/v1/films?country=' . $country->id)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('films.0.id', $film->id)
            ->assertJsonPath('films.0.country.id', $country->id);
    }

    public function test_index_searches_by_name(): void
    {
        Film::factory()->create(['name' => 'Black Mirror']);
        Film::factory()->create(['name' => 'Inception']);

        $this->getJson('/api/v1/films?search=mirror')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('films.0.name', 'Black Mirror');
    }

    public function test_index_sorts_by_name(): void
    {
        Film::factory()->create(['name' => 'B film']);
        Film::factory()->create(['name' => 'A film']);
        Film::factory()->create(['name' => 'C film']);

        $this->getJson('/api/v1/films')
            ->assertJsonPath('films.0.name', 'A film');

        $this->getJson('/api/v1/films?sortBy=name&sortDir=desc')
            ->assertJsonPath('films.0.name', 'C film');
    }

    public function test_index_sorts_by_year(): void
    {
        Film::factory()->create(['name' => 'Old', 'year_of_issue' => 1990]);
        Film::factory()->create(['name' => 'New', 'year_of_issue' => 2020]);

        $this->getJson('/api/v1/films?sortBy=year&sortDir=desc')
            ->assertJsonPath('films.0.name', 'New');

        $this->getJson('/api/v1/films?sortBy=year&sortDir=asc')
            ->assertJsonPath('films.0.name', 'Old');
    }

    public function test_index_sorts_by_rating(): void
    {
        $user = User::factory()->create();
        $low = Film::factory()->create(['name' => 'Low']);
        $high = Film::factory()->create(['name' => 'High']);
        Rating::factory()->create(['film_id' => $low->id, 'user_id' => $user->id, 'ball' => 2]);
        Rating::factory()->create(['film_id' => $high->id, 'user_id' => $user->id, 'ball' => 5]);

        $this->getJson('/api/v1/films?sortBy=rating&sortDir=desc')
            ->assertJsonPath('films.0.name', 'High');

        $this->getJson('/api/v1/films?sortBy=rating&sortDir=asc')
            ->assertJsonPath('films.0.name', 'Low');
    }

    public function test_index_returns_rating_average_and_review_count(): void
    {
        $film = Film::factory()->create();
        $users = User::factory()->count(2)->create();
        Rating::factory()->create(['film_id' => $film->id, 'user_id' => $users[0]->id, 'ball' => 4]);
        Rating::factory()->create(['film_id' => $film->id, 'user_id' => $users[1]->id, 'ball' => 5]);
        Review::factory()->count(2)->create(['film_id' => $film->id, 'is_approved' => 1]);
        Review::factory()->create(['film_id' => $film->id, 'is_approved' => 0]);

        $this->getJson('/api/v1/films')
            ->assertOk()
            ->assertJsonPath('films.0.ratingAvg', 4.5)
            ->assertJsonPath('films.0.reviewCount', 2);
    }

    public function test_index_rating_is_zero_without_ratings(): void
    {
        Film::factory()->create();

        $this->getJson('/api/v1/films')
            ->assertOk()
            ->assertJsonPath('films.0.ratingAvg', fn ($value) => (float) $value === 0.0)
            ->assertJsonPath('films.0.reviewCount', 0);
    }

    public function test_index_validates_query_parameters(): void
    {
        $this->getJson('/api/v1/films?size=0')->assertStatus(422)->assertJsonValidationErrors(['size']);
        $this->getJson('/api/v1/films?page=0')->assertStatus(422)->assertJsonValidationErrors(['page']);
        $this->getJson('/api/v1/films?sortBy=foo')->assertStatus(422)->assertJsonValidationErrors(['sortBy']);
        $this->getJson('/api/v1/films?sortDir=up')->assertStatus(422)->assertJsonValidationErrors(['sortDir']);
    }

    public function test_index_hides_deleted_films(): void
    {
        Film::factory()->create();
        $deleted = Film::factory()->create();
        $deleted->delete();

        $this->getJson('/api/v1/films')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_show_returns_film(): void
    {
        $category = Category::factory()->create();
        $film = Film::factory()->create(['name' => 'Black Mirror']);
        $film->categories()->attach($category->id);

        $response = $this->getJson('/api/v1/films/' . $film->id)
            ->assertOk()
            ->assertJsonPath('id', $film->id)
            ->assertJsonPath('name', 'Black Mirror')
            ->assertJsonPath('link_img', null)
            ->assertJsonPath('link_kinopoisk', null)
            ->assertJsonPath('country.id', $film->country_id)
            ->assertJsonPath('categories.0.id', $category->id)
            ->assertJsonStructure([
                'id', 'name', 'duration', 'year_of_issue', 'age',
                'link_img', 'link_kinopoisk', 'link_video', 'created_at',
                'country' => ['id', 'name'],
                'categories' => ['*' => ['id', 'name']],
                'ratingAvg', 'reviewCount',
            ]);

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/',
            $response->json('created_at')
        );
    }

    public function test_show_returns_404_for_unknown_film(): void
    {
        $this->getJson('/api/v1/films/9999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Film not found']);
    }

    public function test_show_returns_404_for_deleted_film(): void
    {
        $film = Film::factory()->create();
        $film->delete();

        $this->getJson('/api/v1/films/' . $film->id)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Film not found']);
    }

    public function test_reviews_returns_only_approved_reviews(): void
    {
        $film = Film::factory()->create();
        Review::factory()->create(['film_id' => $film->id, 'is_approved' => 1, 'message' => 'Great film']);
        Review::factory()->create(['film_id' => $film->id, 'is_approved' => 0, 'message' => 'Hidden']);

        $this->getJson("/api/v1/films/{$film->id}/reviews")
            ->assertOk()
            ->assertJsonCount(1, 'reviews')
            ->assertJsonPath('reviews.0.message', 'Great film')
            ->assertJsonStructure([
                'reviews' => ['*' => ['id', 'user' => ['id', 'fio'], 'message', 'created_at']],
            ]);
    }

    public function test_reviews_returns_404_for_unknown_film(): void
    {
        $this->getJson('/api/v1/films/9999/reviews')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Film not found']);
    }
}