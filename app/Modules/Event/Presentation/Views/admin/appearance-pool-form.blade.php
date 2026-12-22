@php
    $formKey = 'pool-'.($entry?->id ?? 'new');
    $restore = old('form_key') === $formKey;
@endphp
<form method="post" action="{{ $entry ? route('admin.event.appearances.pool.update', [$event, $entry]) : route('admin.event.appearances.pool.store', $event) }}">
@csrf
<input type="hidden" name="form_key" value="{{ $formKey }}">
<div class="row">
<div class="col-md-4"><label for="{{ $formKey }}-target">ID {{ $event->type === 'item' ? 'предмета' : 'монстра' }} из справочника *</label>
<input class="form-control" id="{{ $formKey }}-target" type="number" min="1" name="target_id" required value="{{ $restore ? old('target_id') : ($entry?->share_item_id ?? $entry?->monster_id) }}"></div>
<div class="col-md-4"><label for="{{ $formKey }}-weight">Вес *</label><input class="form-control" id="{{ $formKey }}-weight" type="number" min="0" max="1000000" name="weight" required value="{{ $restore ? old('weight') : ($entry?->weight ?? 1) }}"></div>
@if($event->type === 'item')
    <div class="col-md-2"><label for="{{ $formKey }}-quantity-min">Количество от *</label>
        <input class="form-control" id="{{ $formKey }}-quantity-min" type="number" min="1" max="10000" name="quantity_min" required value="{{ $restore ? old('quantity_min') : ($entry?->quantity ?? 1) }}">
    </div>
    <div class="col-md-2"><label for="{{ $formKey }}-quantity-max">Количество до *</label>
        <input class="form-control" id="{{ $formKey }}-quantity-max" type="number" min="1" max="10000" name="quantity_max" required value="{{ $restore ? old('quantity_max') : ($entry?->quantity_max ?? $entry?->quantity ?? 1) }}">
    </div>
@endif
</div>
<button type="submit" class="btn btn-primary mt-2">{{ $entry ? 'Сохранить запись' : 'Добавить в пул' }}</button>
@if($entry)<button type="submit" form="{{ $formKey }}-delete" class="btn btn-danger mt-2">Удалить запись</button>@endif
</form>
@if($entry)
<form id="{{ $formKey }}-delete" method="post" action="{{ route('admin.event.appearances.pool.destroy', [$event, $entry]) }}">@csrf @method('DELETE')</form>
@endif
