<div class="center">
    <b><a href="" class="location-name">{{ $page->name }}</a></b> @include('weather::label', ['locationId' => $page->locationId]) <span>({{ $page->locationId }})</span>
</div>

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

@if($page->dungeonSession !== null)
    <div style="background:#ffe8b0; border:1px solid #c90; padding:4px 6px; margin:6px 0; font-size:11px;">
        <b>{{ __("Данж:") }}</b> {{ $page->dungeonSession->name }}
        @if($page->dungeonSession->isEndless)
            &nbsp;|&nbsp; {{ __("Этаж") }} <b>{{ $page->dungeonSession->currentWave }}</b>
            @if($page->dungeonSession->waveCleared)
                <b style="color:#2a8a2a;">{{ __("зачищен ✓") }}</b>
            @else
                ({{ __("осталось мобов") }}: <b>{{ $page->dungeonSession->aliveMonsters }}</b>)
            @endif
            &nbsp;|&nbsp; {{ __("Накопление") }}: <b>{{ number_format($page->dungeonSession->pendingGold, 0, ',', ' ') }}</b>
            @if($page->dungeonSession->wavesToCheckpoint !== null)
                &nbsp;|&nbsp; {{ __("До сундука") }}: <b>{{ $page->dungeonSession->wavesToCheckpoint }}</b>
            @endif
        @endif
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
                @if($page->dungeonSession->isEndless && ! $page->dungeonSession->waveCleared) onsubmit="return confirm(@js(__('Волна не зачищена — накопление сгорит. Выйти?')))" @endif>
                @csrf
                <button type="submit" style="background:#a33; color:#fff; border:none; padding:2px 8px; cursor:pointer; font-size:11px;">{{ $page->dungeonSession->isEndless && $page->dungeonSession->waveCleared ? __("Уйти с наградой") : __("Выйти из данжа") }}</button>
            </form>
        @endif
    </div>
@endif
