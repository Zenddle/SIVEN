const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
});

export function formatCurrency(value) {
    const numericValue = Number(value);

    return Number.isFinite(numericValue) ? currencyFormatter.format(numericValue) : 'Rp 0';
}

export function formatDateTime(value) {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '-' : date.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}

export function toCents(value) {
    return Math.round(Number(value) * 100);
}
