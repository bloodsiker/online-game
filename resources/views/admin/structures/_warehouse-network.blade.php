<div class="form-group">
    <label class="col-form-label" for="warehouse-network">Сеть хранилищ</label>
    <input id="warehouse-network" name="warehouse_network_name" list="warehouse-networks" maxlength="100"
           class="form-control" value="{{ old('warehouse_network_name', isset($structure) ? $structure->warehouseNetwork?->name : '') }}">
    <datalist id="warehouse-networks">
        @foreach($warehouseNetworks as $networkName)<option value="{{ $networkName }}"></option>@endforeach
    </datalist>
    <small class="form-text text-muted">Для личных и клановых хранилищ. Укажите одинаковую сеть в разных городах, чтобы связать просмотр содержимого. Новое название создаст новую сеть. Пустое поле отключает связь. Личные и клановые предметы показываются отдельно.</small>
</div>
