@extends('admin.layout.base')

@section('title')
    Сделки игроков
@endsection

@php
    $statusLabels = ['completed' => ['Завершена', 'bg-success'], 'cancelled' => ['Отменена', 'bg-secondary'], 'pending' => ['Приглашение', 'bg-info'], 'active' => ['Идёт', 'bg-warning']];
@endphp

@section('body')
    <section class="card">
        <div class="card-body">
            <form method="get" action="{{ route('admin.player_trades.index') }}" class="mb-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label">Игрок</label>
                        <input type="text" name="user" class="form-control" value="{{ $filters->user }}" placeholder="Ник любой стороны">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label">Предмет</label>
                        <input type="text" name="item" class="form-control" value="{{ $filters->item }}" placeholder="Название предмета">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label">Статус</label>
                        <select name="status" class="form-control">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($filters->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-6 d-flex gap-2 justify-content-end">
                        <a href="{{ route('admin.player_trades.index') }}" class="btn btn-default">Сбросить</a>
                        <button type="submit" class="btn btn-primary"><i class="bx bx-filter-alt"></i> Фильтровать</button>
                    </div>
                </div>
                @if($filters->tradeId)
                    <div class="mt-2 small text-muted">Показана сделка #{{ $filters->tradeId }}</div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                    <tr>
                        <th width="70">#</th>
                        <th width="130">Время</th>
                        <th>Отдал первый</th>
                        <th>Отдал второй</th>
                        <th width="110">Статус</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($trades as $trade)
                        @php [$label, $badge] = $statusLabels[$trade->status] ?? [$trade->status, 'bg-secondary']; @endphp
                        <tr style="vertical-align: top">
                            <td class="text-muted">{{ $trade->id }}</td>
                            <td class="text-nowrap small">
                                @php $at = $trade->completed_at ?? $trade->updated_at; @endphp
                                <span title="{{ $at?->format('d.m.Y H:i:s') }}">{{ $at?->format('d.m.Y H:i') }}</span>
                            </td>
                            @foreach($sides[$trade->id] as $side)
                                <td>
                                    <div class="mb-1">
                                        <b>{{ $side->giver?->name ?? '—' }}</b>
                                        <i class="bx bx-right-arrow-alt text-muted" aria-hidden="true"></i>
                                        {{ $side->receiver?->name ?? '—' }}
                                    </div>
                                    @if($side->isEmpty())
                                        <span class="text-muted small">ничего</span>
                                    @endif
                                    @foreach($side->items as $log)
                                        @php $rarity = $log->shareItem?->rarity; @endphp
                                        <div class="small">
                                            @if($log->share_item_id)
                                                <a href="{{ route('admin.item.info', $log->share_item_id) }}" @if($rarity) style="color: {{ $rarity->color() }}" @endif>{{ $log->item_name }}</a>
                                            @else
                                                {{ $log->item_name }}
                                            @endif
                                            @if($log->upgrade_lvl > 0)<span class="badge bg-info">+{{ $log->upgrade_lvl }}</span>@endif
                                            @if($log->count > 1)<span class="text-muted">× {{ number_format($log->count, 0, ',', ' ') }}</span>@endif
                                        </div>
                                    @endforeach
                                    @if($side->money > 0)
                                        <div class="small"><i class="bx bx-coin-stack text-warning" aria-hidden="true"></i> {{ number_format($side->money, 0, ',', ' ') }} монет</div>
                                    @endif
                                    @if($side->lostItems > 0)
                                        <div class="small text-muted" title="Сделка прошла до появления лога; ячейка рюкзака уже слита или удалена">
                                            + {{ $side->lostItems }} {{ trans_choice('предмет|предмета|предметов', $side->lostItems) }} не восстановить
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                            <td><span class="badge {{ $badge }}">{{ $label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Сделок по этим фильтрам нет</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $trades->onEachSide(2)->links('admin.pagination') }}</div>
        </div>
    </section>
@endsection
