@extends('admin.layout.base')

@section('title', 'Праздничные подарки')

@section('body')
    <p>
        <a class="btn btn-sm btn-primary" href="{{ route('admin.holiday_gifts.index') }}">Новый праздник</a>
        <a class="btn btn-sm btn-default" href="{{ route('admin.item.create') }}">Создать предмет</a>
        <a class="btn btn-sm btn-default" href="{{ route('admin.structures') }}">Управление структурами</a>
    </p>

    @if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-3">
            <div class="list-group mb-3">
                @foreach($campaigns as $entry)
                    <a class="list-group-item {{ $entry->id === $campaign?->id ? 'active' : '' }}" href="{{ route('admin.holiday_gifts.edit', $entry) }}">{{ $entry->name }}</a>
                @endforeach
            </div>
        </div>
        <div class="col-lg-9">
            <section class="card">
                <div class="card-body">
                    <form method="post" action="{{ $campaign ? route('admin.holiday_gifts.update', $campaign) : route('admin.holiday_gifts.store') }}">
                        @csrf
                        <label for="holiday-name">Название</label>
                        <input id="holiday-name" class="form-control mb-3" name="name" maxlength="255" value="{{ old('name', $campaign?->name) }}" required>
                        <label for="holiday-description">Описание</label>
                        <textarea id="holiday-description" class="form-control mb-3" name="description" maxlength="8000">{{ old('description', $campaign?->description) }}</textarea>
                        <p class="text-muted">Часовой пояс сервера: {{ config('app.timezone') }}. Дата открытия общая для всех подарков праздника и применяется к уже выданным закрытым подаркам.</p>
                        <div class="row">
                            @foreach(['starts_at' => 'Начало выдачи', 'ends_at' => 'Конец выдачи', 'opens_at' => 'Можно открыть с'] as $field => $label)
                                <div class="col-md-4 mb-3">
                                    <label for="holiday-{{ $field }}">{{ $label }}</label>
                                    <input id="holiday-{{ $field }}" class="form-control" type="datetime-local" name="{{ $field }}"
                                           value="{{ old($field, $campaign?->{$field}?->format('Y-m-d\TH:i')) }}" required>
                                </div>
                            @endforeach
                        </div>
                        <label for="holiday-options">Варианты подарков</label>
                        <select id="holiday-options" name="options[]" class="form-control mb-3" size="5" multiple>
                            @foreach($gifts as $gift)
                                <option value="{{ $gift->id }}" @selected(in_array($gift->id, (array) old('options', $options)))>[{{ $gift->id }}] {{ $gift->name }}</option>
                            @endforeach
                        </select>
                        @if($campaign)
                            <ul>
                                @foreach($campaign->options as $gift)
                                    <li><a href="{{ route('admin.item.info', $gift) }}#tab-holiday-contents">{{ $gift->name }} — содержимое</a></li>
                                @endforeach
                            </ul>
                        @endif
                        <label for="holiday-points">Точки выдачи</label>
                        <select id="holiday-points" name="points[]" class="form-control mb-3" size="5" multiple>
                            @foreach($structures as $point)
                                <option value="{{ $point->id }}" @selected(in_array($point->id, (array) old('points', $points)))>
                                    [{{ $point->id }}] {{ $point->name }} — {{ $point->location?->name ?? $point->npc?->name ?? 'место не задано' }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="enabled" value="0">
                        <label class="d-block mb-3">
                            <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $campaign?->enabled))>
                            Включить выдачу
                        </label>
                        <button class="btn btn-primary" type="submit">Сохранить</button>
                    </form>
                </div>
            </section>

            @if($claims)
                <section class="card mt-3">
                    <header class="card-header"><h2 class="card-title">История выдачи</h2></header>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Игрок</th><th>Подарок</th><th>Точка №</th><th>Получен</th><th>Открыт</th></tr></thead>
                                <tbody>
                                    @forelse($claims as $claim)
                                        <tr>
                                            <td>{{ $claim->user?->name }}</td><td>{{ $claim->gift_name }}</td><td>{{ $claim->structure_id ?? '—' }}</td>
                                            <td>{{ $claim->claimed_at->format('d.m.Y H:i') }}</td><td>{{ $claim->opened_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5">Подарки пока не выдавались.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $claims->links('admin.pagination') }}
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
