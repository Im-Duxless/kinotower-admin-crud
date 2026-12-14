<?php

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function kinotowerApiFixtures(): array
{
    $male = Gender::create(['name' => 'Мужской']);
    $female = Gender::create(['name' => 'Женский']);

    $country1 = Country::create(['name' => 'США']);
    $country2 = Country::create(['name' => 'Казахстан']);

    $parentCat = Category::create(['name' => 'Кино', 'parent_id' => null]);
    $childCat = Category::create(['name' => 'Фантастика', 'parent_id' => $parentCat->id]);

    $user = User::create([
        'fio' => 'Ivanov Ivan',
        'birthday' => '2006-04-15',
        'gender_id' => $male->id,
        'email' => 'ivanov@ivan.kz',
        'password' => Hash::make('asdf1234'),
    ]);

    $film1 = Film::create([
        'name' => 'Black Mirror',
        'country_id' => $country1->id,
        'duration' => 150,
        'year_of_issue' => 2010,
        'age' => 18,
        'link_img' => null,
        'link_kinopoisk' => null,
        'link_video' => 'https://example.com/bm.mp4',
    ]);
    $film1->categories()->attach($childCat->id);

    $film2 = Film::create([
        'name' => 'Alpha Film',
        'country_id' => $country2->id,
        'duration' => 110,
        'year_of_issue' => 2022,
        'age' => 16,
        'link_img' => 'https://example.com/alpha.jpg',
        'link_kinopoisk' => 'https://kinopoisk.ru/film/1',
        'link_video' => 'https://example.com/alpha.mp4',
    ]);
    $film2->categories()->attach($parentCat->id);

    Review::create([
        'film_id' => $film1->id,
        'user_id' => $user->id,
        'message' => 'Very Good!',
        'is_approved' => 1,
    ]);

    Review::create([
        'film_id' => $film1->id,
        'user_id' => $user->id,
        'message' => 'Pending review',
        'is_approved' => 0,
    ]);

    Rating::create([
        'film_id' => $film1->id,
        'user_id' => $user->id,
        'ball' => 5,
    ]);

    return compact('male', 'female', 'country1', 'country2', 'parentCat', 'childCat', 'user', 'film1', 'film2');
}

function createKinotowerApiViewer(Gender $gender): User
{
    return User::create([
        'fio' => 'Second User',
        'email' => 'second@example.kz',
        'password' => 'secret123',
        'gender_id' => $gender->id,
    ]);
}

test('get films list with filters sort and pagination', function () {
    $data = kinotowerApiFixtures();

    $res = $this->getJson('/api/v1/films?page=1&size=10&sortBy=name&sortDir=asc');
    $res->assertStatus(200)
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('page', 1)
        ->assertJsonPath('total', 2)
        ->assertJsonPath('films.0.name', 'Alpha Film');

    $filtered = $this->getJson('/api/v1/films?country='.$data['country1']->id.'&category='.$data['childCat']->id.'&search=Black');
    $filtered->assertStatus(200)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('films.0.name', 'Black Mirror')
        ->assertJsonPath('films.0.country.name', 'США')
        ->assertJsonPath('films.0.reviewCount', 2);
});

test('get film by id and 404', function () {
    $data = kinotowerApiFixtures();

    $this->getJson('/api/v1/films/'.$data['film1']->id)
        ->assertStatus(200)
        ->assertJsonPath('name', 'Black Mirror')
        ->assertJsonPath('ratingAvg', 2.5)
        ->assertJsonPath('link_img', null)
        ->assertJsonPath('link_kinopoisk', null)
        ->assertJsonPath('categories.0.name', 'Фантастика')
        ->assertJsonPath('created_at', $data['film1']->created_at->utc()->format('Y-m-d\TH:i:s.000\Z'));

    $this->getJson('/api/v1/films/999999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Film not found');
});

test('get categories countries and genders', function () {
    kinotowerApiFixtures();

    $this->getJson('/api/v1/categories')
        ->assertStatus(200)
        ->assertJsonPath('categories.0.parentCategory', null)
        ->assertJsonPath('categories.0.filmCount', 1)
        ->assertJsonPath('categories.1.parentCategory.name', 'Кино')
        ->assertJsonPath('categories.1.filmCount', 1);

    $this->getJson('/api/v1/countries')
        ->assertStatus(200)
        ->assertJsonPath('countries.0.name', 'США')
        ->assertJsonPath('countries.0.filmCount', 1)
        ->assertJsonPath('countries.1.name', 'Казахстан')
        ->assertJsonPath('countries.1.filmCount', 1);

    $this->getJson('/api/v1/genders')
        ->assertStatus(200)
        ->assertJsonPath('genders.0.name', 'Мужской')
        ->assertJsonPath('genders.1.name', 'Женский');
});

