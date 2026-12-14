<?php

use App\Models\Admin;
use App\Models\Country;
use App\Models\Gender;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the user section links to admin-only creation forms', function () {
    $this->get(route('admin.users.create'))->assertRedirect(route('admin.login'));
    $this->post(route('admin.users.store'))->assertRedirect(route('admin.login'));
    $this->post(route('admin.reviews.store'))->assertRedirect(route('admin.login'));

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get(route('admin.users.index'))->assertOk()->assertSee('Добавить пользователя или отзыв');
    $this->get(route('admin.users.create'))->assertOk()
        ->assertSee('Новый пользователь')
        ->assertSee('Новый отзыв');
});

test('an admin creates a viewer and then submits a pending review for a selected film', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $gender = Gender::factory()->create();
    $country = Country::factory()->create();
    $film = $country->films()->create([
        'name' => 'Фильм для проверки',
        'duration' => 95,
        'year_of_issue' => 2020,
        'age' => 12,
        'link_video' => 'https://example.test/video',
    ]);

    $this->post(route('admin.users.store'), [
        'fio' => 'Алексей',
        'email' => 'ALEX@example.test',
        'gender_id' => $gender->id,
        'birthday' => '2001-06-12',
        'password' => 'viewer-password',
    ])->assertRedirect(route('admin.users.create').'#review-form');

    $viewer = User::where('email', 'alex@example.test')->sole();
    expect($viewer->fio)->toBe('Алексей')
        ->and($viewer->birthday->toDateString())->toBe('2001-06-12')
        ->and($viewer->gender_id)->toBe($gender->id)
        ->and(Hash::check('viewer-password', $viewer->password))->toBeTrue();

    $this->get(route('admin.users.create'))->assertOk()
        ->assertSee('Алексей · alex@example.test')
        ->assertSee('Фильм для проверки (2020)');

    $this->post(route('admin.reviews.store'), [
        'film_id' => $film->id,
        'user_id' => $viewer->id,
        'message' => 'Ого, норм фильм!',
        'is_approved' => true,
    ])->assertRedirect(route('admin.films.reviews.index', $film));

    $review = Review::sole();
    expect($review->film->is($film))->toBeTrue()
        ->and($review->user->is($viewer))->toBeTrue()
        ->and($review->is_approved)->toBeFalse();

    $this->get(route('admin.films.reviews.index', $film))->assertOk()
        ->assertSee('Ого, норм фильм!')
        ->assertSee('Одобрить');
});

test('duplicate emails and archived review selections are rejected', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $viewer = User::factory()->create();
    $film = Country::factory()->create()->films()->create([
        'name' => 'Скрытый фильм',
        'duration' => 90,
        'year_of_issue' => 2021,
        'age' => 12,
        'link_video' => 'https://example.test/video',
    ]);

    $this->from(route('admin.users.create'))->post(route('admin.users.store'), [
        'fio' => 'Другой зритель',
        'email' => strtoupper($viewer->email),
        'gender_id' => $viewer->gender_id,
        'password' => str_repeat('я', 37),
    ])->assertSessionHasErrors(['email', 'password'], null, 'viewer')
        ->assertSessionMissing('_old_input.password');
    $this->assertDatabaseCount('users', 1);

    $viewer->delete();
    $film->delete();

    $this->from(route('admin.users.create'))->post(route('admin.reviews.store'), [
        'film_id' => $film->id,
        'user_id' => $viewer->id,
        'message' => 'Текст отзыва',
    ])->assertRedirect(route('admin.users.create'))
        ->assertSessionHasErrors(['film_id', 'user_id'], null, 'review');
    $this->assertDatabaseCount('reviews', 0);
});
