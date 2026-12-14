<?php

use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoModerationSeeder;

test('installation seeds moderation examples and repeating it preserves existing decisions', function () {
    config(['admin.password' => 'an-integration-test-password']);
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 7);
    $this->assertDatabaseCount('films', 5);
    $this->assertDatabaseCount('reviews', 20);
    $this->assertDatabaseCount('ratings', 20);

    expect(User::orderBy('id')->pluck('fio')->all())->toBe(['Арман', 'Алина', 'Данияр', 'София', 'Тимур', 'Илья']);
    $maria = User::onlyTrashed()->where('email', 'maria@kinotower.test')->sole();
    expect($maria->fio)->toBe('Мария');
    expect(Review::where('is_approved', false)->count())->toBe(10);

    $film = Film::where('name', 'Богемская рапсодия')->sole();
    foreach (Film::withCount(['reviews', 'ratings'])->get() as $demoFilm) {
        expect($demoFilm->reviews_count)->toBe(4)
            ->and($demoFilm->ratings_count)->toBe(4);
    }

    $maria->restore();
    $review = $film->reviews()->where('is_approved', false)->firstOrFail();
    $review->update(['is_approved' => true]);

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 7);
    $this->assertDatabaseCount('films', 5);
    $this->assertDatabaseCount('reviews', 20);
    $this->assertDatabaseCount('ratings', 20);
    $this->assertNotSoftDeleted($maria);
    expect($review->fresh()->is_approved)->toBeTrue();
});

test('the demo seeder counts other feedback toward the limit of eight per film', function () {
    $this->seed(DemoModerationSeeder::class);
    $film = Film::where('name', 'Богемская рапсодия')->sole();
    $rating = $film->ratings()->firstOrFail();
    $rating->delete();
    $manualReview = $film->reviews()->create([
        'user_id' => $rating->user_id,
        'message' => 'Отзыв, добавленный отдельно.',
        'is_approved' => true,
    ]);

    $this->seed(DemoModerationSeeder::class);

    $this->assertModelExists($manualReview);
    $this->assertModelMissing($rating);
    expect($film->reviews()->count())->toBe(5)
        ->and($film->ratings()->count())->toBe(3);
});