test('get film approved reviews and 404', function () {
    $data = kinotowerApiFixtures();

    $res = $this->getJson('/api/v1/films/'.$data['film1']->id.'/reviews');
    $res->assertStatus(200)
        ->assertJsonCount(1, 'reviews')
        ->assertJsonPath('reviews.0.message', 'Very Good!')
        ->assertJsonPath('reviews.0.user.id', $data['user']->id);

    $this->getJson('/api/v1/films/999999/reviews')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Film not found');
});

test('signup signin and signout', function () {
    $male = Gender::create(['name' => 'Мужской']);

    $signup = $this->postJson('/api/v1/auth/signup', [
        'fio' => 'Petrov Petr',
        'email' => 'petrov@example.kz',
        'password' => 'secret123',
        'birthday' => '2005-05-05',
        'gender_id' => $male->id,
    ]);

    $signup->assertStatus(201)
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('fio', 'Petrov Petr')
        ->assertJsonStructure(['token', 'id']);

    $signin = $this->postJson('/api/v1/auth/signin', [
        'email' => 'petrov@example.kz',
        'password' => 'secret123',
    ]);

    $signin->assertStatus(200)
        ->assertJsonPath('status', 'success');

    $token = $signin->json('token');

    $this->postJson('/api/v1/auth/signin', [
        'email' => 'petrov@example.kz',
        'password' => 'wrongpass',
    ])->assertStatus(401)
        ->assertJsonPath('message', 'Wrong email or password');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/signout')
        ->assertStatus(200)
        ->assertJsonPath('status', 'success');

    $this->app['auth']->forgetGuards();
    $profileUrl = '/api/v1/users/'.$signup->json('id');
    $this->withToken($token)->getJson($profileUrl)->assertUnauthorized();
    $this->app['auth']->forgetGuards();
    $this->withToken($signup->json('token'))->getJson($profileUrl)->assertOk();
});

test('protected user endpoints and account deletion', function () {
    $data = kinotowerApiFixtures();
    $token = $data['user']->createToken('test')->plainTextToken;

    $this->getJson('/api/v1/users/'.$data['user']->id)->assertStatus(401);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/users/'.$data['user']->id)
        ->assertStatus(200)
        ->assertJsonPath('fio', 'Ivanov Ivan')
        ->assertJsonPath('reviewCount', 2)
        ->assertJsonPath('ratingCount', 1);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->putJson('/api/v1/users', [
            'fio' => 'Ivanov Updated',
            'email' => 'ivanov.updated@ivan.kz',
            'birthday' => '2006-04-15',
            'gender_id' => $data['female']->id,
        ])
        ->assertStatus(200)
        ->assertJsonPath('status', 'success');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/users')
        ->assertNoContent();

    $this->assertSoftDeleted($data['user']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/users/'.$data['user']->id)->assertUnauthorized();
});

test('user reviews create list and delete', function () {
    $data = kinotowerApiFixtures();
    $token = $data['user']->createToken('test')->plainTextToken;

    $created = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/users/'.$data['user']->id.'/reviews', [
            'film_id' => $data['film2']->id,
            'message' => 'Awesome movie!',
        ]);

    $created->assertStatus(201)
        ->assertJsonPath('message', 'Awesome movie!')
        ->assertJsonPath('is_approved', 0);

    $reviewId = $created->json('id');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/users/'.$data['user']->id.'/reviews')
        ->assertStatus(200)
        ->assertJsonCount(3, 'reviews');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/users/'.$data['user']->id.'/reviews/'.$reviewId)
        ->assertNoContent();

    $this->assertSoftDeleted('reviews', ['id' => $reviewId]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/users/'.$data['user']->id.'/reviews/999999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Review not found');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/users/999999/reviews')
        ->assertStatus(404)
        ->assertJsonPath('message', 'User not found');
});

test('user ratings create duplicate list and delete', function () {
    $data = kinotowerApiFixtures();
    $token = $data['user']->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/users/'.$data['user']->id.'/ratings', [
            'film_id' => $data['film1']->id,
            'ball' => 4,
        ])
        ->assertStatus(401)
        ->assertJsonPath('message', 'Score exist');

    $created = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/users/'.$data['user']->id.'/ratings', [
            'film_id' => $data['film2']->id,
            'ball' => 5,
        ]);

    $created->assertStatus(201)
        ->assertJsonPath('score', 5);

    $this->assertDatabaseHas('ratings', ['id' => $created->json('id'), 'ball' => 10]);

    $ratingId = $created->json('id');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/users/'.$data['user']->id.'/ratings')
        ->assertStatus(200)
        ->assertJsonCount(2, 'ratings');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/users/'.$data['user']->id.'/ratings/'.$ratingId)
        ->assertNoContent();

    $this->assertDatabaseMissing('ratings', ['id' => $ratingId]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/users/'.$data['user']->id.'/ratings/999999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Rating not found');
});

