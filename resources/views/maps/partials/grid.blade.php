{{--
    Сетка карты для публичных страниц /map/{slug} (рендер на сервере, видна поисковикам).
    Данные — App\Modules\Interface\Application\MapGrid (те же, что у Vue-фрейма /on-map).
    Id ячеек: u{id} — обёртка (позиция игрока), l{id} — клетка, z{id} — счётчик; их использует frame-script.

    Подключение: @include('maps.partials.grid', ['mapFolder' => 'city/main'])
--}}
@php
    /** @var ?\App\Modules\Interface\Application\MapGrid\MapGrid $mapGrid */
    $mapGrid = app(\App\Modules\Interface\Application\MapGrid\MapGridFactory::class)->forFolder($mapFolder, auth()->user());
    $mapArrows = \App\Modules\Interface\Application\MapGrid\MapGrid::DIRECTION_ARROWS;
@endphp
<link rel="stylesheet" href="{{ asset('css/map-grid.css') }}?v={{ filemtime(public_path('css/map-grid.css')) }}">
@if($mapGrid)
<style>
    @foreach($mapGrid->areaColors as $areaId => $color)
    .a{{ $areaId }} { background-color: {{ $color }}; margin: 0; padding: 0; border-spacing: 0; }
    @endforeach
</style>
<table width="{{ $mapGrid->width }}" cellspacing="1" cellpadding="0" id="m0" class="maptable">
    <tbody>
    <tr style="@if(request()->has('hide')) display: none; @endif">
        <th colspan="{{ $mapGrid->columns }}" class="t0" align="left"></th>
    </tr>
    @foreach($mapGrid->rows as $rowIndex => $mapRow)
        <tr>
            @foreach($mapRow as $columnIndex => $cell)
                @php($emptyArea = $cell === null ? ($mapGrid->emptyAreas[$rowIndex][$columnIndex] ?? null) : null)
                <td width="48" height="48"@if($cell?->colspan > 1) colspan="{{ $cell->colspan }}"@endif @if($cell?->rowspan > 1) rowspan="{{ $cell->rowspan }}"@endif>
                    @if($cell)
                        <div class="a{{ $cell->area }}">
                            <div id="u{{ $cell->locationId }}">
                                <div id="l{{ $cell->locationId }}" class="s2box {{ $cell->borders }} {{ $cell->extraClass }}">
                                    <s id="z{{ $cell->locationId }}">0</s>
                                    @if($cell->levelDirection && $cell->levelBeforeNumber)
                                        <a class="alvl" href="{{ $cell->levelHref }}"><img src="{{ asset('img/icon/'.$cell->levelDirection.'.gif') }}" hspace="0" vspace="2" border="0" alt="{{ $cell->levelDirection }}" width="26" height="7"></a><br>
                                    @endif
                                    @if($cell->label !== null)
                                        <em>{{ $cell->locationId }}</em><cite>{{ $cell->label }}</cite>
                                    @else
                                        {{ $cell->locationId }}
                                    @endif
                                    @if($cell->levelDirection && ! $cell->levelBeforeNumber)
                                        <br><a class="alvl" href="{{ $cell->levelHref }}"><img src="{{ asset('img/icon/'.$cell->levelDirection.'.gif') }}" hspace="0" vspace="2" border="0" alt="{{ $cell->levelDirection }}" width="26" height="7"></a>
                                    @endif
                                    @if($cell->exitDirection)
                                        <a href="{{ $cell->exitHref }}" class="a{{ $cell->exitDirection }}">{{ $mapArrows[$cell->exitDirection] }}</a>
                                    @endif
                                    @foreach($cell->neighbours as $side => $neighbourId)
                                        <a href="#{{ $neighbourId }}" class="a{{ $side }}">{{ $mapArrows[$side] }}</a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @elseif($emptyArea)
                        <div class="a{{ $emptyArea }} map-empty-area-fill" aria-hidden="true"></div>
                    @endif
                </td>
            @endforeach
        </tr>
    @endforeach
    <tr>
        <th colspan="{{ $mapGrid->columns }}" class="t0" align="left"></th>
    </tr>
    </tbody>
</table>
@include('maps.partials.frame-script')
@else
<p style="color:#706258; text-align:center; padding:20px;">{{ __('Вы не в подземелье') }}</p>
@endif
