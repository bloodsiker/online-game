@extends('admin.layout.base')

@section('title')
    Ловушки локаций
@endsection

@section('body')

    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <a href="{{ route('admin.location-trap.create') }}" class="btn btn-sm btn-primary">Создать ловушку</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-none">
                            <thead>
                            <tr>
                                <th width="50">ID</th>
                                <th>Название</th>
                                <th>Тип</th>
                                <th>Где стоит</th>
                                <th>Параметры</th>
                                <th width="80">Активна</th>
                                <th width="130"></th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($traps as $trap)
                                <tr style="vertical-align: middle">
                                    <td>{{ $trap->id }}</td>
                                    <td>{{ $trap->name }}</td>
                                    <td>{{ isset($types[$trap->type]) ? $types[$trap->type]->label() : $trap->type }}</td>
                                    <td>
                                        <div><b>{{ $trap->mode->label() }}</b></div>
                                        @if($trap->mode->isZone())
                                            <small>
                                                {{ $trap->map ? 'Вся карта «'.$trap->map->name.'»' : 'Локаций в зоне: '.$trap->points->count() }}
                                                @if($trap->excludedLocationIds() !== []) · исключено: {{ count($trap->excludedLocationIds()) }} @endif
                                                · шанс {{ $trap->trigger_chance }}%
                                                @if($trap->mode === \App\Modules\Location\Domain\Enums\TrapPlacementMode::ROTATING)
                                                    · очагов {{ $trap->hotspots_count }}/{{ $trap->active_count }}, смена каждые {{ $trap->rotate_minutes }} мин
                                                @endif
                                            </small>
                                        @else
                                            @foreach($trap->points->take(5) as $point)
                                                <small class="d-block">[{{ $point->location_id }}] {{ $point->location?->name }} → {{ ['north' => 'север', 'south' => 'юг', 'east' => 'восток', 'west' => 'запад'][$point->direction] ?? 'любое' }}@if($point->to_location_id) (в [{{ $point->to_location_id }}])@endif</small>
                                            @endforeach
                                            @if($trap->points->count() > 5)<small class="text-muted">и ещё {{ $trap->points->count() - 5 }}</small>@endif
                                        @endif
                                    </td>
                                    <td><small class="text-muted">{{ collect($trap->config ?? [])->except(['warning', 'warning_uk'])->filter(fn ($v, $k) => ! str_ends_with((string) $k, 'message') && ! str_ends_with((string) $k, 'message_uk'))->map(fn ($v, $k) => $k.': '.$v)->implode(', ') }}</small></td>
                                    <td>{{ $trap->is_active ? 'Да' : 'Нет' }}</td>
                                    <td>
                                        <a href="{{ route('admin.location-trap.info', $trap->id) }}" class="btn btn-xs btn-primary">Изменить</a>
                                        <a href="{{ route('admin.location-trap.delete', $trap->id) }}"
                                           onclick="return confirm('Удалить ловушку #{{ $trap->id }}?')"
                                           class="btn btn-xs btn-danger ml-1">Удалить</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Нет ловушек</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>

@endsection