test('film pagination and rating sort use filtered total and average', function () {
    $data = kinotowerApiFixtures();
    $secondUser = createKinotowerApiViewer($data['female']);
    $data['film1']->ratings()->create(['user_id' => $secondUser->id, 'ball' => 2]);
    $data['film2']->ratings()->create(['user_id' => $secondUser->id, 'ball' => 4]);

    $this->getJson('/api/v1/films?page=2&size=1&sortBy=rating&sortDir=desc')
        ->assertOk()
        ->assertJsonPath('page', 2)
        ->assertJsonPath('size', 1)
        ->assertJsonPath('total', 2)
        ->assertJsonPath('films.0.id', $data['film1']->id)
        ->assertJsonPath('films.0.ratingAvg', 1.75);

    $this->getJson('/api/v1/films?sortBy=year&sortDir=desc')
        ->assertOk()
        ->assertJsonPath('films.0.id', $data['film2']->id);

    $this->getJson('/api/v1/films?page=3&size=1')
        ->assertOk()
        ->assertExactJson(['page' => 3, 'size' => 0, 'total' => 2, 'films' => []]);

    $this->getJson('/api/v1/films?search=%25')
        ->assertOk()
        ->assertJsonPath('total', 0);

    $this->getJson('/api/v1/films?size=0&sortDir[]=desc')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['size', 'sortDir']);
});

test('private routes require a bearer token', function (string $method, string $path) {
    $this->call($method, '/api/v1/'.$path)
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/json');
})->with([
    ['POST', 'auth/signout'],
    ['GET', 'users/1'],
    ['PUT', 'users'],
    ['DELETE', 'users'],
    ['GET', 'users/1/reviews'],
    ['POST', 'users/1/reviews'],
    ['DELETE', 'users/1/reviews/1'],
    ['GET', 'users/1/ratings'],
    ['POST', 'users/1/ratings'],
    ['DELETE', 'users/1/ratings/1'],
]);

test('review and rating mutations require ownership', function () {
    $data = kinotowerApiFixtures();
    $otherUser = createKinotowerApiViewer($data['female']);
    $this->withToken($otherUser->createToken('test')->plainTextToken);
    $profile = '/api/v1/users/'.$data['user']->id;
    $review = $data['user']->reviews()->firstOrFail();
    $rating = $data['user']->ratings()->firstOrFail();

    $this->postJson($profile.'/reviews', [
        'film_id' => $data['film2']->id,
        'message' => 'Another review',
    ])->assertForbidden();
    $this->deleteJson($profile.'/reviews/'.$review->id)->assertForbidden();
    $this->postJson($profile.'/ratings', [
        'film_id' => $data['film2']->id,
        'ball' => 4,
    ])->assertForbidden();
    $this->deleteJson($profile.'/ratings/'.$rating->id)->assertForbidden();

    $this->assertDatabaseCount('reviews', 2);
    $this->assertDatabaseHas('reviews', ['id' => $review->id, 'deleted_at' => null]);
    $this->assertDatabaseCount('ratings', 1);
});

test('validation and missing users return json', function () {
    $data = kinotowerApiFixtures();

    $this->post('/api/v1/auth/signup', ['email' => $data['user']->email])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonValidationErrors(['fio', 'email', 'password', 'birthday', 'gender_id']);
    $this->postJson('/api/v1/auth/signin', ['email' => 'wrong', 'password' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);

    $this->withToken($data['user']->createToken('test')->plainTextToken);
    $profile = '/api/v1/users/'.$data['user']->id;
    $data['film2']->delete();

    $this->postJson($profile.'/reviews', ['film_id' => $data['film2']->id, 'message' => 'abc'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['film_id', 'message']);
    $this->postJson($profile.'/ratings', ['film_id' => $data['film2']->id, 'ball' => 6])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['film_id', 'ball']);
    $this->putJson('/api/v1/users', ['gender_id' => 999999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fio', 'email', 'birthday', 'gender_id']);
    $this->getJson('/api/v1/users/999999')->assertNotFound()->assertExactJson(['message' => 'User not found']);
    $this->getJson('/api/v1/users/999999/ratings')->assertNotFound()->assertExactJson(['message' => 'User not found']);
    $this->deleteJson('/api/v1/users/999999/reviews/1')->assertNotFound()->assertExactJson(['message' => 'User not found']);
    $this->deleteJson('/api/v1/users/999999/ratings/1')->assertNotFound()->assertExactJson(['message' => 'User not found']);
});

test('signin checks the whole password at the specification limit', function () {
    $gender = Gender::create(['name' => 'Мужской']);
    $email = 'long-password@example.kz';
    $password = str_repeat('a', 65535).'b';
    $this->postJson('/api/v1/auth/signup', [
        'fio' => 'Long Password',
        'email' => $email,
        'password' => $password,
        'birthday' => '2000-01-01',
        'gender_id' => $gender->id,
    ])->assertCreated();

    $this->postJson('/api/v1/auth/signin', compact('email', 'password'))->assertOk();
    $this->postJson('/api/v1/auth/signin', ['email' => $email, 'password' => str_repeat('a', 65536)])
        ->assertUnauthorized()
        ->assertExactJson(['status' => 'invalid', 'message' => 'Wrong email or password']);
    $this->postJson('/api/v1/auth/signin', ['email' => $email, 'password' => $password.'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
});
