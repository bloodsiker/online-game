<template>
    <table class="w100" border="0" cellspacing="0" cellpadding="0">
        <tbody>
            <tr class="skill-card__edge">
                <td width="12" height="12" class="common-inset-tl"></td>
                <td height="12" class="common-inset-t"></td>
                <td width="12" height="12" class="common-inset-tr"></td>
            </tr>
            <tr>
                <td width="12" class="common-inset-l"></td>
                <td class="common-inset-bg" valign="top"><slot /></td>
                <td width="12" class="common-inset-r"></td>
            </tr>
            <tr class="skill-card__edge">
                <td width="12" height="12" class="common-inset-bl"></td>
                <td height="12" class="common-inset-b"></td>
                <td width="12" height="12" class="common-inset-br"></td>
            </tr>
        </tbody>
    </table>
</template>
