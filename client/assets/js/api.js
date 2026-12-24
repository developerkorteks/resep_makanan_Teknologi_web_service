const API_BASE = '';

function getToken() {
  return sessionStorage.getItem('jwt_token');
}

function getCurrentUser() {
  const raw = sessionStorage.getItem('current_user');
  try {
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

function setSession(token, user) {
  sessionStorage.setItem('jwt_token', token);
  sessionStorage.setItem('current_user', JSON.stringify(user));
}

function clearSession() {
  sessionStorage.removeItem('jwt_token');
  sessionStorage.removeItem('current_user');
}

async function apiFetch(path, options = {}) {
  const headers = { ...(options.headers || {}) };
  if (options.body && !(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }
  const token = getToken();
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const res = await fetch(`${API_BASE}${path}`, { ...options, headers });
  let data = {};
  try {
    data = await res.json();
  } catch {
    data = { status: 'error', message: 'Respons server bukan JSON' };
  }

  if (res.status === 401 && path !== '/auth/login') {
    clearSession();
  }
  return { ok: res.ok, status: res.status, data };
}

function renderNavbar(activeElId = 'navbar') {
  const user = getCurrentUser();
  const nav = document.getElementById(activeElId);
  if (!nav) return;

  let authLinks = `
    <a href="/client/login.html">Login</a>
    <a href="/client/register.html">Daftar</a>
  `;
  if (user) {
    authLinks = `
      ${user.role === 'admin' ? '<a href="/client/admin-users.html">Kelola User</a><a href="/client/admin-logs.html">Log API</a>' : ''}
      <span class="badge badge-role">${escapeHtml(user.username)} (${escapeHtml(user.role)})</span>
      <a href="#" id="btnLogout">Logout</a>
    `;
  }

  nav.innerHTML = `
    <a href="/client/index.html" class="brand">Komunitas Resep — 23670010 Nabil Ulil Albab</a>
    <div class="nav-links">
      <a href="/client/index.html">Beranda</a>
      <a href="/docs/" target="_blank">Swagger Docs</a>
      ${authLinks}
    </div>
  `;

  const btnLogout = document.getElementById('btnLogout');
  if (btnLogout) {
    btnLogout.addEventListener('click', (e) => {
      e.preventDefault();
      clearSession();
      window.location.href = '/client/login.html';
    });
  }
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}
