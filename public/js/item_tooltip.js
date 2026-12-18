function hideItemTooltip() {
    const tooltip = itemTooltipTopWindow().document.getElementById('artifact_alt');
    if (tooltip) {
        tooltip.style.display = 'none';
        tooltip.removeAttribute('data-id');
    }
    document.onmousemove = null;
}

// The tooltip lives in the parent window and survives iframe navigation.
// Keyboard navigation does not trigger mouseout on the hovered item.
window.addEventListener('pagehide', hideItemTooltip);

let showItemInfo = (obj, evnt, show) => {
    if (show && itemTooltipTopWindow().gameSettings?.show_item_tooltips === false) {
        hideItemTooltip();
        return;
    }
    // Сортировка в рюкзаке
    if (typeof(iam_sorting_now) !== 'undefined' && iam_sorting_now) {
        show = 0;
    }
    var itemId = obj.dataset.id;
    if (!itemId) itemId = 'AA_' + obj.getAttribute('artifact_id');
    var itemInfo = itemTooltipTopWindow().document.getElementById('artifact_alt');

    if (!itemInfo) return;

    var act1 = obj.getAttribute('act1');
    var act2 = obj.getAttribute('act2');
    var act3 = obj.getAttribute('act3');
    if (act3 == 0 || act3 === null) act3 = ''
    if (act1 == null) act1 = 0;

    if (show === 2) {
        document.onmousemove = function(e) {showItemInfo(obj, e||event, 1);}

        if (itemTooltip !== undefined && itemTooltip[itemId] !== undefined) {
            if (!itemInfo.dataset.id || obj.dataset.id != itemInfo.dataset.id) {
                if (itemTooltip[itemId] && itemTooltip[itemId] !== undefined) {
                    itemInfo.innerHTML = renderItemInfo(itemId);
                }
                itemInfo.setAttribute('data-id', obj.dataset.id);
            }
            itemInfo.style.display = 'block';
        } else {
            itemInfo.style.display = 'none';
        }

        if (act1 || act2 || act3) {
            itemTooltipBackground(obj, ("/img/bg/backpack/itemact-"+ act1) + act2 + (act3 +".gif"));
        }
    }
    if (!show) {
        if (act1 || act2 || act3) {
            itemTooltipBackground(obj, '/img/icon/d.gif');
        }
        itemInfo.style.display = 'none';
        document.onmousemove = function(){}
        return;
    }

    var coor = itemTooltipIframeShift(obj.ownerDocument?.defaultView || window);
    var ex = evnt.clientX+coor.left;
    var ey = evnt.clientY+coor.top;

    var rootWin = itemTooltipRootWindow();
    // Прокрутка окна: в стандартном режиме прокручивается <html>, а body.scrollTop всегда 0 —
    // на прокрученной странице (главная, /pricing) тултип уезжал выше видимой области.
    var rootScrollX = rootWin.pageXOffset || rootWin.document.documentElement.scrollLeft || rootWin.document.body.scrollLeft || 0;
    var rootScrollY = rootWin.pageYOffset || rootWin.document.documentElement.scrollTop || rootWin.document.body.scrollTop || 0;

    const tooltipIsFixed = rootWin.getComputedStyle(itemInfo).position === 'fixed';
    if (rootWin.noIframeAlt && !tooltipIsFixed) {
        ex = evnt.clientX + rootScrollX;
        ey = evnt.clientY + rootScrollY;
    }

    if (act1 || act2 || act3) {
        obj.style.cursor = 'pointer'
        obj.onclick = (act1 != 0 ? function(e){try{showItemInfo(obj, act1, e||event)}catch(e){ console.trace(e); }} : function(e){itemTooltipOpenInfo(itemId, null, null, e||event)});
        itemTooltipBackground(obj, ("/img/bg/backpack/itemact-"+ act1) + act2 + (act3 + ".gif"));

        var coord = itemTooltipCoords(obj);
        var cont = itemTooltipGetById("item_list");

        var scroll_x = window.scrollX || window.document.body.scrollLeft;
        var scroll_y = window.scrollY || window.document.body.scrollTop;
        if(cont.scrollTop > 0) scroll_y = cont.scrollTop;
        var rel_x = (ex + scroll_x - coord.l - coor.left);
        var rel_y = (ey + scroll_y - coord.t - coor.top);

        /*
        console.log('rel_x' + ': ' + rel_x);
        console.log('rel_y' + ': ' + rel_y);
        console.log('scroll_x' + ': ' + scroll_x);
        console.log('scroll_y' + ': ' + scroll_y);
         */

        if (evnt.altKey && evnt.shiftKey && evnt.ctrlKey) {
            obj.onclick = function(e){showCommonHelpAdminArtifact(obj.getAttribute('aid'), obj.getAttribute('art_id'), e||event)};
        } else {
            if (rel_x >= 40) {
                if (rel_y < 20) {
                    if (obj.getAttribute('gift_id')) { // РґР»СЏ РїРѕРґР°СЂРєРѕРІ
                        obj.onclick = function(e){itemTooltipOpenInfo(false, false, null, e||event, obj.getAttribute('gift_id'))};
                    } else if (obj.getAttribute('store')) { // РІ РјР°РіР°Р·РёРЅРµ РїСЂРё РєР»РёРєРµ РЅР° info РЅРµРѕР±С…РѕРґРёРјРѕ РІС‹РІРѕРґРёС‚СЊ С‚РѕРІР°СЂ РїРѕ Р°СЂС‚РёРєСѓР»Сѓ
                        obj.onclick = function(e){itemTooltipOpenInfo(false, obj.getAttribute('art_id'), null, e||event)};
                    } else {
                        obj.onclick = function(e){itemTooltipOpenInfo(itemId, null, null, e||event)}
                    }

                    itemTooltipBackground(obj, '/img/bg/backpack/itemact_info' + act2 + (act3 + '.gif'));
                    try{obj.style.cursor = 'hand'} catch(e){}
                    try{obj.style.cursor = 'pointer'} catch(e){}
                }
                if (act2 != 0 && rel_y >= 40) {
                    obj.onclick = function(e){try{showItemInfo(obj, act2, e||event)}catch(e){ console.trace(e); }}
                    itemTooltipBackground(obj, '/img/bg/backpack/itemact_drop' + act2 + (act3 + '.gif'));
                    try{obj.style.cursor = 'hand'} catch(e){}
                    try{obj.style.cursor = 'pointer'} catch(e){}
                }
            }
            if (act3 > 0 && rel_x < 20) {
                if (rel_y < 20) {
                    obj.onclick = function(e){try{showItemInfo(obj, act3, e||event)}catch(e){ console.trace(e); }};
                    itemTooltipBackground(obj, '/img/bg/backpack/itemact_use' + act2 + (act3 + '.gif'));
                    try {obj.style.cursor = 'hand'} catch(e){}
                    try {obj.style.cursor = 'pointer'} catch(e){}
                }
            }
        }
    }

    itemTooltipPosition(itemInfo, ex, ey, rootWin, rootScrollX, rootScrollY);

}

