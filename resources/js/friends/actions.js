export function sendPrivate(name) {
    const parent = window.parent.document;
    const chatFrame = parent.getElementById('chat-frame');
    const input = parent.getElementById('bottom-frame') ?? chatFrame?.contentDocument?.getElementById('bottom-frame');
    input?.contentWindow?.postMessage({ type: 'insertPrivate', name }, window.location.origin);
}
export function openInfo(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=930,height=700,location=no,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}
