{{-- Окна сертификатов из рюкзака: новый никнейм, смена расы, смена аватара. --}}
{{-- Модальное окно смены никнейма (сертификат «Новое имя», открывается из backpack-frame) --}}
<style>
    .rename-form {
        display: grid;
        gap: 8px;
        color: #2a1a0e;
        font-size: 11px;
    }
    .rename-field label {
        display: block;
        margin-bottom: 3px;
        color: #5b2d17;
        font-weight: bold;
    }
    .rename-field input {
        width: 100%;
        padding: 4px 6px;
        box-sizing: border-box;
        border: 1px solid #9d7a58;
        background: #f7ead0;
        color: #2a1a0e;
        font: 11px Tahoma, Arial, sans-serif;
    }
    .game-select {
        position: relative;
    }
    .game-select::after {
        content: '▾';
        position: absolute;
        top: 50%;
        right: 9px;
        color: #6c3116;
        font-size: 15px;
        line-height: 1;
        pointer-events: none;
        transform: translateY(-55%);
        text-shadow: 0 1px #ffe7b4;
    }
    .game-select select {
        appearance: none;
        width: 100%;
        min-height: 26px;
        padding: 5px 28px 5px 8px;
        border: 1px solid #86572f;
        border-radius: 2px;
        outline: none;
        background: linear-gradient(to bottom, #fff1c9 0%, #e5bd78 48%, #d29b55 100%);
        box-shadow: inset 0 1px rgba(255, 255, 255, .65), 0 1px 1px rgba(75, 34, 13, .35);
        color: #4b210e;
        font: bold 12px Tahoma, Arial, sans-serif;
        text-shadow: 0 1px rgba(255, 245, 205, .75);
        cursor: pointer;
    }
    .game-select select:hover,
    .game-select select:focus {
        border-color: #5e260e;
        background: linear-gradient(to bottom, #fff6d7 0%, #f0cc86 48%, #ddaa61 100%);
        box-shadow: inset 0 1px rgba(255, 255, 255, .8), 0 0 0 1px rgba(111, 48, 15, .2);
    }
    .game-select select option {
        background: #f7e3b6;
        color: #4b210e;
        font-weight: normal;
    }
    .rename-actions {
        display: flex;
        gap: 8px;
        justify-content: center;
        margin-top: 4px;
    }
    .rename-message {
        display: none;
        padding: 6px 8px;
        border: 1px solid #c8a56d;
        background: #f8e9bd;
        color: #5a3b20;
        text-align: center;
    }
    .rename-message.is-error {
        border-color: #a24a3c;
        background: #f4d2c7;
        color: #7d180d;
    }
</style>
<div id="rename-overlay" class="error_div" style="display:none;z-index:1024;" onclick="closeRenameModal()"></div>
<div id="rename-modal" style="display:none;position:fixed;z-index:1025;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:340px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Новый никнейм') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeRenameModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:10px 18px 5px;">
                    <form id="rename-form" class="rename-form" onsubmit="submitRenameModal(event)">
                        <div class="rename-field">
                            <label for="rename-new-name">{{ __('Введите новый никнейм') }}</label>
                            <input id="rename-new-name" name="new_name" type="text" minlength="3" maxlength="50" required>
                        </div>
                        <div class="rename-actions">
                            <b class="butt1 pointer"><b><input value="{{ __('Применить') }}" type="submit"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="closeRenameModal()"></b></b>
                        </div>
                    </form>
                    <div id="rename-message" class="rename-message"></div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom">
            <div class="popup-right-bottom">
                <div class="popup-bottom-center"></div>
            </div>
        </div>
    </div>
</div>
<script>
    var _renameItemId = null;

    function openRenameModal(itemId) {
        _renameItemId = itemId;
        document.getElementById('rename-new-name').value = '';
        var message = document.getElementById('rename-message');
        message.style.display = 'none';
        message.classList.remove('is-error');
        document.getElementById('rename-overlay').style.display = 'block';
        document.getElementById('rename-modal').style.display = 'block';
    }

    function closeRenameModal() {
        document.getElementById('rename-overlay').style.display = 'none';
        document.getElementById('rename-modal').style.display = 'none';
    }

    async function submitRenameModal(event) {
        event.preventDefault();
        var itemId = _renameItemId;
        var newName = document.getElementById('rename-new-name').value.trim();
        var submit = event.currentTarget.querySelector('input[type="submit"]');
        var message = document.getElementById('rename-message');
        submit.disabled = true;

        try {
            var response = await fetch('/items/use/' + itemId, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ new_name: newName }),
            });
            var data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || gameTranslate('Не удалось выполнить действие.'));
            }

            closeRenameModal();
            openGameMessageModal({
                title: @json(__('Новый никнейм')),
                message: data.message || @json(__('Никнейм изменён.')),
                actions: [{ label: @json(__('Ок')), onClick: function () { closeGameMessageModal(); location.reload(); } }],
            });
        } catch (error) {
            message.textContent = error.message || gameTranslate('Не удалось выполнить действие.');
            message.classList.add('is-error');
            message.style.display = 'block';
        } finally {
            submit.disabled = false;
        }
    }
