{{-- Столбчатый график одного ряда. Ожидает $series (App\Modules\AdminDashboard\Application\DTOs\DashboardSeries). --}}
@php
    $max = $series->max();
    $count = $series->points->count();
    $labelEvery = $count > 20 ? (int) ceil($count / 10) : ($count > 10 ? 2 : 1);
@endphp
<figure class="adm-chart">
    <figcaption class="adm-chart__head">
        <span class="adm-chart__title">{{ $series->title }}</span>
        <span class="adm-chart__total">{{ $series->total }}</span>
    </figcaption>
    <div class="adm-chart__plot" role="img" aria-label="{{ $series->title }}: {{ $series->points->pluck('tip')->implode('; ') }}">
        <span class="adm-chart__max">{{ rtrim(rtrim(number_format($max, 2, ',', ' '), '0'), ',') }}</span>
        <div class="adm-bars">
            @foreach($series->points as $index => $point)
                <div class="adm-bars__col" tabindex="0">
                    <div class="adm-bars__bar {{ $point['value'] <= 0 ? 'is-zero' : '' }}" style="height: {{ $point['value'] > 0 ? max(2, round($point['value'] / $max * 100, 1)) : 0 }}%"></div>
                    <span class="adm-bars__tip">{{ $point['tip'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="adm-bars__axis">
        @foreach($series->points as $index => $point)
            <span>{{ $index % $labelEvery === 0 ? $point['label'] : '' }}</span>
        @endforeach
    </div>
</figure>
