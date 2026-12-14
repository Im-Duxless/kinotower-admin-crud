<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoModerationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $gender = Gender::lockForUpdate()->firstOrCreate(['name' => 'Не указан']);
            $viewers = [];

            foreach ([
                'arman' => 'Арман',
                'alina' => 'Алина',
                'daniyar' => 'Данияр',
                'maria' => 'Мария',
                'sofia' => 'София',
                'timur' => 'Тимур',
                'ilya' => 'Илья',
            ] as $login => $name) {
                $viewer = User::withTrashed()->firstOrCreate(
                    ['email' => "$login@kinotower.test"],
                    ['fio' => $name, 'gender_id' => $gender->id, 'password' => Str::random(32)],
                );

                if ($login === 'maria' && $viewer->wasRecentlyCreated) {
                    $viewer->delete();
                }

                $viewers[$login] = $viewer;
            }

            $this->seedFilm('Богемская рапсодия', 2018, 'Великобритания', 134, 16, 'mP0VHJYFOAU', [
                ['arman', 'Ого, норм фильм! Музыка вообще топ.', false, 9],
                ['alina', 'Нуу, фигня какая-то. До конца еле досмотрела.', false, 3],
                ['daniyar', 'Думал, будет скучно, а в итоге втянулся. Концовка прям зашла.', true, 8],
                ['sofia', 'На финальном концерте мурашки пошли. Вот ради этого стоило смотреть.', true, 10],
            ], $viewers);

            $this->seedFilm('Джанго освобожденный', 2012, 'США', 120, 16, '_iH0UBYDI4g', [
                ['arman', 'Прикольно, но середина чутка затянута.', true, 7],
                ['alina', 'Ого, вот это поворот! Второй раз бы глянула.', false, 10],
                ['daniyar', 'Шульц тащит весь фильм. Без него было бы не то.', false, 9],
                ['ilya', 'Диалоги огонь, но финал уже чересчур.', true, 7],
            ], $viewers);

            $this->seedFilm('Бесславные ублюдки', 2009, 'США', 153, 14, 'bkFVk4zkxu0', [
                ['arman', 'Первая сцена, а я уже сижу и стараюсь не дышать.', false, 9],
                ['sofia', 'Диалоги хороши, но я ждала больше движухи.', true, 7],
                ['timur', 'Ну такое, слишком долго раскачивается.', false, 4],
                ['ilya', 'Сцена в подвале — просто класс. Пересмотрел бы.', true, 10],
            ], $viewers);

            $this->seedFilm('Джентльмены', 2019, 'Великобритания', 113, 16, '2B0RpUGss2c', [
                ['alina', 'Тренер со своими ребятами просто украл весь фильм.', true, 9],
                ['daniyar', 'Сначала имена путал, зато к финалу всё встало на место.', false, 8],
                ['timur', 'Лёгкий и смешной. На вечер прям норм.', true, 8],
                ['sofia', 'Честно, больше понравился стиль, чем сам сюжет.', false, 6],
            ], $viewers, ['Джентельмены']);

            $this->seedFilm('Донни Дарко', 2001, 'США', 113, 18, 'iVdehGAy4zA', [
                ['daniyar', 'Ничего не понял с первого раза, но атмосфера зацепила.', true, 8],
                ['timur', 'Нуу, под конец уже устал гадать, что вообще происходит.', false, 4],
                ['alina', 'Тот кролик теперь у меня из головы не выходит.', false, 9],
                ['ilya', 'Саундтрек кайф. После финала сидел ещё минут пять.', true, 10],
            ], $viewers);
        }, 3);
    }

    private function seedFilm(
        string $name,
        int $year,
        string $country,
        int $duration,
        int $age,
        string $trailer,
        array $feedback,
        array $viewers,
        array $alternateNames = [],
    ): void {
        $film = Film::withTrashed()
            ->whereIn('name', [$name, ...$alternateNames])
            ->where('year_of_issue', $year)
            ->oldest('id')
            ->first() ?? Film::create([
                'name' => $name,
                'year_of_issue' => $year,
                'country_id' => Country::firstOrCreate(['name' => $country])->id,
                'duration' => $duration,
                'age' => $age,
                'link_video' => "https://www.youtube.com/watch?v=$trailer",
            ]);

        if ($film->trashed()) {
            return;
        }

        $reviews = $film->reviews()->count();
        $ratings = $film->ratings()->count();
        $remaining = 8 - $reviews - $ratings;

        foreach ($feedback as [$login, $message, $approved, $ball]) {
            $userId = $viewers[$login]->id;

            if ($remaining > 0 && $reviews < 4 && $film->reviews()->withTrashed()->firstOrCreate(
                ['user_id' => $userId, 'message' => $message],
                ['is_approved' => $approved],
            )->wasRecentlyCreated) {
                $reviews++;
                $remaining--;
            }

            if ($remaining > 0 && $ratings < 4 && $film->ratings()->firstOrCreate(
                ['user_id' => $userId],
                ['ball' => $ball],
            )->wasRecentlyCreated) {
                $ratings++;
                $remaining--;
            }
        }
    }
}
