<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function show(int $id): JsonResponse
    {
        $user = User::with('gender')
            ->withCount(['reviews', 'ratings'])
            ->find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        return response()->json([
            'id' => $user->id,
            'fio' => $user->fio,
            'email' => $user->email,
            'birthday' => $user->birthday?->toDateString(),
            'gender' => $user->gender ? [
                'id' => $user->gender->id,
                'name' => $user->gender->name,
            ] : null,
            'reviewCount' => (int) $user->reviews_count,
            'ratingCount' => (int) $user->ratings_count,
        ], 200);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }

        $validated = $request->validate([
            'fio' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'required',
                'email',
                'min:4',
                'max:50',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'birthday' => ['required', 'date', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'gender_id' => ['required', 'integer', 'exists:genders,id'],
        ]);

        try {
            DB::transaction(function () use ($user, $validated) {
                User::lockForUpdate()->findOrFail($user->id)->update($validated);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! User::withTrashed()->where('email', $validated['email'])->whereKeyNot($user->id)->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        return response()->json([
            'status' => 'success',
        ], 200);
    }

    public function destroy(Request $request): Response
    {
        $user = $request->user();
        DB::transaction(function () use ($user) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $user->delete();
            $user->tokens()->delete();
        }, 3);

        return response()->noContent(204);
    }
}
