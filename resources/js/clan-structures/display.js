export function openWindow(url,width,height) {
    window.open(url,'',`width=${width},height=${height},location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no`);
}
export function insertName(name) {
    const chatFrame = window.parent.document.getElementById('chat-frame');
    const bottomFrame = chatFrame?.contentDocument?.getElementById('bottom-frame');
    bottomFrame?.contentWindow?.postMessage({type:'insertName',name},window.location.origin);
}
