@php
    $submitted = $errors->getBag($bag)->any();
    $selectedFilm = $submitted ? old('film_id') : null;
    $selectedViewer = $submitted ? old('user_id') : session('new_viewer_id');
@endphp

<div class="field">
    <label for="{{ $bag }}-film">Фильм</label>
    <select class="input" id="{{ $bag }}-film" name="film_id" required
        @error('film_id', $bag) aria-invalid="true" aria-describedby="{{ $bag }}-film-error" @enderror>
        <option value="">Выберите фильм</option>
        @foreach ($films as $film)
            <option value="{{ $film->id }}" @selected($selectedFilm == $film->id)>
                {{ $film->name }} ({{ $film->year_of_issue }})
            </option>
        @endforeach
    </select>
    @error('film_id', $bag)
        <p class="field-error" id="{{ $bag }}-film-error" role="alert">{{ $message }}</p>
    @enderror
</div>

<div class="field">
    <label for="{{ $bag }}-viewer">Пользователь</label>
    <select class="input" id="{{ $bag }}-viewer" name="user_id" required
        @error('user_id', $bag) aria-invalid="true" aria-describedby="{{ $bag }}-viewer-error" @enderror>
        <option value="">Выберите пользователя</option>
        @foreach ($viewers as $viewer)
            <option value="{{ $viewer->id }}" @selected($selectedViewer == $viewer->id)>
                {{ $viewer->fio }} · {{ $viewer->email }}
            </option>
        @endforeach
    </select>
    @error('user_id', $bag)
        <p class="field-error" id="{{ $bag }}-viewer-error" role="alert">{{ $message }}</p>
    @enderror
</div>
