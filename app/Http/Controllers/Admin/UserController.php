<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('gender')
            ->when($request->boolean('deleted'), fn ($query) => $query->onlyTrashed())
            ->orderBy('fio')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'genders' => Gender::orderBy('name')->get(['id', 'name']),
            'films' => Film::orderBy('name')->orderBy('id')->get(['id', 'name', 'year_of_issue']),
            'viewers' => User::orderBy('fio')->orderBy('id')->get(['id', 'fio', 'email']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }

        $data = $request->validateWithBag('viewer', [
            'fio' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:50', 'unique:users,email'],
            'gender_id' => ['required', 'integer', 'exists:genders,id'],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:today'],
            'password' => ['bail', 'required', 'string', 'min:8', function (string $attribute, string $value, \Closure $fail): void {
                if (strlen($value) > 72) {
                    $fail('Пароль должен занимать не более 72 байт.');
                }
            }],
        ], [
            'fio.required' => 'Введите имя пользователя.',
            'fio.max' => 'Имя должно содержать не более 150 символов.',
            'email.required' => 'Введите email.',
            'email.email' => 'Введите корректный email.',
            'email.max' => 'Email должен содержать не более 50 символов.',
            'email.unique' => 'Этот email уже занят.',
            'gender_id.*' => 'Выберите пол пользователя.',
            'birthday.*' => 'Укажите корректную дату рождения.',
            'password.required' => 'Введите пароль.',
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.string' => 'Введите пароль.',
        ]);

        try {
            $viewer = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Этот email уже занят.'])
                ->errorBag('viewer');
        }

        return redirect()->to(route('admin.users.create').'#review-form')
            ->with('new_viewer_id', $viewer->id)
            ->with('success', 'Пользователь создан.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return back()->with('success', 'Пользователь удалён. Его можно восстановить во вкладке «Удалённые».');
    }

    public function restore(string $id): RedirectResponse
    {
        User::onlyTrashed()->findOrFail($id)->restore();

        return back()->with('success', 'Пользователь восстановлен.');
    }
}
