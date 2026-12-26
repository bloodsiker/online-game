<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\Services;

use App\Modules\Influence\Infrastructure\Persistence\Models\PlayerInfluenceMedal;
use App\Modules\Player\Domain\DTO\StatModifier;
use App\Modules\Player\Domain\Services\StatModifierFactory;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerItemBuff;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Domain\Enums\ItemEffectValueType;
use App\Modules\Structure\Blacksmith\Domain\Services\ArtifactUpgradeRules;

/**
 * Модификаторы статов не от экипировки: артефакты, сувениры, медали влияния,
 * пассивные заклинания, баффы предметов, травмы и активные эффекты.
 */
final class PlayerStatModifierSources
{
    /** @return StatModifier[] */
    public function collect(Player $player): array
    {
        return [
            ...$this->fromArtifacts($player),
            ...$this->fromSouvenirs($player),
            ...$this->fromInfluenceMedals($player),
            ...$this->fromPassiveSkills($player),
            ...$this->fromBuffs($player),
            ...$this->fromInjuries($player),
            ...$this->fromActiveEffects($player),
        ];
    }

    /** @return StatModifier[] */
    public function fromArtifacts(Player $player): array
    {
        $modifiers = [];

        foreach ($player->artifacts as $playerArtifact) {
            $item = $playerArtifact->item;
            if ($item === null) {
                continue;
            }

            $source = 'artifact:'.$item->itemInfo->name;
            foreach ($item->itemInfo->stats as $stat) {
                $mappedStat = StatModifierFactory::mapStatType($stat->stat_type);
                if ($mappedStat === null) {
                    continue;
                }

                $modifiers[] = new StatModifier(
                    stat: $mappedStat,
                    value: $stat->value,
                    isPercent: $stat->value_type === ItemEffectValueType::PERCENT,
                    source: $source,
                );
                if ((int) $item->upgrade_lvl > 0) {
                    $modifiers[] = new StatModifier(
                        stat: $mappedStat,
                        value: ArtifactUpgradeRules::bonus((float) $stat->value, (int) $item->upgrade_lvl),
                        isPercent: $stat->value_type === ItemEffectValueType::PERCENT,
                        source: $source.':upgrade',
                    );
                }
            }
        }

        return $modifiers;
    }

    /** @return StatModifier[] */
    private function fromSouvenirs(Player $player): array
    {
        $modifiers = [];

        foreach ($player->souvenirs as $playerSouvenir) {
            $item = $playerSouvenir->item;
            if ($item === null) {
                continue;
            }

            foreach ($item->itemInfo->stats as $stat) {
                $mappedStat = StatModifierFactory::mapStatType($stat->stat_type);
                if ($mappedStat === null) {
                    continue;
                }

                $modifiers[] = new StatModifier(
                    stat: $mappedStat,
                    value: $stat->value,
                    isPercent: $stat->value_type === ItemEffectValueType::PERCENT,
                    source: 'souvenir:'.$item->itemInfo->name,
                );
            }
        }

        return $modifiers;
    }

    /**
     * Only the highest earned influence medal from each territory grants stats.
     *
     * @return StatModifier[]
     */
    private function fromInfluenceMedals(Player $player): array
    {
        $earned = PlayerInfluenceMedal::query()
            ->with(['medal.stats', 'medal.levels'])
            ->where('user_id', $player->user_id)
            ->get()
            ->filter(fn (PlayerInfluenceMedal $entry): bool => $entry->medal !== null)
            ->groupBy(fn (PlayerInfluenceMedal $entry): int => (int) $entry->medal->map_id)
            ->map(fn ($entries) => $entries->sortByDesc(
                fn (PlayerInfluenceMedal $entry): int => (int) $entry->medal->levels->max('required_influence'),
            )->first());

        $modifiers = [];
        foreach ($earned as $entry) {
            foreach ($entry->medal->stats as $stat) {
                $mappedStat = StatModifierFactory::mapStatType($stat->stat_type);
                if ($mappedStat === null) {
                    continue;
                }

                $modifiers[] = new StatModifier(
                    stat: $mappedStat,
                    value: (float) $stat->value,
                    isPercent: (bool) $stat->is_percent,
                    source: 'influence-medal:'.$entry->medal->name,
                );
            }
        }

        return $modifiers;
    }

    /** @return StatModifier[] */
    private function fromPassiveSkills(Player $player): array
    {
        $modifiers = [];

        $passiveSkills = $player->magicSkills()
            ->where('is_passive', true)
            ->with('skillEffects')
            ->get();

        foreach ($passiveSkills as $skill) {
            $source = 'passive:'.$skill->name;

            // Source 1: magic_skills.effects (JSON array of stat modifier objects)
            foreach ($skill->effects ?? [] as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                array_push($modifiers, ...StatModifierFactory::fromEntry($entry, $source));
            }

            // Source 2: related Effect records via magic_skill_effects
            foreach ($skill->skillEffects as $effect) {
                foreach ($effect->stat_modifiers ?? [] as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    array_push($modifiers, ...StatModifierFactory::fromEntry($entry, $source));
                }
            }
        }

        return $modifiers;
    }

    /** @return StatModifier[] */
    private function fromBuffs(Player $player): array
    {
        $modifiers = [];

        $buffs = PlayerItemBuff::where('player_id', $player->id)
            ->where('expires_at', '>', now())
            ->get();

        foreach ($buffs as $buff) {
            $isPercent = $buff->value_type === ItemEffectValueType::PERCENT;
            $source = 'buff:'.$buff->effect_type->value;

            if ($buff->effect_type === ItemEffectType::BUFF_ATTACK) {
                // «Атака» раскрывается на все 4 стата урона
                array_push($modifiers, ...StatModifierFactory::allDamage((float) $buff->value, $isPercent, $source));
            } elseif ($buff->effect_type === ItemEffectType::BUFF_DEFENSE) {
                $modifiers[] = new StatModifier('armor', (float) $buff->value, $isPercent, $source);
            }
        }

        return $modifiers;
    }

    /** @return StatModifier[] */
    private function fromInjuries(Player $player): array
    {
        if (! config('injuries.enabled', true)) {
            return [];
        }

        $modifiers = [];

        foreach ($player->injuries()->with('injuryType')->active()->get() as $injury) {
            $source = 'injury:'.$injury->body_part->value;

            foreach ($injury->statModifiers() as $modifier) {
                $modifiers[] = new StatModifier(
                    stat: (string) $modifier['stat'],
                    value: (float) ($modifier['value'] ?? 0),
                    isPercent: (bool) ($modifier['is_percent'] ?? false),
                    source: $source,
                );
            }
        }

        return $modifiers;
    }

    /** @return StatModifier[] */
    private function fromActiveEffects(Player $player): array
    {
        $modifiers = [];

        $activeEffects = PlayerActiveEffect::where('player_id', $player->id)
            ->whereNotNull('effect_id')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('effect')
            ->get();

        foreach ($activeEffects as $playerEffect) {
            $effect = $playerEffect->effect;

            if (! $effect || empty($effect->stat_modifiers)) {
                continue;
            }

            $source = 'active_effect:'.$effect->slug;

            foreach ($effect->stat_modifiers as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                array_push($modifiers, ...StatModifierFactory::fromEntry($entry, $source));
            }
        }

        return $modifiers;
    }
}
