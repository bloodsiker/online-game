@extends('admin.layout.base')

@section('title')
    {{ $map ? 'Карта сокровищницы #'.$map->id : 'Новая карта сокровищницы' }}
@endsection

@section('body')
    @php
        $selfUrl = $map ? route('admin.god_treasury.map.edit', $map) : route('admin.god_treasury.map.create');
        $useSaved = $map !== null && $dungeonId === (int) $map->dungeon_id;
        $seals = $useSaved ? $map->slots->values() : collect();
    @endphp

    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <section class="card mb-4">
                <div class="card-body">
                    <p><a href="{{ route('admin.god_treasury') }}">← К списку карт</a></p>

                    <form method="get" action="{{ $selfUrl }}" class="mb-4">
                        <label class="col-form-label">Подземелье карты</label>
                        <div class="d-flex" style="gap: 8px">
                            <select class="form-control" name="dungeon_id" required>
                                <option value="">— выберите —</option>
                                @foreach($dungeons as $dungeon)
                                    <option value="{{ $dungeon->id }}" @selected($dungeonId === (int) $dungeon->id)>#{{ $dungeon->id }} {{ $dungeon->getTranslation('name', 'ru') }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-default">Выбрать</button>
                        </div>
                        <small class="form-text text-muted">После выбора подземелья ниже появятся его клетки.</small>
                    </form>

                    @if($dungeonId !== null)
                        @if($cells->isEmpty())
                            <div class="alert alert-warning">В этом подземелье нет клеток.</div>
                        @else
                            <form method="post" action="{{ $map ? route('admin.god_treasury.map.update', $map) : route('admin.god_treasury.map.store') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="dungeon_id" value="{{ $dungeonId }}">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="col-form-label">Редкость руны</label>
                                            <select class="form-control" name="tier_id" required>
                                                @foreach($tiers as $tier)
                                                    <option value="{{ $tier->id }}" @selected((int) old('tier_id', $map?->tier_id) === (int) $tier->id)>{{ $tier->rune?->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="col-form-label">Клетка двери в зал</label>
                                            <select class="form-control" name="door_location_id" required>
                                                @foreach($cells as $cell)
                                                    <option value="{{ $cell->id }}" @selected((int) old('door_location_id', $useSaved ? $map->door_location_id : null) === (int) $cell->id)>#{{ $cell->id }} {{ $cell->getTranslation('name', 'ru') }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-form-label">Стартовая клетка</label>
                                    <select class="form-control" name="start_location_id">
                                        <option value="">— случайная клетка —</option>
                                        @foreach($cells as $cell)
                                            <option value="{{ $cell->id }}" @selected((int) old('start_location_id', $useSaved ? $map->start_location_id : null) === (int) $cell->id)>#{{ $cell->id }} {{ $cell->getTranslation('name', 'ru') }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <h4>Печати ({{ $sealCount }} — по числу ключей)</h4>
                                <table class="table table-bordered">
                                    <thead><tr><th>Клетка</th><th>Название (рус.)</th><th>Название (укр.)</th></tr></thead>
                                    <tbody>
                                    @for($i = 0; $i < $sealCount; $i++)
                                        @php $seal = $seals->get($i); $name = (array) ($seal?->name ?? []); @endphp
                                        <tr>
                                            <td>
                                                <select class="form-control" name="seals[{{ $i }}][location_id]" required>
                                                    @foreach($cells as $cell)
                                                        <option value="{{ $cell->id }}" @selected((int) old("seals.$i.location_id", $seal?->location_id) === (int) $cell->id)>#{{ $cell->id }} {{ $cell->getTranslation('name', 'ru') }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td><input class="form-control" name="seals[{{ $i }}][name_ru]" maxlength="100" required value="{{ old("seals.$i.name_ru", $name['ru'] ?? '') }}"></td>
                                            <td><input class="form-control" name="seals[{{ $i }}][name_uk]" maxlength="100" value="{{ old("seals.$i.name_uk", $name['uk'] ?? '') }}"></td>
                                        </tr>
                                    @endfor
                                    </tbody>
                                </table>

                                <div class="checkbox-custom checkbox-default mb-3">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" id="map-active" name="is_active" value="1" @checked(old('is_active', $map?->is_active ?? true))>
                                    <label for="map-active">Карта включена (может выпасть при открытии руны)</label>
                                </div>
                                <button class="btn btn-primary">{{ $map ? 'Сохранить' : 'Добавить карту' }}</button>
                            </form>
                        @endif
                    @endif

                    @if($map)
                        <form method="post" action="{{ route('admin.god_treasury.map.delete', $map) }}" class="mt-4"
                              onsubmit="return confirm('Удалить карту сокровищницы? Само подземелье останется.')">
                            {{ csrf_field() }}
                            <button class="btn btn-danger btn-sm">Удалить карту</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
