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

            $bohemianRhapsody = Film::withTrashed()->firstOrCreate(
                ['name' => 'Богемская рапсодия', 'year_of_issue' => 2018],
                [
                    'country_id' => Country::firstOrCreate(['name' => 'Великобритания'])->id,
                    'duration' => 134,
                    'age' => 16,
                    'link_video' => 'https://www.youtube.com/watch?v=mP0VHJYFOAU',
                ],
            );

            $djangoUnchained = Film::withTrashed()->firstOrCreate(
                ['name' => 'Джанго освобожденный', 'year_of_issue' => 2012],
                [
                    'country_id' => Country::firstOrCreate(['name' => 'США'])->id,
                    'duration' => 120,
                    'age' => 16,
                    'link_video' => 'https://www.youtube.com/watch?v=_iH0UBYDI4g',
                ],
            );

            foreach ([
                [$bohemianRhapsody, 'arman', 'Ого, норм фильм! Музыка вообще топ.', false, 9],
                [$bohemianRhapsody, 'alina', 'Нуу, фигня какая-то. До конца еле досмотрела.', false, 3],
                [$bohemianRhapsody, 'daniyar', 'Думал, будет скучно, а в итоге втянулся. Концовка прям зашла.', true, 8],
                [$djangoUnchained, 'arman', 'Прикольно, но середина чутка затянута.', true, 7],
                [$djangoUnchained, 'alina', 'Ого, вот это поворот! Второй раз бы глянула.', false, 10],
            ] as [$film, $login, $message, $approved, $ball]) {
                $userId = $viewers[$login]->id;

                $film->reviews()->withTrashed()->firstOrCreate(
                    ['user_id' => $userId, 'message' => $message],
                    ['is_approved' => $approved],
                );
                $film->ratings()->firstOrCreate(['user_id' => $userId], ['ball' => $ball]);
            }
        }, 3);
    }
}
