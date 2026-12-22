@extends('admin.layout.base')

@section('title')
    {{ $item->name }}
@endsection

@section('body')

    @include('admin.item.navigation', ['item' => $item])

    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <div class="card-body">
                    <div class="tabs">
                        <ul class="nav nav-tabs">
                            <li class="nav-item"><a class="nav-link" data-bs-target="#tab-translations" href="#tab-translations" data-bs-toggle="tab">Переводы</a></li>
                            <li class="nav-item active">
                                <a class="nav-link active" data-bs-target="#tab-main" href="#tab-main" data-bs-toggle="tab">Основная</a>
                            </li>
                            @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::ARTIFACT)
                                <li class="nav-item"><a class="nav-link" data-bs-target="#tab-artifact-upgrade" href="#tab-artifact-upgrade" data-bs-toggle="tab">Заточка артефакта</a></li>
                            @endif
                            <li class="nav-item">
                                <a class="nav-link" data-bs-target="#tab-rarity-upgrade" href="#tab-rarity-upgrade" data-bs-toggle="tab">Апгрейд редкости</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-target="#tab-requirements" href="#tab-requirements" data-bs-toggle="tab">Требования</a>
                            </li>
                            @if($item->recipe)
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-recipe" href="#tab-recipe" data-bs-toggle="tab">Рецепт</a>
                                </li>
                            @endif
                            @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::HOLIDAY_GIFT)
                                <li class="nav-item"><a class="nav-link" href="#tab-holiday-contents" data-bs-toggle="tab">Содержимое подарка</a></li>
                            @endif
                            @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::CHEST)
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-lock" href="#tab-lock" data-bs-toggle="tab">Замок и ловушка</a>
                                </li>
                            @endif
                            @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::GEM)
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-gem" href="#tab-gem" data-bs-toggle="tab">Камень</a>
                                </li>
                            @endif
                            @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::RUNE)
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-rune" href="#tab-rune" data-bs-toggle="tab">Руна</a>
                                </li>
                            @endif
                            @if(in_array($item->type, [\App\Modules\Share\Domain\Enums\ShareItemType::WEAPON, \App\Modules\Share\Domain\Enums\ShareItemType::SHIELD], true))
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-innate-passive" href="#tab-innate-passive" data-bs-toggle="tab">Встроенная пассивка</a>
                                </li>
                            @endif
                            @if($item->upgrade_scroll_type !== null || $item->type === \App\Modules\Share\Domain\Enums\ShareItemType::SCROLL)
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-scroll" href="#tab-scroll" data-bs-toggle="tab">Свиток заточки</a>
                                </li>
                            @endif
                            @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::BOOK)
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-target="#tab-book" href="#tab-book" data-bs-toggle="tab">Книга</a>
                                </li>
                            @endif
                        </ul>

                        <form id="item-info-form" action="{{ route('admin.item.info', $item->id) }}" method="post" enctype="multipart/form-data" data-floating-save-form>
                            {{ csrf_field() }}
                            <div class="tab-content">
                                @include('admin.item.partials.translations')

                                {{-- ОСНОВНАЯ --}}
                                <div id="tab-main" class="tab-pane active">
                                    <div class="row pt-3 pb-3">
                                        <div class="col-lg-4">
                                            <div class="form-group">
                                                <label class="col-form-label">Тип</label>
                                                <select class="form-control" name="type" data-plugin-selectTwo>
                                                    @foreach(\App\Modules\Share\Domain\Enums\ShareItemType::cases() as $type)
                                                        <option value="{{ $type->value }}" @selected(old('type', $item->type->value) === $type->value)>{{ $type->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @include('admin.item.partials.container-fields', ['item' => $item])
                                            <div class="form-group">
                                                <label class="col-form-label">Мгновенная награда</label>
                                                <select class="form-control" name="instant_reward_type">
                                                    <option value="">Нет</option>
                                                    @foreach(\App\Modules\Item\Domain\Enums\InstantRewardType::cases() as $rewardType)
                                                        <option value="{{ $rewardType->value }}" @selected(old('instant_reward_type', $item->instantReward?->reward_type->value) === $rewardType->value)>{{ $rewardType->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <small class="form-text text-muted">Количество в содержимом сундука или тайника используется как сумма. Предмет не сохраняется в рюкзаке.</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Редкость</label>
                                                <select class="form-control" name="rarity">
                                                    @foreach($rarities as $rarity)
                                                        <option value="{{ $rarity->value }}"
                                                                style="color:{{ $rarity->color() }}"
                                                                @selected($item->rarity === $rarity)>
                                                            {{ $rarity->label() }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Слот</label>
                                                <select class="form-control" name="slot" data-plugin-selectTwo>
                                                    <option value=""></option>
                                                    @foreach(\App\Modules\Share\Domain\Enums\ShareItemSlot::cases() as $slot)
                                                        <option value="{{ $slot->value }}" @selected($item->slot === $slot)>{{ $slot->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Изображение</label>
                                                <div class="mb-2">
                                                    <img id="item-image-preview" src="{{ $item->image }}" alt=""
                                                         style="width:64px;height:64px;object-fit:contain;border:1px solid #ddd;border-radius:4px;background:#f5f5f5;{{ $item->image ? '' : 'display:none;' }}">
                                                    @if($item->image)
                                                        <br><small class="text-muted">{{ $item->image }}</small>
                                                    @endif
                                                </div>
                                                <input type="file" class="form-control" name="image" id="image" accept="image/*">
                                                @if($item->getRawOriginal('image'))
                                                    <div class="checkbox-custom checkbox-danger mt-1">
                                                        <input type="checkbox" id="item-delete-image" name="delete_image" value="1">
                                                        <label for="item-delete-image">Удалить картинку</label>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Картинка без фона</label>
                                                <div class="mb-2">
                                                    <img id="item-transparent-image-preview" src="{{ $item->transparent_image ?? '' }}" alt=""
                                                         style="width:64px;height:64px;object-fit:contain;border:1px solid #ddd;border-radius:4px;background:#f5f5f5;{{ $item->transparent_image ? '' : 'display:none;' }}">
                                                    @if($item->transparent_image)
                                                        <br><small class="text-muted">{{ $item->transparent_image }}</small>
                                                    @endif
                                                </div>
                                                <input type="file" class="form-control" name="transparent_image" id="transparent_image" accept="image/png,image/webp,image/gif">
                                                <small class="form-text text-muted">Для карточек и интерфейсов с прозрачным фоном.</small>
                                                @if($item->getRawOriginal('transparent_image'))
                                                    <div class="checkbox-custom checkbox-danger mt-1">
                                                        <input type="checkbox" id="item-delete-transparent-image" name="delete_transparent_image" value="1">
                                                        <label for="item-delete-transparent-image">Удалить картинку без фона</label>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-lg-3">
                                            <div class="form-group">
                                                <label class="col-form-label">Цена</label>
                                                <input type="number" class="form-control" name="price" value="{{ $item->price }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label" for="diamond_price">Стоимость в бриллиантах</label>
                                                <input type="number" class="form-control" id="diamond_price" name="diamond_price" min="0" step="0.01" value="{{ old('diamond_price', $item->diamond_price ?? 0) }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Количество кристаллов</label>
                                                <input type="number" class="form-control" name="break_crystal" value="{{ $item->break_crystal }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Количество использований</label>
                                                <input type="number" class="form-control" name="count_use" value="{{ $item->count_use }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label" for="max_drop_level_difference">Макс. разница уровней для дропа</label>
                                                <input type="number" min="0" max="255" class="form-control" id="max_drop_level_difference" name="max_drop_level_difference" value="{{ old('max_drop_level_difference', $item->max_drop_level_difference) }}">
                                                <small class="form-text text-muted">Пусто — предмет выпадает всегда. Лимит учитывает, насколько уровень игрока выше уровня моба.</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label" for="expire">Срок жизни на локации, минут</label>
                                                <input type="number" min="1" class="form-control" id="expire" name="expire" value="{{ old('expire', $item->expire) }}">
                                                <small class="form-text text-muted">Оставьте пустым, чтобы предмет не исчезал.</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Одна/Две руки</label>
                                                <select class="form-control" name="is_two_hand">
                                                    <option value="0" @selected(!$item->is_two_hand)>Одна рука</option>
                                                    <option value="1" @selected($item->is_two_hand)>Две руки</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-lg-3">
                                            <div class="form-group">
                                                <label class="col-form-label">Навык / профессия</label>
                                                <select name="skill_id" class="form-control" data-plugin-selectTwo
                                                        data-plugin-options='{ "placeholder": "Не выбран", "allowClear": true }'>
                                                    <option value=""></option>
                                                    @foreach($skills as $skill)
                                                        <option value="{{ $skill->id }}" @selected($item->skill_id === $skill->id)>{{ $skill->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Необходим уровень навыка</label>
                                                <input type="number" class="form-control" name="skill_lvl" value="{{ $item->skill_lvl }}" autocomplete="off">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Опыт навыка за действие</label>
                                                <input type="number" class="form-control" name="skill_exp" value="{{ $item->skill_exp }}" autocomplete="off">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Время добычи, сек.</label>
                                                <input type="number" min="1" class="form-control" name="gathering_time_seconds" value="{{ $item->gathering_time_seconds }}" autocomplete="off">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Время респавна, сек.</label>
                                                <input type="number" min="1" class="form-control" name="gathering_respawn_seconds" value="{{ $item->gathering_respawn_seconds }}" autocomplete="off">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Семейство инструмента для добычи</label>
                                                <select name="gathering_tool_family" class="form-control" data-plugin-selectTwo data-plugin-options='{ "placeholder": "Не выбрано", "allowClear": true }'>
                                                    <option value=""></option>
                                                    @foreach($toolFamilies as $family)
                                                        <option value="{{ $family->value }}" @selected($item->gathering_tool_family === $family->value)>{{ $family->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <small class="form-text text-muted">Для ресурса: подойдёт любой инструмент этого семейства, тир только ускоряет добычу.</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Семейство инструмента (если это инструмент)</label>
                                                <select name="tool_family" class="form-control" data-plugin-selectTwo data-plugin-options='{ "placeholder": "Не выбрано", "allowClear": true }'>
                                                    <option value=""></option>
                                                    @foreach($toolFamilies as $family)
                                                        <option value="{{ $family->value }}" @selected($item->tool_family === $family->value)>{{ $family->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Бонус скорости добычи, %</label>
                                                <input type="number" min="0" max="100" class="form-control" name="gathering_speed_bonus_percent" value="{{ $item->gathering_speed_bonus_percent }}">
                                                <small class="form-text text-muted">На сколько % быстрее добывается ресурс с этим инструментом в руке. 0 — обычная скорость.</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Шанс двойной добычи, %</label>
                                                <input type="number" min="0" max="100" class="form-control" name="gathering_double_chance_percent" value="{{ $item->gathering_double_chance_percent }}">
                                                <small class="form-text text-muted">Шанс получить ×2 ресурса за одну добычу с этим инструментом в руке. 0 — без шанса.</small>
                                            </div>

                                        </div>

                                        <div class="col-lg-2">
                                            <div class="form-group">
                                                <label class="col-form-label">Активный</label>
                                                <select class="form-control" name="is_active">
                                                    <option value="1" @selected($item->is_active)>Да</option>
                                                    <option value="0" @selected(!$item->is_active)>Нет</option>
                                                </select>
                                                @if($item->type->value === 'treasure_map')
                                                    <small class="text-muted">Активация доступна после создания настроек поиска в разделе <a href="{{ route('admin.treasure_maps.index') }}">«Карты сокровищ»</a>.</small>
                                                @endif
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Можно продать магазину</label>
                                                <select class="form-control" name="is_sell">
                                                    <option value="1" @selected($item->is_sell)>Да</option>
                                                    <option value="0" @selected(!$item->is_sell)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Можно продать на аукционе</label>
                                                <select class="form-control" name="is_auction_sellable">
                                                    <option value="1" @selected($item->is_auction_sellable)>Да</option>
                                                    <option value="0" @selected(!$item->is_auction_sellable)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Можно передать игроку</label>
                                                <select class="form-control" name="is_give">
                                                    <option value="1" @selected($item->is_give)>Да</option>
                                                    <option value="0" @selected(!$item->is_give)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Можно положить в клановый банк</label>
                                                <select class="form-control" name="is_clan_warehouse_allowed">
                                                    <option value="1" @selected($item->is_clan_warehouse_allowed)>Да</option>
                                                    <option value="0" @selected(!$item->is_clan_warehouse_allowed)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Можно положить в хранилище</label>
                                                <select class="form-control" name="is_warehouse_allowed">
                                                    <option value="1" @selected($item->is_warehouse_allowed)>Да</option>
                                                    <option value="0" @selected(!$item->is_warehouse_allowed)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Можно выбросить</label>
                                                <select class="form-control" name="is_droppable">
                                                    <option value="1" @selected($item->is_droppable)>Да</option>
                                                    <option value="0" @selected(!$item->is_droppable)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Складывается в одну ячейку</label>
                                                <select class="form-control" name="is_stackable">
                                                    <option value="1" @selected($item->is_stackable)>Да</option>
                                                    <option value="0" @selected(!$item->is_stackable)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Имеет вес</label>
                                                <select class="form-control" name="is_weight">
                                                    <option value="1" @selected($item->is_weight)>Да</option>
                                                    <option value="0" @selected(!$item->is_weight)>Нет</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Использовать в слоте</label>
                                                <select class="form-control" name="is_slot_usable">
                                                    <option value="0" @selected(!$item->is_slot_usable)>Нет</option>
                                                    <option value="1" @selected($item->is_slot_usable)>Да</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Пункт «Использовать» в рюкзаке</label>
                                                <select class="form-control" name="is_use">
                                                    <option value="0" @selected(!$item->is_use)>По типу предмета</option>
                                                    <option value="1" @selected($item->is_use)>Всегда показывать</option>
                                                </select>
                                                <small class="text-muted">Для типов вне белого списка (potion/eat/scroll/artifact/chest/gift) — например «Разное».</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Тир отмычки</label>
                                                <input type="number" min="1" max="6" class="form-control" name="lockpick_tier" value="{{ old('lockpick_tier', $item->lockpickConfig?->tier ?? 1) }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Ускорение взлома, %</label>
                                                <input type="number" min="0" max="90" class="form-control" name="lockpick_speed_bonus_percent" value="{{ old('lockpick_speed_bonus_percent', $item->lockpickConfig?->speed_bonus_percent ?? 0) }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Шанс сохранить при неудаче, %</label>
                                                <input type="number" min="0" max="100" class="form-control" name="lockpick_failure_preserve_chance_percent" value="{{ old('lockpick_failure_preserve_chance_percent', $item->lockpickConfig?->failure_preserve_chance_percent ?? 0) }}">
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Шанс обезвредить ловушку, %</label>
                                                <input type="number" min="0" max="100" class="form-control" name="lockpick_trap_avoid_chance_percent" value="{{ old('lockpick_trap_avoid_chance_percent', $item->lockpickConfig?->trap_avoid_chance_percent ?? 0) }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::CHEST)
                                    <div id="tab-lock" class="tab-pane">
                                        <div class="row pt-3 pb-3">
                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label class="col-form-label">Сложность замка</label>
                                                    <input type="number" min="0" max="300" class="form-control" name="lock_required_skill" value="{{ old('lock_required_skill', $item->lockConfig?->lock_required_skill ?? 0) }}" form="item-info-form">
                                                    <small class="form-text text-muted">0 — сундук открывается без взлома.</small>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Базовое время взлома, сек.</label>
                                                    <input type="number" min="2" max="3600" class="form-control" name="lock_duration_seconds" value="{{ old('lock_duration_seconds', $item->lockConfig?->lock_duration_seconds ?? 12) }}" form="item-info-form">
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Опыт Взломщика за успех</label>
                                                    <input type="number" min="1" max="65535" class="form-control" name="lockpicking_experience_reward" value="{{ old('lockpicking_experience_reward', $item->lockConfig?->experience_reward) }}" placeholder="Автоматически" form="item-info-form">
                                                    <small class="form-text text-muted">Пусто — сложность замка / 10, минимум 1.</small>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Минимальный шанс взлома, %</label>
                                                    <input type="number" min="0" max="95" class="form-control" name="minimum_success_chance_percent" value="{{ old('minimum_success_chance_percent', $item->lockConfig?->minimum_success_chance_percent ?? 5) }}" form="item-info-form">
                                                    <small class="form-text text-muted">Ни навык, ни ловушка, ни низкий тир отмычки не опустят итоговый шанс ниже этого значения.</small>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Снижение шанса взлома, %</label>
                                                    <input type="number" min="0" max="95" class="form-control" name="trap_chance_penalty_percent" value="{{ old('trap_chance_penalty_percent', $item->lockConfig?->trap_chance_penalty_percent ?? 0) }}" form="item-info-form">
                                                    <small class="form-text text-muted">Вычитается из базового шанса с учётом настроенного минимального порога.</small>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label class="col-form-label">Дебафф при неудаче</label>
                                                    <select class="form-control" name="trap_effect_id" data-plugin-selectTwo data-plugin-options='{ "placeholder": "Не выбран", "allowClear": true }' form="item-info-form">
                                                        <option value=""></option>
                                                        @foreach($debuffEffects as $effect)
                                                            <option value="{{ $effect->id }}" @selected((int) old('trap_effect_id', $item->lockConfig?->trap_effect_id) === $effect->id)>{{ $effect->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Длительность дебаффа, сек.</label>
                                                    <input type="number" min="1" max="86400" class="form-control" name="trap_effect_duration_seconds" value="{{ old('trap_effect_duration_seconds', $item->lockConfig?->trap_effect_duration_seconds ?? 60) }}" form="item-info-form">
                                                    <small class="form-text text-muted">Повторное наложение обновляет длительность, но не усиливает эффект.</small>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Мгновенный урон от макс. HP, %</label>
                                                    <input type="number" min="0" max="100" class="form-control" name="trap_damage_percent" value="{{ old('trap_damage_percent', $item->lockConfig?->trap_damage_percent ?? 0) }}" form="item-info-form">
                                                </div>
                                                <div class="alert alert-info py-2">Ловушка срабатывает только после неудачного завершения взлома. При успехе или отмене дебафф и урон не применяются.</div>
                                            </div>
                                        </div>
                                        @include('admin.item.partials.chest-contents')
                                    </div>
                                @endif

                                @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::HOLIDAY_GIFT)
                                    <div id="tab-holiday-contents" class="tab-pane">
                                        @include('admin.item.partials.chest-contents', ['holidayGift' => true])
                                    </div>
                                @endif

                                @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::ARTIFACT)
                                    <div id="tab-artifact-upgrade" class="tab-pane">
                                        @include('admin.item.partials.artifact-upgrade')
                                    </div>
                                @endif
                                <div id="tab-rarity-upgrade" class="tab-pane">
                                    <div class="row pt-3 pb-3">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="col-form-label">Предмет после апгрейда</label>
                                                <select name="upgrade_to_share_item_id" class="form-control" data-plugin-selectTwo data-plugin-options='{ "placeholder": "Не настроен", "allowClear": true }'>
                                                    <option value=""></option>
                                                    @foreach($upgradeTargets as $target)
                                                        <option value="{{ $target->id }}" @selected($item->upgrade_to_share_item_id === $target->id)>
                                                            [{{ $target->id }}] {{ $target->name }} — {{ $target->rarity->label() }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <small class="form-text text-muted">Экземпляр предмета превратится в выбранный предмет, сохранив заточку, камни и руны.</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="col-form-label">Стоимость в монетах</label>
                                                <input type="number" min="0" class="form-control" name="upgrade_gold_cost" value="{{ old('upgrade_gold_cost', $item->upgrade_gold_cost) }}">
                                                <small class="form-text text-muted">Материалы добавляются ниже после сохранения предмета.</small>
                                            </div>
                                        </div>
                                    </div>
                                    @include('admin.item.partials.rarity-upgrade-materials')
                                </div>

                                {{-- КАМЕНЬ --}}
                                @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::GEM)
                                    <div id="tab-gem" class="tab-pane">
                                        <div class="row pt-3 pb-3">
                                            <div class="col-lg-6">
                                                <p class="text-muted">Каждый элемент: <code>{"type": "attack", "value": 10}</code></p>
                                                <div class="form-group">
                                                    <label class="col-form-label">Статы камня (JSON)</label>
                                                    <textarea class="form-control font-monospace" name="gem_stats_json" rows="10" id="info_gem_stats_json">{{ old('gem_stats_json', json_encode($item->gem_stats ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <label class="col-form-label">Конструктор</label>
                                                <div id="info-gem-builder"></div>
                                                <button type="button" class="btn btn-secondary btn-sm mt-2" id="info-gem-add-row">+ Добавить стат</button>
                                                <button type="button" class="btn btn-info btn-sm mt-2" id="info-gem-load">← Загрузить из JSON</button>
                                                <button type="button" class="btn btn-primary btn-sm mt-2" id="info-gem-apply">Применить в JSON</button>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- РУНА --}}
                                @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::RUNE)
                                    <div id="tab-rune" class="tab-pane">
                                        <div class="row pt-3 pb-3">
                                            <div class="col-lg-4">
                                                <div class="form-group">
                                                    <label class="col-form-label">Редкость руны</label>
                                                    <select class="form-control" name="rune_rarity">
                                                        <option value="">— не указана —</option>
                                                        @foreach(\App\Modules\Structure\Blacksmith\Domain\Enums\RuneRarity::cases() as $rarity)
                                                            <option value="{{ $rarity->value }}"
                                                                @selected(old('rune_rarity', $item->rune_rarity?->value) === $rarity->value)
                                                                style="color: {{ $rarity->color() }}">
                                                                {{ $rarity->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Куда вставляется</label>
                                                    <select class="form-control" name="rune_target">
                                                        @foreach(\App\Modules\Structure\Blacksmith\Domain\Enums\RuneTarget::cases() as $target)
                                                            <option value="{{ $target->value }}" @selected(old('rune_target', $item->rune_target?->value ?? 'equipment') === $target->value)>{{ $target->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                    <small class="text-muted">«Сумки» — руна вместимости: фиксированно даёт места в рюкзаке по редкости (config game.runes.bag_slot_bonus), пул статов не используется.</small>
                                                </div>
                                            </div>
                                            <div class="col-lg-8">
                                                <label class="col-form-label">Пул статов руны</label>
                                                <p class="text-muted small">Отметьте статы, которые могут выпасть при вставке руны:</p>
                                                <div class="row">
                                                    @php
                                                        $runeStats = ['attack' => 'Атака', 'armor' => 'Защита', 'hp_max' => 'Макс HP', 'mp_max' => 'Макс MP', 'strength' => 'Сила', 'agility' => 'Ловкость', 'intelligence' => 'Интеллект', 'critical' => 'Крит шанс', 'dodge' => 'Уворот'];
                                                        $currentPool = old('rune_stat_pool', $item->rune_stat_pool ?? []);
                                                    @endphp
                                                    @foreach($runeStats as $key => $label)
                                                        <div class="col-lg-4 col-md-6">
                                                            <div class="checkbox">
                                                                <label>
                                                                    <input type="checkbox" name="rune_stat_pool[]" value="{{ $key }}" @checked(in_array($key, $currentPool))>
                                                                    {{ $label }}
                                                                </label>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- ВСТРОЕННАЯ ПАССИВКА (оружие/щит) --}}
                                @if(in_array($item->type, [\App\Modules\Share\Domain\Enums\ShareItemType::WEAPON, \App\Modules\Share\Domain\Enums\ShareItemType::SHIELD], true))
                                    <div id="tab-innate-passive" class="tab-pane">
                                        <div class="row pt-3 pb-3">
                                            <div class="col-lg-4">
                                                <div class="form-group">
                                                    <label class="col-form-label">Тип пассивки</label>
                                                    <select class="form-control" name="innate_passive_type">
                                                        <option value="">— нет —</option>
                                                        @foreach(\App\Modules\Share\Domain\Enums\CombatPassiveType::cases() as $passiveType)
                                                            <option value="{{ $passiveType->value }}"
                                                                @selected(old('innate_passive_type', $item->innate_passive_type?->value) === $passiveType->value)>
                                                                {{ $passiveType->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <p class="text-muted small mt-1">Срабатывает прямо с этого предмета, без вставки руны в слот (складывается с руной, если она тоже стоит).</p>
                                                </div>
                                            </div>
                                            <div class="col-lg-3">
                                                <div class="form-group">
                                                    <label class="col-form-label">Значение, %</label>
                                                    <input type="number" class="form-control" name="innate_passive_value" min="1" max="100"
                                                           value="{{ old('innate_passive_value', $item->innate_passive_value) }}">
                                                </div>
                                            </div>
                                            <div class="col-lg-5">
                                                <label class="col-form-label">Все типы пассивок</label>
                                                @foreach(\App\Modules\Share\Domain\Enums\CombatPassiveType::cases() as $passiveType)
                                                    <div class="mb-1">
                                                        <strong>{{ $passiveType->label() }}</strong>
                                                        <span class="text-muted small"> — {{ $passiveType->description(0) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- СВИТОК ЗАТОЧКИ --}}
                                @if($item->upgrade_scroll_type !== null || $item->type === \App\Modules\Share\Domain\Enums\ShareItemType::SCROLL)
                                    <div id="tab-scroll" class="tab-pane">
                                        <div class="row pt-3 pb-3">
                                            <div class="col-lg-5">
                                                <div class="form-group">
                                                    <label class="col-form-label">Тип свитка заточки</label>
                                                    <select class="form-control" name="upgrade_scroll_type">
                                                        <option value="">— не свиток заточки —</option>
                                                        @foreach(\App\Modules\Structure\Blacksmith\Domain\Enums\UpgradeScrollType::cases() as $scrollType)
                                                            <option value="{{ $scrollType->value }}"
                                                                @selected(old('upgrade_scroll_type', $item->upgrade_scroll_type?->value) === $scrollType->value)>
                                                                {{ $scrollType->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mt-3">
                                                    @foreach(\App\Modules\Structure\Blacksmith\Domain\Enums\UpgradeScrollType::cases() as $scrollType)
                                                        <div class="mb-2">
                                                            <strong>{{ $scrollType->label() }}</strong>
                                                            <span class="text-muted small"> — {{ $scrollType->description() }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- КНИГА --}}
                                @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::BOOK)
                                    <div id="tab-book" class="tab-pane">
                                        <div class="row pt-3 pb-3">
                                            <div class="col-lg-5">
                                                <div class="form-group">
                                                    <label class="col-form-label">Заклинание</label>
                                                    <select name="magic_skill_id" class="form-control" data-plugin-selectTwo
                                                            data-plugin-options='{ "placeholder": "Не выбрано", "allowClear": true }'>
                                                        <option value=""></option>
                                                        @foreach($magicSkills as $id => $name)
                                                            <option value="{{ $id }}"
                                                                @selected(old('magic_skill_id', $item->magicSkillBook?->magic_skill_id) == $id)
                                                                @disabled(in_array($id, $claimedMagicSkillIds))>
                                                                {{ $name }}{{ in_array($id, $claimedMagicSkillIds) ? ' (уже привязано)' : '' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <small class="form-text text-muted">Игрок, использующий эту книгу, изучит выбранное заклинание.</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- ТРЕБОВАНИЯ ДЛЯ НАДЕВАНИЯ / ИСПОЛЬЗОВАНИЯ --}}
                                <div id="tab-requirements" class="tab-pane">
                                    @include('admin.item.partials.requirements')
                                </div>

                                <div id="tab-recipe" class="tab-pane">
                                    @if($item->recipe)
                                        <div class="row pt-3 pb-3">
                                            <div class="col-md-4">
                                                <div class="form-group form-check">
                                                    <input type="checkbox" class="form-check-input" id="chk-random-result" name="is_random_result" value="1"
                                                           form="recipe-update-form" @checked($item->recipe->is_random_result)>
                                                    <label class="form-check-label" for="chk-random-result">Случайный результат (пул из осколков)</label>
                                                    <small class="form-text text-muted d-block">Если включено - крафт выдаёт случайный предмет из пула справа (с учётом весов), поле «Крафт предмета» ниже игнорируется.</small>
                                                </div>
                                                <div class="form-group" id="block-kraft-item">
                                                    <label class="col-form-label">Крафт предмета</label>
                                                    <select id="sel-kraft-item" name="kraft_item_id" form="recipe-update-form" class="form-control">
                                                        @if($item->recipe->kraft_item_id && $item->recipe->kraftItem)
                                                            <option value="{{ $item->recipe->kraftItem->id }}" selected>
                                                                [{{ $item->recipe->kraftItem->id }}] {{ $item->recipe->kraftItem->name }}
                                                            </option>
                                                        @endif
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Процент успеха (%)</label>
                                                    <input type="number" class="form-control" name="percent" form="recipe-update-form" value="{{ $item->recipe->percent }}" min="0" max="100">
                                                </div>
                                                <div class="form-group">
                                                    <label class="col-form-label">Использование рецепта</label>
                                                    <select name="unlock_type" form="recipe-update-form" class="form-control">
                                                        @foreach(\App\Modules\Share\Domain\Enums\RecipeUnlockType::cases() as $unlockType)
                                                            <option value="{{ $unlockType->value }}"
                                                                    @selected(old('unlock_type', $item->recipe->unlock_type?->value ?? \App\Modules\Share\Domain\Enums\RecipeUnlockType::SINGLE_USE->value) === $unlockType->value)>
                                                                {{ $unlockType->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <small class="form-text text-muted">Изучаемый рецепт расходуется при изучении и затем навсегда доступен в мастерской. Одноразовый расходуется при крафте в кузнице.</small>
                                                </div>
                                                <button class="btn btn-primary btn-sm" form="recipe-update-form">Сохранить рецепт</button>
                                            </div>
                                            <div class="col-md-8">
                                                <div class="mb-3">
                                                    <a class="modal-with-zoom-anim ws-normal btn btn-sm btn-primary" href="#modalAddResource">Добавить ресурс</a>
                                                    <button type="submit" class="btn btn-sm btn-default" form="recipe-ingredient-order" id="recipe-order-save" disabled>Сохранить порядок</button>
                                                    <small class="text-muted">Перетащите строки за ↕ или используйте клавиши ↑ ↓ на маркере.</small>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table table-hover table-bordered mb-none">
                                                        <thead>
                                                        <tr>
                                                            <th width="30"></th>
                                                            <th width="45"></th>
                                                            <th>Название</th>
                                                            <th width="100">Кол-во</th>
                                                            <th width="70"></th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="recipe-ingredient-rows">
                                                        @forelse($item->recipe->items as $needItem)
                                                            <tr style="vertical-align: middle" data-ingredient-row="{{ $needItem->pivot->id }}">
                                                                <td>
                                                                    <button type="button" class="btn btn-xs btn-default recipe-ingredient-handle" draggable="true" title="Изменить порядок: перетащите или нажмите ↑ ↓" aria-label="Переместить {{ $needItem->name }}" style="cursor:grab">↕</button>
                                                                </td>
                                                                <td>
                                                                    @if($needItem->image)
                                                                        <img src="{{ $needItem->image }}" width="36" alt="">
                                                                    @endif
                                                                </td>
                                                                <td><a href="{{ route('admin.item.info', $needItem->id) }}">{{ $needItem->name }}</a></td>
                                                                <td>
                                                                    <input type="number" class="form-control form-control-sm" name="count"
                                                                           form="recipe-ingredient-count-{{ $needItem->id }}"
                                                                           value="{{ $needItem->pivot->count }}" min="1" max="2147483647" step="1" required
                                                                           aria-label="Количество ингредиента: {{ $needItem->name }}">
                                                                </td>
                                                                <td>
                                                                    <button type="submit" class="btn btn-xs btn-primary mb-1" form="recipe-ingredient-count-{{ $needItem->id }}">Сохранить</button>
                                                                    <a href="{{ route('admin.item.recipe.delete_item', ['recipe' => $item->recipe->id, 'item' => $needItem->id]) }}"
                                                                       class="btn btn-xs btn-danger"
                                                                       onclick="return confirm('Удалить?')">Удалить</a>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="5" class="text-center text-muted">Нет ресурсов</td></tr>
                                                        @endforelse
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row pt-2 pb-3" id="block-result-pool">
                                            <div class="col-md-12">
                                                <h4 class="h6">Пул случайного результата</h4>
                                                <div class="mb-3">
                                                    <a class="modal-with-zoom-anim ws-normal btn btn-sm btn-primary" href="#modalAddResult">Добавить предмет в пул</a>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table table-hover table-bordered mb-none">
                                                        <thead>
                                                        <tr>
                                                            <th width="45"></th>
                                                            <th>Название</th>
                                                            <th width="180">Вес (шанс)</th>
                                                            <th width="100">% в пуле</th>
                                                            <th width="70"></th>
                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @php
                                                            $totalChance = $item->recipe->resultPool->sum(fn ($i) => $i->pivot->chance);
                                                        @endphp
                                                        @forelse($item->recipe->resultPool as $resultItem)
                                                            <tr style="vertical-align: middle">
                                                                <td>
                                                                    @if($resultItem->image)
                                                                        <img src="{{ $resultItem->image }}" width="36" alt="">
                                                                    @endif
                                                                </td>
                                                                <td><a href="{{ route('admin.item.info', $resultItem->id) }}">{{ $resultItem->name }}</a></td>
                                                                <td>
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <input type="number" class="form-control form-control-sm" name="chance" min="1" max="1000000" step="1"
                                                                               value="{{ $resultItem->pivot->chance }}" required aria-label="Вес: {{ $resultItem->name }}"
                                                                               form="recipe-result-weight-{{ $resultItem->id }}" style="width:90px">
                                                                        <button type="submit" class="btn btn-sm btn-primary" form="recipe-result-weight-{{ $resultItem->id }}">Сохранить</button>
                                                                    </div>
                                                                </td>
                                                                <td>{{ $totalChance > 0 ? round($resultItem->pivot->chance / $totalChance * 100, 1) : 0 }}%</td>
                                                                <td>
                                                                    <a href="{{ route('admin.item.recipe.delete_result', ['recipe' => $item->recipe->id, 'item' => $resultItem->id]) }}"
                                                                       class="btn btn-xs btn-danger"
                                                                       onclick="return confirm('Удалить?')">Удалить</a>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="5" class="text-center text-muted">Пул пуст</td></tr>
                                                        @endforelse
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                            </div>

                            <div class="row mb-3 mt-2">
                                <div class="col-sm-12">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a href="{{ route('admin.items') }}" class="btn btn-success">Назад</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

                    <form id="recipe-update-form" action="{{ $item->recipe ? route('admin.item.recipe.update', $item->recipe->id) : '#' }}" method="post">
                        {{ csrf_field() }}
                    </form>

                    {{-- Модалка: добавить ресурс (поза головною формою) --}}
                    <div id="modalAddResource" class="modal-block zoom-anim-dialog modal-block-primary mfp-hide">
                        <section class="card">
                            <form action="{{ $item->recipe ? route('admin.item.recipe.add_item', $item->recipe->id) : '#' }}" method="post">
                                <header class="card-header"><h2 class="card-title">Добавить ресурс</h2></header>
                                <div class="card-body">
                                    {{ csrf_field() }}
                                    <div class="form-group mb-2">
                                        <label>Предмет</label>
                                        <select id="sel-recipe-item" name="share_item_id" class="form-control"></select>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label>Количество</label>
                                        <input type="number" class="form-control" name="count" value="1" min="1">
                                    </div>
                                </div>
                                <footer class="card-footer">
                                    <div class="col-md-12 text-end">
                                        <button class="btn btn-primary">Добавить</button>
                                        <button type="button" class="btn btn-default modal-dismiss">Отмена</button>
                                    </div>
                                </footer>
                            </form>
                        </section>
                    </div>

                    {{-- Модалка: добавить предмет в пул случайного результата (поза головною формою) --}}
                    <div id="modalAddResult" class="modal-block zoom-anim-dialog modal-block-primary mfp-hide">
                        <section class="card">
                            <form action="{{ $item->recipe ? route('admin.item.recipe.add_result', $item->recipe->id) : '#' }}" method="post">
                                <header class="card-header"><h2 class="card-title">Добавить предмет в пул результата</h2></header>
                                <div class="card-body">
                                    {{ csrf_field() }}
                                    <div class="form-group mb-2">
                                        <label>Предмет</label>
                                        <select id="sel-recipe-result-item" name="share_item_id" class="form-control"></select>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label>Вес (шанс)</label>
                                        <input type="number" class="form-control" name="chance" value="1" min="1">
                                        <small class="form-text text-muted">Шанс предмета = его вес / сумма весов всех предметов пула.</small>
                                    </div>
                                </div>
                                <footer class="card-footer">
                                    <div class="col-md-12 text-end">
                                        <button class="btn btn-primary">Добавить</button>
                                        <button type="button" class="btn btn-default modal-dismiss">Отмена</button>
                                    </div>
                                </footer>
                            </form>
                        </section>
                    </div>




        </div>
    </div>

    {{-- ПАССИВНЫЕ СТАТЫ --}}
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Пассивные статы</h2>
                    <p class="card-subtitle text-muted">Постоянные характеристики экипировки: атака, броня, слоты</p>
                </header>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <form action="{{ route('admin.item.stat.add', $item->id) }}" method="post">
                                {{ csrf_field() }}
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Тип стата</label>
                                    <select name="stat_type" class="form-control" data-plugin-selectTwo>
                                        @foreach($statTypes as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Значение</label>
                                    <input type="number" class="form-control" name="value" value="0">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Тип значения</label>
                                    <select name="value_type" class="form-control" data-plugin-selectTwo>
                                        <option value="flat">Фиксированное</option>
                                        <option value="percent">Процент</option>
                                    </select>
                                </div>
                                <button class="btn btn-primary btn-sm">Добавить стат</button>
                            </form>
                        </div>
                        <div class="col-md-8">
                            <table class="table table-hover table-bordered mb-none">
                                <thead>
                                <tr>
                                    <th>Стат</th>
                                    <th width="100">Значение</th>
                                    <th width="100">Тип</th>
                                    <th width="70"></th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($item->stats as $stat)
                                    <tr style="vertical-align: middle">
                                        <td>{{ $stat->stat_type->label() }}</td>
                                        <td>{{ $stat->value }}</td>
                                        <td>{{ $stat->value_type === \App\Modules\Share\Domain\Enums\ItemEffectValueType::PERCENT ? '%' : 'ед.' }}</td>
                                        <td>
                                            <a href="{{ route('admin.item.stat.delete', ['item' => $item->id, 'stat' => $stat->id]) }}"
                                               class="btn btn-xs btn-danger"
                                               onclick="return confirm('Удалить?')">Удалить</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">Нет статов</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- ОГРАНИЧЕНИЕ ЧАСТОТЫ ИСПОЛЬЗОВАНИЯ --}}
    @php
        $useLimit = $item->useLimit;
        $useLimitSeconds = (int) ($useLimit?->period_seconds ?? 86400);
        if ($useLimitSeconds % 86400 === 0) {
            $useLimitPeriodValue = max(1, intdiv($useLimitSeconds, 86400));
            $useLimitPeriodUnit = 'days';
        } elseif ($useLimitSeconds % 3600 === 0) {
            $useLimitPeriodValue = max(1, intdiv($useLimitSeconds, 3600));
            $useLimitPeriodUnit = 'hours';
        } else {
            $useLimitPeriodValue = max(1, (int) ceil($useLimitSeconds / 60));
            $useLimitPeriodUnit = 'minutes';
        }
    @endphp
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Ограничение использования</h2>
                    <p class="card-subtitle text-muted">Период начинается при первом использовании. Остальные применения не сдвигают время его окончания.</p>
                </header>
                <div class="card-body">
                    <form action="{{ route('admin.item.use_limit.update', $item->id) }}" method="post">
                        {{ csrf_field() }}
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Ограничение включено</label>
                                    <select name="enabled" class="form-control">
                                        <option value="0" @selected($useLimit === null)>Нет</option>
                                        <option value="1" @selected($useLimit !== null)>Да</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Количество использований</label>
                                    <input type="number" name="max_uses" class="form-control" min="1" max="65535"
                                           value="{{ old('max_uses', $useLimit?->max_uses ?? 1) }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Период</label>
                                    <input type="number" name="period_value" class="form-control" min="1"
                                           value="{{ old('period_value', $useLimitPeriodValue) }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Единица</label>
                                    <select name="period_unit" class="form-control">
                                        <option value="minutes" @selected(old('period_unit', $useLimitPeriodUnit) === 'minutes')>Минуты</option>
                                        <option value="hours" @selected(old('period_unit', $useLimitPeriodUnit) === 'hours')>Часы</option>
                                        <option value="days" @selected(old('period_unit', $useLimitPeriodUnit) === 'days')>Дни</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary btn-sm mb-2">Сохранить ограничение</button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>

    @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::ELEMENT_STONE)
    {{-- СТИХИЯ КАМНЯ --}}
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Стихия камня</h2>
                    <p class="card-subtitle text-muted">Камень у кузнеца вплавляется в оружие (атака) или в часть доспеха и щит (защита) и даёт +5 к этой стихии.</p>
                </header>
                <div class="card-body">
                    <form action="{{ route('admin.item.element.update', $item->id) }}" method="post">
                        {{ csrf_field() }}
                        <div class="row align-items-end">
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <select name="element" class="form-control">
                                        <option value="">Нет</option>
                                        @foreach(\App\Modules\Share\Domain\Enums\Element::cases() as $element)
                                            <option value="{{ $element->value }}" @selected($item->element === $element)>{{ $element->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary btn-sm mb-2">Сохранить стихию</button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
    @endif

    {{-- ГРУППА ЭФФЕКТОВ --}}
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Группа эффектов</h2>
                    <p class="card-subtitle text-muted">В бою использование любого предмета группы ставит откат (период ограничения использованного предмета) на все предметы этой же группы. Вне боя у каждого предмета свой откат.</p>
                </header>
                <div class="card-body">
                    <form action="{{ route('admin.item.effect_group.update', $item->id) }}" method="post">
                        {{ csrf_field() }}
                        <div class="row align-items-end">
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <select name="effect_group" class="form-control">
                                        <option value="">Нет</option>
                                        @foreach(\App\Modules\Share\Domain\Enums\ItemEffectGroup::cases() as $group)
                                            <option value="{{ $group->value }}" @selected($item->effect_group === $group)>{{ $group->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary btn-sm mb-2">Сохранить группу</button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>

    {{-- АКТИВНЫЕ ЭФФЕКТЫ --}}
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Активные эффекты</h2>
                    <p class="card-subtitle text-muted">Баффы, лечение, урон — применяются при использовании предмета</p>
                </header>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <form action="{{ route('admin.item.effect.add', $item->id) }}" method="post">
                                {{ csrf_field() }}
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Тип эффекта</label>
                                    <select name="effect_type" class="form-control" data-plugin-selectTwo>
                                        @foreach($effectTypes as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Значение</label>
                                    <input type="number" class="form-control" name="value" value="0">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Тип значения</label>
                                    <select name="value_type" class="form-control" data-plugin-selectTwo>
                                        <option value="flat">Фиксированное</option>
                                        <option value="percent">Процент</option>
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Длительность (сек.), для баффов</label>
                                    <input type="number" class="form-control" name="duration_seconds" placeholder="Пусто = мгновенно">
                                    <small class="text-muted">«Выдача премиума»: значение — уровень (1–5), длительность — секунды (86400 = 1 день).</small>
                                </div>
                                <button class="btn btn-primary btn-sm">Добавить эффект</button>
                            </form>
                        </div>
                        <div class="col-md-8">
                            <table class="table table-hover table-bordered mb-none">
                                <thead>
                                <tr>
                                    <th>Эффект</th>
                                    <th width="100">Значение</th>
                                    <th width="100">Тип</th>
                                    <th width="120">Длительность</th>
                                    <th width="70"></th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($item->effects as $effect)
                                    <tr style="vertical-align: middle">
                                        <td>{{ $effect->effect_type->label() }}</td>
                                        <td>{{ $effect->value }}</td>
                                        <td>{{ $effect->value_type === \App\Modules\Share\Domain\Enums\ItemEffectValueType::PERCENT ? '%' : 'ед.' }}</td>
                                        <td>{{ $effect->duration_seconds ? $effect->duration_seconds . ' сек.' : '—' }}</td>
                                        <td>
                                            <a href="{{ route('admin.item.effect.delete', ['item' => $item->id, 'effect' => $effect->id]) }}"
                                               class="btn btn-xs btn-danger"
                                               onclick="return confirm('Удалить?')">Удалить</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">Нет эффектов</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- БАФФЫ ПРИ ИСПОЛЬЗОВАНИИ --}}
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Баффы при использовании</h2>
                    <p class="card-subtitle text-muted">Все баффы из списка накладываются на игрока при использовании предмета.</p>
                </header>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <form action="{{ route('admin.item.buff.add', $item->id) }}" method="post">
                                {{ csrf_field() }}
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Бафф</label>
                                    <select name="effect_id" class="form-control" data-plugin-selectTwo required>
                                        @forelse($buffEffects as $buffEffect)
                                            <option value="{{ $buffEffect->id }}">{{ $buffEffect->name }}</option>
                                        @empty
                                            <option value="" disabled>Сначала создайте бафф в разделе «Эффекты»</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Длительность, сек.</label>
                                    <input type="number" class="form-control" name="duration_seconds" value="60" min="1" max="604800" required>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="col-form-label">Повторное применение</label>
                                    <select name="reapply_policy" class="form-control">
                                        @foreach(\App\Modules\Share\Domain\Enums\ItemBuffReapplyPolicy::cases() as $policy)
                                            <option value="{{ $policy->value }}">{{ $policy->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button class="btn btn-primary btn-sm" @disabled($buffEffects->isEmpty())>Добавить бафф</button>
                            </form>
                        </div>
                        <div class="col-md-8">
                            <table class="table table-hover table-bordered mb-none">
                                <thead>
                                <tr>
                                    <th>Бафф</th>
                                    <th>Описание</th>
                                    <th width="130">Длительность</th>
                                    <th width="220">Повторное применение</th>
                                    <th width="70"></th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($item->buffs as $buff)
                                    <tr style="vertical-align: middle">
                                        <td>{{ $buff->effect->name }}</td>
                                        <td>{{ $buff->effect->description ?: '—' }}</td>
                                        <td>{{ $buff->duration_seconds }} сек.</td>
                                        <td>{{ $buff->reapply_policy->label() }}</td>
                                        <td>
                                            <a href="{{ route('admin.item.buff.delete', ['item' => $item->id, 'buff' => $buff->id]) }}"
                                               class="btn btn-xs btn-danger"
                                               onclick="return confirm('Удалить?')">Удалить</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">Нет баффов</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- ДЕБАФФЫ ПРИ ИСПОЛЬЗОВАНИИ --}}
    <div class="row">
        <div class="col-md-12">
            <section class="card">
                <header class="card-header">
                    <h2 class="card-title">Дебаффы на цель</h2>
                    <p class="card-subtitle text-muted">При использовании игрок выбирает другого активного игрока в своей локации.</p>
                </header>
                <div class="card-body"><div class="row">
                    <div class="col-md-4">
                        <form action="{{ route('admin.item.debuff.add', $item->id) }}" method="post">
                            {{ csrf_field() }}
                            <div class="form-group mb-2"><label class="col-form-label">Дебафф</label>
                                <select name="effect_id" class="form-control" data-plugin-selectTwo required>
                                    @forelse($debuffEffects as $debuffEffect)<option value="{{ $debuffEffect->id }}">{{ $debuffEffect->name }}</option>
                                    @empty<option value="" disabled>Сначала создайте дебафф в разделе «Эффекты»</option>@endforelse
                                </select>
                            </div>
                            <div class="form-group mb-2"><label class="col-form-label">Длительность, сек.</label><input type="number" class="form-control" name="duration_seconds" value="60" min="1" max="604800" required></div>
                            <button class="btn btn-danger btn-sm" @disabled($debuffEffects->isEmpty())>Добавить дебафф</button>
                        </form>
                    </div>
                    <div class="col-md-8"><table class="table table-hover table-bordered mb-none"><thead><tr><th>Дебафф</th><th>Описание</th><th width="130">Длительность</th><th width="70"></th></tr></thead><tbody>
                        @forelse($item->debuffs as $debuff)<tr style="vertical-align: middle"><td>{{ $debuff->effect->name }}</td><td>{{ $debuff->effect->description ?: '—' }}</td><td>{{ $debuff->duration_seconds }} сек.</td><td><a href="{{ route('admin.item.debuff.delete', ['item' => $item->id, 'debuff' => $debuff->id]) }}" class="btn btn-xs btn-danger" onclick="return confirm('Удалить?')">Удалить</a></td></tr>
                        @empty<tr><td colspan="4" class="text-center text-muted">Нет дебаффов</td></tr>@endforelse
                    </tbody></table></div>
                </div></div>
            </section>
        </div>
    </div>

    {{-- Формы вынесены из основной формы предмета; элементы внутри таба ссылаются на них через form="...". --}}
    @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::ARTIFACT)
        <form id="artifact-upgrade-settings" action="{{ route('admin.item.artifact_upgrade.save', $item->id) }}" method="post" class="d-none">@csrf</form>
        <form id="artifact-upgrade-material-add" action="{{ route('admin.item.artifact_upgrade.material.add', $item->id) }}" method="post" class="d-none">@csrf</form>
        @foreach($item->artifactUpgradeConfig?->materials ?? [] as $material)
            <form id="artifact-upgrade-material-delete-{{ $material->id }}" action="{{ route('admin.item.artifact_upgrade.material.delete', ['item' => $item->id, 'material' => $material->id]) }}" method="post" class="d-none">@csrf @method('DELETE')</form>
        @endforeach
    @endif
    @foreach($item->recipe?->resultPool ?? [] as $resultItem)
        <form id="recipe-result-weight-{{ $resultItem->id }}" action="{{ route('admin.item.recipe.update_result', ['recipe' => $item->recipe->id, 'item' => $resultItem->id]) }}" method="post" class="d-none">
            @csrf
        </form>
    @endforeach
    @if($item->recipe)
        <form id="recipe-ingredient-order" action="{{ route('admin.item.recipe.ingredient_order', ['recipe' => $item->recipe->id]) }}" method="post" class="d-none">
            @csrf
            <div id="recipe-ingredient-order-values">
                @foreach($item->recipe->items as $ingredient)
                    <input type="hidden" name="ingredient_ids[]" value="{{ $ingredient->pivot->id }}">
                @endforeach
            </div>
        </form>
    @endif
    @foreach($item->recipe?->items ?? [] as $ingredient)
        <form id="recipe-ingredient-count-{{ $ingredient->id }}" action="{{ route('admin.item.recipe.update_ingredient', ['recipe' => $item->recipe->id, 'item' => $ingredient->id]) }}" method="post" class="d-none">
            @csrf
        </form>
    @endforeach
    <form id="req-form" action="{{ route('admin.item.requirement.add', $item->id) }}" method="post" class="d-none">
        @csrf
    </form>
    <form id="rarity-upgrade-material-add-form" action="{{ route('admin.item.rarity_upgrade.material.add', $item->id) }}" method="post" class="d-none">
        @csrf
    </form>
    @foreach($item->rarityUpgradeMaterials as $material)
        <form id="rarity-upgrade-material-delete-form-{{ $material->id }}"
              action="{{ route('admin.item.rarity_upgrade.material.delete', ['item' => $item->id, 'material' => $material->id]) }}"
              method="post" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    @if(in_array($item->type, [\App\Modules\Share\Domain\Enums\ShareItemType::CHEST, \App\Modules\Share\Domain\Enums\ShareItemType::HOLIDAY_GIFT], true))
        <form id="chest-content-add-form" action="{{ route('admin.item.chest_content.add', $item->id) }}" method="post" class="d-none">@csrf</form>
        @foreach($item->itemHasItems as $containedItem)
            <form id="chest-content-update-{{ $containedItem->id }}" action="{{ route('admin.item.chest_content.update', ['item' => $item->id, 'containedItem' => $containedItem->id]) }}" method="post" class="d-none">
                @csrf
                @method('PATCH')
            </form>
            <form id="chest-content-delete-{{ $containedItem->id }}" action="{{ route('admin.item.chest_content.delete', ['item' => $item->id, 'containedItem' => $containedItem->id]) }}" method="post" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif

    {{-- ДОПОЛНИТЕЛЬНЫЕ РЕСУРСЫ ПРИ ДОБЫЧЕ --}}
    @if($item->type->isGatheringResource())
        <div class="row">
            <div class="col-md-12">
                <section class="card">
                    <header class="card-header">
                        <h2 class="card-title">Дополнительные ресурсы</h2>
                        <p class="card-subtitle text-muted">При добыче этого ресурса каждый предмет ниже может дополнительно выпасть независимо, с указанным шансом.</p>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <form action="{{ route('admin.item.chest_content.add', $item->id) }}" method="post">
                                    @csrf
                                    <div class="form-group mb-2">
                                        <label class="col-form-label" for="sel-chest-content-item">Предмет</label>
                                        <select id="sel-chest-content-item" name="share_item_id" class="form-control" required></select>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="col-form-label" for="chest-drop-chance">Шанс, %</label>
                                        <input id="chest-drop-chance" type="number" class="form-control" name="drop_chance" value="100" min="0" max="100" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-2">
                                                <label class="col-form-label" for="chest-min-count">Мин. количество</label>
                                                <input id="chest-min-count" type="number" class="form-control" name="min_count" value="1" min="1" max="999999" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-2">
                                                <label class="col-form-label" for="chest-max-count">Макс. количество</label>
                                                <input id="chest-max-count" type="number" class="form-control" name="max_count" value="1" min="1" max="999999" required>
                                            </div>
                                        </div>
                                    </div>
                                    <button class="btn btn-primary btn-sm">Добавить предмет</button>
                                </form>
                            </div>
                            <div class="col-md-8">
                                <div class="table-responsive">
                                    <table class="table table-hover table-bordered mb-none">
                                        <thead>
                                        <tr>
                                            <th width="45"></th>
                                            <th>Предмет</th>
                                            <th width="105">Шанс, %</th>
                                            <th width="105">Мин.</th>
                                            <th width="105">Макс.</th>
                                            <th width="145"></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($item->itemHasItems as $containedItem)
                                            @php $updateFormId = 'chest-content-update-'.$containedItem->id; @endphp
                                            <tr style="vertical-align: middle">
                                                <td>
                                                    <a href="{{ route('admin.item.info', $containedItem->id) }}" title="Открыть предмет">
                                                        <img src="{{ $containedItem->image }}" width="36" height="36" style="object-fit:contain" alt="{{ $containedItem->name }}">
                                                    </a>
                                                </td>
                                                <td><a href="{{ route('admin.item.info', $containedItem->id) }}">[{{ $containedItem->id }}] {{ $containedItem->name }}</a></td>
                                                <td><input form="{{ $updateFormId }}" type="number" class="form-control" name="drop_chance" value="{{ $containedItem->pivot->drop_chance }}" min="0" max="100" required></td>
                                                <td><input form="{{ $updateFormId }}" type="number" class="form-control" name="min_count" value="{{ $containedItem->pivot->min_count }}" min="1" max="999999" required></td>
                                                <td><input form="{{ $updateFormId }}" type="number" class="form-control" name="max_count" value="{{ $containedItem->pivot->max_count }}" min="1" max="999999" required></td>
                                                <td class="text-nowrap">
                                                    <form id="{{ $updateFormId }}" action="{{ route('admin.item.chest_content.update', ['item' => $item->id, 'containedItem' => $containedItem->id]) }}" method="post" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="btn btn-xs btn-warning">Сохранить</button>
                                                    </form>
                                                    <form action="{{ route('admin.item.chest_content.delete', ['item' => $item->id, 'containedItem' => $containedItem->id]) }}" method="post" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-xs btn-danger" onclick="return confirm('Удалить предмет из сундука?')">Удалить</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="text-center text-muted">Содержимое не настроено</td></tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    @endif

@include('admin.layout.summernote', ['selector' => 'textarea[name=description], .item-translation-description'])

@push('footer_scripts')
<script>
(() => {
    const body = document.getElementById('recipe-ingredient-rows');
    const values = document.getElementById('recipe-ingredient-order-values');
    const save = document.getElementById('recipe-order-save');
    if (!body || !values || !save) return;
    let dragged = null;
    const initial = [...body.querySelectorAll('[data-ingredient-row]')].map(row => row.dataset.ingredientRow).join(',');
    function updateOrder() {
        const ids = [...body.querySelectorAll('[data-ingredient-row]')].map(row => row.dataset.ingredientRow);
        values.replaceChildren(...ids.map(id => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'ingredient_ids[]'; input.value = id;
            return input;
        }));
        save.disabled = ids.join(',') === initial;
    }
    body.addEventListener('dragstart', event => {
        const handle = event.target.closest('.recipe-ingredient-handle');
        if (!handle) { event.preventDefault(); return; }
        dragged = handle.closest('[data-ingredient-row]');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragged.dataset.ingredientRow);
        dragged.style.opacity = '0.5';
    });
    body.addEventListener('dragover', event => {
        const target = event.target.closest('[data-ingredient-row]');
        if (!dragged || !target || dragged === target) return;
        event.preventDefault();
        const rect = target.getBoundingClientRect();
        body.insertBefore(dragged, event.clientY < rect.top + rect.height / 2 ? target : target.nextSibling);
    });
    body.addEventListener('drop', event => { if (dragged) { event.preventDefault(); updateOrder(); } });
    body.addEventListener('dragend', () => {
        if (dragged) dragged.style.opacity = '';
        dragged = null; updateOrder();
    });
    body.addEventListener('keydown', event => {
        const handle = event.target.closest('.recipe-ingredient-handle');
        if (!handle || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        const row = handle.closest('[data-ingredient-row]');
        if (event.key === 'ArrowUp' && row.previousElementSibling) body.insertBefore(row, row.previousElementSibling);
        if (event.key === 'ArrowDown' && row.nextElementSibling) body.insertBefore(row.nextElementSibling, row);
        handle.focus(); updateOrder();
    });
})();
    if (['#tab-requirements', '#tab-artifact-upgrade'].includes(window.location.hash)) {
        const requirementsTab = document.querySelector('[data-bs-target="' + window.location.hash + '"]');
        if (requirementsTab && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(requirementsTab).show();
        }
    }

    document.getElementById('image').addEventListener('change', function () {
        const file = this.files[0];
        if (file) {
            const preview = document.getElementById('item-image-preview');
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        }
    });

    document.getElementById('transparent_image').addEventListener('change', function () {
        const file = this.files[0];
        if (file) {
            const preview = document.getElementById('item-transparent-image-preview');
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        }
    });

    @if($item->type === \App\Modules\Share\Domain\Enums\ShareItemType::GEM)
    const gemStatOptions = `
        <option value="attack">Атака</option><option value="armor">Защита</option>
        <option value="hp_max">Макс HP</option><option value="mp_max">Макс MP</option>
        <option value="strength">Сила</option><option value="agility">Ловкость</option>
        <option value="intelligence">Интеллект</option><option value="critical">Крит шанс</option>
        <option value="dodge">Уворот</option>`;

    function makeGemRow(type, value) {
        const div = document.createElement('div');
        div.className = 'gem-stat-row d-flex gap-2 mb-2';
        div.innerHTML = `<select class="form-control gem-stat-type">${gemStatOptions}</select>
            <input type="number" class="form-control gem-stat-value" placeholder="Значение" style="max-width:120px" value="${value || ''}">
            <button type="button" class="btn btn-danger btn-sm gem-remove-row">✕</button>`;
        if (type) div.querySelector('.gem-stat-type').value = type;
        return div;
    }

    function loadGemFromJson() {
        const builder = document.getElementById('info-gem-builder');
        builder.innerHTML = '';
        let stats = [];
        try { stats = JSON.parse(document.getElementById('info_gem_stats_json').value || '[]'); } catch(e) {}
        if (stats.length === 0) stats = [{}];
        stats.forEach(s => builder.appendChild(makeGemRow(s.type, s.value)));
    }

    document.getElementById('info-gem-add-row').addEventListener('click', () =>
        document.getElementById('info-gem-builder').appendChild(makeGemRow('', '')));
    document.getElementById('info-gem-load').addEventListener('click', loadGemFromJson);
    document.getElementById('info-gem-builder').addEventListener('click', function (e) {
        if (e.target.classList.contains('gem-remove-row')) {
            const rows = document.querySelectorAll('#info-gem-builder .gem-stat-row');
            if (rows.length > 1) e.target.closest('.gem-stat-row').remove();
        }
    });
    document.getElementById('info-gem-apply').addEventListener('click', function () {
        const stats = [];
        document.querySelectorAll('#info-gem-builder .gem-stat-row').forEach(row => {
            const type  = row.querySelector('.gem-stat-type').value;
            const value = parseInt(row.querySelector('.gem-stat-value').value, 10);
            if (type && !isNaN(value) && value !== 0) stats.push({ type, value });
        });
        document.getElementById('info_gem_stats_json').value = JSON.stringify(stats, null, 2);
    });

    loadGemFromJson();
    @endif

    @if($item->recipe)
    $('#sel-kraft-item').select2({
        theme: 'bootstrap',
        placeholder: 'Выберите предмет',
        allowClear: true,
        ajax: {
            url: '{{ route('admin.api.items') }}',
            dataType: 'json',
            delay: 250,
            data: function (p) { return { q: p.term, page: p.page || 1 }; },
            processResults: function (data, p) {
                p.page = p.page || 1;
                return { results: data.results, pagination: { more: data.pagination.more } };
            },
            cache: true
        },
        minimumInputLength: 0
    });

    $('#sel-recipe-item').select2({
        theme: 'bootstrap',
        dropdownParent: $('#modalAddResource'),
        placeholder: 'Выберите предмет',
        allowClear: true,
        ajax: {
            url: '{{ route('admin.api.items') }}',
            dataType: 'json',
            delay: 250,
            data: function (p) { return { q: p.term, page: p.page || 1 }; },
            processResults: function (data, p) {
                p.page = p.page || 1;
                return { results: data.results, pagination: { more: data.pagination.more } };
            },
            cache: true
        },
        minimumInputLength: 0
    });

    $('#sel-recipe-result-item').select2({
        theme: 'bootstrap',
        dropdownParent: $('#modalAddResult'),
        placeholder: 'Выберите предмет',
        allowClear: true,
        ajax: {
            url: '{{ route('admin.api.items') }}',
            dataType: 'json',
            delay: 250,
            data: function (p) { return { q: p.term, page: p.page || 1 }; },
            processResults: function (data, p) {
                p.page = p.page || 1;
                return { results: data.results, pagination: { more: data.pagination.more } };
            },
            cache: true
        },
        minimumInputLength: 0
    });

    function toggleRecipeResultMode() {
        var isRandom = $('#chk-random-result').is(':checked');
        $('#block-kraft-item').toggle(!isRandom);
        $('#block-result-pool').toggle(isRandom);
    }
    $('#chk-random-result').on('change', toggleRecipeResultMode);
    toggleRecipeResultMode();
    @endif

    @if(in_array($item->type, [\App\Modules\Share\Domain\Enums\ShareItemType::CHEST, \App\Modules\Share\Domain\Enums\ShareItemType::HOLIDAY_GIFT], true))
    function formatChestContentItem(item) {
        if (!item.id || !item.image) return item.text;

        const icon = $('<img>', {
            src: item.image,
            width: 22,
            height: 22,
            alt: '',
        }).css({
            objectFit: 'contain',
            marginRight: '6px',
            verticalAlign: 'middle',
        });

        return $('<span>').append(icon, document.createTextNode(item.text));
    }

    $('#sel-chest-content-item').select2({
        theme: 'bootstrap',
        placeholder: 'Выберите предмет',
        allowClear: true,
        templateResult: formatChestContentItem,
        templateSelection: formatChestContentItem,
        ajax: {
            url: '{{ route('admin.api.items') }}',
            dataType: 'json',
            delay: 250,
            data: function (p) { return { q: p.term, page: p.page || 1 }; },
            processResults: function (data, p) {
                p.page = p.page || 1;
                return { results: data.results, pagination: { more: data.pagination.more } };
            },
            cache: true
        },
        minimumInputLength: 0
    });
    @endif
</script>
@endpush

@endsection
