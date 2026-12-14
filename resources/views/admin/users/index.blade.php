@extends('layouts.admin')
@section('title', 'Пользователи')
@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Аккаунты</div>
            <h1 class="heading">Пользователи</h1>
            <p class="subheading">Активные аккаунты и возможность восстановить удалённые.</p>
            <a class="subtle-action" href="{{ route('admin.users.create') }}">+ Добавить пользователя, отзыв или оценку</a>
        </div>
        <nav class="actions" aria-label="Статус аккаунта"><a class="btn {{ request()->boolean('deleted') ? 'secondary' : '' }}"
                href="{{ route('admin.users.index') }}"
                @if (!request()->boolean('deleted')) aria-current="page" @endif>Активные</a><a
                class="btn {{ request()->boolean('deleted') ? '' : 'secondary' }}"
                href="{{ route('admin.users.index', ['deleted' => 1]) }}"
                @if (request()->boolean('deleted')) aria-current="page" @endif>Удалённые</a></nav>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Пользователь</th>
                    <th>Email</th>
                    <th>Дата рождения</th>
                    <th>Пол</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><strong>{{ $user->fio }}</strong></td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->birthday?->format('d.m.Y') ?? '—' }}</td>
                        <td>{{ $user->gender?->name ?? '—' }}</td>
                        <td>
                            @if ($user->trashed())
                            <span class="badge">Удалён</span>@else<span class="badge ok">Активен</span>
                            @endif
                        </td>
                        <td>
                            @if ($user->trashed())
                                <form method="post" action="{{ route('admin.users.restore', $user->id) }}">@csrf
                                @method('PATCH')<button class="btn small">Восстановить</button></form>@else<form
                                    method="post" action="{{ route('admin.users.destroy', $user) }}"
                                    onsubmit="return confirm('Удалить пользователя? Его можно будет восстановить.')">@csrf
                                    @method('DELETE')<button class="btn danger small">Удалить</button></form>
                            @endif
                        </td>
                </tr>@empty<tr>
                        <td colspan="6" class="muted">Пользователей пока нет.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>{{ $users->links('admin.partials.pagination') }}
@endsection
