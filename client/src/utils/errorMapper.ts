export interface ApiErrorPayload {
    code: string;
    message: string;
    details: unknown;
    requestId: string | null;
}

export function mapApiError(error: unknown): ApiErrorPayload {
    if (typeof error !== "object" || error === null) {
        return {
            code: "UNKNOWN_ERROR",
            message: "Terjadi kesalahan.",
            details: null,
            requestId: null,
        };
    }

    const axiosError = error as {
        response?: {
            status?: number;
            data?: {
                error?: {
                    code?: string;
                    message?: string;
                    details?: unknown;
                    request_id?: string;
                };
            };
        };
    };

    const body = axiosError.response?.data;
    const apiError = body?.error;

    if (apiError) {
        return {
            code: apiError.code ?? "ERROR",
            message: apiError.message ?? "Terjadi kesalahan.",
            details: apiError.details ?? null,
            requestId: apiError.request_id ?? null,
        };
    }

    if (axiosError.response) {
        return {
            code: `HTTP_${axiosError.response.status ?? "ERROR"}`,
            message: "Terjadi kesalahan pada server.",
            details: body ?? null,
            requestId: null,
        };
    }

    return {
        code: "NETWORK_ERROR",
        message: "Tidak dapat terhubung ke server. Periksa koneksi Anda.",
        details: null,
        requestId: null,
    };
}
