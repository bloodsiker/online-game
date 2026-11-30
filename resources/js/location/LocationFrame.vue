<template>
    <table border="0" cellspacing="0" cellpadding="0" role="presentation">
        <tbody>
            <tr height="22">
                <td width="20" class="tbl-shp-sml lt"><b></b></td>
                <td class="tbl-shp-sml tt"></td>
                <td width="20" class="tbl-shp-sml rt"><b></b></td>
            </tr>
            <tr>
                <td class="tbl-shp-sides ls">&nbsp;</td>
                <td class="tbl-usi_bg" valign="top"><slot /></td>
                <td class="tbl-shp-sides rs">&nbsp;</td>
            </tr>
            <tr height="18">
                <td width="20" class="tbl-shp-sml lb"><b></b></td>
                <td class="tbl-shp-sml bb">&nbsp;</td>
                <td width="20" class="tbl-shp-sml rb"><b></b></td>
            </tr>
        </tbody>
    </table>
</template>
