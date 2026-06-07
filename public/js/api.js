const API = {
    baseUrl: '',

    async request(path, options = {}) {
        const token = localStorage.getItem('jwt_token');
        const headers = {
            'Content-Type': 'application/json',
            ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
            ...options.headers
        };

        const response = await fetch(`${this.baseUrl}${path}`, {
            ...options,
            headers
        });

        if (response.status === 401 && !path.includes('/login')) {
            localStorage.removeItem('jwt_token');
            window.location.href = '/login.html';
            return;
        }

        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.message || data.error || 'Something went wrong');
        }

        return data;
    },

    login(username, password) {
        return this.request('/api/admin/login', {
            method: 'POST',
            body: JSON.stringify({ username, password })
        });
    },

    getMerchants(page = 1) {
        return this.request(`/api/merchants?page=${page}`);
    },

    getDashboardStats() {
        return this.request('/api/dashboard/stats');
    },

    getMerchant(id) {
        return this.request(`/api/merchants/${id}`);
    },

    createMerchant(name, email) {
        return this.request('/api/merchants', {
            method: 'POST',
            body: JSON.stringify({ name, email })
        });
    },

    getMerchantKeys(merchantId) {
        return this.request(`/api/merchants/${merchantId}/keys`);
    },

    createKey(merchantId) {
        return this.request(`/api/merchants/${merchantId}/keys`, {
            method: 'POST'
        });
    },

    revokeKey(keyId) {
        return this.request(`/api/keys/${keyId}/revoke`, {
            method: 'POST'
        });
    },

    rotateKey(keyId) {
        return this.request(`/api/keys/${keyId}/rotate`, {
            method: 'POST'
        });
    },

    validateKey(apiKey) {
        return this.request('/api/keys/validate', {
            method: 'POST',
            body: JSON.stringify({ api_key: apiKey })
        });
    }
};
