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
                'nikita' => 'Никита',
                'aruzhan' => 'Аружан',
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
                ['timur', 'Песни знакомые, а про саму группу столько нового узнал.', false, 8],
                ['ilya', 'Середина местами просела, зато финал всё вытянул.', true, 7],
                ['nikita', 'Рами Малек попал в образ. В какой-то момент вообще забыл, что это актёр.', true, 9],
                ['aruzhan', 'Норм, но за пределами концертных сцен мне немного скучно было.', false, 6],
            ], $viewers);

            $this->seedFilm('Джанго освобожденный', 2012, 'США', 120, 16, '_iH0UBYDI4g', [
                ['arman', 'Прикольно, но середина чутка затянута.', true, 7],
                ['alina', 'Ого, вот это поворот! Второй раз бы глянула.', false, 10],
                ['daniyar', 'Шульц тащит весь фильм. Без него было бы не то.', false, 9],
                ['ilya', 'Диалоги огонь, но финал уже чересчур.', true, 7],
                ['sofia', 'За музыку отдельный плюс. Даже плейлист потом нашла.', true, 9],
                ['timur', 'Финал бодрый, а вот до него я раза два на паузу ставил.', false, 6],
                ['nikita', 'Сцена за ужином держит сильнее любой перестрелки.', true, 9],
                ['aruzhan', 'Местами смешно, местами жутко. За один вечер зашло.', false, 8],
            ], $viewers);

            $this->seedFilm('Бесславные ублюдки', 2009, 'США', 153, 14, 'bkFVk4zkxu0', [
                ['arman', 'Первая сцена, а я уже сижу и стараюсь не дышать.', false, 9],
                ['sofia', 'Диалоги хороши, но я ждала больше движухи.', true, 7],
                ['timur', 'Ну такое, слишком долго раскачивается.', false, 4],
                ['ilya', 'Сцена в подвале — просто класс. Пересмотрел бы.', true, 10],
                ['alina', 'Ланда улыбается, а тебе уже понятно, что сейчас будет плохо. Сыграно круто.', true, 9],
                ['daniyar', 'История выдуманная, но снято так, что втягиваешься моментально.', false, 8],
                ['nikita', 'Думал, будет сплошной экшен. В итоге больше всего запомнил разговоры.', true, 8],
                ['aruzhan', 'Первые полчаса прям огонь, дальше местами было скучновато.', false, 6],
            ], $viewers);

            $this->seedFilm('Джентльмены', 2019, 'Великобритания', 113, 16, '2B0RpUGss2c', [
                ['alina', 'Тренер со своими ребятами просто украл весь фильм.', true, 9],
                ['daniyar', 'Сначала имена путал, зато к финалу всё встало на место.', false, 8],
                ['timur', 'Лёгкий и смешной. На вечер прям норм.', true, 8],
                ['sofia', 'Честно, больше понравился стиль, чем сам сюжет.', false, 6],
                ['arman', 'Вот это норм криминальная комедия. В конце все кусочки сошлись.', true, 9],
                ['ilya', 'Пока разобрался, кто кому что должен, уже половина фильма прошла.', false, 6],
                ['nikita', 'Хью Грант тут хорош. Полфильма ждал, когда он снова появится.', false, 8],
                ['aruzhan', 'На вечер самое то. Ничего особенного, просто весело.', true, 7],
            ], $viewers, ['Джентельмены']);

            $this->seedFilm('Донни Дарко', 2001, 'США', 113, 18, 'iVdehGAy4zA', [
                ['daniyar', 'Ничего не понял с первого раза, но атмосфера зацепила.', true, 8],
                ['timur', 'Нуу, под конец уже устал гадать, что вообще происходит.', false, 4],
                ['alina', 'Тот кролик теперь у меня из головы не выходит.', false, 9],
                ['ilya', 'Саундтрек кайф. После финала сидел ещё минут пять.', true, 10],
                ['arman', 'Странный фильм. Сначала хотел выключить, теперь хочу пересмотреть.', false, 8],
                ['sofia', 'Темп медленный, зато ощущение тревоги держится до самого конца.', true, 9],
                ['nikita', 'Ну не зашло. После титров полез читать, что это всё значило.', false, 4],
                ['aruzhan', 'Последняя песня так ложится на финал, что сразу простила все непонятки.', true, 9],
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

        foreach ($feedback as [$login, $message, $approved, $ball]) {
            $userId = $viewers[$login]->id;

            if ($reviews < 8 && $film->reviews()->withTrashed()->firstOrCreate(
                ['user_id' => $userId, 'message' => $message],
                ['is_approved' => $approved],
            )->wasRecentlyCreated) {
                $reviews++;
            }

            if ($ratings < 8 && $film->ratings()->firstOrCreate(
                ['user_id' => $userId],
                ['ball' => $ball],
            )->wasRecentlyCreated) {
                $ratings++;
            }
        }
    }
}
