<?php

namespace Database\Seeders;

use App\Models\Film;
use Illuminate\Database\Seeder;

class FilmDescriptionSeeder extends Seeder
{
    public function run(): void
    {
        Film::query()->each(function (Film $film) {
            $film->update([
                'description' => 'Тестовое описание фильма «' . $film->name . '». ' . fake()->paragraph(3),
                'link_img' => 'https://picsum.photos/seed/' . $film->id . '/300/450',
            ]);
        });
    }
}