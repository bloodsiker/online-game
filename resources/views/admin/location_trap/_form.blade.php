@php
    $prefix = $trap ? 'trap-'.$trap->id : 'trap-new';
    $mode = old('mode', $trap?->mode?->value ?? 'points');
    $dirLabels = ['north' => 'На север', 'south' => 'На юг', 'east' => 'На восток', 'west' => 'На запад'];
    $pointRows = $trap && ! $trap->mode->isZone() ? $trap->points : collect();
@endphp
@include('admin.partials.content-translations', ['prefix' => $prefix, 'content' => $trap, 'fields' => ['name' => ['label' => 'Название (показывается в логе смерти)']]])

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif

<div class="form-group">
    <label class="col-form-label">Тип ловушки</label>
    <select class="form-control" name="type" id="trap-type">
        @foreach($types as $key => $type)
            <option value="{{ $key }}" data-zones="{{ $type->supportsZones() ? 1 : 0 }}" @selected(old('type', $trap->type ?? array_key_first($types)) === $key)>{{ $type->label() }}</option>
        @endforeach
    </select>
</div>

<div class="form-group form-check">
    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked($trap?->is_active ?? true)>
    <label class="form-check-label" for="is_active">Активна</label>
</div>

<h5 class="mt-4">Где стоит</h5>
<div class="form-group">
    <select class="form-control" name="mode" id="trap-mode">
        @foreach($modes as $item)
            <option value="{{ $item->value }}" @selected($mode === $item->value)>{{ $item->label() }}</option>
        @endforeach
    </select>
    <small class="text-muted" id="trap-mode-zones-hint">Зоной можно ставить только типы, которые это поддерживают (пелена — только на переход).</small>
</div>

{{-- Режим «На переходах»: список точек --}}
<div class="trap-mode-section" data-modes="points">
    <table class="table table-sm table-bordered" id="trap-points">
        <thead><tr><th>Локация</th><th width="140">При выходе</th><th>Только в локацию (необязательно)</th><th width="40"></th></tr></thead>
        <tbody>
        @foreach($pointRows as $i => $point)
            <tr>
                <td><select class="form-control trap-location-select" name="points[{{ $i }}][location_id]"><option value="{{ $point->location_id }}" selected>[{{ $point->location_id }}] {{ $point->location?->name }}</option></select></td>
                <td>
                    <select class="form-control" name="points[{{ $i }}][direction]">
                        <option value="">В любую сторону</option>
                        @foreach($directions as $direction)
                            <option value="{{ $direction }}" @selected($point->direction === $direction)>{{ $dirLabels[$direction] }}</option>
                        @endforeach
                    </select>
                </td>
                <td><select class="form-control trap-location-select" name="points[{{ $i }}][to_location_id]">@if($point->to_location_id)<option value="{{ $point->to_location_id }}" selected>[{{ $point->to_location_id }}] {{ $point->toLocation?->name }}</option>@endif</select></td>
                <td><button type="button" class="btn btn-xs btn-danger trap-point-remove">×</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <button type="button" class="btn btn-sm btn-default" id="trap-point-add">+ Добавить точку</button>
    <template id="trap-point-template">
        <tr>
            <td><select class="form-control trap-location-select" name="points[__I__][location_id]"></select></td>
            <td>
                <select class="form-control" name="points[__I__][direction]">
                    <option value="">В любую сторону</option>
                    @foreach($directions as $direction)
                        <option value="{{ $direction }}">{{ $dirLabels[$direction] }}</option>
                    @endforeach
                </select>
            </td>
            <td><select class="form-control trap-location-select" name="points[__I__][to_location_id]"></select></td>
            <td><button type="button" class="btn btn-xs btn-danger trap-point-remove">×</button></td>
        </tr>
    </template>
</div>

{{-- Зональные режимы: карта или список локаций, исключения, шанс --}}
<div class="trap-mode-section" data-modes="chance rotating">
    <div class="form-group">
        <label class="col-form-label">Вся карта</label>
        <select class="form-control" name="map_id">
            <option value="">— не целиком, только локации из списка ниже —</option>
            @foreach($maps as $map)
                <option value="{{ $map->id }}" @selected((int) old('map_id', $trap?->map_id) === $map->id)>[{{ $map->id }}] {{ $map->name }}</option>
            @endforeach
        </select>
        <small class="text-muted">Данжи и закрытые квестом локации карты в зону не входят.</small>
    </div>
    <div class="form-group">
        <label class="col-form-label">Локации зоны (если не вся карта)</label>
        <select class="form-control trap-location-select" name="zone_location_ids[]" multiple>
            @foreach($zoneLocations as $location)
                <option value="{{ $location->id }}" selected>[{{ $location->id }}] {{ $location->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label class="col-form-label">Исключить локации</label>
        <select class="form-control trap-location-select" name="excluded_location_ids[]" multiple>
            @foreach($excludedLocations as $location)
                <option value="{{ $location->id }}" selected>[{{ $location->id }}] {{ $location->name }}</option>
            @endforeach
        </select>
        <small class="text-muted">Например, входы на карту и места, где стоят НПС.</small>
    </div>
    <div class="form-group">
        <label class="col-form-label">Шанс срабатывания при входе в локацию, %</label>
        <input type="number" min="1" max="100" class="form-control" name="trigger_chance" value="{{ old('trigger_chance', $trap?->trigger_chance ?? 100) }}">
        <small class="text-muted">Для очагов обычно 100 — ловушка срабатывает каждый раз, когда герой заходит в очаг.</small>
    </div>
</div>

<div class="trap-mode-section" data-modes="rotating">
    <div class="row">
        <div class="col-md-6 form-group">
            <label class="col-form-label">Очагов одновременно</label>
            <input type="number" min="1" class="form-control" name="active_count" value="{{ old('active_count', $trap?->active_count ?: 10) }}">
        </div>
        <div class="col-md-6 form-group">
            <label class="col-form-label">Менять очаги каждые, мин</label>
            <input type="number" min="1" class="form-control" name="rotate_minutes" value="{{ old('rotate_minutes', $trap?->rotate_minutes ?: 30) }}">
        </div>
    </div>
</div>

<h5 class="mt-4">Параметры</h5>
@foreach($types as $key => $type)
    <div class="trap-config" data-type="{{ $key }}">
        @foreach($type->configFields() as $field)
            @php($value = $trap && $trap->type === $key ? ($trap->config[$field['key']] ?? $field['default']) : $field['default'])
            <div class="form-group">
                <label class="col-form-label">{{ $field['label'] }}</label>
                @if($field['kind'] === 'effect')
                    <select class="form-control" name="config[{{ $field['key'] }}]" data-type-field>
                        <option value="">— без эффекта —</option>
                        @foreach($effects as $effect)
                            <option value="{{ $effect->slug }}" @selected((string) $value === $effect->slug)>{{ $effect->name }} ({{ $effect->slug }})</option>
                        @endforeach
                    </select>
                @elseif($field['kind'] === 'text')
                    <textarea class="form-control" rows="2" maxlength="500" name="config[{{ $field['key'] }}]" data-type-field>{{ $value }}</textarea>
                @else
                    <input type="number" step="{{ $field['step'] ?? 1 }}" min="0" class="form-control" name="config[{{ $field['key'] }}]" value="{{ $value }}" data-type-field>
                @endif
                @isset($field['hint'])<small class="text-muted">{{ $field['hint'] }}</small>@endisset
            </div>
        @endforeach
    </div>
@endforeach