let showItemInfoOld = (obj, evnt, show) => {
    // Сортировка в рюкзаке
    if (typeof(iam_sorting_now) !== 'undefined' && iam_sorting_now) {
        show = 0;
    }
    var itemId = obj.dataset.id;
    if (!itemId) itemId = 'AA_' + obj.getAttribute('artifact_id');
    var itemInfo = itemTooltipTopWindow().document.getElementById('artifact_alt');

    if (!itemInfo) return;

    var act1 = obj.getAttribute('act1');
    var act2 = obj.getAttribute('act2');
    var act3 = obj.getAttribute('act3');
    if (act3 == 0 || act3 === null) act3 = ''
    if (act1 == null) act1 = 0;

    if (show === 2) {
        document.onmousemove = function(e) {showItemInfo(obj, e||event, 1);}

        if (itemTooltip !== undefined && itemTooltip[itemId] !== undefined) {
            if (!itemInfo.dataset.id || obj.dataset.id != itemInfo.dataset.id) {
                if (itemTooltip[itemId] && itemTooltip[itemId] !== undefined) {
                    itemInfo.innerHTML = renderItemInfo(itemId);
                }
                itemInfo.setAttribute('data-id', obj.dataset.id);
            }
            itemInfo.style.display = 'block';
        } else {
            itemInfo.style.display = 'none';
        }

        if (act1 || act2 || act3) {
            itemTooltipBackground(obj, ("/img/bg/backpack/itemact-"+ act1) + act2 + (act3 +".gif"));
        }
    }
    if (!show) {
        if (act1 || act2 || act3) {
            itemTooltipBackground(obj, '/img/icon/d.gif');
        }
        itemInfo.style.display = 'none';
        document.onmousemove = function(){}
        return;
    }

    var coor = itemTooltipIframeShift();
    var ex = evnt.clientX+coor.left;
    var ey = evnt.clientY+coor.top;

    if (itemTooltipRootWindow().noIframeAlt) {
        ex = evnt.clientX + itemTooltipRootWindow().document.body.scrollLeft;
        ey = evnt.clientY + itemTooltipRootWindow().document.body.scrollTop;
    }

    if (act1 || act2 || act3) {
        obj.style.cursor = 'pointer'
        obj.onclick = (act1 != 0 ? function(e){try{showItemInfo(obj, act1, e||event)}catch(e){ console.trace(e); }} : function(e){itemTooltipOpenInfo(itemId, null, null, e||event)});
        itemTooltipBackground(obj, ("/img/bg/backpack/itemact-"+ act1) + act2 + (act3 + ".gif"));

        var coord = itemTooltipCoords(obj);
        var cont = itemTooltipGetById("item_list");

        var scroll_x = window.scrollX || window.document.body.scrollLeft;
        var scroll_y = window.scrollY || window.document.body.scrollTop;
        if(cont.scrollTop > 0) scroll_y = cont.scrollTop;
        var rel_x = (ex + scroll_x - coord.l - coor.left);
        var rel_y = (ey + scroll_y - coord.t - coor.top);

        /*
        console.log('rel_x' + ': ' + rel_x);
        console.log('rel_y' + ': ' + rel_y);
        console.log('scroll_x' + ': ' + scroll_x);
        console.log('scroll_y' + ': ' + scroll_y);
         */

        if (evnt.altKey && evnt.shiftKey && evnt.ctrlKey) {
            obj.onclick = function(e){showCommonHelpAdminArtifact(obj.getAttribute('aid'), obj.getAttribute('art_id'), e||event)};
        } else {
            if (rel_x >= 40) {
                if (rel_y < 20) {
                    if (obj.getAttribute('gift_id')) { // РґР»СЏ РїРѕРґР°СЂРєРѕРІ
                        obj.onclick = function(e){itemTooltipOpenInfo(false, false, null, e||event, obj.getAttribute('gift_id'))};
                    } else if (obj.getAttribute('store')) { // РІ РјР°РіР°Р·РёРЅРµ РїСЂРё РєР»РёРєРµ РЅР° info РЅРµРѕР±С…РѕРґРёРјРѕ РІС‹РІРѕРґРёС‚СЊ С‚РѕРІР°СЂ РїРѕ Р°СЂС‚РёРєСѓР»Сѓ
                        obj.onclick = function(e){itemTooltipOpenInfo(false, obj.getAttribute('art_id'), null, e||event)};
                    } else {
                        obj.onclick = function(e){itemTooltipOpenInfo(itemId, null, null, e||event)}
                    }

                    itemTooltipBackground(obj, '/img/bg/backpack/itemact_info' + act2 + (act3 + '.gif'));
                    try{obj.style.cursor = 'hand'} catch(e){}
                    try{obj.style.cursor = 'pointer'} catch(e){}
                }
                if (act2 != 0 && rel_y >= 40) {
                    obj.onclick = function(e){try{showItemInfo(obj, act2, e||event)}catch(e){ console.trace(e); }}
                    itemTooltipBackground(obj, '/img/bg/backpack/itemact_drop' + act2 + (act3 + '.gif'));
                    try{obj.style.cursor = 'hand'} catch(e){}
                    try{obj.style.cursor = 'pointer'} catch(e){}
                }
            }
            if (act3 > 0 && rel_x < 20) {
                if (rel_y < 20) {
                    obj.onclick = function(e){try{showItemInfo(obj, act3, e||event)}catch(e){ console.trace(e); }};
                    itemTooltipBackground(obj, '/img/bg/backpack/itemact_use' + act2 + (act3 + '.gif'));
                    try {obj.style.cursor = 'hand'} catch(e){}
                    try {obj.style.cursor = 'pointer'} catch(e){}
                }
            }
        }
    }

    var x = ex + itemInfo.offsetWidth > itemTooltipRootWindow().document.body.clientWidth - 20 ? ex - itemInfo.offsetWidth - 10 : ex + 10;
    var y = ey + itemInfo.offsetHeight - itemTooltipRootWindow().document.body.scrollTop > itemTooltipRootWindow().document.body.clientHeight - 20 ? ey - itemInfo.offsetHeight - 10 : ey + 10;

    if (x < 0 ) {
        x = ex - itemInfo.offsetWidth / 2;
    }
    if (x < 7 ) {
        x = 7;
    }
    if (x > itemTooltipRootWindow().document.body.clientWidth - itemInfo.offsetWidth - 20) {
        x = itemTooltipRootWindow().document.body.clientWidth - itemInfo.offsetWidth - 20;
    }

    itemInfo.style.left = x + 'px';
    itemInfo.style.top  = y + 'px';

}