</script>

{{-- Модальное окно смены расы (сертификат «Смена расы», открывается из backpack-frame) --}}
<div id="race-change-overlay" class="error_div" style="display:none;z-index:1026;" onclick="closeRaceChangeModal()"></div>
<div id="race-change-modal" style="display:none;position:fixed;z-index:1027;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:340px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Новая раса') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeRaceChangeModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:10px 18px 5px;">
                    <form id="race-change-form" class="rename-form" onsubmit="submitRaceChangeModal(event)">
                        <div class="rename-field">
                            <label for="race-change-select">{{ __('Выберите новую расу') }}</label>
                            <div class="game-select">
                                <select id="race-change-select" name="new_race_id" required>
                                    @foreach($races ?? [] as $race)
                                        <option value="{{ $race->id }}">{{ $race->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="rename-actions">
                            <b class="butt1 pointer"><b><input value="{{ __('Применить') }}" type="submit"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="closeRaceChangeModal()"></b></b>
                        </div>
                    </form>
                    <div id="race-change-message" class="rename-message"></div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom">
            <div class="popup-right-bottom">
                <div class="popup-bottom-center"></div>
            </div>
        </div>
    </div>
</div>
<script>
    var _raceChangeItemId = null;

    function openRaceChangeModal(itemId) {
        _raceChangeItemId = itemId;
        var message = document.getElementById('race-change-message');
        message.style.display = 'none';
        message.classList.remove('is-error');
        document.getElementById('race-change-overlay').style.display = 'block';
        document.getElementById('race-change-modal').style.display = 'block';
    }

    function closeRaceChangeModal() {
        document.getElementById('race-change-overlay').style.display = 'none';
        document.getElementById('race-change-modal').style.display = 'none';
    }

    async function submitRaceChangeModal(event) {
        event.preventDefault();
        var itemId = _raceChangeItemId;
        var newRaceId = document.getElementById('race-change-select').value;
        var submit = event.currentTarget.querySelector('input[type="submit"]');
        var message = document.getElementById('race-change-message');
        submit.disabled = true;

        try {
            var response = await fetch('/items/use/' + itemId, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ new_race_id: newRaceId }),
            });
            var data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || gameTranslate('Не удалось выполнить действие.'));
            }

            closeRaceChangeModal();
            openGameMessageModal({
                title: @json(__('Новая раса')),
                message: data.message || @json(__('Раса изменена.')),
                actions: [{ label: @json(__('Ок')), onClick: function () { closeGameMessageModal(); location.reload(); } }],
            });
        } catch (error) {
            message.textContent = error.message || gameTranslate('Не удалось выполнить действие.');
            message.classList.add('is-error');
            message.style.display = 'block';
        } finally {
            submit.disabled = false;
        }
    }
</script>

{{-- Модальное окно смены аватара (сертификат «Смена аватара», открывается из backpack-frame) --}}
<style>
    .avatar-slider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 4px 0;
    }
    .avatar-slider__arrow {
        flex: 0 0 auto;
        width: 32px;
        height: 32px;
        border: 1px solid #a66b2f;
        border-radius: 50%;
        background: rgba(255, 248, 225, .8);
        color: #593a24;
        font-size: 18px;
        font-weight: bold;
        line-height: 1;
        cursor: pointer;
    }
    .avatar-slider__arrow:hover {
        background: #fff0c9;
    }
    .avatar-slider__arrow:disabled {
        opacity: .4;
        cursor: default;
    }
    .avatar-slider__frame {
        flex: 0 0 auto;
        width: 200px;
        text-align: center;
    }
    .avatar-slider__frame img {
        display: block;
        width: 200px;
        height: 200px;
        object-fit: cover;
        border: 2px solid #a66b2f;
        background: rgba(255, 248, 225, .6);
    }
    .avatar-slider__counter {
        margin-top: 2px;
        text-align: center;
        color: #955c4a;
        font-size: 10px;
    }
    .avatar-change-empty {
        padding: 10px;
        text-align: center;
        color: #955c4a;
        font-style: italic;
    }
