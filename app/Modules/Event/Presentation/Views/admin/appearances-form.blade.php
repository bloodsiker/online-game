@extends('admin.layout.base')
@section('title', 'Настройка событийного появления')
@section('body')
<section class="card"><div class="card-body">
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form action="{{ $event->exists ? route('admin.event.appearances.update', $event) : route('admin.event.appearances.store') }}" method="post">
@csrf
<input type="hidden" name="type" value="{{ $event->type }}">
<div class="form-group"><label for="appearance-name">Название *</label><input class="form-control" id="appearance-name" name="name" maxlength="255" required value="{{ old('name', $event->name) }}"></div>
<p>Тип: <b>{{ $event->type === 'item' ? 'Предмет' : 'Монстр / босс' }}</b>. На старте выбирается одна запись из пула. Вес 0 исключает запись из выбора.</p>
<div class="form-group"><label for="appearance-duration">Срок жизни, минут *</label><input class="form-control" id="appearance-duration" name="duration_minutes" type="number" min="1" max="10080" required value="{{ old('duration_minutes', $event->duration_minutes) }}"></div>
<fieldset class="mb-3"><legend>Автоматический запуск</legend>
<input type="hidden" name="auto_start_enabled" value="0">
<div class="form-group"><input id="appearance-auto-start" type="checkbox" name="auto_start_enabled" value="1" @checked(old('auto_start_enabled', $event->auto_start_enabled))><label for="appearance-auto-start">Включить автостарт</label></div>
<div class="row">
<div class="col-md-6 form-group"><label for="appearance-repeat-min">Повторять через: от (минут)</label><input class="form-control" id="appearance-repeat-min" name="repeat_min_minutes" type="number" min="1" max="525600" value="{{ old('repeat_min_minutes', $event->repeat_min_minutes ?? 240) }}" aria-describedby="appearance-auto-help"></div>
<div class="col-md-6 form-group"><label for="appearance-repeat-max">До (минут)</label><input class="form-control" id="appearance-repeat-max" name="repeat_max_minutes" type="number" min="1" max="525600" value="{{ old('repeat_max_minutes', $event->repeat_max_minutes ?? 360) }}" aria-describedby="appearance-auto-help"></div>
</div>
<p id="appearance-auto-help">После завершения события система один раз выберет случайную задержку из этого диапазона. Первый запуск после включения автостарта назначается от текущего времени. Изменение диапазона пересчитывает ожидающий запуск; обычное сохранение сохраняет выбранную дату. Во время активного события новые настройки применяются после его завершения. Проверка запуска — раз в минуту.</p>
@if($event->exists && $event->auto_start_enabled)<p><b>Следующий запуск (UTC):</b> {{ $event->next_start_at?->format('d.m.Y H:i') ?? 'Будет назначен после завершения текущего события' }}</p>@endif
@if($event->auto_start_error)<p class="alert alert-danger" role="alert">Ошибка автостарта: {{ $event->auto_start_error }}</p>@endif
</fieldset>
<fieldset><legend>Разрешённые карты *</legend>
@foreach($maps as $map)<div><input id="appearance-map-{{ $map->id }}" name="map_ids[]" type="checkbox" value="{{ $map->id }}" @checked(in_array($map->id, old('map_ids', $event->map_ids ?? [])))><label for="appearance-map-{{ $map->id }}">{{ $map->name }} (#{{ $map->id }})</label></div>@endforeach
</fieldset>
<button type="submit" class="btn btn-primary">Сохранить настройки</button>
<a href="{{ route('admin.event.appearances.index') }}">К списку</a>
</form>
@if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
@if($event->exists)
<hr>
<h3>Пул {{ $event->type === 'item' ? 'предметов' : 'монстров / боссов' }} ({{ $poolEntries->total() }})</h3>
<p>Добавляйте записи по одной. Вес 0 исключает запись из выбора. Количество записей не ограничено.</p>
@foreach($poolEntries as $entry)
<section class="card mb-3"><div class="card-body">
<h4>#{{ $entry->id }} — {{ $entry->item?->name ?? $entry->monster?->name }}</h4>
@include('event::admin.appearance-pool-form', ['entry' => $entry])
</div></section>
@endforeach
{{ $poolEntries->withQueryString()->links() }}
<section class="card mb-3"><div class="card-body"><h4>Добавить в пул</h4>
@include('event::admin.appearance-pool-form', ['entry' => null])
</div></section>
<hr>
<h3>Варианты сообщений</h3>
<p>Каждый вариант хранится отдельной записью с двумя переводами. Переносы строк допустимы. Количество вариантов не ограничено.</p>
<p>Переменные: :territory — карта, :item — предмет, :monster — монстр, :player — нашедший, :players — участники с уроном, :player_pick и :player_find — глаголы с учётом пола нашедшего. HTML и точная локация запрещены.</p>
@foreach($phases as $phase => $title)
<section class="card mb-3"><div class="card-body">
<h4>{{ $title }} ({{ $variantPages[$phase]->total() }})</h4>
@foreach($variantPages[$phase] as $variant)
<details class="mb-3"><summary>Вариант #{{ $variant->id }} — {{ \Illuminate\Support\Str::limit($variant->text['ru'] ?? '', 100) }}</summary>
@include('event::admin.appearance-message-form', ['variant' => $variant, 'phase' => $phase])
</details>
@endforeach
{{ $variantPages[$phase]->withQueryString()->links() }}
<details @if(old('form_key') === 'message-new-'.$phase) open @endif><summary>Добавить вариант: {{ $title }}</summary>
@include('event::admin.appearance-message-form', ['variant' => null, 'phase' => $phase])
</details>
</div></section>
@endforeach
@else
<p>После сохранения добавьте элементы пула. Начальные варианты сообщений будут созданы автоматически и доступны для редактирования.</p>
@endif
</div></section>
@endsection