let renderItemInfo = (id) => {
    var a = itemTooltip[id];
    if(!a) {
        try { a = get_itemTooltip(id); } catch (e) {}
    }
    if (!a) return '';
    var bg = true;
    var i = 0;
    var content = '';

    content += '<table width="300" border="0" cellspacing="0" cellpadding="0" style="background-color:#FBD4A4;" class="aa-table">';
    content += '<tr><td width="14" class="aa-tl"><img src="/img/icon/d.gif" width="14" height="24"><br></td>';
    content += '<td class="aa-t aa-table-t" align="center" style="vertical-align:middle"><b style="color:' + a.color + '">' + a.title + '</b></td>';
    content += '<td width="14" class="aa-tr"><img src="/img/icon/d.gif" width="14" height="24"><br></td></tr>';
    content += '<tr><td class="aa-l" style="padding:0;"></td><td style="padding:0;">';
    // Без картинки (например, тултип временных эффектов) — шапку с иконкой и типом не рисуем.
    if (a.image) {
        content += '<table width="266" style=" margin: 3px" border="0" cellspacing="0" cellpadding="0" class="aa-table-t"><tr>';
        content += '<td align="center" valign="top" width="72">';
        content += '<div style="position:relative;width:72px;height:71px;margin:2px;background:url(/main/images/user-reward-frame.png) no-repeat;">';
        content += '<img src="' + a.image + '" alt="" style="position:absolute;left:6px;top:5px;width:60px;height:60px;">';
        if (a.socketIndicators && a.socketIndicators.length) {
            content += '<div aria-hidden="true" style="position:absolute;right:8px;top:7px;display:flex;flex-direction:column;gap:3px;z-index:2;pointer-events:none;">';
            a.socketIndicators.forEach(function(socket) {
                const color = /^#[\da-f]{6}$/i.test(socket.color) ? socket.color : '#666666';
                content += `<span style="width:9px;height:9px;box-sizing:border-box;border:1px solid #c1cad2;border-top-color:#f5f8fb;border-bottom-color:#78838e;border-radius:50%;background:radial-gradient(circle at 35% 28%, #fff 0%, ${color} 48%, #171c25 100%);box-shadow:0 0 0 1px #242a30,0 0 4px 1px ${color};"></span>`;
            });
            content += '</div>';
        }
        if (a.runeIndicators?.length) {
            const bottom = a.count || a.enchant_icon || a.oprava ? 23 : 9;
            content += `<div aria-hidden="true" style="position:absolute;left:9px;bottom:${bottom}px;display:flex;flex-direction:column-reverse;gap:5px;z-index:2;pointer-events:none;">`;
            for (const rune of a.runeIndicators) {
                const color = /^#[\da-f]{6}$/i.test(rune.color) ? rune.color : '#666666';
                content += `<span style="display:grid;place-items:center;width:8px;height:8px;box-sizing:border-box;border:1px solid #c1cad2;border-radius:1px;background-color:${color};background-color:color-mix(in srgb,${color} 76%,white);box-shadow:0 0 0 1px #242a30,0 0 5px 1px ${color};transform:rotate(45deg);"><span style="color:#fff;font:bold 6px/1 sans-serif;text-shadow:0 0 1px #242a30;transform:rotate(-45deg);">ᛟ</span></span>`;
            }
            content += '</div>';
        }
        content += '<div style="position:absolute;right:0;bottom:0;left:0;">';
        if (a.count && a.count !== undefined) {
            content += '<div class="bpdig">' + a.count + '</div>';
        } else if ((a.enchant_icon && a.enchant_icon !== undefined) || (a.oprava && a.oprava !== undefined)) {
            content += '<span class="enchants">';
            if(a.enchant_icon){
                content += a.enchant_icon;
            }
            if(a.oprava){
                content += '<img src="/images/enchants/oprava.png" alt="" class="enchant2_png">';
            }
            content += '</span>';
        } else {
            content += '&nbsp;';
        }

        content += '</div></div>';
        content += '</td><td>';
        content += '<div><img src="/img/icon/tbl-shp_item-icon.gif" width="11" height="10" align="absmiddle">&nbsp;' + a.kind + '</div>';
        if (a.dur && a.dur != undefined && !(a.nobreaks && a.nobreaks != undefined)) {
            content += '<div><span class="red">' + a.dur + '</span>/' + a.dur_max + '</div>';
        }
        if (a.nobreaks && a.nobreaks != undefined) {
            content += '<div><span class="red">' + a.nobreaks + '</span></div>';
        }
        if (a.diamond && a.diamond != undefined && a.diamond.length > 0) {
            content += '<div class="b red">' + a.diamond + '</div>';
        }
        if (a.price && a.price != undefined && a.price.length > 0) {
            content += '<div class="b red">' + a.price + '</div>';
        }
        if (a.com && a.com != undefined) {
            content += '<div class="b red">' + a.com.title + ' ' + a.com.value + '</div>';
        }
        if (a.owner && a.owner != undefined) {
            content += '<div><b class="b red">' + a.owner.title + '</b>' + a.owner.value + '</div>';
        }
        content += '</td><td>';
        // if (a.lev && a.lev != undefined) {
        //     content += '<div><img src="/img/icon/tbl-shp_level-icon.gif" width="11" height="10" align="absmiddle"> ' + a.lev.title + ' <b class="red">' + a.lev.value + '</b></div>';
        // }
        if (a.trend && a.trend != undefined) {
            content += '<div><img src="/img/bg/item_info/tbl-shp_item-trend.gif" width="11" height="10" align="absmiddle">&nbsp;' + a.trend + '</div>';
        }
        if (a.cls && a.cls != undefined) {
            content += '<div><img src="/img/bg/item_info/class.gif" width="11" height="10" align="absmiddle"> ';
            for (i in a.cls) {
                content += a.cls[i];
            }
            content += '</div>'
        }
        content += '</td></tr></table>';
    }
    content += '<table class="aa-table-t" width="100%" cellpadding="0" cellspacing="0" border="0">';
    if (a.stats && a.stats.length > 0) {
        for (i in a.stats) {
            content += '<tr class="skill_list b ' + (bg ? 'list_dark' : '') + '"><td>' + a.stats[i].title + '</td><td class="grnn b" align="right" style="color: #BA0000">' + a.stats[i].value + '</td></tr>';
            bg = !bg;
        }
    }
    // Строки specialInfo с top: true (что учит гримуар и где) идут выше «Требований», остальные — ниже, как раньше.
    if (a.specialInfo && a.specialInfo.length > 0) {
        for (i in a.specialInfo) {
            if (!a.specialInfo[i].top) continue;
            content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td class="dark b">' + a.specialInfo[i].title + '</td><td class="red b" align="right">' + a.specialInfo[i].value + '</td></tr>';
            bg = !bg;
        }
    }
    if (a.requirements && a.requirements.length > 0) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2"><b style="color:#8b4a00;">' + itemTooltipTranslate("Требования:") + '</b></td></tr>';
        bg = !bg;
        for (i in a.requirements) {
            var req = a.requirements[i];
            var met = itemTooltipCheckRequirement(req);
            var reqColor = met ? '#8b4a00' : '#ff0000';
            content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td style="color:' + reqColor + ';">' + req.title + '</td><td align="right" style="color:' + reqColor + ';font-weight:bold;">' + req.min_value + '</td></tr>';
            bg = !bg;
        }
    }
    if (a.gems && a.gems.length > 0) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2"><b style="color:#3300ff;">' + itemTooltipTranslate("Камни:") + '</b></td></tr>';
        bg = !bg;
        for (i in a.gems) {
            var gemColor = a.gems[i].color || '#3300ff';
            if (a.gems[i].header) {
                content += '<tr class="skill_list b ' + (bg ? 'list_dark' : '') + '"><td colspan="2" style="color:' + gemColor + ';">' + a.gems[i].title + '</td></tr>';
            } else {
                content += '<tr class="skill_list b ' + (bg ? 'list_dark' : '') + '"><td style="padding-left:10px;">' + a.gems[i].title + '</td><td align="right" style="color:#BA0000;">' + a.gems[i].value + '</td></tr>';
            }
            bg = !bg;
        }
    }
    if (a.runes && a.runes.length > 0) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2"><b style="color:#990099;">' + itemTooltipTranslate("Руны:") + '</b></td></tr>';
        bg = !bg;
        for (i in a.runes) {
            var runeColor = a.runes[i].color || '#990099';
            if (a.runes[i].header) {
                content += '<tr class="skill_list b ' + (bg ? 'list_dark' : '') + '"><td colspan="2" style="color:' + runeColor + ';">' + a.runes[i].title + '</td></tr>';
            } else {
                content += '<tr class="skill_list b ' + (bg ? 'list_dark' : '') + '"><td style="padding-left:10px;">' + a.runes[i].title + '</td><td align="right" style="color:#BA0000;">' + a.runes[i].value + '</td></tr>';
            }
            bg = !bg;
        }
    }
    if (a.exp && a.exp != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.exp.title + '</td><td class="grnn b" align="right">' + a.exp.value + '</td></tr>';
        bg = !bg;
    }
    if (a.skills && a.skills != undefined) {
        for (i in a.skills) {
            content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.skills[i].title + '</td><td class="red" align="right">' + a.skills[i].value + '</td></tr>';
            bg = !bg;
        }
    }
    if (a.skills_e && a.skills_e != undefined) {
        for (i in a.skills_e) {
            content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.skills_e[i].title + '</td><td class="red" align="right">' + a.skills_e[i].value + '</td></tr>';
            bg = !bg;
        }
    }
    if (a.enchant && a.enchant != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.enchant.title + '</td><td class="red" align="right">' + a.enchant.value + '</td></tr>';
        bg = !bg;
    }
    if (a.symbols && typeof(a.symbols) == "object") {
        var symbol, isDisplaySymbolLabel = false;

        for (i in a.symbols) {
            if (!a.symbols.hasOwnProperty(i)) {
                continue;
            }

            symbol = a.symbols[i];
            content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + (isDisplaySymbolLabel ? '&nbsp;' : symbol.title) + '</td><td class="red" align="right">' + symbol.value.replace(/&quot;/g, '"') + '</td></tr>';
            bg = !bg;
            isDisplaySymbolLabel = true;
        }
    }
    if (a.enchant_mod && a.enchant_mod != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.enchant_mod.title + '</td><td class="red" align="right">' + a.enchant_mod.value + '</td></tr>';
        bg = !bg;
    }
    if (a.oprava && a.oprava != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.oprava.title + '</td><td class="red" align="right">' + a.oprava.value + '</td></tr>';
        bg = !bg;
    }

    if (a.set && a.set != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td>' + a.set.title + '</td><td class="red" align="right">' + a.set.value + '</td></tr>';
        bg = !bg;
    }
    if (a.change && a.change != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="grnn b">' + a.change + '</td></tr>';
        bg = !bg;
    }
    if (a.nogive && a.nogive != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="redd b">' + a.nogive + '</td></tr>';
        bg = !bg;
    }
    if (a.clan_thing && a.clan_thing != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="violet b">' + a.clan_thing + '</td></tr>';
        bg = !bg;
    }
    if (a.boe && a.boe != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="redd b">' + a.boe + '</td></tr>';
        bg = !bg;
    }
    if (a.noweight && a.noweight != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="grnn b">' + a.noweight + '</td></tr>';
        bg = !bg;
    }
    if (a.nosell && a.nosell != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="dark b">' + a.nosell + '</td></tr>';
        bg = !bg;
    }
    if (a.remainingUses !== null && a.remainingUses !== undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td><b>' + itemTooltipTranslate("Количество использований") + '</b></td><td class="red b" align="right">' + a.remainingUses + '</td></tr>';
        bg = !bg;
    }
    if (a.specialInfo && a.specialInfo.length > 0) {
        for (i in a.specialInfo) {
            if (a.specialInfo[i].top) continue;
            content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td class="dark b">' + a.specialInfo[i].title + '</td><td class="red b" align="right">' + a.specialInfo[i].value + '</td></tr>';
            bg = !bg;
        }
    }
    if (a.nofreeze && a.nofreeze != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2"><b style="color: #0969a2;">' + a.nofreeze + '</td></tr>';
        bg = !bg;
    }
    if (a.updtimer && a.updtimer != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="dark b grnn">' + a.updtimer + '</td></tr>';
        bg = !bg;
    }
    if (a.cansmol && a.cansmol != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="b" style="color: #008080">' + a.cansmol + '</td></tr>';
        bg = !bg;
    }
    if (a.smith && a.smith != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2" class="b" style="color: #008080">' + a.smith + '</td></tr>';
        bg = !bg;
    }
    if (a.note && a.note != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2">' + a.note + '</td></tr>';
        bg = !bg;
    }
    if (a.engrave && a.engrave != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2">' + a.engrave + '</td></tr>';
        bg = !bg;
    }
    if (a.rank_min && a.rank_min != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2">' + a.rank_min.replace(/&quot;/g, '"') + '</td></tr>';
        bg = !bg;
    }
    if (a.desc && a.desc != undefined) {
        content += '<tr class="skill_list ' + (bg ? 'list_dark' : '') + '"><td colspan="2">' + a.desc + '</td></tr>';
        bg = !bg;
    }
    content += '</table>';
    content += '</td><td class="aa-r" style="padding:0px"></td></tr>';
    content += '<tr><td class="aa-bl"></td><td class="aa-b"></td><td class="aa-br"></td></tr>';
    content += '</table>';

    return content;
}

