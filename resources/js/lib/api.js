export class ApiError extends Error {
    constructor(message, { status = 0, payload = null } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.payload = payload;
    }
}

export function extractErrorMessage(payload, status) {
    if (payload?.errors) {
        const firstError = Object.values(payload.errors).flat()[0];

        if (firstError) {
            return firstError;
        }
    }

    if (payload?.message) {
        return payload.message;
    }

    if (status === 419) {
        return 'Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.';
    }

    if (status === 403) {
        return 'Anda tidak memiliki akses untuk tindakan ini.';
    }

    return 'Permintaan gagal diproses.';
}

export async function apiRequest(url, { method = 'GET', body, csrfToken, signal } = {}) {
    const headers = {
        Accept: 'application/json',
    };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }

    let response;

    try {
        response = await fetch(url, {
            method,
            headers,
            credentials: 'same-origin',
            signal,
            ...(body !== undefined ? { body: JSON.stringify(body) } : {}),
        });
    } catch (error) {
        if (error.name === 'AbortError') {
            throw error;
        }

        throw new ApiError('Tidak dapat terhubung ke server.');
    }

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        throw new ApiError(extractErrorMessage(payload, response.status), {
            status: response.status,
            payload,
        });
    }

    return payload;
}
