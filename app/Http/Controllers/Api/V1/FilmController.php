<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilmController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'size' => ['nullable', 'integer', 'min:1'],
            'sortBy' => ['nullable', 'in:name,year,rating'],
            'sortDir' => ['nullable', 'in:asc,desc'],
            'category' => ['nullable', 'integer', 'min:0'],
            'country' => ['nullable', 'integer', 'min:0'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $page = (int) ($params['page'] ?? 1);
        $size = (int) ($params['size'] ?? 10);
        $sortBy = $params['sortBy'] ?? 'name';
        $sortDir = $params['sortDir'] ?? 'asc';
        $category = (int) ($params['category'] ?? 0);
        $country = (int) ($params['country'] ?? 0);
        $search = $params['search'] ?? null;

        $query = $this->query()
            ->when($category > 0, fn ($q) => $q->whereHas(
                'categories',
                fn ($c) => $c->where('categories.id', $category)
            ))
            ->when($country > 0, fn ($q) => $q->where('country_id', $country))
            ->when($search, fn ($q) => $q->where('name', 'like', '%' . $search . '%'));

        match ($sortBy) {
            'year' => $query->orderBy('year_of_issue', $sortDir),
            'rating' => $query->orderByRaw(
                '(select coalesce(avg(ratings.ball), 0) from ratings where ratings.film_id = films.id) ' . $sortDir
            ),
            default => $query->orderBy('name', $sortDir),
        };
        $query->orderBy('id');

        $films = $query->paginate($size, ['*'], 'page', $page);

        return response()->json([
            'page' => $films->currentPage(),
            'size' => $films->count(),
            'total' => $films->total(),
            'films' => $films->getCollection()->map(fn (Film $film) => $this->format($film))->values(),
        ]);
    }

    public function show($id): JsonResponse
    {
        $film = $this->query()->find($id);

        if (! $film) {
            return response()->json(['message' => 'Film not found'], 404);
        }

        return response()->json($this->format($film));
    }

    public function reviews($id): JsonResponse
    {
        $film = Film::find($id);

        if (! $film) {
            return response()->json(['message' => 'Film not found'], 404);
        }

        $reviews = $film->reviews()
            ->where('is_approved', 1)
            ->with(['user' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($review) => [
                'id' => $review->id,
                'user' => ['id' => $review->user->id, 'fio' => $review->user->fio],
                'message' => $review->message,
                'created_at' => ApiFormat::date($review->created_at),
            ])
            ->values();

        return response()->json(['reviews' => $reviews]);
    }

    private function query()
    {
        return Film::query()
            ->with(['country', 'categories'])
            ->withAvg('ratings', 'ball')
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', 1)]);
    }

    private function format(Film $film): array
    {
        return [
            'id' => $film->id,
            'name' => $film->name,
            'duration' => (int) $film->duration,
            'year_of_issue' => (int) $film->year_of_issue,
            'age' => (int) $film->age,
            'link_img' => $film->link_img,
            'link_kinopoisk' => $film->link_kinopoisk,
            'link_video' => $film->link_video,
            'created_at' => ApiFormat::date($film->created_at),
            'country' => $film->country
                ? ['id' => $film->country->id, 'name' => $film->country->name]
                : null,
            'categories' => $film->categories
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])
                ->values(),
            'ratingAvg' => round((float) ($film->ratings_avg_ball ?? 0), 2),
            'reviewCount' => (int) $film->reviews_count,
        ];
    }
}