function itemTooltipOpenInfo(artifact_id, artikul_id, set_id, evnt, user_store) {
    if (typeof(iam_sorting_now) !== 'undefined' && iam_sorting_now)
        return false;
    if (evnt && evnt.shiftKey && artifact_id) {
        chat_add_artifact_macros(artifact_id);
        return;
    }
    if (evnt && evnt.shiftKey && artikul_id) {
        chat_add_macros('artikul_'+artikul_id);
        return;
    }
    var url;
    if (artifact_id) url = "/item/info/" + artifact_id;
    else return;
    window.open(url, "", "width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no");
}

let itemTooltipBackground = (obj, name) => {
    if (obj.tagName == 'IMAGE') {
        obj.src = name;
    } else {
        obj.style.backgroundImage = 'url('+name+')'
    }
}

function itemTooltipCoords(obj){
    var o=typeof(obj) == 'string' ? itemTooltipGetById(obj) : obj
    var ret={'l':o.offsetLeft,'t':o.offsetTop,'w':o.offsetWidth,'h':o.offsetHeight}
    while(o=o.offsetParent){
        ret.l+=o.offsetLeft
        ret.t+=o.offsetTop
    }
    return ret
}

let itemTooltipRootWindow = () => {
    return window.top;

    if (window.last_top) return window.last_top;
    var p = window;
    while (true) {
        try {
            if (/game/.test(p.location.href) || p.parent === p) { break; }
        } catch (e) {
            window.last_top = p;
            return p;
        }
        p = p.parent.window;
    }
    window.last_top = p;
    return p;
}

