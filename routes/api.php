<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CountryController;
use App\Http\Controllers\Api\V1\FilmController;
use App\Http\Controllers\Api\V1\GenderController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('films', [FilmController::class, 'index']);
    Route::get('films/{id}', [FilmController::class, 'show'])->where('id', '[0-9]{1,18}');
    Route::get('films/{film_id}/reviews', [ReviewController::class, 'filmReviews'])->where('film_id', '[0-9]{1,18}');
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('countries', [CountryController::class, 'index']);
    Route::get('genders', [GenderController::class, 'index']);

    Route::middleware('throttle:20,1')->group(function () {
        Route::post('auth/signup', [AuthController::class, 'signup']);
        Route::post('auth/signin', [AuthController::class, 'signin']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/signout', [AuthController::class, 'signout']);
        Route::get('users/{id}', [UserController::class, 'show'])->where('id', '[0-9]{1,18}');
        Route::put('users', [UserController::class, 'update']);
        Route::delete('users', [UserController::class, 'destroy']);

        Route::prefix('users/{user_id}')->where(['user_id' => '[0-9]{1,18}', 'id' => '[0-9]{1,18}'])->group(function () {
            Route::get('reviews', [ReviewController::class, 'userReviews']);
            Route::post('reviews', [ReviewController::class, 'store']);
            Route::delete('reviews/{id}', [ReviewController::class, 'destroy']);
            Route::get('ratings', [RatingController::class, 'userRatings']);
            Route::post('ratings', [RatingController::class, 'store']);
            Route::delete('ratings/{id}', [RatingController::class, 'destroy']);
        });
    });
});
