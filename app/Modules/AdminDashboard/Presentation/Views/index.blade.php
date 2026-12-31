@extends('admin.layout.base')

@section('title')
    Дашборд
@endsection

@php
    $rarityLabels = collect(\App\Modules\Share\Domain\Enums\ItemRarity::cases())->mapWithKeys(fn ($rarity) => [$rarity->value => $rarity]);
    $fmt = fn (int|float $value): string => number_format($value, 0, ',', ' ');
@endphp

@section('body')

    {{-- 6. Быстрые действия --}}
    <div class="adm-quick mb-4">
        <form method="get" action="{{ route('admin.players') }}" class="adm-quick__search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <input type="search" name="q" placeholder="Найти игрока по нику или email" aria-label="Найти игрока">
        </form>
        <div class="adm-quick__actions">
            @if(Route::has('admin.news.create'))
                <a href="{{ route('admin.news.create') }}" class="btn btn-default"><i class="bx bx-news"></i> Новость</a>
            @endif
            @if(Route::has('admin.post.send'))
                <a href="{{ route('admin.post.send') }}" class="btn btn-default"><i class="bx bx-envelope"></i> Письмо</a>
            @endif
            @if(Route::has('admin.drop_logs.index'))
                <a href="{{ route('admin.drop_logs.index') }}" class="btn btn-default"><i class="bx bx-package"></i> Лог дропа</a>
            @endif
            <a href="{{ route('admin.dashboard', ['fresh' => 1]) }}" class="btn btn-default" title="Экономика и графики кешируются на 5 минут">
                <i class="bx bx-refresh"></i> Обновить
            </a>
        </div>
        <div class="adm-quick__meta">Экономика и графики: {{ $generatedAt->format('H:i') }}</div>
    </div>

    {{-- 1. Плитки --}}
    <div class="adm-stats mb-4">
        @foreach($tiles as $tile)
            @include('admin-dashboard::partials.tile', ['tile' => $tile])
        @endforeach
    </div>

    {{-- 2. Требует реакции --}}
    <h3 class="adm-section-title">Требует реакции</h3>
    <div class="adm-alerts mb-4">
        @foreach($alerts as $alert)
            <div class="adm-alert adm-alert--{{ $alert->level }}">
                <div class="adm-alert__head">
                    <span class="adm-alert__icon"><i class="bx {{ $alert->icon }}" aria-hidden="true"></i></span>
                    <span class="adm-alert__title">{{ $alert->title }}</span>
                    <span class="adm-alert__count" aria-label="Количество">{{ $alert->count }}</span>
                </div>
                @if($alert->details->isEmpty())
                    <p class="adm-alert__empty"><i class="bx bx-check-circle" aria-hidden="true"></i> {{ $alert->emptyText }}</p>
                @else
                    <ul class="adm-alert__list">
                        @foreach($alert->details as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                @endif
                @if($alert->url && $alert->count > 0)
                    <a href="{{ $alert->url }}" class="adm-alert__link">Открыть раздел <i class="bx bx-right-arrow-alt"></i></a>
                @endif
            </div>
        @endforeach
    </div>

    {{-- 5. Графики активности --}}
    <h3 class="adm-section-title">Активность за 14 дней</h3>
    <div class="adm-grid adm-grid--2 mb-4">
        @foreach($activityCharts as $series)
            <section class="card mb-0"><div class="card-body">@include('admin-dashboard::partials.bar-chart', ['series' => $series])</div></section>
        @endforeach
    </div>

    {{-- 3. Живой мир --}}
    <h3 class="adm-section-title">Живой мир</h3>
    <div class="adm-grid adm-grid--2 mb-4">
        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-calendar-event"></i> События и акции</h2></header>
            <div class="card-body">
                @forelse($worldEvents as $event)
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title">{{ $event['title'] }}</div>
                            <div class="adm-row__meta">{{ $event['meta'] }}</div>
                            @if($event['progress'] !== null)
                                <div class="adm-progress" role="progressbar" aria-valuenow="{{ $event['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <span style="width: {{ $event['progress'] }}%"></span>
                                </div>
                            @endif
                        </div>
                        @if($event['progress'] !== null)
                            <span class="adm-row__value">{{ $event['progress'] }}%</span>
                        @endif
                    </div>
                @empty
                    <p class="adm-empty">Мировых событий сейчас нет</p>
                @endforelse

                @foreach($campaigns as $campaign)
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title">{{ $campaign['title'] }}</div>
                            <div class="adm-row__meta">{{ $campaign['meta'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        @if($festival)
            <section class="card mb-0 adm-festival">
                <header class="card-header">
                    <h2 class="card-title"><i class="bx bx-sun"></i> Фестиваль в катакомбах #{{ $festival->id }}</h2>
                    <p class="card-subtitle">
                        {{ $festival->stage }} · {{ $festival->deadline }}
                        @if(! $festival->isActive && $festival->winner) · победа: {{ $festival->winner }}@endif
                    </p>
                </header>
                <div class="card-body">
                    <div class="adm-festival__sides">
                        <div class="adm-festival__side adm-festival__side--light">
                            <span class="adm-festival__label">☀ Свет</span>
                            <span class="adm-festival__points">{{ $fmt($festival->lightPoints) }}</span>
                            <span class="adm-festival__players">{{ $festival->lightPlayers }} игр. · {{ $festival->lightShare() }}%</span>
                        </div>
                        <div class="adm-festival__side adm-festival__side--dark">
                            <span class="adm-festival__label">☾ Тьма</span>
                            <span class="adm-festival__points">{{ $fmt($festival->darkPoints) }}</span>
                            <span class="adm-festival__players">{{ $festival->darkPlayers }} игр. · {{ 100 - $festival->lightShare() }}%</span>
                        </div>
                    </div>
                    <div class="adm-duel" role="img" aria-label="Свет {{ $festival->lightShare() }}%, Тьма {{ 100 - $festival->lightShare() }}%">
                        <span class="adm-duel__light" style="width: {{ $festival->lightShare() }}%"></span>
                        <span class="adm-duel__dark"></span>
                    </div>

                    <div class="adm-festival__tops">
                        @foreach(['Свет' => $festival->topLight, 'Тьма' => $festival->topDark] as $sideName => $topList)
                            <div>
                                <div class="adm-subhead">Больше всех сдали · {{ $sideName }}</div>
                                @forelse($topList as $index => $row)
                                    <div class="adm-row adm-row--compact">
                                        <div class="adm-row__main"><div class="adm-row__title">{{ $index + 1 }}. {{ $row['name'] }}</div></div>
                                        <span class="adm-row__value">{{ $fmt($row['points']) }}</span>
                                    </div>
                                @empty
                                    <p class="adm-empty">Пока никто не сдавал</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="card mb-0">
            <header class="card-header">
                <h2 class="card-title"><i class="bx bx-meteor"></i> Боссы и дроп за сутки</h2>
                <p class="card-subtitle">убито боссов: {{ $bossKillsCount }} · выпадений: {{ $fmt($dropsCount) }}</p>
            </header>
            <div class="card-body">
                @forelse($bossKills as $kill)
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title">{{ $kill['monster'] }}</div>
                            <div class="adm-row__meta">{{ $kill['player'] }} · {{ $kill['turns'] }} ход. · {{ $kill['ago'] }}</div>
                        </div>
                    </div>
                @empty
                    <p class="adm-empty">За сутки боссов не убивали</p>
                @endforelse

                <div class="adm-subhead">Заметный дроп</div>
                @forelse($notableDrops as $drop)
                    @php $rarity = $drop['rarity'] !== null ? $rarityLabels->get($drop['rarity']) : null; @endphp
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title" @if($rarity) style="color: {{ $rarity->color() }}" title="{{ $rarity->label() }}" @endif>
                                {{ $drop['item'] }}@if($drop['count'] > 1) <span class="text-muted">×{{ $drop['count'] }}</span>@endif
                            </div>
                            <div class="adm-row__meta">
                                @if($drop['boss'])<span class="badge bg-danger">босс</span>@endif
                                {{ $drop['monster'] }} → {{ $drop['player'] }} · {{ $drop['ago'] }}
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="adm-empty">Редкого дропа и дропа с боссов за сутки не было</p>
                @endforelse
                @if(Route::has('admin.drop_logs.index'))
                    <a href="{{ route('admin.drop_logs.index') }}" class="adm-alert__link">Весь лог дропа <i class="bx bx-right-arrow-alt"></i></a>
                @endif
            </div>
        </section>

        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-grid-alt"></i> Данжи и погода</h2></header>
            <div class="card-body">
                <div class="adm-minis">
                    <div class="adm-mini"><span class="adm-mini__value">{{ $dungeons->active }}</span><span class="adm-mini__label">идут сейчас</span></div>
                    <div class="adm-mini"><span class="adm-mini__value">{{ $dungeons->finished }}</span><span class="adm-mini__label">пройдено за сутки</span></div>
                    <div class="adm-mini"><span class="adm-mini__value">{{ $dungeons->failed }}</span><span class="adm-mini__label">провалено / брошено</span></div>
                    <div class="adm-mini"><span class="adm-mini__value">{{ $dungeons->clanBossActive }}</span><span class="adm-mini__label">клановых боссов</span></div>
                </div>

                <div class="adm-subhead">Рекорды недели</div>
                @forelse($dungeons->records as $record)
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title">{{ $record['player'] }}</div>
                            <div class="adm-row__meta">{{ $record['dungeon'] }}{{ $record['group'] ? ' · группа' : '' }}</div>
                        </div>
                        <span class="adm-row__value">волна {{ $record['wave'] }}</span>
                    </div>
                @empty
                    <p class="adm-empty">Рекордов на этой неделе нет</p>
                @endforelse

                <div class="adm-subhead">Погода</div>
                @forelse($weather as $row)
                    <div class="adm-row adm-row--compact">
                        <div class="adm-row__main"><div class="adm-row__title">{{ $row['map'] }}</div></div>
                        <span class="adm-row__value">{{ $row['weather'] }}@if($row['until'] !== '') <span class="text-muted">до {{ $row['until'] }}</span>@endif</span>
                    </div>
                @empty
                    <p class="adm-empty">Особой погоды нет</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- 4. Экономика --}}
    <h3 class="adm-section-title">Экономика</h3>
    <div class="adm-stats mb-3">
        @foreach($economyTiles as $tile)
            @include('admin-dashboard::partials.tile', ['tile' => $tile])
        @endforeach
    </div>
    <div class="adm-grid adm-grid--3 mb-4">
        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-store"></i> Топ продаж магазинов</h2><p class="card-subtitle">за 7 дней, по количеству</p></header>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Предмет</th><th class="text-end">Шт.</th><th class="text-end">Золото</th></tr></thead>
                    <tbody>
                    @forelse($topShopItems as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td class="text-end">{{ $fmt($row['quantity']) }}</td>
                            <td class="text-end">{{ $fmt($row['gold']) }}@if($row['diamonds'] > 0)<div class="text-muted small">{{ $fmt($row['diamonds']) }} крист.</div>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Покупок не было</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-purchase-tag"></i> Аукцион</h2><p class="card-subtitle">оборот за 7 дней</p></header>
            <div class="card-body">
                <div class="adm-minis">
                    <div class="adm-mini"><span class="adm-mini__value">{{ $fmt($auction->activeLots) }}</span><span class="adm-mini__label">активных лотов</span></div>
                    <div class="adm-mini"><span class="adm-mini__value">{{ $fmt($auction->deals) }}</span><span class="adm-mini__label">сделок</span></div>
                    <div class="adm-mini adm-mini--wide"><span class="adm-mini__value">{{ $fmt($auction->turnover) }}</span><span class="adm-mini__label">оборот, золото</span></div>
                </div>
                <div class="adm-subhead">Самые дорогие сделки</div>
                @forelse($auction->topDeals as $deal)
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title">{{ $deal['item'] }}@if($deal['count'] > 1) <span class="text-muted">×{{ $deal['count'] }}</span>@endif</div>
                            <div class="adm-row__meta">{{ $deal['ago'] }}</div>
                        </div>
                        <span class="adm-row__value">{{ $fmt($deal['price']) }}</span>
                    </div>
                @empty
                    <p class="adm-empty">Сделок за неделю не было</p>
                @endforelse
            </div>
        </section>

        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-diamond"></i> Движение редких предметов</h2><p class="card-subtitle">эпик и выше: продажи, передачи, выбросы за сутки</p></header>
            <div class="card-body">
                @forelse($rareItemMovements as $move)
                    @php $rarity = $rarityLabels->get($move['rarity']); @endphp
                    <div class="adm-row">
                        <div class="adm-row__main">
                            <div class="adm-row__title" @if($rarity) style="color: {{ $rarity->color() }}" title="{{ $rarity->label() }}" @endif>{{ $move['item'] }}</div>
                            <div class="adm-row__meta">{{ $move['user'] }} {{ $move['action'] }}@if($move['target']) → {{ $move['target'] }}@endif · {{ $move['ago'] }}</div>
                        </div>
                    </div>
                @empty
                    <p class="adm-empty">Редкие предметы за сутки не продавали и не передавали</p>
                @endforelse
                @if(Route::has('admin.item_logs'))
                    <a href="{{ route('admin.item_logs') }}" class="adm-alert__link">Лог предметов <i class="bx bx-right-arrow-alt"></i></a>
                @endif
            </div>
        </section>
    </div>

    {{-- 5. Распределение игроков --}}
    <h3 class="adm-section-title">Игроки</h3>
    <div class="adm-grid adm-grid--wide mb-4">
        <section class="card mb-0"><div class="card-body">@include('admin-dashboard::partials.bar-chart', ['series' => $levelDistribution])</div></section>
        <section class="card mb-0">
            <div class="card-body">
                <div class="adm-chart__head"><span class="adm-chart__title">Игроки по расам</span></div>
                @foreach($raceDistribution as $race)
                    <div class="adm-hbar" title="{{ $race['name'] }}: {{ $fmt($race['total']) }} ({{ $race['share'] }}%)">
                        <div class="adm-hbar__label"><span>{{ $race['name'] }}</span><span class="text-muted">{{ $fmt($race['total']) }} · {{ $race['share'] }}%</span></div>
                        <div class="adm-hbar__track"><span style="width: {{ max(1, $race['share']) }}%"></span></div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Последние игроки и бои --}}
    <div class="adm-grid adm-grid--2">
        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-user"></i> Последние онлайн</h2></header>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Игрок</th><th>Раса</th><th>Ур.</th><th>Онлайн</th></tr></thead>
                    <tbody>
                    @forelse($recentPlayers as $user)
                        @php $isOnline = $user->last_online_at && $user->last_online_at->diffInMinutes(now()) <= 5; @endphp
                        <tr>
                            <td>
                                <span class="adm-dot {{ $isOnline ? 'is-online' : '' }}" title="{{ $isOnline ? 'В сети' : 'Не в сети' }}"></span>
                                @if($user->player)
                                    <a href="{{ route('admin.player.info', $user->player->id) }}">{{ $user->name }}</a>
                                @else
                                    {{ $user->name }}
                                @endif
                            </td>
                            <td>{{ $user->player?->race?->name ?? '—' }}</td>
                            <td>{{ $user->player?->lvl ?? '—' }}</td>
                            <td class="text-muted small" title="{{ $user->last_online_at }}">{{ $user->last_online_at?->diffForHumans() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Нет данных</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card mb-0">
            <header class="card-header"><h2 class="card-title"><i class="bx bx-shield-quarter"></i> Последние бои</h2></header>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Локация</th><th>Участники</th><th>Рнд.</th><th>Завершён</th></tr></thead>
                    <tbody>
                    @forelse($recentBattles as $battle)
                        <tr>
                            <td>{{ $battle->location?->name ?? '—' }}</td>
                            <td>
                                @foreach($battle->detailsWithUsers as $detail)
                                    <span class="badge bg-primary">{{ $detail->user?->name ?? '?' }}</span>
                                @endforeach
                                @foreach($battle->detailsWithMonsters as $detail)
                                    <span class="badge bg-danger">{{ $detail->locationMonster?->monster?->name ?? '?' }}</span>
                                @endforeach
                            </td>
                            <td>{{ $battle->rounds }}</td>
                            <td class="text-muted small" title="{{ $battle->updated_at }}">{{ $battle->updated_at?->diffForHumans() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Нет завершённых боёв</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

@endsection
