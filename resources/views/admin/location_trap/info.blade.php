@extends('admin.layout.base')

@section('title')
    Ловушка #{{ $trap->id }}
@endsection

@section('body')

    <div class="row">
        <div class="col-md-8">
            <section class="card">
                <div class="card-body">
                    <form action="{{ route('admin.location-trap.info', $trap->id) }}" method="post">
                        {{ csrf_field() }}

                        @include('admin.location_trap._form')

                        <div class="mt-3">
                            <button class="btn btn-primary">Сохранить</button>
                            <a href="{{ route('admin.location-traps') }}" class="btn btn-success">Назад</a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        @if($trap->mode === \App\Modules\Location\Domain\Enums\TrapPlacementMode::ROTATING)
            <div class="col-md-4">
                <section class="card">
                    <div class="card-body">
                        <h5>Текущие очаги ({{ $trap->hotspots->count() }})</h5>
                        <p class="text-muted mb-2">
                            Следующая смена: {{ $trap->next_rotate_at?->format('d.m.Y H:i') ?? '—' }}
                        </p>
                        <ul class="mb-3">
                            @forelse($trap->hotspots->sortBy('location_id') as $hotspot)
                                <li>[{{ $hotspot->location_id }}] {{ $hotspot->location?->name }}</li>
                            @empty
                                <li class="text-muted">Очагов нет</li>
                            @endforelse
                        </ul>
                        <form action="{{ route('admin.location-trap.rotate', $trap->id) }}" method="post">
                            {{ csrf_field() }}
                            <button class="btn btn-sm btn-warning">Сменить очаги сейчас</button>
                        </form>
                    </div>
                </section>
            </div>
        @endif
    </div>

@endsection

@push('footer_scripts')
    @include('admin.location_trap._scripts')
@endpush
