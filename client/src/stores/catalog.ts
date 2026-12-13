import { defineStore } from "pinia";
import api from "@/api/client";

export interface CatalogProduct {
    id: number;
    sku: string;
    name: string;
    price: string;
    stock: number;
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
}

export interface PaginationMeta {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
}

export const useCatalogStore = defineStore("catalog", {
    state: () => ({
        products: [] as CatalogProduct[],
        meta: {
            current_page: 1,
            per_page: 20,
            total: 0,
            last_page: 1,
        } as PaginationMeta,
        search: "",
        page: 1,
        per_page: 20,
        loading: false,
        error: "",
    }),

    actions: {
        async load(reset = false): Promise<void> {
            if (reset) {
                this.search = "";
                this.page = 1;
            }

            this.loading = true;
            this.error = "";

            try {
                const response = await api.get("/products", {
                    params: {
                        page: this.page,
                        per_page: this.per_page,
                        search: this.search || undefined,
                        only_active: 1,
                    },
                });

                this.products = response.data.data;
                this.meta = response.data.meta;
            } catch (error: unknown) {
                this.error =
                    error instanceof Error
                        ? error.message
                        : "Gagal memuat produk.";
            } finally {
                this.loading = false;
            }
        },

        setSearch(value: string): void {
            this.search = value;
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
