<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Presentation\Services;

use App\Modules\Structure\Blacksmith\Domain\Services\ArtifactUpgradeRules;
use App\Modules\Structure\Blacksmith\Domain\Services\GemService;

final class BlacksmithPagePresenter
{
    public function respond(string $view, array $data): mixed
    {
        if (request()->boolean('plain') && ! request()->expectsJson()) {
            return view($view, $data);
        }
        $structure = $data['blacksmith'];
        $user = $data['user'];
        $kind = str_replace('blacksmith::', '', $view);
        $section = $data['craftSection'] ?? 'craft';
        $tabs = [];
        foreach (['kraft' => ['Крафтить', 'blacksmith'], 'break' => ['Разбить предмет', 'blacksmith.break'], 'upgrade' => ['Заточка', 'blacksmith.upgrade'], 'upgrade-transfer' => ['Перенос', 'blacksmith.upgrade_transfer'], 'rarity-upgrade' => ['Апгрейд', 'blacksmith.rarity_upgrade'], 'gems' => ['Камни', 'blacksmith.gems'], 'runes' => ['Руны', 'blacksmith.runes'], 'elements' => ['Стихии', 'blacksmith.elements']] as $key => [$label, $route]) {
            $tabs[] = ['key' => $key, 'label' => __($label), 'url' => route($route, ['id' => $structure->id])];
        }
        $page = [
            'kind' => $kind, 'section' => $section, 'tabs' => $tabs,
            'title' => $kind === 'kraft' ? __(['craft' => 'Крафтить', 'artifacts' => 'Артефакты', 'artifact-upgrade' => 'Заточка артефактов'][$section]) : collect($tabs)->firstWhere('key', $kind)['label'],
            'money' => (int) $user->money, 'diamonds' => (int) $user->diamond,
            'exit' => ['label' => __('Выход'), 'url' => route('location')],
            'sidebar' => array_map(fn ($key, $label) => ['key' => $key, 'label' => __($label), 'url' => route('blacksmith', ['id' => $structure->id, 'section' => $key])], ['craft', 'artifacts', 'artifact-upgrade'], ['Крафт', 'Артефакты', 'Заточка артефактов']),
            'actions' => [],
            'maxSockets' => GemService::MAX_SOCKETS,
            'maxRuneSlots' => max(config('game.runes.slots', [0])),
        ];
        foreach (['break.perform', 'upgrade.process', 'upgrade_transfer.process', 'rarity_upgrade.process', 'artifact_upgrade', 'gems.insert', 'gems.remove', 'gems.open_socket', 'runes.imbue', 'runes.remove', 'runes.reroll', 'runes.open_slot', 'elements.infuse', 'elements.reset'] as $action) {
            $page['actions'][$action] = route('blacksmith.'.$action, ['id' => $structure->id]);
        }
        $page['craftUrl'] = route('blacksmith.kraft', ['id' => '__item__']);
        $page['assemblyUrl'] = route('blacksmith.assemble', ['id' => $structure->id, 'assembly' => '__item__']);
        $page['infoUrl'] = route('items.info', ['id' => '__item__']);
        $page['shareInfoUrl'] = route('items.info.share', ['id' => '__item__']);
        foreach (['items', 'recipes', 'assemblies', 'baseScrolls', 'bonusScrolls', 'sourceItems', 'targetItems', 'transgressors', 'gems', 'mounts', 'runes', 'runeKeys', 'stones', 'tooltips', 'hpMp', 'maxUpgradeLevel'] as $key) {
            if (isset($data[$key])) {
                $page[$key] = $data[$key];
            }
        }
        if (isset($data['playerDecorator'], $data['player'])) {
            $page['hpMp'] = [
                'hp' => ['current' => $data['player']->hp_now, 'max' => $data['playerDecorator']->getHpMax()],
                'mp' => ['current' => $data['player']->mp_now, 'max' => $data['playerDecorator']->getMpMax()],
            ];
        }
        if (isset($data['crystal'])) {
            $item = $data['crystal'];
            $page['crystal'] = ['id' => $item->id, 'name' => $item->name, 'image' => $item->transparent_image ?? $item->image, 'color' => $item->rarity->color()];
        }
        if (isset($data['artifactUpgrades'])) {
            $page['artifactUpgrades'] = $data['artifactUpgrades']->map(function ($upgrade): array {
                $item = $upgrade['item'];
                $source = $item->itemInfo;
                $level = (int) $item->upgrade_lvl;
                $next = min(ArtifactUpgradeRules::MAX_LEVEL, $level + 1);

                return [
                    'id' => $item->id, 'shareId' => $source->id, 'name' => $source->name,
                    'image' => $source->image, 'color' => $source->rarity->color(),
                    'level' => $level, 'nextLevel' => $next, 'isMax' => $level >= ArtifactUpgradeRules::MAX_LEVEL,
                    'donors' => $upgrade['donors'], 'gold' => (int) $upgrade['config']->gold_cost, 'canUpgrade' => $upgrade['canUpgrade'],
                    'materials' => $upgrade['materials']->map(fn ($material) => ['id' => $material['item']->id, 'name' => $material['item']->name, 'image' => $material['item']->image, 'needed' => $material['needed'], 'available' => $material['available']])->values()->all(),
                    'stats' => $source->stats->map(fn ($stat) => ['label' => $stat->stat_type->label(), 'suffix' => $stat->isPercent() ? '%' : '', 'current' => round($stat->value + ArtifactUpgradeRules::bonus((float) $stat->value, $level), 4), 'next' => round($stat->value + ArtifactUpgradeRules::bonus((float) $stat->value, $next), 4)])->values()->all(),
                ];
            })->values()->all();
        }

        return request()->expectsJson() ? response()->json($page) : view('blacksmith::vue-page', compact('page'));
    }

    public function result(object $result): mixed
    {
        return response()->json(['message' => __($result->message), 'success' => (bool) ($result->success ?? $result->ok), 'destroyed' => $result->destroyed ?? false]);
    }
}
