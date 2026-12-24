@php($gameTranslations = app(\App\Modules\Interface\Presentation\Services\GameClientTranslations::class))
@php($gameTranslationsLocale = in_array(app()->getLocale(), \App\Modules\Interface\Presentation\Services\GameClientTranslations::LOCALES, true) ? app()->getLocale() : 'ru')
@include('auth::session-guard')
{{-- Словарь — отдельный кэшируемый файл (раньше ~84 КБ встраивались в каждую страницу). Скрипт синхронный: словарь готов до кода ниже. --}}
<script src="{{ route('game.translations', ['locale' => $gameTranslationsLocale, 'v' => $gameTranslations->version($gameTranslationsLocale)]) }}"></script>
<script>
    window.gameTranslations = window.gameTranslations || {};
    window.gameTranslate = function (key, parameters) {
        let text = Object.prototype.hasOwnProperty.call(window.gameTranslations, key)
            ? window.gameTranslations[key] : key;
        Object.keys(parameters || {}).forEach(function (name) {
            text = text.split(':' + name).join(String(parameters[name]));
        });
        return text;
    };
</script>
