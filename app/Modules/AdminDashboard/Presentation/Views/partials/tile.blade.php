{{-- Плитка с цифрой. Ожидает $tile (App\Modules\AdminDashboard\Application\DTOs\DashboardTile). --}}
@php $tag = $tile->url ? 'a' : 'div'; @endphp
<{{ $tag }} class="adm-stat adm-stat--{{ $tile->tone }}" @if($tile->url) href="{{ $tile->url }}" @endif>
    <div class="adm-stat__icon"><i class="bx {{ $tile->icon }}" aria-hidden="true"></i></div>
    <div class="adm-stat__body">
        <div class="adm-stat__label">{{ $tile->label }}</div>
        <div class="adm-stat__value">{{ $tile->value }}</div>
        @if($tile->hint)
            <div class="adm-stat__hint">{{ $tile->hint }}</div>
        @endif
    </div>
</{{ $tag }}>
