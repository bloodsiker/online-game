// Каналы чата: slug совпадает с ChatChannel (PHP), code — старый числовой код вкладки.
export const CHANNELS = [
    { slug: 'main', code: 1, color: '#5A0000' },
    { slug: 'location', code: 2, color: '#0055cc' },
    { slug: 'trade', code: 8, color: '#cc6600' },
    { slug: 'clan', code: 4, color: '#007a03' },
    { slug: 'party', code: 16, color: '#009999' },
    { slug: 'private', code: 32, color: '#660066' },
];

export function channelCode(slug) {
    return CHANNELS.find(channel => channel.slug === slug)?.code ?? 1;
}

export function readPageData(id) {
    const element = document.getElementById(id);
    return element ? JSON.parse(element.textContent) : null;
}
