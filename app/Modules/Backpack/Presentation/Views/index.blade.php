<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __("Игра") }}</title>
    <style>
        html, body {
            height: 100%;
            margin: 0;
        }
        table.frames {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
        }
        iframe {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
        }
    </style>
</head>
<body>

<table class="frames" cellspacing="0" cellpadding="0">
    <tbody>
    <tr>
        <td width="330px" valign="top">
            <iframe id="equip-frame" name="equip" src="{{ route('backpack.equip') }}"></iframe>
        </td>
        <td valign="top">
            <iframe id="bag-frame" name="bag" src="{{ route('backpack.bag', array_filter(['group' => request('group', 'main'), 'sid' => request('sid')])) }}"></iframe>
        </td>
    </tr>
    </tbody>
</table>

<script>
    function reloadEquip() {
        const equipment = document.getElementById('equip-frame').contentWindow;
        return equipment.refreshEquipment?.();
    }

    function reloadBag() {
        const bag = document.getElementById('bag-frame').contentWindow;
        return bag.refreshBackpackItems?.();
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin
            || (event.source !== window.parent && event.source !== window.top)
            || !event.data?.backpack_update) return;
        document.getElementById('bag-frame').contentWindow.postMessage(event.data, window.location.origin);
        if (event.data.equipment_changed) void reloadEquip();
    });
</script>

</body>
</html>
