<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Rating;
use App\Support\FilmFeedbackTarget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RatingFilmController extends Controller
{
    public function index(?Film $film = null): View
    {
        $ratings = Rating::with([
            'film' => fn ($query) => $query->withTrashed(),
            'user' => fn ($query) => $query->withTrashed(),
        ])->when($film, fn ($query) => $query->whereBelongsTo($film))
            ->latest()->orderByDesc('id')->paginate(15);

        return view('admin.ratings.index', compact('ratings', 'film'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('rating', [
            'film_id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
            'ball' => ['required', 'integer', 'between:1,10'],
        ], [
            'film_id.*' => 'Выберите фильм.',
            'user_id.*' => 'Выберите пользователя.',
            'ball.*' => 'Укажите целое число от 1 до 10.',
        ]);

        $film = DB::transaction(function () use ($data) {
            [$film, $user] = FilmFeedbackTarget::lock($data['film_id'], $data['user_id'], 'rating');

            $film->ratings()->updateOrCreate(['user_id' => $user->id], ['ball' => $data['ball']]);

            return $film;
        }, 3);

        return to_route('admin.films.ratings.index', $film)->with('success', 'Оценка сохранена.');
    }

    public function destroy(Rating $rating): RedirectResponse
    {
        $rating->delete();

        return back()->with('success', 'Оценка удалена.');
    }
}
