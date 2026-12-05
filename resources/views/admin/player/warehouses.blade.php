@extends('admin.layout.base')

@section('title')
    Хранилище игрока: {{ $player->user?->name }}
@endsection

@section('body')
    @include('admin.player._nav', ['active' => 'warehouses'])

    @forelse($warehouses as $structureId => $items)
        @php($structure = $structures->get($structureId))
        <section class="card mb-3">
            <header class="card-header">
                <h2 class="card-title">
                    {{ $structure?->name ?? 'Хранилище' }}
                    @if($structure?->location)
                        <small class="text-muted">— {{ $structure->location->map?->name ?? $structure->location->name }}</small>
                    @endif
                </h2>
            </header>
            <div class="card-body table-responsive">
                <table class="table table-hover table-bordered mb-none">
                    <thead><tr><th width="50">ID</th><th width="50"></th><th>Предмет</th><th width="100">Количество</th></tr></thead>
                    <tbody>
                    @foreach($items as $entry)
                        @php($shareItem = $entry->item?->itemInfo)
                        <tr style="vertical-align:middle">
                            <td>{{ $entry->id }}</td>
                            <td>@if($shareItem?->image)<a href="{{ route('admin.item.info', ['item' => $shareItem->id]) }}" target="_blank" rel="noopener"><img src="{{ $shareItem->image }}" style="width:36px" alt=""></a>@endif</td>
                            <td>@if($shareItem)<a href="{{ route('admin.item.info', ['item' => $shareItem->id]) }}" target="_blank" rel="noopener">{{ $shareItem->name }}</a>@else—@endif</td>
                            <td>{{ $entry->count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <section class="card"><div class="card-body text-muted">В личных хранилищах нет предметов.</div></section>
    @endforelse
@endsection
