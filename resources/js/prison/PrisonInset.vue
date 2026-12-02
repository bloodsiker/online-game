<template>
    <table class="prison-inset w100" border="0" cellpadding="0" cellspacing="0">
        <tbody>
            <tr><td class="common-inset-tl"></td><td class="common-inset-t"></td><td class="common-inset-tr"></td></tr>
            <tr><td class="common-inset-l"></td><td class="common-inset-bg"><slot /></td><td class="common-inset-r"></td></tr>
            <tr><td class="common-inset-bl"></td><td class="common-inset-b"></td><td class="common-inset-br"></td></tr>
        </tbody>
    </table>
</template>

<style>
.prison-inset { margin-bottom:10px; }
.prison-inset :is(.common-inset-tl,.common-inset-tr,.common-inset-bl,.common-inset-br) { width:12px; height:12px; }
.prison-inset .common-inset-tl { background:url('/main/images/common-inset-tl.png') no-repeat; }
.prison-inset .common-inset-tr { background:url('/main/images/common-inset-tr.png') no-repeat; }
.prison-inset .common-inset-bl { background:url('/main/images/common-inset-bl.png') no-repeat; }
.prison-inset .common-inset-br { background:url('/main/images/common-inset-br.png') no-repeat; }
.prison-inset .common-inset-t { background:url('/main/images/common-inset-t.png') repeat-x; }
.prison-inset .common-inset-b { background:url('/main/images/common-inset-b.png') repeat-x; }
.prison-inset .common-inset-l { background:url('/main/images/common-inset-l.png') repeat-y; }
.prison-inset .common-inset-r { background:url('/main/images/common-inset-r.png') repeat-y; }
.prison-inset .common-inset-bg { background:#ffffd6; padding:8px 12px; text-align:center; }
</style>
