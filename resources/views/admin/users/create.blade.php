@extends('layouts.admin')
@section('title', 'Добавление записей')

@section('content')
    <div class="page-head">
        <h1 class="heading">Добавление записей</h1>
        <a class="text-link" href="{{ route('admin.users.index') }}">← К пользователям</a>
    </div>

    <div class="entry-forms">
        <section class="form-card" aria-labelledby="viewer-heading">
            <h2 id="viewer-heading">Новый пользователь</h2>

            <form method="post" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="field">
                    <label for="fio">Имя или ФИО</label>
                    <input class="input" id="fio" name="fio" value="{{ is_string(old('fio')) ? old('fio') : '' }}" maxlength="150" required
                        @error('fio', 'viewer') aria-invalid="true" aria-describedby="fio-error" @enderror>
                    @error('fio', 'viewer')
                        <p class="field-error" id="fio-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="viewer-email">Email</label>
                    <input class="input" id="viewer-email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}"
                        maxlength="50" autocomplete="off" required
                        @error('email', 'viewer') aria-invalid="true" aria-describedby="viewer-email-error" @enderror>
                    @error('email', 'viewer')
                        <p class="field-error" id="viewer-email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="gender_id">Пол</label>
                    <select class="input" id="gender_id" name="gender_id" required
                        @error('gender_id', 'viewer') aria-invalid="true" aria-describedby="gender-error" @enderror>
                        <option value="">Выберите вариант</option>
                        @foreach ($genders as $gender)
                            <option value="{{ $gender->id }}" @selected(old('gender_id') == $gender->id)>{{ $gender->name }}</option>
                        @endforeach
                    </select>
                    @error('gender_id', 'viewer')
                        <p class="field-error" id="gender-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="birthday">Дата рождения <span class="muted">(необязательно)</span></label>
                    <input class="input" id="birthday" name="birthday" type="date" value="{{ is_string(old('birthday')) ? old('birthday') : '' }}"
                        min="1000-01-01" max="{{ today()->toDateString() }}"
                        @error('birthday', 'viewer') aria-invalid="true" aria-describedby="birthday-error" @enderror>
                    @error('birthday', 'viewer')
                        <p class="field-error" id="birthday-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="viewer-password">Пароль</label>
                    <input class="input" id="viewer-password" name="password" type="password" autocomplete="new-password"
                        minlength="8" maxlength="72" required
                        @error('password', 'viewer') aria-invalid="true" aria-describedby="viewer-password-error" @enderror>
                    @error('password', 'viewer')
                        <p class="field-error" id="viewer-password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button class="btn" type="submit">Создать пользователя</button>
            </form>
        </section>

        <section class="form-card" id="review-form" aria-labelledby="review-heading">
            <h2 id="review-heading">Новый отзыв</h2>

            @if ($films->isEmpty() || $viewers->isEmpty())
                <p>Для отзыва нужен фильм и активный пользователь.</p>
                @if ($films->isEmpty())
                    <a class="text-link" href="{{ route('admin.films.create') }}">Добавить фильм</a>
                @endif
            @else
                <form method="post" action="{{ route('admin.reviews.store') }}">
                    @csrf
                    @include('admin.partials.feedback-target', ['bag' => 'review'])

                    <div class="field">
                        <label for="message">Текст отзыва</label>
                        <textarea class="input" id="message" name="message" rows="5" maxlength="16000" required
                            @error('message', 'review') aria-invalid="true" aria-describedby="message-error" @enderror>{{ is_string(old('message')) ? old('message') : '' }}</textarea>
                        @error('message', 'review')
                            <p class="field-error" id="message-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="btn" type="submit">Добавить отзыв</button>
                </form>
            @endif
        </section>

        <section class="form-card" id="rating-form" aria-labelledby="rating-heading">
            <h2 id="rating-heading">Новая оценка</h2>

            @if ($films->isEmpty() || $viewers->isEmpty())
                <p>Для оценки нужен фильм и активный пользователь.</p>
                @if ($films->isEmpty())
                    <a class="text-link" href="{{ route('admin.films.create') }}">Добавить фильм</a>
                @endif
            @else
                <form method="post" action="{{ route('admin.ratings.store') }}">
                    @csrf
                    @include('admin.partials.feedback-target', ['bag' => 'rating'])

                    <div class="field">
                        <label for="rating-ball">Оценка от 1 до 10</label>
                        <select class="input" id="rating-ball" name="ball" required
                            @error('ball', 'rating') aria-invalid="true" aria-describedby="rating-ball-error" @enderror>
                            <option value="">Выберите оценку</option>
                            @foreach (range(1, 10) as $ball)
                                <option value="{{ $ball }}" @selected(old('ball') == $ball)>{{ $ball }}</option>
                            @endforeach
                        </select>
                        @error('ball', 'rating')
                            <p class="field-error" id="rating-ball-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="btn" type="submit">Сохранить оценку</button>
                </form>
            @endif
        </section>
    </div>
@endsection
