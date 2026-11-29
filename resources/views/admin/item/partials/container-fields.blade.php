@php
    $selectedTypes = (array) old('container_allowed_types', $item?->container_allowed_types ?? []);
@endphp
<fieldset data-container-fields hidden disabled class="border rounded px-3 pb-3 mb-3">
    <legend class="float-none w-auto px-2 fs-6">Настройки контейнера</legend>
    <div class="form-group">
        <label for="container_capacity">Вместимость в ячейках</label>
        <input class="form-control" id="container_capacity" type="number" name="container_capacity" min="1" max="100" required value="{{ old('container_capacity', $item?->container_capacity ?? 10) }}">
    </div>
    <label class="col-form-label" for="container_allowed_types">Допустимые типы предметов</label>
    <select class="form-control" id="container_allowed_types" name="container_allowed_types[]" multiple size="7" required>
        @foreach(\App\Modules\Share\Domain\Enums\ShareItemType::cases() as $type)
            @if($type->canBePacked())
                <option value="{{ $type->value }}" @selected(in_array($type->value, $selectedTypes, true))>{{ $type->label() }}</option>
            @endif
        @endforeach
    </select>
    <small class="form-text text-muted">Один предмет или стак занимает одну ячейку. Контейнер привязан к владельцу.</small>
</fieldset>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fields = document.querySelector('[data-container-fields]');
        const type = fields.form.elements.namedItem('type');
        const update = () => {
            const enabled = type.value === 'container';
            fields.hidden = !enabled;
            fields.disabled = !enabled;
        };

        if (window.jQuery) window.jQuery(type).on('change', update);
        else type.addEventListener('change', update);
        update();
    });
</script>
