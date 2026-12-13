@extends('admin.layout.base')

@section('title')
    Способности боссов
@endsection

@section('body')
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <div class="mb-3">
                        <a href="{{ route('admin.boss_ability.create') }}" class="btn btn-primary btn-sm">Добавить способность</a>
                    </div>
                    <p class="text-muted">
                        Справочник задаёт название, описание, иконку и пресет конфига. Поведение определяет тип механики.
                        У босса остаются триггеры, приоритет и только те ключи конфига, которые отличаются от пресета.
                    </p>

                    <form method="get" action="{{ route('admin.boss_abilities') }}" class="mb-3">
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Поиск</label>
                                    <input class="form-control" name="q" value="{{ $filters['q'] }}" placeholder="Название или slug">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Тип механики</label>
                                    <select class="form-control" name="type">
                                        <option value="">Все типы</option>
                                        @foreach($types as $type)
                                            <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->getLabel() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="form-group">
                                    <button class="btn btn-primary btn-sm">Фильтровать</button>
                                    <a href="{{ route('admin.boss_abilities') }}" class="btn btn-default btn-sm">Сбросить</a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-none">
                            <thead>
                            <tr>
                                <th width="50">ID</th>
                                <th width="70">Иконка</th>
                                <th>Название</th>
                                <th width="190">Тип механики</th>
                                <th>Пресет конфига</th>
                                <th width="90">У боссов</th>
                                <th width="90"></th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($abilities as $ability)
                                <tr style="vertical-align: middle">
                                    <td>{{ $ability->id }}</td>
                                    <td class="text-center">
                                        <img src="{{ $ability->iconUrl() }}" alt="" style="width:48px;height:48px;object-fit:contain;">
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.boss_ability.edit', $ability) }}">{{ $ability->name }}</a>
                                        <div class="small text-muted">{{ $ability->slug }}</div>
                                    </td>
                                    <td>{{ $ability->mechanic_type->getIcon() }} {{ $ability->mechanic_type->getLabel() }}</td>
                                    <td><code>{{ $ability->default_config ? json_encode($ability->default_config, JSON_UNESCAPED_UNICODE) : '—' }}</code></td>
                                    <td class="text-center">{{ $ability->mechanics_count }}</td>
                                    <td><a href="{{ route('admin.boss_ability.edit', $ability) }}" class="btn btn-xs btn-primary">Изменить</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Способностей нет</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
