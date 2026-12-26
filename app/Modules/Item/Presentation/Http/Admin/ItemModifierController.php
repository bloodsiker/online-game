<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Share\Domain\Enums\Element;
use App\Modules\Share\Domain\Enums\ItemBuffReapplyPolicy;
use App\Modules\Share\Domain\Enums\ItemEffectGroup;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Domain\Enums\ItemEffectValueType;
use App\Modules\Share\Domain\Enums\ShareItemRequirementType;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemBuff;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemDebuff;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemEffect;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemRequirement;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemStat;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemUseLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Админка свойств предмета: характеристики, эффекты, бафы, дебафы, лимит использования и требования. */
class ItemModifierController extends Controller
{
    public function addStat(Request $request, ShareItem $item): RedirectResponse
    {
        ShareItemStat::create([
            'share_item_id' => $item->id,
            'stat_type' => ShareItemStatType::from($request->input('stat_type')),
            'value' => (int) $request->input('value', 0),
            'value_type' => ItemEffectValueType::from($request->input('value_type', 'flat')),
        ]);

        return redirect()->back()->with('success', 'Стат добавлен.');
    }

    public function deleteStat(ShareItem $item, ShareItemStat $stat): RedirectResponse
    {
        $stat->delete();

        return redirect()->back()->with('success', 'Стат удалён.');
    }

    public function addEffect(Request $request, ShareItem $item): RedirectResponse
    {
        ShareItemEffect::create([
            'share_item_id' => $item->id,
            'effect_type' => ItemEffectType::from($request->input('effect_type')),
            'value' => (int) $request->input('value', 0),
            'value_type' => ItemEffectValueType::from($request->input('value_type', 'flat')),
            'duration_seconds' => $request->filled('duration_seconds') ? (int) $request->input('duration_seconds') : null,
        ]);

        return redirect()->back()->with('success', 'Эффект добавлен.');
    }

    public function deleteEffect(ShareItem $item, ShareItemEffect $effect): RedirectResponse
    {
        $effect->delete();

        return redirect()->back()->with('success', 'Эффект удалён.');
    }

    public function addBuff(Request $request, ShareItem $item): RedirectResponse
    {
        $data = $request->validate([
            'effect_id' => ['required', 'integer', 'exists:effects,id'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:604800'],
            'reapply_policy' => ['required', 'string', 'in:'.implode(',', array_column(ItemBuffReapplyPolicy::cases(), 'value'))],
        ]);

        $effect = Effect::query()->whereKey($data['effect_id'])->where('type', 'buff')->first();
        if ($effect === null) {
            return redirect()->back()->with('error', 'Для предмета можно выбрать только бафф.');
        }

        ShareItemBuff::query()->updateOrCreate(
            ['share_item_id' => $item->id, 'effect_id' => $effect->id],
            [
                'duration_seconds' => $data['duration_seconds'],
                'reapply_policy' => $data['reapply_policy'],
            ],
        );

        return redirect()->back()->with('success', 'Бафф добавлен.');
    }

    public function deleteBuff(ShareItem $item, ShareItemBuff $buff): RedirectResponse
    {
        abort_unless($buff->share_item_id === $item->id, 404);
        $buff->delete();

        return redirect()->back()->with('success', 'Бафф удалён.');
    }

    public function updateEffectGroup(Request $request, ShareItem $item): RedirectResponse
    {
        $data = $request->validate([
            'effect_group' => ['nullable', 'string', Rule::in(array_column(ItemEffectGroup::cases(), 'value'))],
        ]);

        $item->forceFill(['effect_group' => $data['effect_group'] ?: null])->save();

        return redirect()->back()->with('success', 'Группа эффектов сохранена.');
    }

    public function updateElement(Request $request, ShareItem $item): RedirectResponse
    {
        $data = $request->validate([
            'element' => ['nullable', 'string', Rule::in(array_column(Element::cases(), 'value'))],
        ]);

        $item->forceFill(['element' => $data['element'] ?: null])->save();

        return redirect()->back()->with('success', 'Стихия камня сохранена.');
    }

    public function updateUseLimit(Request $request, ShareItem $item): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'max_uses' => ['required_if:enabled,1', 'nullable', 'integer', 'min:1', 'max:65535'],
            'period_value' => ['required_if:enabled,1', 'nullable', 'integer', 'min:1', 'max:525600'],
            'period_unit' => ['required_if:enabled,1', 'nullable', 'string', 'in:minutes,hours,days'],
        ]);

        if (! $request->boolean('enabled')) {
            $item->useLimit()->delete();

            return redirect()->back()->with('success', 'Ограничение использования отключено.');
        }

        $multiplier = match ($data['period_unit']) {
            'minutes' => 60,
            'hours' => 3600,
            'days' => 86400,
        };
        $periodSeconds = (int) $data['period_value'] * $multiplier;
        if ($periodSeconds > 31536000) {
            return redirect()->back()->withErrors(['period_value' => 'Период не может превышать 365 дней.'])->withInput();
        }

        DB::transaction(function () use ($item, $data, $periodSeconds): void {
            $limit = ShareItemUseLimit::query()->updateOrCreate(
                ['share_item_id' => $item->id],
                [
                    'max_uses' => (int) $data['max_uses'],
                    'period_seconds' => $periodSeconds,
                ],
            );

            // После изменения правила старые окна больше не соответствуют настройке.
            $limit->playerStates()->delete();
        });

        return redirect()->back()->with('success', 'Ограничение использования сохранено. Текущие периоды игроков сброшены.');
    }

    public function addDebuff(Request $request, ShareItem $item): RedirectResponse
    {
        $data = $request->validate([
            'effect_id' => ['required', 'integer', 'exists:effects,id'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:604800'],
        ]);
        $effect = Effect::query()->whereKey($data['effect_id'])->where('type', 'debuff')->first();
        if ($effect === null) {
            return redirect()->back()->with('error', 'Для предмета можно выбрать только дебафф.');
        }
        ShareItemDebuff::query()->updateOrCreate(
            ['share_item_id' => $item->id, 'effect_id' => $effect->id],
            ['duration_seconds' => $data['duration_seconds']],
        );

        return redirect()->back()->with('success', 'Дебафф добавлен.');
    }

    public function deleteDebuff(ShareItem $item, ShareItemDebuff $debuff): RedirectResponse
    {
        abort_unless($debuff->share_item_id === $item->id, 404);
        $debuff->delete();

        return redirect()->back()->with('success', 'Дебафф удалён.');
    }

    public function addRequirement(Request $request, ShareItem $item): RedirectResponse
    {
        $type = ShareItemRequirementType::from($request->input('type'));
        $statKey = $type === ShareItemRequirementType::STAT ? $request->input('stat_key') : null;
        $skillId = $type === ShareItemRequirementType::SKILL ? (int) $request->input('skill_id') : null;

        ShareItemRequirement::create([
            'share_item_id' => $item->id,
            'type' => $type,
            'stat_key' => $statKey,
            'skill_id' => $skillId,
            'min_value' => (int) $request->input('min_value', 1),
        ]);

        return redirect()
            ->to(route('admin.item.info', $item->id).'#tab-requirements')
            ->with('success', 'Требование добавлено.');
    }

    public function deleteRequirement(ShareItem $item, ShareItemRequirement $requirement): RedirectResponse
    {
        $requirement->delete();

        return redirect()
            ->to(route('admin.item.info', $item->id).'#tab-requirements')
            ->with('success', 'Требование удалено.');
    }
}
