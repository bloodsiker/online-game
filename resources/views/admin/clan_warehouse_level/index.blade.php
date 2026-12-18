@extends('admin.layout.base')

@section('title', 'Уровни кланового хранилища')

@section('body')
    <section class="card"><div class="card-body">
        <p class="text-muted">
            Члены клана сдают монеты и предметы в разделе «Постройка» кланового хранилища. Когда собраны все ресурсы уровня,
            хранилище клана получает этот уровень, а вместимость становится равной указанной (если она была меньше).
            Уровень 1 — базовое хранилище, он есть у каждого клана (вместимость задаётся у клана, по умолчанию 50).
            Здесь настраиваются уровни со 2-го; строятся по порядку: 2, 3, 4…
        </p>

        @foreach($levels as $level)
            <div class="border rounded p-3 mb-3">
                <form action="{{ route('admin.clan_warehouse_level.update', $level) }}" method="post" class="row align-items-end">
                    @csrf
                    <div class="col-md-2"><label>Уровень</label><input class="form-control" type="number" min="2" name="level" value="{{ $level->level }}" required></div>
                    <div class="col-md-3"><label>Вместимость после постройки</label><input class="form-control" type="number" min="1" name="capacity" value="{{ $level->capacity }}" required></div>
                    <div class="col-md-3"><label>Монеты</label><input class="form-control" type="number" min="0" name="money" value="{{ $level->money }}" required></div>
                    <div class="col-md-4">
                        <button class="btn btn-primary btn-sm">Сохранить</button>
                        <a class="btn btn-danger btn-sm" href="{{ route('admin.clan_warehouse_level.delete', $level) }}" onclick="return confirm('Удалить уровень и его предметы?')">Удалить</a>
                        @if($contributions[$level->level] ?? 0)
                            <span class="text-muted ml-2">Строят / построили кланов: {{ $contributions[$level->level] }}</span>
                        @endif
                    </div>
                </form>
                <div class="mt-3"><b>Предметы:</b>
                    @forelse($level->items as $item)
                        <span class="badge badge-info ml-1">{{ $item->shareItem?->name ?? '#'.$item->share_item_id }} × {{ $item->count }}
                            <a class="text-white" href="{{ route('admin.clan_warehouse_level.item.delete', [$level, $item->id]) }}" onclick="return confirm('Удалить предмет?')">×</a></span>
                    @empty <span class="text-muted">нет</span>
                    @endforelse
                </div>
                <form action="{{ route('admin.clan_warehouse_level.item.add', $level) }}" method="post" class="row align-items-end mt-2">@csrf
                    <div class="col-md-5"><label>Предмет</label><select class="form-control" name="share_item_id" required><option value="">Выберите предмет</option>@foreach($items as $shareItem)<option value="{{ $shareItem->id }}">[{{ $shareItem->id }}] {{ $shareItem->name }}</option>@endforeach</select></div>
                    <div class="col-md-2"><label>Количество</label><input class="form-control" type="number" min="1" name="count" value="1" required></div>
                    <div class="col-md-3"><button class="btn btn-success btn-sm">Добавить / изменить предмет</button></div>
                </form>
            </div>
        @endforeach

        <hr><h5>Добавить уровень</h5>
        <form action="{{ route('admin.clan_warehouse_level.store') }}" method="post" class="row align-items-end">@csrf
            <div class="col-md-2"><label>Уровень</label><input class="form-control" type="number" min="2" name="level" value="{{ max(2, ($levels->max('level') ?? 1) + 1) }}" required></div>
            <div class="col-md-3"><label>Вместимость после постройки</label><input class="form-control" type="number" min="1" name="capacity" required></div>
            <div class="col-md-3"><label>Монеты</label><input class="form-control" type="number" min="0" name="money" value="0" required></div>
            <div class="col-md-2"><button class="btn btn-success btn-sm">Добавить</button></div>
        </form>
    </div></section>
@endsection
