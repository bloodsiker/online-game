<div id="error" role="alertdialog" aria-modal="true" aria-labelledby="error-modal-title" aria-describedby="error-modal-text"
     style="display:none;position:fixed;z-index:1001;left:50%;top:50%;transform:translate(-50%,-50%);width:420px;max-width:calc(100vw - 32px);">
    <div class="popup_global_container">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="error-modal-title">{{ __('Сообщение') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="hideErrorIframe()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:20px;">
                    <div id="error-modal-text" style="text-align:center;white-space:pre-wrap;overflow-wrap:anywhere;font:bold 12px Tahoma, Geneva, sans-serif;"></div>
                    <div style="margin-top:25px;text-align:center;">
                        <b class="butt1 pointer"><b><input id="error-modal-close" value="{{ __('Закрыть') }}" type="button" onclick="hideErrorIframe()" class="redd" style="width:100px;"></b></b>
                    </div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
    </div>
</div>

<script>
    (function () {
        var ALLOWED_TAGS = { B: 1, STRONG: 1, I: 1, EM: 1, U: 1, BR: 1, SPAN: 1, P: 1 };
        var CLASS_PATTERN = /^[a-z0-9_-]+$/i;

        // Белый список: разрешённые теги без атрибутов (кроме class), всё остальное — текстом.
        function sanitizeInto(source, target) {
            source.childNodes.forEach(function (node) {
                if (node.nodeType === Node.TEXT_NODE) {
                    target.appendChild(document.createTextNode(node.textContent));
                    return;
                }
                if (node.nodeType !== Node.ELEMENT_NODE) return;
                if (!ALLOWED_TAGS[node.tagName]) {
                    if (node.tagName !== 'SCRIPT' && node.tagName !== 'STYLE') sanitizeInto(node, target);
                    return;
                }
                var clean = document.createElement(node.tagName.toLowerCase());
                var classes = (node.getAttribute('class') || '').split(/\s+/).filter(function (name) { return CLASS_PATTERN.test(name); });
                if (classes.length) clean.className = classes.join(' ');
                sanitizeInto(node, clean);
                target.appendChild(clean);
            });
        }

        window.showErrorIframe = function (message, options) {
            var text = document.getElementById('error-modal-text');
            text.replaceChildren();
            message = message == null ? '' : String(message);
            if (options && options.html) {
                sanitizeInto(new DOMParser().parseFromString(message, 'text/html').body, text);
            } else {
                text.textContent = message;
            }
            document.getElementById('error_div').style.display = 'block';
            document.getElementById('error').style.display = 'block';
            document.getElementById('error-modal-close').focus({ preventScroll: true });
        };

        window.hideErrorIframe = function () {
            document.getElementById('error').style.display = 'none';
            document.getElementById('error_div').style.display = 'none';
        };
    })();
</script>
