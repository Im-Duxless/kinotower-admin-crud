<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use App\Models\User;
use App\Support\FilmFeedbackTarget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RatingController extends Controller
{
    public function store(Request $request, int $user_id): JsonResponse
    {
        $user = User::find($user_id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        abort_unless($request->user()->is($user), 403);

        $data = $request->validate([
            'film_id' => ['required', 'integer', Rule::exists('films', 'id')->withoutTrashed()],
            'ball' => ['required', 'integer', 'between:1,5'],
        ]);

        return DB::transaction(function () use ($data, $user_id) {
            [$film, $user] = FilmFeedbackTarget::lock($data['film_id'], $user_id, 'default');

            if ($film->ratings()->where('user_id', $user->id)->exists()) {
                return response()->json(['status' => 'invalid', 'message' => 'Score exist'], 401);
            }

            // Store all ratings on the ten-point scale used in the admin panel.
            $rating = $film->ratings()->create(['user_id' => $user->id, 'ball' => $data['ball'] * 2]);
            $rating->setRelation('film', $film);

            return response()->json($this->formatRating($rating), 201);
        }, 3);
    }

    public function userRatings(int $user_id): JsonResponse
    {
        $user = User::find($user_id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $ratings = $user->ratings()->with('film')->orderByDesc('id')->get();

        return response()->json(['ratings' => $ratings->map($this->formatRating(...))]);
    }

    public function destroy(Request $request, int $user_id, int $id): JsonResponse|Response
    {
        $user = User::find($user_id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        abort_unless($request->user()->is($user), 403);

        $rating = $user->ratings()->find($id);
        if (! $rating) {
            return response()->json(['message' => 'Rating not found'], 404);
        }

        $rating->delete();

        return response()->noContent();
    }

    private function formatRating(Rating $rating): array
    {
        return [
            'id' => $rating->id,
            'film' => $rating->film?->only(['id', 'name']),
            'score' => max(1, $rating->ball / 2),
            'created_at' => $rating->created_at?->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ];
    }
}
