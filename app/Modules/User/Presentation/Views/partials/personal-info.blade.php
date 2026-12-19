<tr class="bg_l">
    <td class="brd2-top brd2-bt b" nowrap>Никнейм:</td>
    <td class="brd2-top brd2-bt b redd" style="overflow-wrap:anywhere">{{ $nickname }}</td>
</tr>
<tr>
    <td class="brd2-top brd2-bt b" nowrap>В игре</td>
    <td class="brd2-top brd2-bt b redd">{{ $age }}</td>
</tr>
@inject('profileMarkup', 'App\Modules\User\Application\Services\ProfileMarkupRenderer')
@php
    // Поля с ББ-кодами (редактор анкеты): рендерятся в безопасный HTML.
    $markupFields = ['О себе:', 'Заметки:'];
    $fields = [
        'Имя:' => $profile?->real_name,
        'Дата рождения:' => $profile?->birth_date?->format('d.m.Y'),
        'Место проживания:' => $profile?->residence,
        'Девиз:' => $profile?->motto,
        'О себе:' => $profile?->about,
        'Заметки:' => $profile?->notes,
    ];
    $row = 0;
@endphp
@foreach($fields as $label => $value)
    @continue($value === null || trim($value) === '')
    <tr @class(['bg_l' => $row++ % 2 === 0])>
        <td class="brd2-top brd2-bt b" nowrap valign="top">{{ $label }}</td>
        @if(in_array($label, $markupFields, true))
            <td class="brd2-top brd2-bt b redd profile-markup" style="overflow-wrap:anywhere">{!! $profileMarkup->render($value) !!}</td>
        @else
            <td class="brd2-top brd2-bt b redd" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $value }}</td>
        @endif
    </tr>
@endforeach
