<?php

use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoModerationSeeder;

test('installation seeds moderation examples and repeating it preserves existing decisions', function () {
    config(['admin.password' => 'an-integration-test-password']);
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 9);
    $this->assertDatabaseCount('films', 5);
    $this->assertDatabaseCount('reviews', 40);
    $this->assertDatabaseCount('ratings', 40);

    expect(User::orderBy('id')->pluck('fio')->all())->toBe(['Арман', 'Алина', 'Данияр', 'София', 'Тимур', 'Илья', 'Никита', 'Аружан']);
    $maria = User::onlyTrashed()->where('email', 'maria@kinotower.test')->sole();
    expect($maria->fio)->toBe('Мария');
    expect(Review::where('is_approved', false)->count())->toBe(20);

    $film = Film::where('name', 'Богемская рапсодия')->sole();
    foreach (Film::withCount(['reviews', 'ratings'])->get() as $demoFilm) {
        expect($demoFilm->reviews_count)->toBe(8)
            ->and($demoFilm->ratings_count)->toBe(8);
    }

    $maria->restore();
    $review = $film->reviews()->where('is_approved', false)->firstOrFail();
    $review->update(['is_approved' => true]);

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 9);
    $this->assertDatabaseCount('films', 5);
    $this->assertDatabaseCount('reviews', 40);
    $this->assertDatabaseCount('ratings', 40);
    $this->assertNotSoftDeleted($maria);
    expect($review->fresh()->is_approved)->toBeTrue();
});

test('the demo seeder counts existing reviews and ratings against separate limits', function () {
    $this->seed(DemoModerationSeeder::class);
    $rhapsody = Film::where('name', 'Богемская рапсодия')->sole();
    $django = Film::where('name', 'Джанго освобожденный')->sole();

    $originalReview = $rhapsody->reviews()->firstOrFail();
    $originalReview->forceDelete();
    $rhapsody->ratings()->firstOrFail()->delete();
    $manualReview = $rhapsody->reviews()->create([
        'user_id' => $originalReview->user_id,
        'message' => 'Отзыв, добавленный отдельно.',
        'is_approved' => true,
    ]);

    $django->reviews()->firstOrFail()->forceDelete();
    $django->ratings()->firstOrFail()->delete();
    $manualRating = $django->ratings()->create([
        'user_id' => User::factory()->create()->id,
        'ball' => 6,
    ]);

    $this->seed(DemoModerationSeeder::class);

    $this->assertModelExists($manualReview);
    $this->assertModelMissing($originalReview);
    $this->assertModelExists($manualRating);
    expect($rhapsody->reviews()->count())->toBe(8)
        ->and($rhapsody->ratings()->count())->toBe(8)
        ->and($django->reviews()->count())->toBe(8)
        ->and($django->ratings()->count())->toBe(8);
});
