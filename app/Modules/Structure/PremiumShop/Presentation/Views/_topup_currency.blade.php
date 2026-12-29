{{-- Вкладка пополнения в одной валюте: $currency (usdt|uah|rub), $info — строка о способе оплаты --}}
@php($tab = $payload['currencies'][$currency])
<table border="0" cellpadding="0" cellspacing="0" class="w100 jqSet" data-topup-currency="{{ $currency }}">
<tr>
    <td width="10" height="10" class="common-inner-block-tl"></td>
    <td height="10" class="common-inner-block-t"></td>
    <td width="10" height="10" class="common-inner-block-tr"></td>
</tr>
<tr>
    <td class="common-inner-block-l"><img src="{{ asset('main/images/blank.gif') }}" width="10" alt=""></td>
    <td class="common-inner-block-bg">
    <div class="common-inner-block__mh">
        <table class="w100" border="0" cellpadding="0" cellspacing="0">
        <tr>
            <td width="12" height="12" class="common-inset-tl"></td>
            <td height="12" class="common-inset-t"></td>
            <td width="12" height="12" class="common-inset-tr"></td>
        </tr>
        <tr>
            <td width="12" class="common-inset-l"><img src="{{ asset('main/images/blank.gif') }}" width="12" alt=""></td>
            <td height="12" class="common-inset-bg">
                <center>
                <table class="premium-features">
                <tr><td width="50%">
                <div class="clearfix">
                <div class="premium-features-text" style="text-align:center">
                    <span style="font-size:12px;">
                    <b style="color:darkred;">
                        @if($paymentRate > 0)
                            {{ __('payments.rate', ['rate' => number_format($paymentRate, 2, '.', ' ')]) }}
                            @if($currency !== 'usdt') (≈ {{ number_format($paymentRate * $tab['fx'], 2, '.', ' ') }} {{ $tab['symbol'] }})@endif
                        @else
                            {{ __('payments.setup_required') }}
                        @endif
                    </b><br>

                    <p><b style="color:#B22222;font-size:15px;">Ваш ID: </b><b style="color:#FF0000;font-size:15px;">{{ $user->id }}</b></p>

                    @if($tab['enabled'])
                        <div class="bank-bundles payment-calculator" data-currency="{{ $currency }}" style="position: relative; top: 0px; left: 0px;"></div>
                    @else
                        <p><b style="color:#c0392b;">{{ __('payments.provider_unavailable') }}</b></p>
                    @endif

                    <br>
                    - {{ $info }}<br>
                    - Средства возврату не подлежат<br>
                    - Начисление автоматическое, круглосуточно — сразу после подтверждения оплаты<br>
                    @if($paymentSettings?->minimum_amount_minor > 0)<b style="color:#c0392b;">{{ __('payments.minimum', ['amount' => number_format($paymentSettings->minimum_amount_minor / 100, 2, '.', ' ')]) }}</b><br>@endif
                    <br><br>
                    <b style="color:green;">Бриллианты начисляются на ваш аккаунт автоматически, обычно в течение нескольких минут.</b><br>
                    Счёт действует 1 час.@if($currency === 'usdt') При оплате криптовалютой отправляйте точную сумму в выбранной сети — иначе ордер уйдёт на ручную проверку.@endif<br>
                    Если бриллианты не пришли — напишите администратору и укажите номер ордера.<br>
                    Администратор: @include('premium_shop::_administrator')
                    @if(!$paymentSettings?->is_enabled)<p>{{ __('payments.disabled') }}</p>@endif
                    <div id="payment-calculator-error-{{ $currency }}" style="display:contents"></div>
                    </span>
                </div>
                </div>
                </td></tr>
                </table>
                </center>
            </td>
            <td width="12" class="common-inset-r"><img src="{{ asset('main/images/blank.gif') }}" width="12" alt=""></td>
        </tr>
        <tr>
            <td width="12" height="12" class="common-inset-bl"></td>
            <td height="12" class="common-inset-b"></td>
            <td width="12" height="12" class="common-inset-br"></td>
        </tr>
        </table>
    </div>
    </td>
    <td class="common-inner-block-r"><img src="{{ asset('main/images/blank.gif') }}" width="10" alt=""></td>
</tr>
<tr>
    <td width="10" height="10" class="common-inner-block-bl"></td>
    <td height="10" class="common-inner-block-b"></td>
    <td width="10" height="10" class="common-inner-block-br"></td>
</tr>
</table>
