<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReviewFilmController extends Controller
{
    public function index(?Film $film = null): View
    {
        $reviews = Review::with([
            'film' => fn ($query) => $query->withTrashed(),
            'user' => fn ($query) => $query->withTrashed(),
        ])->when($film, fn ($query) => $query->whereBelongsTo($film))
            ->latest()->orderByDesc('id')->paginate(15);

        return view('admin.reviews.index', compact('reviews', 'film'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('review', [
            'film_id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
            'message' => ['required', 'string', 'max:16000'],
        ], [
            'film_id.*' => 'Выберите фильм.',
            'user_id.*' => 'Выберите пользователя.',
            'message.required' => 'Напишите отзыв.',
            'message.string' => 'Напишите отзыв.',
            'message.max' => 'Отзыв должен содержать не более 16 000 символов.',
        ]);

        $film = DB::transaction(function () use ($data) {
            $film = Film::lockForUpdate()->find($data['film_id']);
            $user = User::lockForUpdate()->find($data['user_id']);

            $errors = [];
            if (! $film) {
                $errors['film_id'] = 'Выберите фильм из действующего каталога.';
            }
            if (! $user) {
                $errors['user_id'] = 'Выберите активного пользователя.';
            }
            if ($errors) {
                throw ValidationException::withMessages($errors)->errorBag('review');
            }

            $film->reviews()->create([
                'user_id' => $user->id,
                'message' => $data['message'],
                'is_approved' => false,
            ]);

            return $film;
        }, 3);

        return to_route('admin.films.reviews.index', $film)
            ->with('success', 'Отзыв добавлен и ожидает одобрения.');
    }

    public function approved(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        return back()->with('success', 'Отзыв одобрен.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Отзыв удалён.');
    }
}
