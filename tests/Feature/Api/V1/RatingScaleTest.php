<?php

use App\Models\Country;
use App\Models\User;

test('legacy admin scores stay in the API scale when read and averaged', function () {
    $viewer = User::factory()->create();
    $otherViewer = User::factory()->create();
    $film = Country::factory()->create()->films()->create([
        'name' => 'Scale check',
        'duration' => 100,
        'year_of_issue' => 2020,
        'age' => 12,
        'link_video' => 'https://example.test/film',
    ]);
    $film->ratings()->create(['user_id' => $viewer->id, 'ball' => 1]);
    $film->ratings()->create(['user_id' => $otherViewer->id, 'ball' => 9]);

    $this->getJson("/api/v1/films/{$film->id}")->assertOk()
        ->assertJsonPath('ratingAvg', 2.75);

    $this->withToken($viewer->createToken('test')->plainTextToken)
        ->getJson("/api/v1/users/{$viewer->id}/ratings")->assertOk()
        ->assertJsonPath('ratings.0.score', 1);

    $this->assertDatabaseHas('ratings', ['user_id' => $viewer->id, 'ball' => 1]);
});
