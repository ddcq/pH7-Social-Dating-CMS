export async function apiFetch(url, opts = {}) {
  const resp = await fetch(url, { credentials: 'same-origin', ...opts });
  if (resp.status === 401) {
    window.location.href = '/login';
    return null;
  }
  if (!resp.ok) {
    const d = await resp.json().catch(() => ({}));
    throw new Error(d.message || 'Erreur.');
  }
  return resp.json();
}

export async function apiGet(url) {
  return apiFetch(url);
}

export async function apiPost(url, body) {
  return apiFetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
}

export async function apiPut(url, body) {
  return apiFetch(url, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
}

export async function apiPostForm(url, fd) {
  return apiFetch(url, { method: 'POST', body: fd });
}
