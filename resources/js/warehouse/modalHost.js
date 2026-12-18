export function createDeliveryModalHost(hostWindow, styles) {
    let document = hostWindow.document;
    try {
        const gameDocument = hostWindow.top.document;
        if (gameDocument.getElementById('game-frame')) document = gameDocument;
    } catch { /* A standalone or cross-origin page keeps its local dialog. */ }
    const socketStyles = hostWindow.document.getElementById('item-sockets-styles');
    if (socketStyles && !document.getElementById(socketStyles.id)) {
        document.head.appendChild(document.importNode(socketStyles, true));
    }
    let style = document.getElementById('warehouse-delivery-shared-styles');
    if (!style) {
        style = document.createElement('style');
        style.id = 'warehouse-delivery-shared-styles';
        document.head.appendChild(style);
    }
    style.textContent = styles;
    const target = document.createElement('div');
    target.className = 'warehouse-delivery-host';
    document.body.appendChild(target);
    return target;
}
