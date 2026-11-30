import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { compileScript, parse } from '@vue/compiler-sfc';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

const componentPath = new URL('../../resources/js/chat/ChatMessage.vue', import.meta.url);
const source = fs.readFileSync(componentPath, 'utf8');

async function loadChatMessage() {
    const { descriptor } = parse(source, { filename: 'ChatMessage.vue' });
    const script = compileScript(descriptor, { id: 'chat-message', inlineTemplate: true, templateOptions: { ssr: true } });
    const linkTitles = new URL('../../resources/js/chat/linkTitles.js', import.meta.url).href;
    const file = path.join(fs.mkdtempSync(path.join(os.tmpdir(), 'chat-message-')), 'ChatMessage.mjs');
    // Временный файл лежит вне проекта — подставляем абсолютные пути к зависимостям.
    const code = script.content
        .replace("'./linkTitles.js'", JSON.stringify(linkTitles))
        .replace(/from ['"](vue(?:\/server-renderer)?)['"]/g, (match, name) => `from ${JSON.stringify(import.meta.resolve(name))}`);
    fs.writeFileSync(file, code);
    return (await import(pathToFileURL(file).href)).default;
}

globalThis.window = { gameTranslate: key => key };
const ChatMessage = await loadChatMessage();
const render = msg => renderToString(createSSRApp({ render: () => h(ChatMessage, { msg, urls: { clanInfoBase: '/clan-info/' } }) }));
const text = html => html.replace(/<!--[\s\S]*?-->/g, '').replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim();

test('recipient names have a space after the arrow, not a margin before it', async () => {
    assert.ok(!source.includes('margin-left: 8px'));
    const renderer = fs.readFileSync(new URL('../../app/Modules/Chat/Domain/Services/MessageRenderer.php', import.meta.url), 'utf8');
    assert.ok(renderer.includes(`'<span class="chat-to">» '.$clanIcon.'<a`));
    const html = await render({ id: 1, type: 'private', channel: 'main', time: '12:22', sender_name: 'Admin', sender_id: 1, target_name: 'BlooDSikeR', content: 'хай' });
    assert.match(html, /<span class="chat-private-recipient">» (<!--.*?-->)*<span class="prv-name">BlooDSikeR<\/span>/);
});

test('private message reads as one line: sender » recipient text', async () => {
    const html = await render({ id: 1, type: 'private', channel: 'main', time: '12:22', sender_name: 'Admin', sender_id: 1, target_name: 'BlooDSikeR', target_user_id: 2, content: 'хай' });
    assert.equal(text(html).replace(/ /g, ' '), '12:22 » Admin » BlooDSikeR хай');
});

test('both private nicknames are clickable player links with uid and name', async () => {
    const html = await render({ id: 1, type: 'private', channel: 'main', time: '12:22', sender_name: 'Admin', sender_id: 1, target_name: 'BlooDSikeR', target_user_id: 2, content: 'хай' });
    assert.equal((html.match(/class="player-link n prv-name"/g) || []).length, 2);
    assert.ok(html.includes('data-uid="1" data-name="Admin"'));
    assert.ok(html.includes('data-uid="2" data-name="BlooDSikeR"'));
});

test('system messages show icon and server html without sender', async () => {
    const html = await render({ id: 3, type: 'system', channel: 'main', time: '10:00', sender_name: 'Система', sender_id: 0, content: '<b>Внимание</b>' });
    assert.ok(html.includes('<span class="msg-system-icon">★</span>'));
    assert.ok(html.includes('<b>Внимание</b>'));
    assert.ok(!html.includes('player-link'));
});

test('channel class and expiry are kept on the message root', async () => {
    const html = await render({ id: 4, type: 'message', channel: 'trade', time: '10:00', sender_name: 'A', sender_id: 5, content: 'x', expires_at: '2030-01-01T00:00:00Z' });
    assert.match(html, /^<div class="message msg-message msg-ch-trade" data-id="4" data-expires-at="2030-01-01T00:00:00Z"/);
});
