<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $page->dungeon->name }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            color: #955c4a;
            font-family: Tahoma, Arial, sans-serif;
            font-size: 11px;
            background: url({{ asset('img/bg/bgg.gif') }});
        }

        a, a:link, a:visited, a:active { color: #5a1f00; text-decoration: none; }
        a:hover { color: #8b2f00; text-decoration: underline; }

        /* Вертикальные отступы ячеек, как p4v на проде */
        .p4v, .p4v td {
            padding-top: 4px;
            padding-bottom: 4px;
        }

        .black, .black * { color: #2f1f0b; }

        .dng-page { padding: 8px 10px; }

        .dng-window { margin-bottom: 10px; }

        .dng-desc {
            padding: 0 2px 8px;
            color: #58401f;
            line-height: 1.45;
            text-align: left;
        }

        .dng-muted { color: #857767; }

        .dng-msg {
            margin-bottom: 8px;
            text-align: center;
            font-weight: bold;
        }

        .dng-actions {
            padding-top: 10px;
            text-align: center;
        }
        .dng-actions form { display: inline; margin: 0; }

        .dng-board-title {
            margin: 14px 0 6px;
            text-align: center;
            font-weight: bold;
            color: #5a1f00;
        }
        .dng-board-note {
            margin: 6px 2px 0;
            color: #857767;
            line-height: 1.45;
        }
        .dng-board tr.dng-me td { background: #f3e2b8; }

        .dng-prizes {
            margin-top: 10px;
            border: 1px solid #ba875b;
            border-radius: 5px;
            background: url({{ asset('img/bg/common-bg.png') }}) repeat;
        }
        .dng-prizes-head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 4px 12px;
            padding: 5px 10px;
            border-bottom: 1px solid #db9f73;
            background: url({{ asset('img/bg/info/bg_l.gif') }}) repeat;
            color: #461c0b;
        }
        .dng-prizes-head span { color: #857767; }
        .dng-prizes-list {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            padding: 10px;
        }
        .dng-prize {
            display: grid;
            justify-items: center;
            align-content: start;
            gap: 4px;
            width: 120px;
            padding: 6px 4px 8px;
            border: 1px solid #ba875b;
            border-radius: 5px;
            background: rgba(255, 244, 214, .45);
            color: #461c0b;
        }
        .dng-prize--1 { border-color: #c9962a; box-shadow: inset 0 0 0 1px #f1cf6b; }
        .dng-prize--2 { border-color: #9a9a9a; box-shadow: inset 0 0 0 1px #dcdcdc; }
        .dng-prize--3 { border-color: #a0603a; box-shadow: inset 0 0 0 1px #d9a27a; }
        .dng-prize-place { font-weight: bold; font-size: 12px; }
        .dng-prize--1 .dng-prize-place { color: #a87400; }
        .dng-prize--2 .dng-prize-place { color: #6b6b6b; }
        .dng-prize--3 .dng-prize-place { color: #8b4513; }
        .dng-prize-cell {
            position: relative;
            width: 60px;
            height: 60px;
            margin: 5px 6px 6px;
            background-position: center;
            background-repeat: no-repeat;
            background-size: contain;
            cursor: default;
        }
        .dng-prize-cell::after {
            content: '';
            position: absolute;
            top: -5px;
            left: -6px;
            width: 72px;
            height: 71px;
            background: url({{ asset('main/images/user-reward-frame.png') }}) 0 0 no-repeat;
            pointer-events: none;
        }
        .dng-prize-cell .bpdig {
            position: absolute;
            right: 0;
            bottom: 0;
            z-index: 1;
            border: 1px solid #6f4a24;
            background-color: #6e534c;
            min-width: 20px;
            padding: 0 2px;
            color: #f6d9a6;
            font-weight: bold;
            font-size: 10px;
            line-height: 12px;
            text-align: center;
        }
        .dng-prize-name { font-weight: bold; text-align: center; line-height: 1.25; }
        .dng-prize-diamond { display: flex; align-items: center; gap: 3px; color: #8d2616; font-size: 12px; }
    </style>
</head>
<body>

<div class="dng-page">

    @if ($errors->any())
        <div class="dng-msg redd">{{ $errors->first('dungeon') }}</div>
    @endif

    <table width="100%" border="0" cellspacing="0" cellpadding="0" class="dng-window">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="center">
                <table border="0" cellspacing="0" cellpadding="0">
                    <tbody>
                    <tr height="22">
                        <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                        <td align="center" class="tbl-usi-hdr mbg">{{ $page->dungeon->name }}</td>
                        <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                    </tr>
                    </tbody>
                </table>
            </td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg" valign="top" style="padding: 10px 10px 12px;">

                @if ($page->dungeon->description)
                    <div class="dng-desc">{{ $page->dungeon->description }}</div>
                @endif

                <table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0" border="0">
                    <tbody>
                    <tr class="bg_l">
                        <td class="b" width="34%" align="right" nowrap>{{ __('Тир:') }}</td>
                        <td class="b redd">{{ $page->dungeon->tier }}</td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Игроков:') }}</td>
                        <td class="black">{{ $page->dungeon->maxPlayers === 1 ? __('Соло') : __('до') . ' ' . $page->dungeon->maxPlayers }}</td>
                    </tr>
                    <tr class="bg_l brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Минимальный уровень:') }}</td>
                        <td class="b redd">{{ $page->dungeon->minLevel }}</td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Кулдаун:') }}</td>
                        <td class="black">
                            @if ($page->dungeon->cooldownSeconds > 0)
                                <b>{{ round($page->dungeon->cooldownSeconds / 3600, 1) }} {{ __('ч.') }}</b> ({{ $page->dungeon->cooldownType }})
                            @else
                                <span class="dng-muted">{{ __('нет') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="bg_l brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Таймер прохождения:') }}</td>
                        <td class="black">
                            @if ($page->dungeon->timeLimitSeconds)
                                <b>{{ round($page->dungeon->timeLimitSeconds / 60) }} {{ __('мин.') }}</b>
                            @else
                                <span class="dng-muted">{{ __('без ограничения') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Ключ:') }}</td>
                        <td class="black">
                            @if ($page->dungeon->requiresKey)
                                <b>{{ $page->dungeon->entryKeyName ?? '-' }}</b>
                            @else
                                <span class="dng-muted">{{ __('не требуется') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="bg_l brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Точка входа:') }}</td>
                        <td class="black">
                            @if ($page->dungeon->entryLocationId)
                                {{ __('локация') }} #{{ $page->dungeon->entryLocationId }}
                            @else
                                <span class="dng-muted">{{ __('любая допустимая') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Монстры:') }}</td>
                        <td class="black">{{ $page->dungeon->monsterRespawn ? __('респавнятся') : __('не респавнятся') }}</td>
                    </tr>
                    <tr class="bg_l brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Смерть в данже:') }}</td>
                        <td class="black">{{ $page->dungeon->deathBehaviorLabel }}</td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ __('Локация после смерти:') }}</td>
                        <td class="black">
                            @if ($page->dungeon->deathReturnLocationId)
                                {{ __('локация') }} #{{ $page->dungeon->deathReturnLocationId }}
                            @else
                                <span class="dng-muted">{{ __('по умолчанию для выбранного режима') }}</span>
                            @endif
                        </td>
                    </tr>
                    </tbody>
                </table>


                @if ($board = $page->leaderboard)
                    <div class="dng-board-title">{{ __('Рейтинг недели') }}</div>
                    <table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0" border="0">
                        <tbody>
                        <tr class="bg_l">
                            <td class="b" width="34%" align="right" nowrap>{{ __('Мой рекорд недели:') }}</td>
                            <td class="black">
                                @if ($board->myWeeklyBest > 0)
                                    <b>{{ __('этаж') }} {{ $board->myWeeklyBest }}</b>@if ($board->myPlace) &nbsp;({{ $board->myPlace }} {{ __('место') }})@endif
                                @else
                                    <span class="dng-muted">{{ __('нет') }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr class="brd2-top">
                            <td class="b" align="right" nowrap>{{ __('Рекорд за всё время:') }}</td>
                            <td class="black">
                                @if ($board->myAllTimeBest > 0)
                                    <b>{{ __('этаж') }} {{ $board->myAllTimeBest }}</b>
                                @else
                                    <span class="dng-muted">{{ __('нет') }}</span>
                                @endif
                            </td>
                        </tr>
                        </tbody>
                    </table>

                    <table class="coll w100 p10h p4v brd2-all dng-board" cellspacing="0" cellpadding="0" border="0" style="margin-top: 8px;">
                        <tbody>
                        <tr class="bg_l">
                            <td class="b" width="40" align="center">#</td>
                            <td class="b">{{ __('Игрок') }}</td>
                            <td class="b" width="60" align="center">{{ __('Этаж') }}</td>
                            <td class="b" width="90" align="center">{{ __('Когда') }}</td>
                        </tr>
                        @forelse ($board->weekTop as $row)
                            <tr class="brd2-top{{ $row->isMe ? ' dng-me' : '' }}">
                                <td class="b redd" align="center">{{ $row->place }}</td>
                                <td class="black"><a href="{{ route('info.user', $row->userId) }}" target="_blank">{{ $row->userName }}</a></td>
                                <td class="b black" align="center">{{ $row->wave }}</td>
                                <td class="dng-muted" align="center">{{ $row->achievedAt }}</td>
                            </tr>
                        @empty
                            <tr class="brd2-top">
                                <td colspan="4" align="center" class="dng-muted">{{ __('На этой неделе рекордов ещё нет.') }}</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>

                    @if ($board->prizes !== [])
                        <div class="dng-prizes">
                            <div class="dng-prizes-head">
                                <b>{{ __('Награды недели') }}</b>
                                <span>{{ __('Итоги') }} {{ $board->weekEndsAt }} · {{ __('засчитывается от этажа') }} {{ $board->prizeMinWave }}</span>
                            </div>
                            <div class="dng-prizes-list">
                                @foreach ($board->prizes as $prize)
                                    <div class="dng-prize dng-prize--{{ min($prize->place, 4) }}">
                                        <div class="dng-prize-place">{{ $prize->place }} {{ __('место') }}</div>
                                        @if ($prize->itemId !== null)
                                            <div class="dng-prize-cell"
                                                 data-id="{{ $prize->itemId }}"
                                                 onmouseover="showItemInfo(this,event,2)"
                                                 onmouseout="showItemInfo(this,event,0)"
                                                 @if ($prize->itemImage) style="background-image: url('{{ $prize->itemImage }}');" @endif>
                                                @if ($prize->amount > 1)
                                                    <div class="bpdig">{{ $prize->amount }}</div>
                                                @endif
                                            </div>
                                            <div class="dng-prize-name" style="color: {{ $prize->itemColor }};">{{ $prize->itemName }}</div>
                                        @endif
                                        @if ($prize->diamond > 0)
                                            <div class="dng-prize-diamond" title="{{ __('бриллиантов') }}">
                                                <img src="{{ asset('img/icon/m_dmd.gif') }}" width="11" height="11" alt="">
                                                <b>{{ $prize->diamond }}</b>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($board->lastWeekTop !== [])
                        <div class="dng-board-note">
                            <b>{{ __('Победители прошлой недели:') }}</b>
                            @foreach ($board->lastWeekTop as $row)
                                <br>{{ $row->place }}. {{ $row->userName }} — {{ __('этаж') }} {{ $row->wave }}
                            @endforeach
                        </div>
                    @endif
                @endif

                @php
                    $atEntrance = $page->dungeon->entryLocationId !== null
                        && (int) auth()->user()?->location_id === $page->dungeon->entryLocationId;
                @endphp
                <div class="dng-actions">
                    @if ($page->activeSession && $page->activeSession->dungeonId === $page->dungeon->id)
                        @if ($page->activeSession->canReenter)
                            <form method="POST" action="{{ route('dungeon.enter', $page->dungeon->id) }}">
                                @csrf
                                <b class="butt1 pointer"><b><input value="{{ __('Вернуться') }}" type="submit" style="width: 100px;" class="redd"></b></b>
                            </form>
                        @else
                            <b class="butt1 pointer"><b><input value="{{ __('В данж') }}" type="button" onclick="location.href='{{ route('location') }}'" style="width: 100px;" class="redd"></b></b>
                        @endif
                        <form method="POST" action="{{ route('dungeon.exit') }}">
                            @csrf
                            <b class="butt1 pointer"><b><input value="{{ __('Покинуть') }}" type="submit" style="width: 100px;"></b></b>
                        </form>
                    @elseif (! $page->activeSession && $atEntrance && (config('game.dungeons_entry_enabled') || auth()->user()?->is_admin))
                        <form method="POST" action="{{ route('dungeon.enter', $page->dungeon->id) }}">
                            @csrf
                            <b class="butt1 pointer"><b><input value="{{ __('Войти') }}" type="submit" style="width: 100px;" class="redd"></b></b>
                        </form>
                    @endif
                    <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="location.href='{{ $atEntrance ? route('location') : route('dungeon.index') }}'" style="width: 100px;"></b></b>
                </div>

            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18">
            <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
            <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
            <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
        </tr>
        </tbody>
    </table>

</div>

@if ($page->leaderboard && $page->leaderboard->itemTooltipScript !== '')
    {!! $page->leaderboard->itemTooltipScript !!}
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
@endif

</body>
</html>