export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export async function adminRequest(url, { method = 'GET', body = null } = {}) {
    const headers = {
        Accept: 'application/json',
    };

    const options = {
        method,
        headers,
        credentials: 'same-origin',
    };

    if (body !== null) {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-TOKEN'] = getCsrfToken();
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);

    if (response.status === 401) {
        window.location.assign('/login');
        return null;
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const firstValidationError = data?.errors
            ? Object.values(data.errors).flat()[0]
            : null;
        throw new Error(firstValidationError || data.message || 'No fue posible completar la operación.');
    }

    return data;
}

export function groupPermissionsByModule(catalog = []) {
    const groups = new Map();

    for (const permission of catalog) {
        const moduleName = permission.module || 'General';

        if (!groups.has(moduleName)) {
            groups.set(moduleName, []);
        }

        groups.get(moduleName).push(permission);
    }

    return Array.from(groups.entries()).map(([module, items]) => ({
        module,
        items,
    }));
}
