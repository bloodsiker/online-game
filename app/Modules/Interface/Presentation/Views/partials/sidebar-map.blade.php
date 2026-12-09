<div class="game-panel td-map{{ ($gameSettings['map_side'] ?? 'right') === 'left' ? ' td-map--left' : '' }}" id="td-map" style="position: relative; overflow: visible;">
            <div class="map-toggle-btn" onclick="toggleMap()" title="{{ __('Карта') }}">
                <span class="map-toggle-arrow{{ ($gameSettings['show_map'] ?? true) ? ' open' : '' }}" id="map-toggle-arrow"></span>
            </div>
            <div id="map-wrapper" class="map-wrapper{{ ($gameSettings['show_map'] ?? true) ? '' : ' hidden' }}">
            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                <tr height="33">
                    <td width="19" valign="bottom" align="right" class="tbl-sts tbl-sts-lt"><b></b></td>
                    <td class="tbl-sts_top" align="left" valign="top"></td>
                    <td width="19" valign="bottom" class="tbl-sts tbl-sts-rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-sts_left" valign="top">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" align="right" class="tbl-sts tbl-sts-ltb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" align="right" class="tbl-sts tbl-sts-lbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                    <td id="map_content" class="bgg game-panel-frame" align="left" valign="top" width="100%">

                        <iframe width="100%" name="map" height="100%" frameborder="0" id="map-frame" src="{{ route('on_map', ['hide' => 1]) }}"></iframe>

                    </td>
                    <td valign="top" class="tbl-sts_right">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" class="tbl-sts tbl-sts-rtb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" class="tbl-sts tbl-sts-rbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr height="19">
                    <td align="right" class="tbl-sts tbl-sts-lb"><b></b></td>
                    <td class="tbl-sts tbl-sts-bb">&nbsp;</td>
                    <td class="tbl-sts tbl-sts-rb"><b></b></td>
                </tr>
                </tbody>
            </table>
            </div>
            @include('interface::partials.map-public-button')
            @include('interface::partials.map-fullscreen-button')
            <button type="button" class="map-settings-btn" id="map-settings-btn" hidden
                    title="{{ __('ui.map_settings') }}" aria-label="{{ __('ui.map_settings') }}" aria-haspopup="dialog" onclick="openMapSettings()">&#9881;</button>
        </div>
