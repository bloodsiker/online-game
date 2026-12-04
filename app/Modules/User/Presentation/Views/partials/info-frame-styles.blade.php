* { font-family: Tahoma, Geneva, sans-serif; font-size: 11px; }
.b { font-weight: 700; }
.profile-artifact {
    position: relative;
    display: inline-block;
    width: 72px;
    height: 71px;
    vertical-align: middle;
    text-decoration: none;
}
.profile-artifact img {
    position: absolute;
    top: 5px;
    left: 6px;
    width: 60px;
    height: 60px;
    object-fit: contain;
    border: 0;
}
.profile-artifact::after {
    content: '';
    position: absolute;
    inset: 0;
    background: url({{ asset('main/images/user-reward-frame.png') }}) center / 72px 71px no-repeat;
    pointer-events: none;
}
.bg2 { background-color: #000; background-image: url({{ asset('img/bg/bg2.gif') }}); }
.regcolor, .regcolor * { color: #955c4a; }
.common-block { position: relative; }
.common-block .corner-tl { position: absolute; top: -19px; left: -23px; width: 141px; height: 176px; background: url({{ asset('img/bg/info/common-block-tl.png') }}) 0 0 no-repeat; }
.common-block .corner-tr { position: absolute; top: -19px; right: -24px; width: 146px; height: 176px; background: url({{ asset('img/bg/info/common-block-tr.png') }}) 0 0 no-repeat; }
.common-block .corner-bl { position: absolute; bottom: -19px; left: -19px; width: 238px; height: 127px; background: url({{ asset('img/bg/info/common-block-bl.png') }}) 0 0 no-repeat; }
.common-block .corner-br { position: absolute; bottom: -19px; right: -21px; width: 241px; height: 128px; background: url({{ asset('img/bg/info/common-block-br.png') }}) 0 0 no-repeat; }
.common-block .bg-t { height: 41px; margin: 0 39px; text-align: center; background: url({{ asset('img/bg/info/common-block-t.png') }}) 0 100% repeat-x; }
.common-block .bg-l { background: url({{ asset('img/bg/info/common-block-l.png') }}) 0 0 repeat-y; }
.common-block .bg-b { height: 41px; margin: 0 39px; background: url({{ asset('img/bg/info/common-block-b.png') }}) 0 0 repeat-x; }
.common-block .bg-r { padding: 0 39px; background: url({{ asset('img/bg/info/common-block-r.png') }}) 100% 0 repeat-y; }
.common-header { position: relative; top: 7px; z-index: 1; height: 38px; padding: 0 0 0 192px; background: url({{ asset('img/bg/info/common-header.png') }}) 0 0 no-repeat; }
.common-header .h-inner { height: 38px; padding: 0 192px 0 0; background: url({{ asset('img/bg/info/common-header.png') }}) 100% -38px no-repeat; }
.common-header .h-txt, .common-header a, .common-header b { color: #faf7b9; }
.common-header .h-txt { padding: 10px 0 0; font-weight: 700; font-size: 12px; text-align: center; }
.common-header, .common-header .h-inner, .common-header .h-txt { display: inline-block; }
.common-block .bg-inner { background: url({{ asset('img/bg/bgg2.gif') }}) repeat; }
.common-block .bg-inner-l { background: url({{ asset('img/bg/info/common-block-inner-l.png') }}) 0 0 repeat-y; }
.common-block .bg-inner-r { background: url({{ asset('img/bg/info/common-block-inner-r.png') }}) 100% 0 repeat-y; }
.common-block .bg-inner-t { margin: 0 12px; background: url({{ asset('img/bg/info/common-block-inner-t.png') }}) 0 0 repeat-x; zoom: 1; }
.common-block .bg-inner-b { padding: 20px 18px; background: url({{ asset('img/bg/info/common-block-inner-b.png') }}) 0 100% repeat-x; zoom: 1; }
.common-block .common-content { position: relative; z-index: 2; }
.mrg-top { margin-top: 7px; }
.tbl-shp-sml { background: url({{ asset('img/bg/tbl-shp-sml.png') }}) no-repeat; font-size: 0; }
.tbl-shp-sml.lt { background-position: 0 0; height: 22px; }
.tbl-shp-sml.tt { background-position: center -50px; background-repeat: repeat-x; height: 22px; }
.tbl-shp-sml.rt { background-position: 0 -25px; height: 22px; }
.tbl-shp-sml.lb { background-position: 0 -75px; }
.tbl-shp-sml.bb { background-position: center -125px; background-repeat: repeat-x; height: 18px; }
.tbl-shp-sml.rb { background-position: 0 -100px; }
.tbl-shp-sides { background: url({{ asset('img/bg/tbl-shp-sides.png') }}) no-repeat; font-size: 0; }
.tbl-shp-sides.ls { background-position: left top; background-repeat: repeat-y; }
.tbl-shp-sides.rs { background-position: right top; background-repeat: repeat-y; }
.tbl-usi_bg { background-image: url({{ asset('img/bg/tbl-usi_bg.gif') }}); background-repeat: repeat; }
.tbl-usi-hdr { background: url({{ asset('img/bg/tbl-usi-hdr.gif') }}) no-repeat; font-family: tahoma, sans-serif; height: 22px; }
.tbl-usi-hdr.lc { background-position: left -25px; width: 27px; }
.tbl-usi-hdr.lc b, .tbl-usi-hdr.rc b { display: block; height: 22px; font-size: 0; overflow: hidden; width: 27px; }
.tbl-usi-hdr.mbg { background-position: center -50px; background-repeat: repeat-x; color: #FCF5B7; font-size: 11px; font-weight: bold; height: 16px; padding: 1px 10px 5px 10px; line-height: 16px; vertical-align: middle; }
.tbl-usi-hdr.rc { background-position: right 0; width: 27px; }
a.tbl-shp_menu-center-inact, a.tbl-shp_menu-center-inact span,
a.tbl-shp_menu-center-act, a.tbl-shp_menu-center-act span { display: inline-block; height: 19px; margin: 0 0 0 -3px; padding: 0 0 0 16px; text-decoration: none; cursor: pointer; font-size: 11px; }
a.tbl-shp_menu-center-inact:hover, a.tbl-shp_menu-center-act:hover { text-decoration: underline; }
a.tbl-shp_menu-center-act, a.tbl-shp_menu-center-act span { color: #ffe9ba; background: url({{ asset('img/bg/btn/tbl-shp_menu-act_2.gif') }}) 0 0 no-repeat; }
a.tbl-shp_menu-center-inact, a.tbl-shp_menu-center-inact span { color: #461c0b; background: url({{ asset('img/bg/btn/tbl-shp_menu-inact_2.gif') }}) 0 0 no-repeat; }
a.tbl-shp_menu-center-inact span, a.tbl-shp_menu-center-act span { padding: 0 20px 0 8px; font-weight: bold; line-height: 16px; background-position: 100% -19px; }
table.coll { border-collapse: collapse; border-spacing: 0; }
.brd2-all { border: 1px solid #db9f73; }
.w100 { width: 100%; }
.p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
.p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
.brd2-bt { border-bottom: 1px solid #db9f73; }
.brd2-top { border-top: 1px solid #db9f73; }
.bg_l { background-image: url({{ asset('img/bg/info/bg_l.gif') }}); }
.redd, .redd * { color: #ba0000 !important; }
.online-status { color: #4C9A50 !important; font-weight: 700; }
a { color: #955c4a; text-decoration: none; }
a:hover { text-decoration: underline; }