let itemTooltipTopWindow = () => {
    let w = window;

    while (w.parent && w.parent !== w) {
        try {
            w.parent.document; // проверка доступа
            w = w.parent;
        } catch (e) {
            break;
        }
    }

    return w;
}

let itemTooltipGetById = (id) => {
    return document.getElementById(id)
}

let itemTooltipCheckRequirement = (req) => {
    var ps = window.playerStats;
    if (!ps) return true;
    var type = req.type;
    var min  = req.min_value;
    if (type === 'level') return ps.lvl >= min;
    if (type === 'stat')  return (ps[req.stat_key] || 0) >= min;
    if (type === 'skill') return (ps.skills && ps.skills[req.skill_id] || 0) >= min;
    return true;
};

let itemTooltipIframeShift = (sourceWindow) => {
    var currentWindow = sourceWindow || window,
        currentFrame = null,

        docElem = null,
        body = null,

        top = 0,
        left = 0,

        scrollTop = 0,
        scrollLeft = 0;

    while (currentFrame = currentWindow.frameElement) {
        currentWindow = currentWindow.parent;

        top += Math.round(currentFrame.getBoundingClientRect().top);
        left += Math.round(currentFrame.getBoundingClientRect().left);
    }

    return {
        top: top,
        left: left
    };
}

