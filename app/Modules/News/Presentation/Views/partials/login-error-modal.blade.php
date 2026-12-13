@php
    $loginMessages = session()->has('login_error')
        ? [__(session('login_error'))]
        : $errors->login->all();
@endphp
<dialog class="pop-block homepage-login-error" id="homepage-login-error" aria-labelledby="homepage-login-error-title" aria-describedby="homepage-login-error-message">
    <h1 id="homepage-login-error-title">{{ __('auth.login.error_title') }}</h1>
    <div id="homepage-login-error-message">
        @foreach($loginMessages as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
    <form method="dialog">
        <button type="submit" autofocus><span class="btn big fll quickStartButton">
            <span class="btn-link yellow"><span class="title">{{ __('ui.close') }}</span></span>
        </span></button>
    </form>
</dialog>
<noscript>
    <p class="homepage-login-error-fallback">{{ implode(' ', $loginMessages) }}</p>
</noscript>
