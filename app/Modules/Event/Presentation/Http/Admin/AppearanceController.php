<?php

declare(strict_types=1);

namespace App\Modules\Event\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Event\Application\Appearances\AppearanceConfiguration;
use App\Modules\Event\Application\Appearances\AppearanceService;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceEvent;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceMessageVariant;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceRun;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use Illuminate\Http\Request;

final class AppearanceController extends Controller
{
    public function index()
    {
        return view('event::admin.appearances-index', ['events' => AppearanceEvent::orderByDesc('id')->get(),
            'runs' => AppearanceRun::orderByDesc('id')->paginate(25)]);
    }

    public function edit(Request $request, ?AppearanceEvent $appearance = null)
    {
        $event = $appearance ?? new AppearanceEvent(['type' => $request->query('type') === 'monster' ? 'monster' : 'item', 'duration_minutes' => 120, 'map_ids' => []]);

        $phases = AppearanceMessageVariant::PHASES;
        $variantPages = [];
        if ($event->exists) {
            foreach ($phases as $phase => $title) {
                $variantPages[$phase] = $event->messageVariants()->where('phase', $phase)->paginate(10, ['*'], 'messages_'.$phase);
            }
        }

        return view('event::admin.appearances-form', [
            'event' => $event, 'maps' => Map::orderBy('id')->get(), 'phases' => $phases,
            'poolEntries' => $event->exists ? $event->poolEntries()->with(['item', 'monster'])->paginate(20, ['*'], 'pool_page') : null,
            'variantPages' => $variantPages,
        ]);
    }

    public function save(Request $request, AppearanceConfiguration $configuration, ?AppearanceEvent $appearance = null)
    {
        $event = $configuration->save($request->all(), $appearance);

        return redirect()->route('admin.event.appearances.edit', $event)->with('success', 'Событие сохранено.');
    }

    public function savePool(Request $request, AppearanceEvent $appearance, AppearanceConfiguration $configuration, ?int $entry = null)
    {
        $configuration->savePool($appearance, $request->all(), $entry);

        return back()->with('success', 'Элемент пула сохранён.');
    }

    public function deletePool(AppearanceEvent $appearance, int $entry, AppearanceConfiguration $configuration)
    {
        $configuration->deleteEntry($appearance, 'poolEntries', $entry);

        return back()->with('success', 'Элемент пула удалён.');
    }

    public function saveMessage(Request $request, AppearanceEvent $appearance, AppearanceConfiguration $configuration, ?int $variant = null)
    {
        $configuration->saveMessage($appearance, $request->all(), $variant);

        return back()->with('success', 'Вариант сообщения сохранён.');
    }

    public function deleteMessage(AppearanceEvent $appearance, int $variant, AppearanceConfiguration $configuration)
    {
        $configuration->deleteEntry($appearance, 'messageVariants', $variant);

        return back()->with('success', 'Вариант сообщения удалён.');
    }

    public function start(AppearanceEvent $appearance, AppearanceService $service)
    {
        $run = $service->start((int) $appearance->id);

        return back()->with('success', "Запуск #{$run->id}: карта #{$run->map_id}, локация #{$run->location_id}.");
    }
}
