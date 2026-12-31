@php $formatDuration = \App\Modules\User\Presentation\Services\PlayerEffectsInfoPresenter::formatDuration(...); @endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Информация об эффектах') }} — {{ $user->name }}</title>
    <style>
        @include('user::partials.info-frame-styles')
        body { margin: 0; }
        .common-header .h-txt { white-space: nowrap; }
        .effects-page { width: 700px; max-width: calc(100vw - 16px); }
        .effects-list { width: 100%; }
        .effects-list th { padding: 3px 6px; font-weight: 700; text-align: center; border-bottom: 1px solid #db9f73; }
        .effects-list td { padding: 3px 6px; border-bottom: 1px solid #db9f73; vertical-align: middle; }
        .effects-list tr.effect-row { cursor: pointer; }
        .effects-list tr.effect-row:hover td { background: rgba(255, 240, 200, .45); }
        .effects-list tr.effect-row.is-selected td { background: rgba(219, 159, 115, .35); }
        .effect-name { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; }
        .effect-name img, .effect-detail__image { border: 1px solid #b38a5a; background: #302216; object-fit: cover; }
        .effect-name img { width: 24px; height: 24px; }
        .effect-buff, .effect-buff * { color: #2e7d1e !important; }
        .effect-curse, .effect-curse * { color: #ba0000 !important; }
        .effect-detail { display: none; }
        .effect-detail.is-visible { display: flex; gap: 10px; align-items: flex-start; }
        .effect-detail__image { width: 60px; height: 60px; flex: 0 0 auto; }
        .effect-detail__body { flex: 1; line-height: 1.6; }
        .effect-detail__title { font-size: 12px; font-weight: 700; }
        .effect-detail__desc { margin-top: 4px; white-space: pre-line; color: #5d3b28; }
        .effect-detail__mods { margin-top: 4px; }
        .effect-mod-plus { color: #2e7d1e !important; }
        .effect-mod-minus { color: #ba0000 !important; }
        .totals td { padding: 3px 6px; border-bottom: 1px solid #db9f73; }
    </style>
</head>
<body class="bg2 regcolor">
<table width="100%" cellpadding="0" cellspacing="0" border="0">
    <tbody>
    <tr>
        <td align="center" valign="top">
            <table class="effects-page" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                @include('partials.info-logo')
                <tr>
                    <td>
                        <div class="common-block">
                            <div class="corner-tl"></div>
                            <div class="corner-tr"></div>
                            <div class="corner-bl"></div>
                            <div class="corner-br"></div>
                            <div class="bg-t">
                                <div class="common-header">
                                    <div class="h-inner">
                                        <div class="h-txt">{{ __('Информация об эффектах') }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-l"><div class="bg-r"><div class="bg-inner"><div class="bg-inner-l"><div class="bg-inner-r"><div class="bg-inner-t"><div class="bg-inner-b">
                            <div class="common-content">

                                @include('user::partials.info-section-start', ['title' => __('Эффекты :name', ['name' => $user->name])])
                                    @if($effects === [])
                                        <div style="padding: 6px 0; text-align: center;">{{ __('Временных эффектов на персонаже нет.') }}</div>
                                    @else
                                        <div style="margin-bottom: 5px;">{{ __('Список эффектов персонажа. Нажмите на эффект, чтобы посмотреть подробности.') }}</div>
                                        <table class="effects-list coll brd2-all" cellspacing="0" cellpadding="0">
                                            <thead>
                                            <tr class="bg_l">
                                                <th>{{ __('Наименование') }}</th>
                                                <th width="110">{{ __('Длительность') }}</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($effects as $effect)
                                                <tr class="effect-row @if($loop->first) is-selected @endif" data-effect="{{ $effect['id'] }}" tabindex="0" role="button" aria-controls="effect-detail-{{ $effect['id'] }}">
                                                    <td>
                                                        <span class="effect-name {{ $effect['isCurse'] ? 'effect-curse' : 'effect-buff' }}">
                                                            @if($effect['image'])<img src="{{ $effect['image'] }}" alt="">@endif
                                                            {{ $effect['name'] }}@if($effect['stacks'] > 1) ×{{ $effect['stacks'] }}@endif
                                                        </span>
                                                    </td>
                                                    <td align="center" class="b redd" data-remaining="{{ $effect['remaining'] }}">{{ $formatDuration($effect['remaining']) }}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    @endif
                                @include('user::partials.info-section-end')

                                @if($effects !== [])
                                    @include('user::partials.info-section-start', ['title' => __('Описание эффекта')])
                                        @foreach($effects as $effect)
                                            <div class="effect-detail @if($loop->first) is-visible @endif" id="effect-detail-{{ $effect['id'] }}">
                                                @if($effect['image'])
                                                    <img class="effect-detail__image" src="{{ $effect['image'] }}" alt="">
                                                @endif
                                                <div class="effect-detail__body">
                                                    <div class="effect-detail__title {{ $effect['isCurse'] ? 'effect-curse' : 'effect-buff' }}">{{ $effect['name'] }}</div>
                                                    <div><b>{{ __('Тип') }}:</b> {{ $effect['kind'] }}</div>
                                                    <div><b>{{ __('Осталось') }}:</b> <span class="b redd" data-remaining="{{ $effect['remaining'] }}">{{ $formatDuration($effect['remaining']) }}</span></div>
                                                    @if($effect['stacks'] > 1)
                                                        <div><b>{{ __('Стаков') }}:</b> {{ $effect['stacks'] }}</div>
                                                    @endif
                                                    @if($effect['skill'])
                                                        <div><b>{{ __('Источник') }}:</b> {{ $effect['skill'] }}</div>
                                                    @endif
                                                    @if($effect['source'])
                                                        <div><b>{{ __('Наложил') }}:</b> {{ $effect['source'] }}</div>
                                                    @endif
                                                    @if(! $effect['dispellable'])
                                                        <div><b>{{ __('Не снимается') }}</b></div>
                                                    @endif
                                                    @if($effect['modifiers'] !== [])
                                                        <div class="effect-detail__mods">
                                                            @foreach($effect['modifiers'] as $modifier)
                                                                <div>{{ $modifier['label'] }}: <b class="{{ $modifier['positive'] ? 'effect-mod-plus' : 'effect-mod-minus' }}">{{ $modifier['value'] }}</b></div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if($effect['description'])
                                                        <div class="effect-detail__desc">{{ $effect['description'] }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    @include('user::partials.info-section-end')

                                    @if($totals !== [])
                                        @include('user::partials.info-section-start', ['title' => __('Сумма эффектов :name', ['name' => $user->name])])
                                            <div style="margin-bottom: 5px;">{{ __('Суммарное изменение характеристик от всех текущих эффектов.') }}</div>
                                            <table class="totals coll brd2-all w100" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                @foreach($totals as $total)
                                                    <tr @class(['bg_l' => $loop->odd])>
                                                        <td><b>{{ $total['label'] }}</b></td>
                                                        <td align="right"><b class="{{ $total['positive'] ? 'effect-mod-plus' : 'effect-mod-minus' }}">{{ $total['value'] }}</b></td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        @include('user::partials.info-section-end')
                                    @endif
                                @endif

                            </div>
                            </div></div></div></div></div></div></div>
                            <div class="bg-b"></div>
                        </div>
                    </td>
                </tr>
                <tr><td height="30">&nbsp;</td></tr>
                </tbody>
            </table>
        </td>
    </tr>
    </tbody>
</table>
@include('partials.game-timers')
<script>
    (() => {
        const units = { d: @json(__('д')), h: @json(__('ч')), m: @json(__('мин')), s: @json(__('сек')) };
        const format = (seconds) => {
            seconds = Math.max(0, seconds);
            const days = Math.floor(seconds / 86400);
            const hours = Math.floor((seconds % 86400) / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const parts = [];
            if (days > 0) parts.push(days + units.d);
            if (hours > 0) parts.push(hours + units.h);
            if (minutes > 0 && days === 0) parts.push(minutes + units.m);
            if (days === 0 && hours === 0) parts.push((seconds % 60) + units.s);
            return parts.join(' ');
        };
        const startedAt = Date.now();
        const timers = [...document.querySelectorAll('[data-remaining]')].map((element) => ({ element, total: Number(element.dataset.remaining) }));
        const tick = () => {
            const elapsed = Math.floor((Date.now() - startedAt) / 1000);
            timers.forEach(({ element, total }) => { element.textContent = format(total - elapsed); });
        };
        if (timers.length > 0) {
            tick();
            window.gameEverySecond(tick);
        }

        const select = (row) => {
            document.querySelectorAll('.effect-row.is-selected').forEach((item) => item.classList.remove('is-selected'));
            document.querySelectorAll('.effect-detail.is-visible').forEach((item) => item.classList.remove('is-visible'));
            row.classList.add('is-selected');
            document.getElementById('effect-detail-' + row.dataset.effect)?.classList.add('is-visible');
        };
        document.querySelectorAll('.effect-row').forEach((row) => {
            row.addEventListener('click', () => select(row));
            row.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    select(row);
                }
            });
        });
    })();
</script>
</body>
</html>
