@extends('admin.layout.base')
@section('title', 'Событийные появления')
@section('body')
<section class="card"><div class="card-body">
@if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<p><a class="btn btn-primary" href="{{ route('admin.event.appearances.create', ['type' => 'item']) }}">Создать событие с предметом</a>
<a class="btn btn-primary" href="{{ route('admin.event.appearances.create', ['type' => 'monster']) }}">Создать событие с монстром / боссом</a></p>
<table class="table table-bordered"><thead><tr><th>ID</th><th>Название</th><th>Тип</th><th>Срок, мин.</th><th>Автостарт</th><th>Следующий запуск (UTC)</th><th>Действия</th></tr></thead><tbody>
@foreach($events as $event)<tr><td>{{ $event->id }}</td><td>{{ $event->name }}</td><td>{{ $event->type === 'item' ? 'Предмет' : 'Монстр / босс' }}</td><td>{{ $event->duration_minutes }}</td><td>{{ $event->auto_start_enabled ? 'Через '.$event->repeat_min_minutes.'–'.$event->repeat_max_minutes.' мин. после завершения' : 'Выключен' }}</td><td>{{ $event->next_start_at?->format('d.m.Y H:i') ?? ($event->auto_start_enabled ? 'После завершения текущего события' : '—') }}@if($event->auto_start_error)<p class="text-danger">{{ $event->auto_start_error }}</p>@endif</td><td>
<a href="{{ route('admin.event.appearances.edit', $event) }}">Настроить</a>
<form method="post" action="{{ route('admin.event.appearances.start', $event) }}" style="display:inline">@csrf<button class="btn btn-sm btn-success" type="submit">Запустить</button></form></td></tr>@endforeach
</tbody></table>
<h3>История запусков</h3>
<table class="table table-bordered"><thead><tr><th>Запуск / событие</th><th>Карта / локация (только админ)</th><th>Статус</th><th>Начало</th><th>Срок</th><th>Завершён</th><th>Объявления</th></tr></thead><tbody>
@foreach($runs as $run)<tr><td>#{{ $run->id }} / #{{ $run->appearance_event_id }}</td><td>{{ $run->snapshot['territory']['ru'] ?? $run->map_id }} / {{ $run->location_id }}</td><td>{{ ['active'=>'Активно','found'=>'Предмет найден','killed'=>'Монстр убит','expired'=>'Время вышло'][$run->status] ?? $run->status }}</td><td>{{ $run->created_at }}</td><td>{{ $run->expires_at }}</td><td>{{ $run->finished_at }}</td><td><details><summary>Тексты</summary>@foreach($run->announcements ?? [] as $announcement)<p>{{ $announcement['text']['ru'] }}</p>@endforeach</details></td></tr>@endforeach
</tbody></table>{{ $runs->links() }}
</div></section>
@endsection
