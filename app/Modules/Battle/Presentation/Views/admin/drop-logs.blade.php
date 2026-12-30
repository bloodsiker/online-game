@extends('admin.layout.base')

@section('title')
    Дроп с монстров
@endsection

@section('body')
    <div class="adm-stats mb-4">
        <div class="adm-stat">
            <div class="adm-stat__icon"><i class="bx bx-package"></i></div>
            <div class="adm-stat__body">
                <div class="adm-stat__label">Выпадений</div>
                <div class="adm-stat__value">{{ number_format($summary->drops, 0, ',', ' ') }}</div>
                <div class="adm-stat__hint">{{ $periods[$filters->period] }}</div>
            </div>
        </div>
        <div class="adm-stat">
            <div class="adm-stat__icon"><i class="bx bx-layer"></i></div>
            <div class="adm-stat__body">
                <div class="adm-stat__label">Предметов всего</div>
                <div class="adm-stat__value">{{ number_format($summary->items, 0, ',', ' ') }}</div>
                <div class="adm-stat__hint">с учётом количества</div>
            </div>
        </div>
        <div class="adm-stat adm-stat--danger">
            <div class="adm-stat__icon"><i class="bx bx-meteor"></i></div>
            <div class="adm-stat__body">
                <div class="adm-stat__label">С боссов</div>
                <div class="adm-stat__value">{{ number_format($summary->bossDrops, 0, ',', ' ') }}</div>
                <div class="adm-stat__hint">включая клановых</div>
            </div>
        </div>
        <div class="adm-stat adm-stat--success">
            <div class="adm-stat__icon"><i class="bx bx-user"></i></div>
            <div class="adm-stat__body">
                <div class="adm-stat__label">Получателей</div>
                <div class="adm-stat__value">{{ number_format($summary->players, 0, ',', ' ') }}</div>
                <div class="adm-stat__hint">разных игроков</div>
            </div>
        </div>
    </div>

    <section class="card">
        <div class="card-body">
            <form method="get" action="{{ route('admin.drop_logs.index') }}" class="adm-filters mb-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label">Предмет</label>
                        <input type="text" name="item" class="form-control" value="{{ $filters->item }}" placeholder="Название предмета">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label">Игрок</label>
                        <input type="text" name="user" class="form-control" value="{{ $filters->user }}" placeholder="Ник">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label">Монстр</label>
                        <input type="text" name="monster" class="form-control" value="{{ $filters->monster }}" placeholder="Имя монстра">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label">Редкость</label>
                        <select name="rarity" class="form-control">
                            <option value="">Любая</option>
                            @foreach($rarities as $rarity)
                                <option value="{{ $rarity->value }}" @selected($filters->rarity === $rarity)>{{ $rarity->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1 col-sm-6">
                        <label class="form-label">Куда</label>
                        <select name="delivery" class="form-control">
                            <option value="">Все</option>
                            @foreach($deliveries as $delivery)
                                <option value="{{ $delivery->value }}" @selected($filters->delivery === $delivery)>{{ $delivery->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label">Период</label>
                        <select name="period" class="form-control">
                            @foreach($periods as $value => $label)
                                <option value="{{ $value }}" @selected($filters->period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="boss" value="1" id="drop-boss" @checked($filters->bossOnly)>
                        <label class="form-check-label" for="drop-boss">Только боссы</label>
                    </div>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('admin.drop_logs.index') }}" class="btn btn-default">Сбросить</a>
                        <button type="submit" class="btn btn-primary"><i class="bx bx-filter-alt"></i> Фильтровать</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                    <tr>
                        <th>Время</th>
                        <th>Предмет</th>
                        <th class="text-end">Кол-во</th>
                        <th>Монстр</th>
                        <th>Игрок</th>
                        <th>Куда / судьба</th>
                        <th class="text-end">Шанс</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($logs as $log)
                        @php $rarity = $log->shareItem?->rarity; @endphp
                        <tr>
                            <td class="text-nowrap">
                                <span title="{{ $log->created_at?->format('d.m.Y H:i:s') }}">{{ $log->created_at?->format('d.m H:i') }}</span>
                            </td>
                            <td>
                                @if($log->share_item_id)
                                    <a href="{{ route('admin.item.info', $log->share_item_id) }}" @if($rarity) style="color: {{ $rarity->color() }}" title="{{ $rarity->label() }}" @endif>{{ $log->item_name }}</a>
                                @else
                                    {{ $log->item_name ?? '—' }}
                                @endif
                            </td>
                            <td class="text-end">{{ $log->count }}</td>
                            <td>
                                @if($log->is_boss)
                                    <span class="badge bg-danger me-1">босс</span>
                                @endif
                                @if($log->monster_id)
                                    <a href="{{ route('admin.monster.info', $log->monster_id) }}">{{ $log->monster_name }}</a>
                                @else
                                    {{ $log->monster_name ?? '—' }}
                                @endif
                            </td>
                            <td>
                                @if($log->user?->player_id)
                                    <a href="{{ route('admin.player.info', $log->user->player_id) }}">{{ $log->user->name }}</a>
                                @else
                                    {{ $log->user?->name ?? '—' }}
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary">{{ $log->delivery->label() }}</span>
                                @if($log->picked_up_at)
                                    <div class="small text-muted mt-1" title="{{ $log->picked_up_at->format('d.m.Y H:i:s') }}">
                                        <i class="bx bx-check" aria-hidden="true"></i>
                                        Поднял {{ $log->pickedUpBy?->name ?? '—' }}, {{ $log->picked_up_at->format('H:i') }}
                                        @if($log->picked_up_by_user_id !== $log->user_id)
                                            <span class="badge bg-warning ms-1" title="Поднял не тот, кому выпало">другой игрок</span>
                                        @endif
                                    </div>
                                @elseif($fates->has($log->id))
                                    <div class="small text-muted mt-1">{{ $fates[$log->id] }}</div>
                                @endif
                            </td>
                            <td class="text-end text-muted">{{ $log->drop_chance !== null ? rtrim(rtrim(number_format($log->drop_chance, 3, ',', ''), '0'), ',') . '%' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Дропа по этим фильтрам нет</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $logs->onEachSide(2)->links('admin.pagination') }}</div>
        </div>
    </section>
@endsection