function itemTooltipPosition(tooltip, pointerX, pointerY, rootWindow, scrollX, scrollY) {
    const viewportWidth = rootWindow.innerWidth || rootWindow.document.documentElement.clientWidth;
    const viewportHeight = rootWindow.innerHeight || rootWindow.document.documentElement.clientHeight;
    const isFixed = rootWindow.getComputedStyle(tooltip).position === 'fixed';
    const originX = isFixed ? 0 : scrollX;
    const originY = isFixed ? 0 : scrollY;
    const padding = 8;
    const gap = 10;
    const baseWidth = Number(tooltip.dataset.baseWidth || parseFloat(rootWindow.getComputedStyle(tooltip).width) || tooltip.offsetWidth);

    tooltip.dataset.baseWidth = String(baseWidth);
    tooltip.style.width = baseWidth + 'px';
    tooltip.style.maxWidth = Math.max(120, viewportWidth - padding * 2) + 'px';
    tooltip.style.maxHeight = Math.max(80, viewportHeight - padding * 2) + 'px';
    tooltip.style.overflowX = 'hidden';
    tooltip.style.overflowY = 'auto';

    // A vertical scrollbar takes horizontal space and can clip the tooltip's
    // right frame cell. Reserve that space outside the 300px item frame.
    if (tooltip.scrollHeight > tooltip.clientHeight) {
        const scrollbarWidth = tooltip.offsetWidth - tooltip.clientWidth;
        if (scrollbarWidth > 0) {
            tooltip.style.width = (baseWidth + scrollbarWidth) + 'px';
        }
    }

    const width = tooltip.offsetWidth;
    const height = tooltip.offsetHeight;
    const minX = originX + padding;
    const minY = originY + padding;
    const maxX = originX + viewportWidth - width - padding;
    const maxY = originY + viewportHeight - height - padding;

    let x = pointerX + gap;
    if (x > maxX) x = pointerX - width - gap;
    let y = pointerY + gap;
    if (y > maxY) y = pointerY - height - gap;

    tooltip.style.left = Math.max(minX, Math.min(x, maxX)) + 'px';
    tooltip.style.top = Math.max(minY, Math.min(y, maxY)) + 'px';
}
function itemTooltipTranslate(text) {
    return typeof window.gameTranslate === 'function' ? window.gameTranslate(text) : text;
}
