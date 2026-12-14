<?php

namespace App\Support;

use App\Models\Film;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class FilmFeedbackTarget
{
    /** @return array{Film, User} */
    public static function lock(int $filmId, int $userId, string $errorBag): array
    {
        $film = Film::lockForUpdate()->find($filmId);
        $user = User::lockForUpdate()->find($userId);

        $errors = [];
        if (! $film) {
            $errors['film_id'] = 'Выберите фильм из действующего каталога.';
        }
        if (! $user) {
            $errors['user_id'] = 'Выберите активного пользователя.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors)->errorBag($errorBag);
        }

        return [$film, $user];
    }
}
