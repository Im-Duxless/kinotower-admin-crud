<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const PASSWORD_PREFIX = '$kt$';

    public function signup(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);

        $validated = $request->validate([
            'fio' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'min:4', 'max:50', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:65536'],
            'birthday' => ['required', 'date', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'gender_id' => ['required', 'integer', 'exists:genders,id'],
        ]);

        $validated['password'] = Hash::make($this->passwordForHashing($validated['password']));

        try {
            return DB::transaction(fn () => $this->issueToken(User::create($validated), 201));
        } catch (UniqueConstraintViolationException $exception) {
            if (! User::withTrashed()->where('email', $validated['email'])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }
    }

    public function signin(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);

        $validated = $request->validate([
            'email' => ['required', 'email', 'min:4', 'max:50'],
            'password' => ['required', 'string', 'min:6', 'max:65536'],
        ]);

        return DB::transaction(function () use ($validated) {
            $user = User::where('email', $validated['email'])->lockForUpdate()->first();

            if (! $user || ! Hash::check($this->passwordForHashing($validated['password']), $user->password)) {
                return response()->json([
                    'status' => 'invalid',
                    'message' => 'Wrong email or password',
                ], 401);
            }

            return $this->issueToken($user, 200);
        }, 3);
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }
    }

    private function issueToken(User $user, int $status): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'token' => $user->createToken('api-token')->plainTextToken,
            'id' => $user->id,
            'fio' => $user->fio,
        ], $status);
    }

    private function passwordForHashing(string $password): string
    {
        // Keep existing bcrypt hashes usable and avoid truncating passwords at 72 bytes.
        if (strlen($password) > 72 || str_contains($password, "\0") || str_starts_with($password, self::PASSWORD_PREFIX)) {
            return self::PASSWORD_PREFIX.base64_encode(hash('sha384', $password, true));
        }

        return $password;
    }

    public function signout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'status' => 'success',
        ], 200);
    }
}
