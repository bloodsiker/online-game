@props([
    'items',
    'count',
    'locationUrl',
    'message' => '',
    'backpackUrl' => null,
    'itemTooltipScript' => '',
    'emptyMessage' => __('На земле больше ничего нет.'),
])

@include('components.game.loot-panel-styles')

<table class="loot-frame" role="presentation" border="0" cellspacing="0" cellpadding="0">
    <tbody>
    <tr>
        <td width="20" class="tbl-shp-sml lt"></td>
        <td class="tbl-shp-sml tt"></td>
        <td width="20" class="tbl-shp-sml rt"></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls"></td>
        <td class="loot-surface">
            <section class="loot-board">
                <header class="loot-header">
                    <span class="loot-emblem" aria-hidden="true"></span>
                    <div class="loot-heading">
                        <div class="loot-kicker">{{ __("Найденная добыча") }}</div>
                        <div class="loot-title">{{ __("Предметы на локации") }}</div>
                        <div class="loot-subtitle">{{ __("Выберите предмет, который хотите забрать с собой") }}</div>
                    </div>
                    <div class="loot-total" title="{{ __("Количество найденных позиций") }}">{{ $count }}</div>
                </header>

                @if($message !== '')
                    <div class="loot-message">{{ $message }}</div>
                @endif

                @if($items !== [])
                    <div class="loot-grid">
                        @foreach($items as $item)
                            <article class="loot-card">
                                <div class="loot-icon"
                                    @if(isset($item->shareItemId))
                                        data-id="{{ $item->shareItemId }}"
                                        onmouseover="showItemInfo(this,event,2)"
                                        onmouseout="showItemInfo(this,event,0)"
                                    @endif>
                                    <img src="{{ $item->image }}" alt="{{ $item->name }}">
                                    @if((int) $item->count > 1)
                                        <span class="loot-quantity">×{{ $item->count }}</span>
                                    @endif
                                </div>
                                <div class="loot-card-content">
                                    <div>
                                        <div class="loot-item-name" @if(!empty($item->rarityColor)) style="color: {{ $item->rarityColor }}" @endif>
                                            @if(isset($item->infoUrl, $item->shareItemId))
                                                <a data-id="{{ $item->shareItemId }}"
                                                   href="{{ $item->infoUrl }}"
                                                   title="{{ __("Открыть информацию о предмете") }}"
                                                   onmouseover="showItemInfo(this,event,2)"
                                                   onmouseout="showItemInfo(this,event,0)"
                                                   onclick="window.open(this.href,'','width=730,height=550,location=no,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');return false;">
                                                    {{ $item->name }}
                                                </a>
                                            @else
                                                {{ $item->name }}
                                            @endif
                                        </div>
                                        <div class="loot-item-hint">
                                            @if(!empty($item->worldEventRunId))
                                                <a hidden class="local-event-item" data-location-event-item data-event-run="{{ $item->worldEventRunId }}" data-item-id="{{ $item->shareItemId }}"></a>
                                            @endif
                                            {{ $item->actionLabel === 'Поднять'
                                                ? __('Предмет можно забрать в рюкзак')
                                                : __('Сундук можно открыть и осмотреть') }}
                                        </div>
                                    </div>
                                    <div class="loot-card-action">
                                        @if($item->lockpickingUrl !== null)
                                            <b class="butt2 pointer"><b>
                                                <input value="{{ __($item->actionLabel) }}" type="button"
                                                       @if($loop->first) id="weapon-attack" title="{{ $item->actionLabel }} первый предмет (Q)" @endif
                                                       onclick="window.parent.openLockpickingModal(@js($item->lockpickingUrl))">
                                            </b></b>
                                        @else
                                            <form method="post" action="{{ $item->actionUrl }}">
                                                @csrf
                                                <b class="butt2 pointer"><b><input value="{{ __($item->actionLabel) }}" type="submit"
                                                    @if($loop->first) id="weapon-attack" title="{{ $item->actionLabel }} {{ __('первый предмет (Q)') }}" @endif></b></b>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="loot-empty">
                        <div class="loot-empty-title">{{ __('Добыча уже собрана') }}</div>
                        <div class="loot-empty-text">{{ $emptyMessage }}</div>
                    </div>
                @endif

                <footer class="loot-footer">
                    <b class="butt2 pointer"><b>
                        <input value="{{ __("« Описание местности") }}" type="button" onclick="window.parent.sendDataToGame(@js($locationUrl))">
                    </b></b>
                    @if($backpackUrl !== null)
                        <b class="butt2 pointer"><b>
                            <input value="{{ __("Рюкзак") }}" type="button" onclick="window.parent.sendDataToGame(@js($backpackUrl))">
                        </b></b>
                    @endif
                </footer>
            </section>
        </td>
        <td class="tbl-shp-sides rs"></td>
    </tr>
    <tr>
        <td width="20" class="tbl-shp-sml lb"></td>
        <td class="tbl-shp-sml bb"></td>
        <td width="20" class="tbl-shp-sml rb"></td>
    </tr>
    </tbody>
</table>

{!! $itemTooltipScript !!}
@if(session('message'))
    <script>
        try { window.top.showErrorIframe(@js(session('message'))); } catch (e) {}
    </script>
@endif
