<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use App\Support\FilmFeedbackTarget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function filmReviews(int $film_id): JsonResponse
    {
        $film = Film::find($film_id);
        if (! $film) {
            return response()->json(['message' => 'Film not found'], 404);
        }

        $reviews = $film->reviews()->with('user')->where('is_approved', true)->orderByDesc('id')->get();

        return response()->json(['reviews' => $reviews->map(fn (Review $review) => [
            'id' => $review->id,
            'user' => $review->user?->only(['id', 'fio']),
            'message' => $review->message,
            'created_at' => $review->created_at?->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ])]);
    }

    public function store(Request $request, int $user_id): JsonResponse
    {
        $user = User::find($user_id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        abort_unless($request->user()->is($user), 403);

        $data = $request->validate([
            'film_id' => ['required', 'integer', Rule::exists('films', 'id')->withoutTrashed()],
            'message' => ['required', 'string', 'min:4', 'max:1024'],
        ]);

        $review = DB::transaction(function () use ($data, $user_id) {
            [$film, $user] = FilmFeedbackTarget::lock($data['film_id'], $user_id, 'default');

            $review = $film->reviews()->create([
                'user_id' => $user->id,
                'message' => $data['message'],
                'is_approved' => false,
            ]);

            return $review->setRelation('film', $film);
        }, 3);

        return response()->json($this->formatReview($review), 201);
    }

    public function userReviews(int $user_id): JsonResponse
    {
        $user = User::find($user_id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $reviews = $user->reviews()->with('film')->orderByDesc('id')->get();

        return response()->json(['reviews' => $reviews->map($this->formatReview(...))]);
    }

    public function destroy(Request $request, int $user_id, int $id): JsonResponse|Response
    {
        $user = User::find($user_id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        abort_unless($request->user()->is($user), 403);

        $review = $user->reviews()->find($id);
        if (! $review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        $review->delete();

        return response()->noContent();
    }

    private function formatReview(Review $review): array
    {
        return [
            'id' => $review->id,
            'film' => $review->film?->only(['id', 'name']),
            'message' => $review->message,
            'is_approved' => (int) $review->is_approved,
            'created_at' => $review->created_at?->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ];
    }
}
