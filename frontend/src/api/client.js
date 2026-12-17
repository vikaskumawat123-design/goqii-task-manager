const API_BASE = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8080/api').replace(/\/$/, '');
let csrfToken = null;

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

async function parseResponse(response) {
  if (response.status === 204) return null;
  const text = await response.text();
  let payload = {};
  if (text) {
    try { payload = JSON.parse(text); } catch { payload = { message: text }; }
  }
  if (!response.ok) {
    throw new ApiError(payload.message || 'Request failed.', response.status, payload.errors || {});
  }
  return payload;
}

async function getCsrfToken() {
  const response = await fetch(`${API_BASE}/csrf-token`, {
    method: 'GET',
    credentials: 'include',
    headers: { Accept: 'application/json' },
  });
  const payload = await parseResponse(response);
  csrfToken = payload?.data?.token || null;
  if (!csrfToken) throw new ApiError('Could not obtain a CSRF token.', response.status);
  return csrfToken;
}

export async function apiRequest(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = { Accept: 'application/json', ...(options.headers || {}) };
  let body = options.body;

  if (body && typeof body !== 'string' && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
    headers['X-CSRF-TOKEN'] = csrfToken || await getCsrfToken();
  }

  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    method,
    body,
    headers,
    credentials: 'include',
  });
  let payload;
  try {
    payload = await parseResponse(response);
  } catch (error) {
    if (error.status === 401 && path !== '/auth/login' && path !== '/auth/register') {
      csrfToken = null;
      if (typeof window !== 'undefined') window.dispatchEvent(new Event('goqii:unauthorized'));
    }
    throw error;
  }

  // Login regenerates the server-side session id. Fetch a fresh CSRF token for the new session.
  if (path === '/auth/login' || path === '/auth/logout') csrfToken = null;
  return payload;
}

export const api = {
  get: (path) => apiRequest(path),
  post: (path, data) => apiRequest(path, { method: 'POST', body: data }),
  put: (path, data) => apiRequest(path, { method: 'PUT', body: data }),
  patch: (path, data) => apiRequest(path, { method: 'PATCH', body: data }),
  delete: (path) => apiRequest(path, { method: 'DELETE' }),
};
