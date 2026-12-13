export function priceToSen(price: string | number): number {
    const value = Number(price);

    if (!Number.isFinite(value) || value < 0) {
        throw new Error("Harga tidak valid.");
    }

    return Math.round(value * 100);
}

export function lineSubtotalCents(
    unitPrice: string | number,
    quantity: number,
): number {
    if (!Number.isInteger(quantity) || quantity < 1) {
        throw new Error("Kuantitas tidak valid.");
    }

    return priceToSen(unitPrice) * quantity;
}

export function sumCents(values: number[]): number {
    return values.reduce((total, value) => total + value, 0);
}

export function formatSen(value: number): string {
    return `Rp ${(value / 100).toLocaleString("id-ID", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

export function formatEstimated(value: number): string {
    return `Rp ${(value / 100).toLocaleString("id-ID", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    })}`;
}
