import { defineStore } from "pinia";
import api from "@/api/client";

export interface SaleItem {
    id: number;
    product_id: number;
    product?: {
        id: number;
        name: string;
        sku: string;
    };
    quantity: number;
    unit_price: string;
    subtotal: string;
}

export interface Sale {
    id: number;
    invoice_no: string;
    user_id: number;
    channel: "pos" | "online";
    total_amount: string;
    items: SaleItem[];
    created_at: string | null;
}

export interface PaginationMeta {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
}

export const useSalesStore = defineStore("sales", {
    state: () => ({
        sales: [] as Sale[],
        selected: null as Sale | null,
        meta: {
            current_page: 1,
            per_page: 20,
            total: 0,
            last_page: 1,
        } as PaginationMeta,
        dateFrom: "",
        dateTo: "",
        channel: "",
        page: 1,
        loading: false,
        error: "",
    }),

    actions: {
        async load(): Promise<void> {
            this.loading = true;
            this.error = "";

            try {
                const response = await api.get("/sales", {
                    params: {
                        page: this.page,
                        date_from: this.dateFrom || undefined,
                        date_to: this.dateTo || undefined,
                        channel: this.channel || undefined,
                    },
                });

                this.sales = response.data.data;
                this.meta = response.data.meta;
            } catch (error: unknown) {
                this.error =
                    error instanceof Error
                        ? error.message
                        : "Gagal memuat riwayat penjualan.";
            } finally {
                this.loading = false;
            }
        },

        async detail(id: number): Promise<void> {
            this.loading = true;
            this.error = "";

            try {
                const response = await api.get(`/sales/${id}`);
                this.selected = response.data.data;
            } catch (error: unknown) {
                this.error =
                    error instanceof Error
                        ? error.message
                        : "Gagal memuat detail penjualan.";
            } finally {
                this.loading = false;
            }
        },

        clearSelected(): void {
            this.selected = null;
        },

        resetFilters(): void {
            this.dateFrom = "";
            this.dateTo = "";
            this.channel = "";
            this.page = 1;
        },

        nextPage(): void {
            if (this.page < this.meta.last_page) {
                this.page += 1;
                void this.load();
            }
        },

        previousPage(): void {
            if (this.page > 1) {
                this.page -= 1;
                void this.load();
            }
        },
    },
});
