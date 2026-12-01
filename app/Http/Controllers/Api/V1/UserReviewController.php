<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesUser;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserReviewController extends Controller
{
    use ResolvesUser;

    public function index(Request $request, $userId): JsonResponse
    {
        $user = $this->resolveUser($request, $userId);

        $reviews = $user->reviews()
            ->with(['film' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $review) => $this->format($review))
            ->values();

        return response()->json(['reviews' => $reviews]);
    }

    public function store(Request $request, $userId): JsonResponse
    {
        $user = $this->resolveUser($request, $userId);

        $data = $request->validate([
            'film_id' => ['required', 'integer', Rule::exists('films', 'id')->whereNull('deleted_at')],
            'message' => ['required', 'string', 'min:4', 'max:1024'],
        ]);

        $review = $user->reviews()->create([
            'film_id' => $data['film_id'],
            'message' => $data['message'],
            'is_approved' => 0,
        ]);
        $review->load('film');

        return response()->json($this->format($review), 201);
    }

    public function destroy(Request $request, $userId, $id): Response|JsonResponse
    {
        $user = $this->resolveUser($request, $userId);

        $review = $user->reviews()->find($id);

        if (! $review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        $review->delete();

        return response()->noContent();
    }

    private function format(Review $review): array
    {
        return [
            'id' => $review->id,
            'film' => [
                'id' => $review->film->id,
                'name' => $review->film->name,
            ],
            'message' => $review->message,
            'is_approved' => (int) $review->is_approved,
            'created_at' => ApiFormat::date($review->created_at),
        ];
    }
}