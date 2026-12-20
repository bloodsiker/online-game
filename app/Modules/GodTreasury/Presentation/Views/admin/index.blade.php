@extends('admin.layout.base')

@section('title')
    Сокровищница богов
@endsection

@section('body')
    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="row">
        <div class="col-md-12">
            <section class="card mb-4">
                <header class="card-header"><h2 class="card-title">Карты</h2></header>
                <div class="card-body">
                    <p class="text-muted">
                        Каждая карта — отдельное подземелье, нарисованное в редакторе карт (подземелье лучше выключить, чтобы в него
                        не входили обычным путём). При открытии руны игрок попадает на случайную включённую карту её редкости.
                    </p>
                    <div class="mb-3">
                        <a href="{{ route('admin.god_treasury.map.create') }}" class="btn btn-primary btn-sm">Добавить карту</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-none">
                            <thead>
                            <tr>
                                <th width="50">ID</th>
                                <th>Редкость руны</th>
                                <th>Подземелье</th>
                                <th>Дверь в зал</th>
                                <th width="90">Печатей</th>
                                <th width="90">Включена</th>
                                <th width="90"></th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($maps as $map)
                                <tr>
                                    <td>{{ $map->id }}</td>
                                    <td>{{ $map->tier?->rune?->name }}</td>
                                    <td>#{{ $map->dungeon_id }} {{ $map->dungeon?->getTranslation('name', 'ru') }}</td>
                                    <td>#{{ $map->door_location_id }} {{ $map->door?->getTranslation('name', 'ru') }}</td>
                                    <td>{{ $map->slots_count }}</td>
                                    <td>{!! $map->is_active ? '<span class="text-success">да</span>' : '<span class="text-muted">нет</span>' !!}</td>
                                    <td><a href="{{ route('admin.god_treasury.map.edit', $map) }}" class="btn btn-default btn-sm">Изменить</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Карт пока нет.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="card">
                <header class="card-header"><h2 class="card-title">Настройки</h2></header>
                <div class="card-body">
                    <form action="{{ route('admin.god_treasury.settings') }}" method="post">
                        {{ csrf_field() }}
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label">ID клетки общего зала (если у редкости нет своего)</label>
                                    <input type="number" class="form-control" name="hall_location_id" required
                                           value="{{ old('hall_location_id', $settings?->hall_location_id) }}">
                                    <small class="form-text text-muted">
                                        @if($hall) {{ $hall->getTranslation('name', 'ru') }}, подземелье #{{ $hall->dungeon_id }} @endif
                                        Зал лежит в своём подземелье, не в подземелье карты.
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label">ID предмета «Искра»</label>
                                    <input type="number" class="form-control" name="spark_share_item_id" required
                                           value="{{ old('spark_share_item_id', $settings?->spark_share_item_id) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label">Продление из сундука, сек</label>
                                    <input type="number" class="form-control" name="extension_seconds" min="0" required
                                           value="{{ old('extension_seconds', $settings?->extension_seconds ?? 30) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label">Шанс продления, %</label>
                                    <input type="number" class="form-control" name="extension_chance_percent" min="0" max="100" required
                                           value="{{ old('extension_chance_percent', $settings?->extension_chance_percent ?? 20) }}">
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered mb-3">
                                <thead>
                                <tr>
                                    <th>Редкость руны</th>
                                    <th>Искр на зарядку</th>
                                    <th>Поиск ключей, сек</th>
                                    <th>Время в зале, сек</th>
                                    <th>Сундуков</th>
                                    <th>Клетка зала (ID)</th>
                                    <th>Карт</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($tiers as $tier)
                                    <tr>
                                        <td>{{ $tier->rune?->name }}</td>
                                        @foreach(['spark_cost' => 1, 'keys_phase_seconds' => 60, 'hall_seconds' => 10, 'chest_count' => 1] as $field => $min)
                                            <td><input type="number" class="form-control" min="{{ $min }}" required
                                                       name="tiers[{{ $tier->id }}][{{ $field }}]" value="{{ old("tiers.{$tier->id}.{$field}", $tier->{$field}) }}"></td>
                                        @endforeach
                                        <td><input type="number" class="form-control" name="tiers[{{ $tier->id }}][hall_location_id]" placeholder="общий"
                                                   value="{{ old("tiers.{$tier->id}.hall_location_id", $tier->hall_location_id) }}"></td>
                                        <td>{{ $maps->where('tier_id', $tier->id)->where('is_active', true)->count() }} вкл. / {{ $maps->where('tier_id', $tier->id)->count() }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button class="btn btn-primary">Сохранить настройки</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
