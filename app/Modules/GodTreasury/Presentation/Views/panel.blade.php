{{-- Сокровищница богов: панель сбоку локации. Рисует Vue (resources/js/god-treasury/GodTreasuryPanel.vue),
     монтирует location-context.js при каждой подмене блока локации. --}}
<div class="gt-panel-root" data-god-treasury-root>
    <script type="application/json">@json(\App\Modules\GodTreasury\Presentation\ViewData\GodTreasuryPanelProps::make($panel), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</div>
