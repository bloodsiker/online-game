<?php

declare(strict_types=1);

/*
 * Навигация админки: группы → пункты → (необязательно) подпункты.
 *
 * label   — подпись пункта
 * icon    — класс boxicons (bx-…)
 * route   — имя роута (пункты с несуществующим роутом скрываются)
 * active  — шаблоны routeIs() для подсветки активного пункта (по умолчанию — route)
 * create  — роут «создать», попадает в быстрый поиск (Ctrl+K)
 * keywords — доп. слова для быстрого поиска
 */
return [
    [
        'label' => 'Обзор',
        'items' => [
            ['label' => 'Дашборд', 'icon' => 'bx-home-alt', 'route' => 'admin.dashboard'],
            ['label' => 'Планировщик', 'icon' => 'bx-time-five', 'route' => 'admin.scheduled_tasks.index', 'active' => ['admin.scheduled_tasks.*'], 'keywords' => 'cron задачи'],
            ['label' => 'Чат', 'icon' => 'bx-message-rounded-dots', 'route' => 'admin.chat.index', 'active' => ['admin.chat.*']],
        ],
    ],
    [
        'label' => 'Игроки',
        'items' => [
            ['label' => 'Игроки', 'icon' => 'bx-user', 'route' => 'admin.players', 'active' => ['admin.players', 'admin.player.*'], 'keywords' => 'персонажи юзеры'],
            ['label' => 'Расы', 'icon' => 'bx-dna', 'route' => 'admin.race', 'active' => ['admin.race', 'admin.race.*'], 'create' => 'admin.race.create'],
            ['label' => 'Репутации', 'icon' => 'bx-medal', 'route' => 'admin.reputations', 'active' => ['admin.reputations', 'admin.reputation.*'], 'create' => 'admin.reputation.create', 'keywords' => 'фракции'],
            ['label' => 'Влияние', 'icon' => 'bx-crown', 'route' => 'admin.influence.index', 'active' => ['admin.influence.*']],
            ['label' => 'Травмы', 'icon' => 'bx-band-aid', 'route' => 'admin.injury_types', 'active' => ['admin.injury_types', 'admin.injury_type.*'], 'create' => 'admin.injury_type.create'],
            [
                'label' => 'Кланы',
                'icon' => 'bx-group',
                'keywords' => 'гильдии',
                'children' => [
                    ['label' => 'Список кланов', 'route' => 'admin.clans', 'active' => ['admin.clans', 'admin.clan.*']],
                    ['label' => 'Уровни клана', 'route' => 'admin.clan_levels', 'active' => ['admin.clan_levels', 'admin.clan_level.*']],
                    ['label' => 'Клановое хранилище', 'route' => 'admin.clan_warehouse_levels', 'active' => ['admin.clan_warehouse_levels', 'admin.clan_warehouse_level.*']],
                    ['label' => 'Клановые навыки', 'route' => 'admin.clan_skills', 'active' => ['admin.clan_skills', 'admin.clan_skill.*'], 'create' => 'admin.clan_skill.create'],
                ],
            ],
        ],
    ],
    [
        'label' => 'Мир',
        'items' => [
            ['label' => 'Карты', 'icon' => 'bx-map-alt', 'route' => 'admin.maps', 'active' => ['admin.maps', 'admin.map.*'], 'create' => 'admin.map.create'],
            ['label' => 'Локации', 'icon' => 'bx-current-location', 'route' => 'admin.locations', 'active' => ['admin.locations', 'admin.location.*'], 'create' => 'admin.location.create'],
            ['label' => 'Врата локаций', 'icon' => 'bx-key', 'route' => 'admin.location-gates', 'active' => ['admin.location-gates', 'admin.location-gate.*'], 'create' => 'admin.location-gate.create'],
            ['label' => 'Ловушки локаций', 'icon' => 'bx-error', 'route' => 'admin.location-traps', 'active' => ['admin.location-traps', 'admin.location-trap.*'], 'create' => 'admin.location-trap.create'],
            ['label' => 'Действия на локации', 'icon' => 'bx-pointer', 'route' => 'admin.action', 'active' => ['admin.action', 'admin.action.*'], 'create' => 'admin.action.create', 'keywords' => 'сбор добыча'],
            ['label' => 'Построения', 'icon' => 'bx-buildings', 'route' => 'admin.structures', 'active' => ['admin.structures', 'admin.structure.*'], 'create' => 'admin.structure.create', 'keywords' => 'здания магазин'],
            ['label' => 'Появление предметов', 'icon' => 'bx-spa', 'route' => 'admin.item_spawns.index', 'active' => ['admin.item_spawns.*'], 'keywords' => 'спавн'],
            ['label' => 'Карты сокровищ', 'icon' => 'bx-map-pin', 'route' => 'admin.treasure_maps.index', 'active' => ['admin.treasure_maps.*'], 'create' => 'admin.treasure_maps.create'],
            ['label' => 'Погода', 'icon' => 'bx-cloud-lightning', 'route' => 'admin.weather.index', 'active' => ['admin.weather.*']],
        ],
    ],
    [
        'label' => 'Существа',
        'items' => [
            ['label' => 'Монстры', 'icon' => 'bx-ghost', 'route' => 'admin.monsters', 'active' => ['admin.monsters', 'admin.monster.*'], 'create' => 'admin.monster.create', 'keywords' => 'мобы боссы'],
            ['label' => 'Способности боссов', 'icon' => 'bx-meteor', 'route' => 'admin.boss_abilities', 'active' => ['admin.boss_abilities', 'admin.boss_ability.*'], 'create' => 'admin.boss_ability.create'],
            ['label' => 'Данжи', 'icon' => 'bx-grid-alt', 'route' => 'admin.dungeons', 'active' => ['admin.dungeons', 'admin.dungeon.*'], 'keywords' => 'подземелья'],
            ['label' => 'НПС', 'icon' => 'bx-face', 'route' => 'admin.npc', 'active' => ['admin.npc', 'admin.npc.create', 'admin.npc.info'], 'create' => 'admin.npc.create', 'keywords' => 'npc'],
            ['label' => 'Диалоги НПС', 'icon' => 'bx-conversation', 'route' => 'admin.npc.dialogues', 'active' => ['admin.npc.dialogues', 'admin.npc.dialogue.*']],
        ],
    ],
    [
        'label' => 'Предметы и умения',
        'items' => [
            ['label' => 'Предметы', 'icon' => 'bx-package', 'route' => 'admin.items', 'active' => ['admin.items', 'admin.item.*'], 'create' => 'admin.item.create', 'keywords' => 'вещи шмот'],
            ['label' => 'Сборки предметов', 'icon' => 'bx-layer', 'route' => 'admin.item_assemblies.index', 'active' => ['admin.item_assemblies.*'], 'create' => 'admin.item_assemblies.create', 'keywords' => 'крафт'],
            ['label' => 'Навыки', 'icon' => 'bx-target-lock', 'route' => 'admin.skills', 'active' => ['admin.skills', 'admin.skill.*'], 'create' => 'admin.skill.create'],
            [
                'label' => 'Магия',
                'icon' => 'bx-atom',
                'children' => [
                    ['label' => 'Заклинания', 'route' => 'admin.magic_skills', 'active' => ['admin.magic_skills', 'admin.magic_skill.*'], 'create' => 'admin.magic_skill.create'],
                    ['label' => 'Эффекты', 'route' => 'admin.effects', 'active' => ['admin.effects', 'admin.effect.*'], 'create' => 'admin.effect.create', 'keywords' => 'бафы дебафы'],
                ],
            ],
            ['label' => 'Тайные знания', 'icon' => 'bx-book-open', 'route' => 'admin.secret_knowledge', 'active' => ['admin.secret_knowledge*']],
        ],
    ],
    [
        'label' => 'Контент',
        'items' => [
            [
                'label' => 'Квесты',
                'icon' => 'bx-task',
                'children' => [
                    ['label' => 'Список квестов', 'route' => 'admin.quests', 'active' => ['admin.quests', 'admin.quest.*'], 'create' => 'admin.quest.create'],
                    ['label' => 'Дерево квестов', 'route' => 'admin.quests.tree', 'active' => ['admin.quests.tree']],
                ],
            ],
            [
                'label' => 'События',
                'icon' => 'bx-calendar-event',
                'children' => [
                    ['label' => 'Мировые события', 'route' => 'admin.event.world-events.index', 'active' => ['admin.event.world-events.*'], 'create' => 'admin.event.world-events.create'],
                    ['label' => 'Событийные появления', 'route' => 'admin.event.appearances.index', 'active' => ['admin.event.appearances.*'], 'create' => 'admin.event.appearances.create'],
                    ['label' => 'Активности', 'route' => 'admin.event.activities', 'active' => ['admin.event.activities', 'admin.event.activity.*'], 'create' => 'admin.event.activity.create'],
                ],
            ],
            ['label' => 'Праздничные подарки', 'icon' => 'bx-gift', 'route' => 'admin.holiday_gifts.index', 'active' => ['admin.holiday_gifts.*']],
            ['label' => 'Новости', 'icon' => 'bx-news', 'route' => 'admin.news', 'active' => ['admin.news', 'admin.news.*'], 'create' => 'admin.news.create'],
            [
                'label' => 'Библиотека',
                'icon' => 'bx-library',
                'children' => [
                    ['label' => 'Статьи', 'route' => 'admin.library.articles.index', 'active' => ['admin.library.articles.*'], 'create' => 'admin.library.articles.create'],
                    ['label' => 'Категории', 'route' => 'admin.library.categories.index', 'active' => ['admin.library.categories.*'], 'create' => 'admin.library.categories.create'],
                ],
            ],
            ['label' => 'Форум', 'icon' => 'bx-message-square-dots', 'route' => 'admin.forum.sections.index', 'active' => ['admin.forum.*'], 'create' => 'admin.forum.sections.create'],
        ],
    ],
    [
        'label' => 'Экономика',
        'items' => [
            ['label' => 'Платежи и ордера', 'icon' => 'bx-receipt', 'route' => 'admin.payment_orders.index', 'active' => ['admin.payment_orders.*']],
            ['label' => 'Премиум', 'icon' => 'bx-star', 'route' => 'admin.premium.index', 'active' => ['admin.premium.*']],
            ['label' => 'Акции банка', 'icon' => 'bx-trending-up', 'route' => 'admin.bank.stocks', 'active' => ['admin.bank.stocks', 'admin.bank.stock.*'], 'create' => 'admin.bank.stock.create'],
            ['label' => 'Вольный торг', 'icon' => 'bx-transfer', 'route' => 'admin.trade.index', 'active' => ['admin.trade.*']],
            ['label' => 'Сокровищница богов', 'icon' => 'bx-diamond', 'route' => 'admin.god_treasury', 'active' => ['admin.god_treasury', 'admin.god_treasury.*']],
            [
                'label' => 'Рефералы',
                'icon' => 'bx-share-alt',
                'children' => [
                    ['label' => 'Этапы наград', 'route' => 'admin.referral.stages', 'active' => ['admin.referral.stages', 'admin.referral.stage.*']],
                    ['label' => 'Статистика', 'route' => 'admin.referral.stats', 'active' => ['admin.referral.stats']],
                ],
            ],
        ],
    ],
    [
        'label' => 'Связь',
        'items' => [
            ['label' => 'Почта', 'icon' => 'bx-envelope', 'route' => 'admin.post.send', 'active' => ['admin.post.send', 'admin.post.send.store'], 'keywords' => 'письмо рассылка'],
            ['label' => 'Обращения', 'icon' => 'bx-support', 'route' => 'admin.post.administration.index', 'active' => ['admin.post.administration.*'], 'keywords' => 'тикеты поддержка администрация'],
            ['label' => 'Подписки на открытие', 'icon' => 'bx-bell', 'route' => 'admin.launch-subscriptions.index', 'active' => ['admin.launch-subscriptions.*']],
        ],
    ],
    [
        'label' => 'Логи и справка',
        'items' => [
            [
                'label' => 'Логи',
                'icon' => 'bx-history',
                'children' => [
                    ['label' => 'Предметы', 'route' => 'admin.item_logs', 'active' => ['admin.item_logs'], 'keywords' => 'лог предметов'],
                    ['label' => 'Сделки игроков', 'route' => 'admin.player_trades.index', 'active' => ['admin.player_trades.*'], 'keywords' => 'торг обмен передача трейд лог сделок'],
                    ['label' => 'Дроп с монстров', 'route' => 'admin.drop_logs.index', 'active' => ['admin.drop_logs.*'], 'keywords' => 'лут выпало боссы мобы лог дропа'],
                    ['label' => 'Покупки', 'route' => 'admin.purchase_logs.index', 'active' => ['admin.purchase_logs.*'], 'keywords' => 'лог покупок'],
                    ['label' => 'Входы', 'route' => 'admin.login_history.index', 'active' => ['admin.login_history.*'], 'keywords' => 'лог входов ip'],
                ],
            ],
            [
                'label' => 'Документация',
                'icon' => 'bx-book-bookmark',
                'children' => [
                    ['label' => 'Данжи', 'route' => 'admin.docs.dungeon'],
                    ['label' => 'Кланы', 'route' => 'admin.docs.clan'],
                    ['label' => 'Боевой треугольник', 'route' => 'admin.docs.battle'],
                    ['label' => 'Руны и камни', 'route' => 'admin.docs.runes-gems'],
                ],
            ],
        ],
    ],
];
