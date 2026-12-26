{{-- Инструменты администратора в главном окне игры (подключаются только админам). --}}
    <style>
        .admin-tools-menu {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
            justify-items: center;
            padding: 12px 0 10px;
        }
        .admin-tools-form {
            display: grid;
            gap: 8px;
            color: #2a1a0e;
            font-size: 11px;
        }
        .admin-tools-field label {
            display: block;
            margin-bottom: 3px;
            color: #5b2d17;
            font-weight: bold;
        }
        .admin-tools-field input,
        .admin-tools-field select,
        .admin-tools-field textarea {
            width: 100%;
            padding: 4px 6px;
            box-sizing: border-box;
            border: 1px solid #9d7a58;
            background: #f7ead0;
            color: #2a1a0e;
            font: 11px Tahoma, Arial, sans-serif;
        }
        .admin-tools-field textarea {
            min-height: 55px;
            resize: vertical;
        }
        .admin-tools-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: 4px;
        }
        .admin-tools-message {
            display: none;
            padding: 6px 8px;
            border: 1px solid #c8a56d;
            background: #f8e9bd;
            color: #5a3b20;
            text-align: center;
        }
        .admin-tools-message.is-error {
            border-color: #a24a3c;
            background: #f4d2c7;
            color: #7d180d;
        }
    </style>

    <div id="admin-tools-overlay" class="error_div" style="display:none;z-index:1022;" onclick="closeAdminToolsModal()"></div>
    <div id="admin-tools-modal" style="display:none;position:fixed;z-index:1023;left:50%;top:50%;transform:translate(-50%,-50%);">
        <div class="popup_global_container" style="width:440px;max-width:calc(100vw - 24px);">
            <div class="popup-top-left">
                <div class="popup-top-right">
                    <div class="popup-top-center">
                        <div class="popup_global_title" id="admin-tools-title">{{ __('Админ') }}</div>
                    </div>
                </div>
                <div class="popup_global_close_btn" onclick="closeAdminToolsModal()"></div>
            </div>
            <div class="popup-left-center">
                <div class="popup-right-center">
                    <div class="popup_global_content" style="padding:10px 18px 5px;">
                        <div id="admin-tools-menu" class="admin-tools-menu" style="display:none;">
                            <b class="butt1 pointer"><b><input value="{{ __('Телепорт') }}" type="button" onclick="showAdminToolsPanel('teleport')"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('Наложить молчание') }}" type="button" onclick="showAdminToolsPanel('mute')"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('Темница') }}" type="button" onclick="showAdminToolsPanel('detain')"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('Снять наказание') }}" type="button" onclick="showAdminToolsPanel('pardon')"></b></b>
                        </div>

                        <form id="admin-tools-teleport" class="admin-tools-form" style="display:none;" onsubmit="submitAdminTeleport(event)">
                            <div class="admin-tools-field">
                                <label for="admin-teleport-user">{{ __('Игрок') }}</label>
                                <select id="admin-teleport-user" name="user_id" required>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}" @selected($adminToolUser->id === auth()->id())>{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-teleport-location">{{ __('Номер локации') }}</label>
                                <input id="admin-teleport-location" name="location_id" type="number" min="1" step="1" inputmode="numeric" required>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Телепортировать') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <form id="admin-tools-detain" class="admin-tools-form" style="display:none;" onsubmit="submitAdminDetain(event)">
                            <div class="admin-tools-field">
                                <label for="admin-detain-user">{{ __('Игрок') }}</label>
                                <select id="admin-detain-user" name="user_id" required>
                                    <option value="" selected disabled>{{ __('— выберите игрока —') }}</option>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}">{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-prison">{{ __('Темница') }}</label>
                                <select id="admin-detain-prison" name="prison_structure_id" required>
                                    @foreach($adminToolPrisons as $adminToolPrison)
                                        <option value="{{ $adminToolPrison->id }}">{{ $adminToolPrison->name }} — {{ $adminToolPrison->location?->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-duration">{{ __('Продолжительность, минут') }}</label>
                                <input id="admin-detain-duration" name="duration_minutes" type="number" min="1" max="525600" value="60" required>
                                <label><input type="checkbox" name="indefinite" value="1" onchange="var d=document.getElementById('admin-detain-duration');d.disabled=this.checked;d.required=!this.checked;"> {{ __('Бессрочно') }}</label>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-fine-money">{{ __('Штраф за весь срок, монет') }}</label>
                                <input id="admin-detain-fine-money" name="fine_money" type="number" min="0" value="0">
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-fine-diamond">{{ __('Штраф за весь срок, бриллиантов') }}</label>
                                <input id="admin-detain-fine-diamond" name="fine_diamond" type="number" min="0" step="0.01" value="0">
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-reason">{{ __('Причина наказания') }}</label>
                                <textarea id="admin-detain-reason" name="reason" maxlength="1000" required></textarea>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Поместить в Темницу') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <form id="admin-tools-mute" class="admin-tools-form" style="display:none;" onsubmit="submitAdminMute(event)">
                            <div class="admin-tools-field">
                                <label for="admin-mute-user">{{ __('Игрок') }}</label>
                                <select id="admin-mute-user" name="user_id" required>
                                    <option value="" selected disabled>{{ __('— выберите игрока —') }}</option>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}">{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-mute-scope">{{ __('Где запретить общение') }}</label>
                                <select id="admin-mute-scope" name="scope" required>
                                    <option value="chat">{{ __('Игровой чат') }}</option>
                                    <option value="forum">{{ __('Форум') }}</option>
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-mute-duration">{{ __('Продолжительность, минут') }}</label>
                                <input id="admin-mute-duration" name="duration_minutes" type="number" min="1" max="525600" value="60" required>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-mute-reason">{{ __('Причина') }}</label>
                                <textarea id="admin-mute-reason" name="reason" maxlength="500"></textarea>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Наложить') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <form id="admin-tools-pardon" class="admin-tools-form" style="display:none;" onsubmit="submitAdminPardon(event)">
                            <div class="admin-tools-field">
                                <label for="admin-pardon-user">{{ __('Игрок') }}</label>
                                <select id="admin-pardon-user" name="user_id" required>
                                    <option value="" selected disabled>{{ __('— выберите игрока —') }}</option>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}">{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-pardon-kind">{{ __('Что снять') }}</label>
                                <select id="admin-pardon-kind" name="kind" required>
                                    <option value="detention">{{ __('Выпустить из Темницы') }}</option>
                                    <option value="chat">{{ __('Снять молчание в чате') }}</option>
                                    <option value="forum">{{ __('Снять молчание на форуме') }}</option>
                                </select>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Снять') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <div id="admin-tools-message" class="admin-tools-message"></div>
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
        const adminToolsSelfId = {{ auth()->id() }};

        function openAdminToolsModal() {
            showAdminToolsPanel('menu');
            document.getElementById('admin-tools-modal').style.display = 'block';
            document.getElementById('admin-tools-overlay').style.display = 'block';
        }

        function closeAdminToolsModal() {
            document.getElementById('admin-tools-modal').style.display = 'none';
            document.getElementById('admin-tools-overlay').style.display = 'none';
        }

        function showAdminToolsPanel(panel) {
            const isMenu = panel === 'menu';
            document.getElementById('admin-tools-menu').style.display = isMenu ? 'grid' : 'none';
            document.getElementById('admin-tools-teleport').style.display = panel === 'teleport' ? 'grid' : 'none';
            document.getElementById('admin-tools-mute').style.display = panel === 'mute' ? 'grid' : 'none';
            document.getElementById('admin-tools-detain').style.display = panel === 'detain' ? 'grid' : 'none';
            document.getElementById('admin-tools-pardon').style.display = panel === 'pardon' ? 'grid' : 'none';
            document.getElementById('admin-tools-title').textContent = panel === 'teleport'
                ? gameTranslate('Телепорт')
                : panel === 'mute' ? gameTranslate('Наложить молчание')
                    : panel === 'detain' ? gameTranslate('Поместить в Темницу')
                        : panel === 'pardon' ? gameTranslate('Снять наказание') : gameTranslate('Админ');
            const message = document.getElementById('admin-tools-message');
            message.style.display = 'none';
            message.classList.remove('is-error');
        }

        function showAdminToolsMessage(message, isError = false) {
            const node = document.getElementById('admin-tools-message');
            node.textContent = message;
            node.classList.toggle('is-error', isError);
            node.style.display = 'block';
        }

        async function submitAdminToolsForm(form, url) {
            const submit = form.querySelector('input[type="submit"]');
            submit.disabled = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(Object.fromEntries(new FormData(form))),
                });
                const data = await response.json();

                if (!response.ok) {
                    const validationMessage = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : data.message;
                    throw new Error(validationMessage || gameTranslate('Не удалось выполнить действие.'));
                }

                showAdminToolsMessage(data.message || gameTranslate('Действие выполнено.'));
                return data;
            } catch (error) {
                showAdminToolsMessage(error.message || gameTranslate('Не удалось выполнить действие.'), true);
                return null;
            } finally {
                submit.disabled = false;
            }
        }

        async function submitAdminTeleport(event) {
            event.preventDefault();
            const form = event.currentTarget;
            const targetUserId = Number(form.elements.user_id.value);
            const result = await submitAdminToolsForm(form, @json(route('admin.game_tools.teleport')));

            if (result && targetUserId === adminToolsSelfId) {
                setTimeout(() => toLocation(@json(route('location'))), 700);
            }
        }

        async function submitAdminMute(event) {
            event.preventDefault();
            await submitAdminToolsForm(event.currentTarget, @json(route('admin.game_tools.mute')));
        }

        async function submitAdminPardon(event) {
            event.preventDefault();
            await submitAdminToolsForm(event.currentTarget, @json(route('admin.game_tools.pardon')));
        }

        async function submitAdminDetain(event) {
            event.preventDefault();
            const form = event.currentTarget;
            const targetUserId = Number(form.elements.user_id.value);
            const result = await submitAdminToolsForm(form, @json(route('admin.game_tools.detain')));

            if (result && targetUserId === adminToolsSelfId) {
                setTimeout(() => toLocation(@json(route('location'))), 700);
            }
        }
    </script>
