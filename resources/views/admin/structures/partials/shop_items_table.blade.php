<div data-shop-sort-block>
    <form action="{{ route('admin.structure.info.shop_order', $structure->id) }}" method="post" class="p-2">
        @csrf
        <input type="hidden" name="category_id" value="{{ $categoryId }}">
        <span data-shop-order-values>
            @foreach($items as $shopItem)<input type="hidden" name="item_ids[]" value="{{ $shopItem->id }}">@endforeach
        </span>
        <button type="submit" class="btn btn-sm btn-primary" data-shop-order-save disabled>Сохранить порядок</button>
        <small class="text-muted">Перетащите товары за ↕ или используйте ↑ ↓ на маркере. Порядок сохраняется внутри категории.</small>
    </form>
<div class="table-responsive">
    <table class="table table-hover table-bordered mb-none">
        <thead>
        <tr>
            <th width="35"></th>
            <th width="45"></th>
            <th>Название</th>
            <th width="130">Цена (монеты)</th>
            <th width="130">Цена (алмазы)</th>
            @if($structure->isBarterShop())
                <th width="340">Цена предметами</th>
            @endif
            <th width="220">Лимит покупки</th>
            <th width="120">Сортировка</th>
            <th width="150"></th>
        </tr>
        </thead>
        <tbody data-shop-sort-rows>
        @forelse($items as $shopItem)
            <tr style="vertical-align: middle" data-shop-sort-id="{{ $shopItem->id }}">
                <td><button type="button" class="btn btn-xs btn-default" data-shop-sort-handle draggable="true" style="cursor:grab" title="Перетащите или нажмите ↑ ↓" aria-label="Переместить товар">↕</button></td>
                <td>
                    @if($shopItem->item?->image)
                        <img src="{{ $shopItem->item->image }}" width="36" alt="">
                    @endif
                </td>
                <td>
                    @if($shopItem->item)
                        <a href="{{ route('admin.item.info', $shopItem->item->id) }}" target="_blank">
                            {{ $shopItem->item->name }}
                        </a>
                    @else
                        —
                    @endif
                    <select name="share_structure_category_id"
                            form="shop-item-form-{{ $shopItem->id }}"
                            class="form-control form-control-sm mt-2">
                        <option value="">Без категории</option>
                        @foreach($structure->categories->sortBy('name') as $category)
                            <option value="{{ $category->id }}" @selected((int) $shopItem->share_structure_category_id === (int) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="d-flex gap-1 mt-2">
                        <select name="item_class_id" form="shop-item-form-{{ $shopItem->id }}" class="form-control form-control-sm" title="Класс">
                            <option value="">Класс: —</option>
                            @foreach($itemClasses as $itemClass)
                                <option value="{{ $itemClass->id }}" @selected((int) $shopItem->item_class_id === (int) $itemClass->id)>{{ $itemClass->name }}</option>
                            @endforeach
                        </select>
                        <select name="item_set_id" form="shop-item-form-{{ $shopItem->id }}" class="form-control form-control-sm" title="Комплект">
                            <option value="">Комплект: —</option>
                            @foreach($itemSets as $itemSet)
                                <option value="{{ $itemSet->id }}" @selected((int) $shopItem->item_set_id === (int) $itemSet->id)>{{ $itemSet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </td>
                <td>
                    <form id="shop-item-form-{{ $shopItem->id }}"
                          action="{{ route('admin.structure.info.shop_update', [$structure->id, $shopItem->id]) }}"
                          method="post">
                        {{ csrf_field() }}
                    </form>
                    <input type="number"
                           min="0"
                           class="form-control form-control-sm"
                           name="price"
                           form="shop-item-form-{{ $shopItem->id }}"
                           value="{{ $shopItem->price }}">
                </td>
                <td>
                    <input type="number"
                           min="0"
                           class="form-control form-control-sm"
                           name="diamond"
                           form="shop-item-form-{{ $shopItem->id }}"
                           value="{{ $shopItem->diamond }}">
                </td>
                @if($structure->isBarterShop())
                    <td>
                        @foreach($shopItem->requirements as $requirement)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                @if($requirement->item)
                                    <img src="{{ $requirement->item->image }}" width="28" height="28"
                                         style="object-fit: contain" alt="">
                                    <span class="flex-grow-1">
                                        {{ $requirement->item->name }} × {{ $requirement->quantity }}
                                    </span>
                                @else
                                    <span class="flex-grow-1 text-muted">Удалённый предмет × {{ $requirement->quantity }}</span>
                                @endif
                                <form action="{{ route('admin.structure.info.shop_requirement.delete', [$structure->id, $shopItem->id, $requirement->id]) }}"
                                      method="post" onsubmit="return confirm('Убрать предмет из стоимости?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-xs btn-danger" title="Удалить">×</button>
                                </form>
                            </div>
                        @endforeach

                        <form action="{{ route('admin.structure.info.shop_requirement.add', [$structure->id, $shopItem->id]) }}"
                              method="post" class="row g-1 align-items-center">
                            @csrf
                            <div class="col-7">
                                <select name="share_item_id" class="form-control shop-requirement-item-select" required></select>
                            </div>
                            <div class="col-3">
                                <input type="number" name="quantity" min="1" value="1"
                                       class="form-control form-control-sm" required title="Количество">
                            </div>
                            <div class="col-2">
                                <button class="btn btn-xs btn-success" title="Добавить в стоимость">+</button>
                            </div>
                        </form>
                    </td>
                @endif
                <td>
                    @include('admin.partials.shop-purchase-limit', ['offer' => $shopItem, 'formId' => 'shop-item-form-'.$shopItem->id])
                    <label class="mt-2">Мин. очков репутации</label>
                    <input type="number" min="0" name="min_reputation_points" value="{{ $shopItem->min_reputation_points ?? 0 }}" form="shop-item-form-{{ $shopItem->id }}" class="form-control form-control-sm">
                </td>
                <td>
                    <input type="number"
                           class="form-control form-control-sm"
                           name="sort_order"
                           form="shop-item-form-{{ $shopItem->id }}"
                           value="{{ $shopItem->sort_order }}">
                </td>
                <td>
                    <button class="btn btn-xs btn-primary"
                            form="shop-item-form-{{ $shopItem->id }}">Сохранить</button>
                    <a href="{{ route('admin.structure.info.shop_delete_item', [$structure->id, $shopItem->share_item_id]) }}"
                       class="btn btn-xs btn-danger"
                       onclick="return confirm('Удалить?')">Удалить</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $structure->isBarterShop() ? 9 : 8 }}" class="text-center text-muted">Нет предметов</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
</div>
@once
@push('footer_scripts')
<script>
(() => {
    if (window.location.hash === '#tab-shop') document.querySelector('a[href="#tab-shop"]')?.click();
    document.querySelectorAll('[data-shop-sort-block]').forEach(block => {
        const body = block.querySelector('[data-shop-sort-rows]');
        const values = block.querySelector('[data-shop-order-values]');
        const save = block.querySelector('[data-shop-order-save]');
        const rows = () => [...body.querySelectorAll('[data-shop-sort-id]')];
        const initial = rows().map(row => row.dataset.shopSortId).join(',');
        let dragged = null;
        function update() {
            const ids = rows().map(row => row.dataset.shopSortId);
            values.replaceChildren(...ids.map(id => {
                const input = document.createElement('input');
                input.type = 'hidden'; input.name = 'item_ids[]'; input.value = id;
                return input;
            }));
            save.disabled = ids.join(',') === initial;
        }
        body.addEventListener('dragstart', event => {
            const handle = event.target.closest('[data-shop-sort-handle]');
            if (!handle) { event.preventDefault(); return; }
            dragged = handle.closest('[data-shop-sort-id]');
            dragged.style.opacity = '0.5';
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', dragged.dataset.shopSortId);
        });
        body.addEventListener('dragover', event => {
            const target = event.target.closest('[data-shop-sort-id]');
            if (!dragged || !target || target === dragged) return;
            event.preventDefault();
            const rect = target.getBoundingClientRect();
            body.insertBefore(dragged, event.clientY < rect.top + rect.height / 2 ? target : target.nextSibling);
        });
        body.addEventListener('drop', event => { if (dragged) { event.preventDefault(); update(); } });
        body.addEventListener('dragend', () => { if (dragged) dragged.style.opacity = ''; dragged = null; update(); });
        body.addEventListener('keydown', event => {
            const handle = event.target.closest('[data-shop-sort-handle]');
            if (!handle || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
            event.preventDefault();
            const row = handle.closest('[data-shop-sort-id]');
            if (event.key === 'ArrowUp' && row.previousElementSibling) body.insertBefore(row, row.previousElementSibling);
            if (event.key === 'ArrowDown' && row.nextElementSibling) body.insertBefore(row.nextElementSibling, row);
            handle.focus(); update();
        });
    });
})();
</script>
@endpush
@endonce
