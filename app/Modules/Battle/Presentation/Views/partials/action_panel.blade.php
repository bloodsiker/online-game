<table border="0" cellspacing="0" cellpadding="0" class="fight-window">
    <tbody>
    <tr height="22">
        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt" valign="top" align="center">
            <table border="0" cellspacing="0" cellpadding="0">
                <tbody>
                <tr height="22">
                    <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                    <td align="center" class="tbl-usi-hdr mbg">{{ __("Ваш ход") }}</td>
                    <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                </tr>
                </tbody>
            </table>
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top">
            <div class="fight-body">

                <div class="fight-act">
                    <b class="butt1 pointer"><b><button type="button" class="butt1" id="weapon-attack" data-q-repeat="true" title="{{ __("Атаковать оружием (Q)") }}" onclick="actionAttack(0); return false;">&#9876; {{ __("Атаковать оружием") }}</button></b></b>
                </div>

                @if($player->hasEquippedMagicSkill())
                    <div class="fight-spell-label">{{ __("Сотворить заклинание:") }}</div>
                    <?php $magicHotkeys = \App\Modules\User\Domain\Settings\HotkeyActions::normalizeMagic(app(\App\Modules\User\Application\Services\GameSettingsService::class)->get((int) auth()->id())['magic_hotkeys'] ?? []); ?>
                    @foreach($player->activeMagicSkills as $magicSkill)
                        <?php $magicKey = isset($magicHotkeys[$magicSkill->id]) ? \App\Modules\User\Domain\Settings\HotkeyActions::label($magicHotkeys[$magicSkill->id]) : null; ?>
                        <div class="fight-act">
                            <b class="butt1 pointer"><b><button type="button" class="butt1" id="s{{ $loop->index }}" data-magic-skill-id="{{ $magicSkill->id }}" data-q-repeat="true" @if($magicKey !== null) title="{{ $magicSkill->name }} ({{ $magicKey }})" @endif onclick="actionAttack('{{ $magicSkill->id }}'); return false;">{{ $magicSkill->name }} <span class="fight-mana">{{ $magicSkill->mana_cost }}</span>@if($magicKey !== null) <span class="fight-key">{{ $magicKey }}</span>@endif</button></b></b>
                        </div>
                    @endforeach
                @endif

                @unless($randomAttackedMonster?->locationMonster?->isClanBoss())
                    <div class="fight-act fight-act-flee">
                        <form method="post" action="{{ route('fight.run-away', ['id' => $battle->id]) }}">@csrf
                            <b class="butt1 pointer"><b><button type="submit" class="butt1">&larr; {{ __("Убежать") }}</button></b></b>
                        </form>
                    </div>
                @endunless

                @php
                    $hpPct = $playerDecorator->getHpMax() > 0 ? round(($player->hp_now / $playerDecorator->getHpMax()) * 100) : 0;
                    $mpPct = $playerDecorator->getMpMax() > 0 ? round(($player->mp_now / $playerDecorator->getMpMax()) * 100) : 0;
                @endphp
                <div class="act-stats">
                    <div class="act-stat-row">
                        <span class="act-stat-label">{{ __("Здоровье:") }}</span>
                        <div class="act-stat-bar"><div class="act-stat-hp" style="width:{{ $hpPct }}%"></div></div>
                        <span class="act-stat-val">{{ $player->hp_now }}/{{ $playerDecorator->getHpMax() }}</span>
                    </div>
                    <div class="act-stat-row">
                        <span class="act-stat-label">{{ __("Энергия:") }}</span>
                        <div class="act-stat-bar"><div class="act-stat-mp" style="width:{{ $mpPct }}%"></div></div>
                        <span class="act-stat-val">{{ $player->mp_now }}/{{ $playerDecorator->getMpMax() }}</span>
                    </div>
                </div>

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

<script>
    // Отложенное перемещение из главного фрейма не должно сработать после
    // перехода игрока на страницу активного боя.
    window.availableMoves = [];

    // Родитель перечитывает цель отсюда в момент запуска отложенной атаки:
    // к этому времени раунд уже другой, и id из onclick устарели.
    window.battleTarget = {
        battleId: {{ $battle->id }},
        monsterId: {{ $randomAttackedMonster->locationMonster->id }},
    };
</script>
