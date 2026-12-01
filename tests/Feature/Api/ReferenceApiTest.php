<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;

class ReferenceApiTest extends ApiTestCase
{
    public function test_categories_returns_parent_and_film_count(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $films = Film::factory()->count(2)->create();
        $child->films()->attach($films->pluck('id'));

        $response = $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonStructure([
                'categories' => ['*' => ['id', 'name', 'parentCategory', 'filmCount']],
            ]);

        $items = collect($response->json('categories'))->keyBy('id');

        $this->assertNull($items[$parent->id]['parentCategory']);
        $this->assertSame(0, $items[$parent->id]['filmCount']);
        $this->assertSame(
            ['id' => $parent->id, 'name' => $parent->name],
            $items[$child->id]['parentCategory']
        );
        $this->assertSame(2, $items[$child->id]['filmCount']);
    }

    public function test_categories_hides_deleted_categories(): void
    {
        Category::factory()->create();
        $deleted = Category::factory()->create();
        $deleted->delete();

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'categories');
    }

    public function test_countries_returns_film_count(): void
    {
        $country = Country::factory()->create();
        Country::factory()->create();
        Film::factory()->count(2)->create(['country_id' => $country->id]);

        $response = $this->getJson('/api/v1/countries')
            ->assertOk()
            ->assertJsonCount(2, 'countries')
            ->assertJsonStructure(['countries' => ['*' => ['id', 'name', 'filmCount']]]);

        $items = collect($response->json('countries'))->keyBy('id');

        $this->assertSame(2, $items[$country->id]['filmCount']);
    }

    public function test_genders_returns_list(): void
    {
        Gender::create(['name' => 'Мужской']);
        Gender::create(['name' => 'Женский']);

        $this->getJson('/api/v1/genders')
            ->assertOk()
            ->assertJsonCount(2, 'genders')
            ->assertJsonPath('genders.0.name', 'Мужской')
            ->assertJsonPath('genders.1.name', 'Женский')
            ->assertJsonStructure(['genders' => ['*' => ['id', 'name']]]);
    }
}