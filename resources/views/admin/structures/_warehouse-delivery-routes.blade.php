@if(($warehouseDeliveryRoutes ?? collect())->isNotEmpty())
    <div class="form-group">
        <label class="col-form-label">Базовое время доставки между городами, мин</label>
        @foreach($warehouseDeliveryRoutes as $route)
            <div class="row align-items-center mb-2">
                <label class="col-md-8 mb-0" for="warehouse-delivery-minutes-{{ $route['id'] }}">{{ $route['label'] }}</label>
                <div class="col-md-4">
                    <input id="warehouse-delivery-minutes-{{ $route['id'] }}" type="number" name="warehouse_delivery_minutes[{{ $route['id'] }}]"
                           class="form-control" min="10" max="60" step="1"
                           value="{{ old('warehouse_delivery_minutes.'.$route['id'], $route['minutes']) }}">
                </div>
            </div>
        @endforeach
        <small class="form-text text-muted">Время задаётся отдельно для каждой пары городов. По умолчанию — 10 минут; увеличьте его для более дальних маршрутов. Ползунок игрока уменьшает базовое время за дополнительную плату.</small>
    </div>
@endif
