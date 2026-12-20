/**
 * API client library for Silih Asih ERP
 * Connects React frontend directly to Laravel REST API endpoints (/api/v1/...)
 */

export function getCsrfToken() {
    if (typeof window !== 'undefined') {
        if (window.__CSRF_TOKEN__) return window.__CSRF_TOKEN__;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) return meta.getAttribute('content');
    }
    return '';
}

export async function apiFetch(path, options = {}) {
    const url = path.startsWith('/api') ? path : `/api/v1${path.startsWith('/') ? path : `/${path}`}`;
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        ...(options.headers || {}),
    };

    const response = await fetch(url, {
        ...options,
        headers,
        credentials: 'same-origin',
    });

    if (response.status === 204) {
        return null;
    }

    const data = await response.json().catch(() => null);

    if (!response.ok) {
        const error = new Error(
            data?.error?.message ||
            data?.message ||
            `Terjadi kesalahan sistem (HTTP ${response.status})`
        );
        error.status = response.status;
        error.data = data;
        error.code = data?.error?.code;
        throw error;
    }

    return data;
}

export const api = {
    auth: {
        me: () => apiFetch('/me'),
        login: (email, password) => apiFetch('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        }),
        logout: () => apiFetch('/auth/logout', { method: 'POST' }),
    },

    reports: {
        operations: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/reports/operations${query ? `?${query}` : ''}`);
        },
    },

    orders: {
        list: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/orders${query ? `?${query}` : ''}`);
        },
        get: (id) => apiFetch(`/orders/${id}`),
        create: (payload) => apiFetch('/orders', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
        confirm: (id, lockVersion, allowShortage = false) => apiFetch(`/orders/${id}/confirm`, {
            method: 'POST',
            body: JSON.stringify({ lock_version: lockVersion, allow_shortage: allowShortage }),
        }),
        cancel: (id, lockVersion, reason = null) => apiFetch(`/orders/${id}/cancel`, {
            method: 'POST',
            body: JSON.stringify({ lock_version: lockVersion, reason }),
        }),
    },

    kitchen: {
        queue: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/kitchen/queue${query ? `?${query}` : ''}`);
        },
        start: (orderId, lockVersion) => apiFetch(`/orders/${orderId}/production/start`, {
            method: 'POST',
            body: JSON.stringify({ lock_version: lockVersion }),
        }),
        usage: (orderId, payload, lockVersion) => apiFetch(`/orders/${orderId}/production/usage`, {
            method: 'POST',
            body: JSON.stringify({ ...payload, lock_version: lockVersion }),
        }),
        fulfillment: (orderId, payload, lockVersion) => apiFetch(`/orders/${orderId}/production/fulfillments`, {
            method: 'POST',
            body: JSON.stringify({ ...payload, lock_version: lockVersion }),
        }),
        ready: (orderId, lockVersion) => apiFetch(`/orders/${orderId}/production/ready`, {
            method: 'POST',
            body: JSON.stringify({ lock_version: lockVersion }),
        }),
        handOver: (orderId, lockVersion) => apiFetch(`/orders/${orderId}/hand-over`, {
            method: 'POST',
            body: JSON.stringify({ lock_version: lockVersion }),
        }),
    },

    inventory: {
        balances: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/inventory/balances${query ? `?${query}` : ''}`);
        },
        movements: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/inventory/movements${query ? `?${query}` : ''}`);
        },
        receipt: (payload) => apiFetch('/inventory/receipts', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
        waste: (payload) => apiFetch('/inventory/waste', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
        adjustment: (payload) => apiFetch('/inventory/adjustments', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
    },

    settings: {
        whatsapp: () => apiFetch('/settings/whatsapp'),
        updateWhatsapp: (payload) => apiFetch('/settings/whatsapp', {
            method: 'PUT',
            body: JSON.stringify(payload),
        }),
    },

    menus: {
        list: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/menus${query ? `?${query}` : ''}`);
        },
        get: (id) => apiFetch(`/menus/${id}`),
        create: (payload) => apiFetch('/menus', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
        update: (id, payload) => apiFetch(`/menus/${id}`, {
            method: 'PUT',
            body: JSON.stringify(payload),
        }),
        recipes: (menuId) => apiFetch(`/menus/${menuId}/recipe-versions`),
        createRecipe: (menuId, payload) => apiFetch(`/menus/${menuId}/recipe-versions`, {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
        activateRecipe: (menuId, versionId) => apiFetch(`/menus/${menuId}/recipe-versions/${versionId}/activate`, {
            method: 'POST',
        }),
    },

    units: {
        create: (payload) => apiFetch('/units', { method: 'POST', body: JSON.stringify(payload) }),
        list: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/units${query ? `?${query}` : ''}`);
        },
    },

    ingredients: {
        update: (id, payload) => apiFetch(`/ingredients/${id}`, { method: 'PATCH', body: JSON.stringify(payload) }),
        delete: (id) => apiFetch(`/ingredients/${id}`, { method: 'DELETE' }),
        create: (payload) => apiFetch('/ingredients', { method: 'POST', body: JSON.stringify(payload) }),
        list: (params = {}) => {
            const query = new URLSearchParams(params).toString();
            return apiFetch(`/ingredients${query ? `?${query}` : ''}`);
        },
    },

};
