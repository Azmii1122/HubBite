/* ============================================================
 * HubBite REST API Client
 * - Otomatis menyertakan header x-api-key pada setiap request
 * - Otomatis menyertakan Authorization: Bearer <token> bila login
 * ============================================================ */

const TOKEN_KEY = 'hubbite_token';
const USER_KEY = 'hubbite_user';

function getApiKey() {
    const meta = document.querySelector('meta[name="api-key"]');

    return meta?.getAttribute('content') || 'hubbite_public_api_key_2026';
}

function buildQuery(params = {}) {
    const clean = Object.entries(params).filter(
        ([, value]) => value !== undefined && value !== null && value !== '',
    );

    if (clean.length === 0) {
        return '';
    }

    return '?' + new URLSearchParams(clean).toString();
}

function createHeaders({ includeJson = false, extra = {} } = {}) {
    const headers = {
        Accept: 'application/json',
        'x-api-key': getApiKey(),
        ...extra,
    };

    const token = localStorage.getItem(TOKEN_KEY);
    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    if (includeJson) {
        headers['Content-Type'] = 'application/json';
    }

    return headers;
}

async function parseErrorResponse(res) {
    let payload = null;
    try {
        payload = await res.json();
    } catch {
        payload = null;
    }

    const firstValidationError = payload?.errors
        ? Object.values(payload.errors).flat()[0]
        : null;

    const err = new Error(
        firstValidationError || payload?.message || `Permintaan gagal (${res.status})`,
    );
    err.status = res.status;
    err.errors = payload?.errors || {};
    err.payload = payload;

    return err;
}

const HubBiteApi = {
    apiKey() {
        return getApiKey();
    },

    token() {
        return localStorage.getItem(TOKEN_KEY);
    },

    user() {
        try {
            return JSON.parse(localStorage.getItem(USER_KEY) || 'null');
        } catch {
            return null;
        }
    },

    setSession(token, user) {
        if (token) {
            localStorage.setItem(TOKEN_KEY, token);
        }
        if (user) {
            localStorage.setItem(USER_KEY, JSON.stringify(user));
        }
        window.dispatchEvent(new CustomEvent('hubbite:auth-changed', { detail: { user } }));
    },

    updateUser(user) {
        if (user) {
            localStorage.setItem(USER_KEY, JSON.stringify(user));
        }
        window.dispatchEvent(new CustomEvent('hubbite:auth-changed', { detail: { user } }));
    },

    clearSession() {
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(USER_KEY);
        window.dispatchEvent(new CustomEvent('hubbite:auth-changed', { detail: { user: null } }));
    },

    homeUrlForRole(role) {
        const normalized = String(role || '').toLowerCase();
        if (normalized === 'admin') {
            return '/admin/users';
        }
        if (normalized === 'merchant') {
            return '/seller/dashboard';
        }

        return '/customer/dashboard';
    },

    redirectByRole(user = null) {
        const targetUser = user || this.user();
        window.location.href = this.homeUrlForRole(targetUser?.role);
    },

    async request(method, path, body = undefined, options = {}) {
        const query = options.params ? buildQuery(options.params) : '';
        const isFormData = body instanceof FormData;

        const headers = createHeaders({
            includeJson: body !== undefined && !isFormData,
            extra: options.headers || {},
        });

        const res = await fetch(`/api${path}${query}`, {
            method,
            headers,
            body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
        });

        if (!res.ok) {
            const err = await parseErrorResponse(res);
            if (res.status === 401 && !options.skipAuthRedirect && this.token()) {
                this.clearSession();
                if (!window.location.pathname.startsWith('/login') && !window.location.pathname.startsWith('/register')) {
                    window.location.replace('/login');
                }
            }
            throw err;
        }

        if (res.status === 204) {
            return null;
        }

        return res.json();
    },

    get(path, params = {}, options = {}) {
        return this.request('GET', path, undefined, { ...options, params });
    },

    post(path, body = {}, options = {}) {
        return this.request('POST', path, body, options);
    },

    put(path, body = {}, options = {}) {
        return this.request('PUT', path, body, options);
    },

    patch(path, body = {}, options = {}) {
        return this.request('PATCH', path, body, options);
    },

    del(path, body = undefined, options = {}) {
        return this.request('DELETE', path, body, options);
    },

    upload(path, formData, method = 'POST', options = {}) {
        const upper = method.toUpperCase();
        if (upper !== 'POST') {
            formData.set('_method', upper);
        }

        return this.request('POST', path, formData, options);
    },

    async download(path, fallbackFilename = 'export.csv', params = {}) {
        const query = buildQuery(params);
        const res = await fetch(`/api${path}${query}`, {
            method: 'GET',
            headers: createHeaders(),
        });

        if (!res.ok) {
            throw await parseErrorResponse(res);
        }

        const blob = await res.blob();
        const disposition = res.headers.get('Content-Disposition') || '';
        const match = disposition.match(/filename="?([^"]+)"?/i);
        const filename = match ? match[1] : fallbackFilename;

        const url = window.URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = filename;
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        window.URL.revokeObjectURL(url);
    },

    async requireAuth(expectedRole = null) {
        if (!this.token()) {
            const next = encodeURIComponent(window.location.pathname + window.location.search);
            window.location.replace(`/login?next=${next}`);

            return null;
        }

        try {
            const response = await this.get('/auth/me', {}, { skipAuthRedirect: true });
            const user = response.data;
            this.updateUser(user);

            if (expectedRole && String(user?.role || '').toLowerCase() !== expectedRole) {
                window.location.replace(this.homeUrlForRole(user?.role));

                return null;
            }

            return user;
        } catch {
            this.clearSession();
            window.location.replace('/login');

            return null;
        }
    },

    async logout() {
        try {
            if (this.token()) {
                await this.post('/auth/logout', {}, { skipAuthRedirect: true });
            }
        } catch {
            // Abaikan error token kadaluarsa saat logout
        } finally {
            this.clearSession();
            localStorage.removeItem('hubbite_cart');
            window.location.replace('/login');
        }
    },

    formatRupiah(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    },

    formatDate(isoString) {
        if (!isoString) {
            return '-';
        }
        const date = new Date(isoString);
        if (Number.isNaN(date.getTime())) {
            return isoString;
        }

        return date.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    },

    statusMeta(status) {
        const map = {
            new: { label: 'Menunggu / Baru', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
            cooking: { label: 'Sedang Dimasak', cls: 'bg-blue-50 text-blue-700 border-blue-200' },
            ready: { label: 'Siap Disajikan', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
            completed: { label: 'Selesai', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
            declined: { label: 'Ditolak', cls: 'bg-red-50 text-red-700 border-red-200' },
            cancelled: { label: 'Dibatalkan', cls: 'bg-red-50 text-red-700 border-red-200' },
        };

        return map[status] || { label: status || '-', cls: 'bg-gray-100 text-gray-700 border-gray-200' };
    },

    notify(message, type = 'success') {
        if (window.Alpine?.store('toast')) {
            window.Alpine.store('toast').push(message, type);
        }
    },
};

window.HubBiteApi = HubBiteApi;

export default HubBiteApi;
