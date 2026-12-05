@extends('admin.layout.base')

@section('title')
    Банк игрока: {{ $player->user?->name }}
@endsection

@section('body')
    @include('admin.player._nav', ['active' => 'bank'])

    <section class="card">
        <header class="card-header"><h2 class="card-title">Банковский счёт</h2></header>
        <div class="card-body">
            @if($player->user)
                <dl class="row mb-0">
                    <dt class="col-sm-3">Номер счёта</dt>
                    <dd class="col-sm-9">{{ $player->user->bank_account ?: 'Не открыт' }}</dd>
                    <dt class="col-sm-3">Баланс</dt>
                    <dd class="col-sm-9">{{ number_format((int) $player->user->bank_balance, 0, '.', ' ') }} монет</dd>
                    <dt class="col-sm-3">Монеты в кошельке</dt>
                    <dd class="col-sm-9">{{ number_format((int) $player->user->money, 0, '.', ' ') }}</dd>
                </dl>
            @else
                <div class="text-muted">Пользователь не найден.</div>
            @endif
        </div>
    </section>
@endsection
