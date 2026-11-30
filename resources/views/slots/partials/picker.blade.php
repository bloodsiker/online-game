<div class="popup_global_container" id="artifactsPopup" @if($pickSlot <= 0) hidden @endif>
    <div class="popup-top-left">
        <div class="popup-top-right">
            <div class="popup-top-center">
                <div class="popup_global_title">{{ __('Добавление') }}</div>
            </div>
        </div>
        <div id="hotbar-picker-close"></div>
    </div>

    <div class="popup-left-center">
        <div class="popup-right-center">
            <div class="popup_global_content" style="padding: 0 15px 15px;">
                <div id="hotbar-picker-search"></div>
                <div class="hotbar-picker-columns">
                    <section class="hotbar-picker-panel" aria-labelledby="hotbar-items-title">
                        <h2 class="hotbar-picker-title" id="hotbar-items-title">{{ __('Предметы') }}</h2>
                        <x-game.inset-frame class="slots-inset-frame">
                            <div id="hotbar-picker-items"></div>
                        </x-game.inset-frame>
                    </section>
                    <section class="hotbar-picker-panel" aria-labelledby="hotbar-skills-title">
                        <h2 class="hotbar-picker-title" id="hotbar-skills-title">{{ __('Заклинания') }}</h2>
                        <x-game.inset-frame class="slots-inset-frame">
                            <div id="hotbar-picker-skills"></div>
                        </x-game.inset-frame>
                    </section>
                </div>
                <div id="hotbar-picker-error"></div>
            </div>
        </div>
    </div>

    <div class="popup-left-bottom">
        <div class="popup-right-bottom">
            <div class="popup-bottom-center"></div>
        </div>
    </div>
</div>