</style>
<div id="avatar-change-overlay" class="error_div" style="display:none;z-index:1028;" onclick="closeAvatarChangeModal()"></div>
<div id="avatar-change-modal" style="display:none;position:fixed;z-index:1029;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:460px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Новый аватар') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeAvatarChangeModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:10px 18px 5px;">
                    <form id="avatar-change-form" class="rename-form" onsubmit="submitAvatarChangeModal(event)">
                        @if(($myAvatars ?? collect())->isNotEmpty())
                            <div class="avatar-slider">
                                <button type="button" class="avatar-slider__arrow" onclick="avatarSliderStep(-1)">‹</button>
                                <div class="avatar-slider__frame">
                                    <img id="avatar-slider-image" src="" alt="">
                                </div>
                                <button type="button" class="avatar-slider__arrow" onclick="avatarSliderStep(1)">›</button>
                            </div>
                            <div id="avatar-slider-counter" class="avatar-slider__counter"></div>
                        @else
                            <div class="avatar-change-empty">{{ __('Для вашей расы и пола пока нет доступных аватаров.') }}</div>
                        @endif
                        <div class="rename-actions">
                            <b class="butt1 pointer"><b><input value="{{ __('Применить') }}" type="submit"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="closeAvatarChangeModal()"></b></b>
                        </div>
                    </form>
                    <div id="avatar-change-message" class="rename-message"></div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom">
            <div class="popup-right-bottom">
                <div class="popup-bottom-center"></div>
            </div>
        </div>
    </div>
</div>
<script>
    var _avatarChangeItemId = null;
    var _avatarChangeList = @json($myAvatars->map(fn ($avatar) => ['id' => $avatar->id, 'url' => $avatar->image_url, 'name' => $avatar->name])->values());
    var _avatarChangeIndex = 0;

    function renderAvatarSlider() {
        var list = _avatarChangeList;
        if (!list.length) return;
        var item = list[_avatarChangeIndex];
        document.getElementById('avatar-slider-image').src = item.url;
        document.getElementById('avatar-slider-image').alt = item.name;
        document.getElementById('avatar-slider-counter').textContent = (_avatarChangeIndex + 1) + ' / ' + list.length;
    }

    function avatarSliderStep(delta) {
        var list = _avatarChangeList;
        if (!list.length) return;
        _avatarChangeIndex = (_avatarChangeIndex + delta + list.length) % list.length;
        renderAvatarSlider();
    }

    function openAvatarChangeModal(itemId) {
        _avatarChangeItemId = itemId;
        _avatarChangeIndex = 0;
        renderAvatarSlider();
        var message = document.getElementById('avatar-change-message');
        message.style.display = 'none';
        message.classList.remove('is-error');
        document.getElementById('avatar-change-overlay').style.display = 'block';
        document.getElementById('avatar-change-modal').style.display = 'block';
    }

    function closeAvatarChangeModal() {
        document.getElementById('avatar-change-overlay').style.display = 'none';
        document.getElementById('avatar-change-modal').style.display = 'none';
    }

    async function submitAvatarChangeModal(event) {
        event.preventDefault();
        var itemId = _avatarChangeItemId;
        var message = document.getElementById('avatar-change-message');

        if (!_avatarChangeList.length) {
            message.textContent = gameTranslate('Для вашей расы и пола пока нет доступных аватаров.');
            message.classList.add('is-error');
            message.style.display = 'block';
            return;
        }

        var submit = event.currentTarget.querySelector('input[type="submit"]');
        submit.disabled = true;

        try {
            var response = await fetch('/items/use/' + itemId, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ new_avatar_id: _avatarChangeList[_avatarChangeIndex].id }),
            });
            var data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || gameTranslate('Не удалось выполнить действие.'));
            }

            closeAvatarChangeModal();
            openGameMessageModal({
                title: @json(__('Новый аватар')),
                message: data.message || @json(__('Аватар изменён.')),
                actions: [{ label: @json(__('Ок')), onClick: function () { closeGameMessageModal(); location.reload(); } }],
            });
        } catch (error) {
            message.textContent = error.message || gameTranslate('Не удалось выполнить действие.');
            message.classList.add('is-error');
            message.style.display = 'block';
        } finally {
            submit.disabled = false;
        }
    }
</script>
