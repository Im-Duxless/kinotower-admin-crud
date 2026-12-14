<?php

use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('installation seeds moderation examples and repeating it preserves existing decisions', function () {
    config(['admin.password' => 'an-integration-test-password']);
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 4);
    $this->assertDatabaseCount('films', 2);
    $this->assertDatabaseCount('reviews', 5);
    $this->assertDatabaseCount('ratings', 5);

    expect(User::orderBy('id')->pluck('fio')->all())->toBe(['Арман', 'Алина', 'Данияр']);
    $maria = User::onlyTrashed()->where('email', 'maria@kinotower.test')->sole();
    expect($maria->fio)->toBe('Мария');
    expect(Review::where('is_approved', false)->count())->toBe(3);

    $film = Film::where('name', 'Богемская рапсодия')->sole();
    expect($film->reviews()->count())->toBe(3)
        ->and($film->ratings()->count())->toBe(3);

    $maria->restore();
    $review = $film->reviews()->where('is_approved', false)->firstOrFail();
    $review->update(['is_approved' => true]);

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 4);
    $this->assertDatabaseCount('films', 2);
    $this->assertDatabaseCount('reviews', 5);
    $this->assertDatabaseCount('ratings', 5);
    $this->assertNotSoftDeleted($maria);
    expect($review->fresh()->is_approved)->toBeTrue();
});
