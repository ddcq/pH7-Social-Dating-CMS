export const $ = (id) => document.getElementById(id);

export function show(el) {
  const node = typeof el === 'string' ? $(el) : el;
  node.classList.remove('hidden');
}

export function hide(el) {
  const node = typeof el === 'string' ? $(el) : el;
  node.classList.add('hidden');
}

export function formatDateLong(s) {
  try { return new Date(s).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }); }
  catch (_) { return s || ''; }
}

export function formatDateRelative(s) {
  try {
    const d = new Date(s), now = new Date();
    const diff = Math.floor((now - d) / (1000 * 60 * 60 * 24));
    if (diff === 0) return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    if (diff === 1) return 'Yesterday';
    if (diff < 7) return d.toLocaleDateString('en-US', { weekday: 'short' });
    if (d.getFullYear() === now.getFullYear()) return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  } catch (_) { return s || ''; }
}

export function timeAgo(s) {
  try {
    const diff = Math.floor((Date.now() - new Date(s)) / 1000);
    if (diff < 60) return 'just now';
    if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 2592000) return Math.floor(diff / 86400) + 'd ago';
    return formatDateLong(s);
  } catch (_) { return s || ''; }
}

export function formatTime(s) {
  try { return new Date(s).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }); }
  catch (_) { return ''; }
}

export function escapeUrl(url) {
  if (!/^https?:\/\//i.test(url)) return 'https://' + url;
  return url;
}

export function browseUrl(params) {
  const p = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (v !== '' && v != null) p.set(k, v);
  }
  const str = p.toString();
  return '/browse' + (str ? '?' + str : '');
}

export function mapUrl(p) {
  const q = encodeURIComponent([p.city, p.country_label].filter(Boolean).join(', '));
  return 'https://www.openstreetmap.org/search?query=' + q;
}

export function formatSize(bytes) {
  if (bytes < 1024) return bytes + ' o';
  if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' Ko';
  return (bytes / 1048576).toFixed(1) + ' Mo';
}

export function debounce(fn, ms) {
  let timer;
  return function (...args) {
    clearTimeout(timer);
    timer = setTimeout(() => fn.apply(this, args), ms);
  };
}
