<div class="center">
    <b><a href="" class="location-name">{{ $page->name }}</a></b> @include('weather::label', ['locationId' => $page->locationId]) <span>({{ $page->locationId }})</span>
</div>
@php($trapStuckUntil = auth()->check() ? app(\App\Modules\Location\Application\Services\TrapStuckService::class)->stuckUntilMs(auth()->user()) : null)
@if($trapStuckUntil !== null)
    <span hidden data-trap-stuck-until="{{ $trapStuckUntil }}"></span>
@endif

@if($resumableTrade !== null)
    <div id="location-trade-return" class="center" style="margin:8px 0;" data-expires-at="{{ $resumableTrade->expires_at->toIso8601String() }}">
        <span class="butt1 pointer"><span>
            <button class="butt1 shop" type="button" style="width:171px;" onclick="window.location.href = @js(route('player-trade.show', $resumableTrade->uuid))">{{ __('Вернуться к торговле') }}</button>
        </span></span>
    </div>
@endif

@if(!empty($treasureHunt))
    @include('treasure::search', ['hunt' => $treasureHunt])
@endif

@if($page->dungeonSession !== null && $page->dungeonSession->isEndless)
    @php($ds = $page->dungeonSession)
    <style>
        .well-panel { float: right; width: 224px; margin: 4px 0 10px 14px; border: 1px solid #a8693f; border-radius: 6px; overflow: hidden;
            background: radial-gradient(130% 70% at 50% 28%, rgba(255,250,228,.85), rgba(255,250,228,0) 70%), #f3dfae url({{ asset('img/bg/common-bg.png') }}) repeat;
            box-shadow: 0 2px 6px rgba(72,31,10,.3), inset 0 0 0 2px rgba(255,246,209,.55), inset 0 0 18px rgba(139,72,30,.18);
            color: #5d4530; font-size: 11px; line-height: 1.35; }
        .well-panel__head { position: relative; display: flex; justify-content: center; align-items: center; padding: 6px 30px 5px;
            border-bottom: 1px solid #a8693f; background: linear-gradient(to bottom, #fff1c3, #dfb177); box-shadow: inset 0 1px rgba(255,255,255,.7), 0 1px 0 rgba(255,246,209,.6); }
        .well-panel__head::before, .well-panel__head::after { position: absolute; top: 50%; width: 22px; height: 20px; margin-top: -10px; content: '';
            background: url({{ asset('main/images/magic_sep.png') }}) 0 0 no-repeat; }
        .well-panel__head::before { left: 5px; }
        .well-panel__head::after { right: 5px; transform: scaleX(-1); }
        .well-panel__name { color: #54230e; font: bold 13px Georgia, 'Times New Roman', serif; text-shadow: 0 1px rgba(255,255,255,.7); white-space: nowrap; }
        .well-panel__floor { display: flex; flex-direction: column; align-items: center; padding: 9px 9px 8px; }
        .well-panel__medal { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center;
            width: 66px; height: 66px; border-radius: 50%; border: 2px solid #a8693f;
            background: radial-gradient(circle at 50% 35%, #fffaf0, #f1d49a 62%, #d9a95f);
            box-shadow: 0 0 0 3px #f3dfae, 0 0 0 4px #c08a59, 0 3px 8px rgba(72,31,10,.35), inset 0 -3px 6px rgba(139,72,30,.25); }
        .well-panel__floor-label { color: #765236; text-transform: uppercase; letter-spacing: .14em; font-size: 8px; font-weight: bold; }
        .well-panel__floor-num { color: #8d2616; font: bold 26px/1 Georgia, 'Times New Roman', serif; text-shadow: 0 1px rgba(255,255,255,.8); }
        .well-panel__badge { margin-top: 9px; padding: 2px 9px; border-radius: 10px; font-weight: bold; font-size: 10px; box-shadow: inset 0 1px rgba(255,255,255,.28); }
        .well-panel__badge--ok { color: #fff; background: linear-gradient(to bottom, #79a94c, #3e7722); border: 1px solid #315f1d; }
        .well-panel__badge--fight { color: #ffe9ba; background: linear-gradient(to bottom, #b0502a, #7e2c12); border: 1px solid #5f220c; }
        .well-panel__timer { display: flex; justify-content: center; align-items: center; gap: 5px; margin: 0 9px 7px; padding: 3px 0;
            border: 1px solid rgba(168,105,63,.45); border-radius: 3px; background: rgba(255,248,216,.6); color: #765236; }
        .well-panel__timer b { color: #8d2616; font: bold 13px Georgia, 'Times New Roman', serif; letter-spacing: .05em; }
        .well-panel__stats { margin: 0 9px; padding-bottom: 10px; border-top: 1px solid rgba(168,105,63,.45); }
        .well-panel__row { display: flex; justify-content: space-between; align-items: center; padding: 5px 1px; border-bottom: 1px dotted rgba(138,91,51,.45); }
        .well-panel__row b { color: #5a260f; font-size: 12px; }
        .well-panel__row img { vertical-align: -1px; margin-left: 3px; }
        .well-panel__steps { display: flex; gap: 3px; padding: 6px 1px 2px; }
        .well-panel__step { flex: 1; height: 7px; border: 1px solid #a8693f; border-radius: 2px; background: rgba(255,248,216,.7); box-shadow: inset 0 1px 1px rgba(72,31,10,.15); }
        .well-panel__step--done { background: linear-gradient(to bottom, #f6d27e, #c8902f); border-color: #9a6e12; box-shadow: inset 0 1px rgba(255,255,255,.5); }
        .well-panel__step--chest { border-color: #8b3517; }
        .well-panel__actions { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 2px 6px 10px; }
        .well-panel__actions form { margin: 0; }
        .well-panel__actions input { width: 128px; }
        @media (max-width: 640px) { .well-panel { float: none; width: auto; margin: 6px 0; } }
    </style>
    @php($every = $ds->checkpointEvery)
    @php($done = ($every && $ds->wavesToCheckpoint !== null) ? $every - $ds->wavesToCheckpoint : 0)
    <aside class="well-panel" aria-label="{{ $ds->name }}">
        <div class="well-panel__head">
            <span class="well-panel__name">{{ $ds->name }}</span>
        </div>
        <div class="well-panel__floor">
            <div class="well-panel__medal">
                <span class="well-panel__floor-label">{{ __("Этаж") }}</span>
                <span class="well-panel__floor-num">{{ $ds->currentWave }}</span>
            </div>
            @if($ds->waveCleared)
                <span class="well-panel__badge well-panel__badge--ok">{{ __("зачищен ✓") }}</span>
            @else
                <span class="well-panel__badge well-panel__badge--fight">{{ __("осталось мобов") }}: {{ $ds->aliveMonsters }}</span>
            @endif
        </div>
        @if($ds->expiresAtTimestamp !== null)
            <div class="well-panel__timer">{{ __('осталось') }} <b id="dungeon-timer-loc" data-expires-at="{{ $ds->expiresAtTimestamp }}"></b></div>
        @endif
        <div class="well-panel__stats">
            <div class="well-panel__row">
                <span>{{ __("Накопление") }}</span>
                <span><b>{{ number_format($ds->pendingGold, 0, ',', ' ') }}</b><img src="{{ asset('img/icon/m_game.gif') }}" width="11" height="11" alt=""></span>
            </div>
            @if($ds->wavesToCheckpoint !== null)
                <div class="well-panel__row" style="border-bottom: 0; padding-bottom: 0;">
                    <span>{{ __("До сундука") }}</span>
                    <b>{{ $ds->wavesToCheckpoint }}</b>
                </div>
                @if($every)
                    <div class="well-panel__steps" title="{{ __('До сундука') }}: {{ $ds->wavesToCheckpoint }}">
                        @for($i = 1; $i <= $every; $i++)
                            <span class="well-panel__step{{ $i <= $done ? ' well-panel__step--done' : '' }}{{ $i === $every ? ' well-panel__step--chest' : '' }}"></span>
                        @endfor
                    </div>
                @endif
            @endif
        </div>
        @if(($ds->canStartNextWave && $ds->nextWaveUrl) || $ds->canExit)
            <div class="well-panel__actions">
                @if($ds->canStartNextWave && $ds->nextWaveUrl)
                    <form method="POST" action="{{ $ds->nextWaveUrl }}">
                        @csrf
                        <b class="butt1 pointer"><b><input type="submit" value="{{ __("Следующая волна") }}" class="redd"></b></b>
                    </form>
                @endif
                @if($ds->canExit)
                    @php($exitMessage = $ds->waveCleared
                        ? __('Вы уверены, что хотите выйти из данжа?')
                        : __('Волна не зачищена — накопление сгорит. Выйти?'))
                    <form method="POST" action="{{ $ds->exitUrl }}"
                        onsubmit="return typeof window.top.confirmDungeonExit === 'function' ? window.top.confirmDungeonExit(this, @js($exitMessage)) : confirm(@js($exitMessage))">
                        @csrf
                        <b class="butt1 pointer"><b><input type="submit" value="{{ $ds->waveCleared ? __("Уйти с наградой") : __("Выйти из данжа") }}"></b></b>
                    </form>
                @endif
            </div>
        @endif
    </aside>
@elseif(!empty($godTreasury))
    @include('god-treasury::panel', ['panel' => $godTreasury])
@elseif($page->dungeonSession !== null)
    <div style="background:#ffe8b0; border:1px solid #c90; padding:4px 6px; margin:6px 0; font-size:11px;">
        <b>{{ __("Данж:") }}</b> {{ $page->dungeonSession->name }}
        @if($page->dungeonSession->isSurvival && $page->dungeonSession->waveCount)
            &nbsp;|&nbsp;
            @if($page->dungeonSession->allCleared)
                <b style="color:#2a8a2a;">{{ __("Все волны пройдены! ✓") }}</b>
            @else
                {{ __("Волна") }} <b>{{ $page->dungeonSession->currentWave }}</b> / {{ $page->dungeonSession->waveCount }}
            @endif
        @endif
        @if($page->dungeonSession->isTower && $page->dungeonSession->currentStageNumber)
            &nbsp;|&nbsp; {{ __("Этаж") }} <b>{{ $page->dungeonSession->currentStageNumber }}</b>
            @if($page->dungeonSession->currentStageName)
                — {{ $page->dungeonSession->currentStageName }}
            @endif
        @endif
        @if($page->dungeonSession->expiresAtTimestamp !== null)
            — {{ __("осталось") }} <b id="dungeon-timer-loc" data-expires-at="{{ $page->dungeonSession->expiresAtTimestamp }}"></b>
        @endif
        @if($page->dungeonSession->canStartNextWave && $page->dungeonSession->nextWaveUrl)
            &nbsp;
            <form method="POST" action="{{ $page->dungeonSession->nextWaveUrl }}" style="display:inline;">
                @csrf
                <button type="submit" style="background:#2a6a2a; color:#fff; border:none; padding:2px 8px; cursor:pointer; font-size:11px;">{{ __("Следующая волна") }}</button>
            </form>
        @endif
        @if($page->dungeonSession->canExit)
            &nbsp;
            <form method="POST" action="{{ $page->dungeonSession->exitUrl }}" style="display:inline;"
                onsubmit="return typeof window.top.confirmDungeonExit === 'function' ? window.top.confirmDungeonExit(this, @js($page->dungeonSession->isEndless && ! $page->dungeonSession->waveCleared ? __('Волна не зачищена — накопление сгорит. Выйти?') : __('Вы уверены, что хотите выйти из данжа?'))) : confirm(@js(__('Вы уверены, что хотите выйти из данжа?')))">
                @csrf
                <button type="submit" style="background:#a33; color:#fff; border:none; padding:2px 8px; cursor:pointer; font-size:11px;">{{ $page->dungeonSession->isEndless && $page->dungeonSession->waveCleared ? __("Уйти с наградой") : __("Выйти из данжа") }}</button>
            </form>
        @endif
    </div>
@endif
