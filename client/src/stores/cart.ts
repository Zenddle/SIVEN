import { defineStore } from "pinia";
import { lineSubtotalCents } from "@/utils/money";
import type { CatalogProduct } from "./catalog";

export interface CartItem extends CatalogProduct {
    quantity: number;
}

export interface StockProblem {
    product_id: number;
    name: string;
    reason: string;
    requested: number;
    available: number;
}

export const useCartStore = defineStore("cart", {
    state: () => ({
        items: [] as CartItem[],
        problems: [] as StockProblem[],
        errorMessage: "",
    }),

    getters: {
        totalCents: (state): number =>
            state.items.reduce(
                (total, item) =>
                    total + lineSubtotalCents(item.price, item.quantity),
                0,
            ),
        itemCount: (state): number =>
            state.items.reduce((total, item) => total + item.quantity, 0),
        hasProblems: (state): boolean => state.problems.length > 0,
    },

    actions: {
        add(product: CatalogProduct, quantity = 1): void {
            if (product.stock <= 0) {
                this.errorMessage = `${product.name} sedang habis.`;
                return;
            }

            const existing = this.items.find((item) => item.id === product.id);

            if (existing) {
                existing.quantity = Math.min(
                    existing.quantity + quantity,
                    product.stock,
                );
            } else {
                this.items.push({
                    ...product,
                    quantity: Math.min(quantity, product.stock),
                });
            }

            this.clearProblems();
        },

        setQuantity(productId: number, quantity: number): void {
            const item = this.items.find((entry) => entry.id === productId);

            if (!item) {
                return;
            }

            if (quantity <= 0) {
                this.remove(productId);
                return;
            }

            item.quantity = Math.min(quantity, item.stock);
            this.clearProblems();
        },

        remove(productId: number): void {
            this.items = this.items.filter((item) => item.id !== productId);
            this.problems = this.problems.filter(
                (problem) => problem.product_id !== productId,
            );

            if (this.problems.length === 0) {
                this.clearProblems();
            }
        },

        clear(): void {
            this.items = [];
            this.problems = [];
            this.errorMessage = "";
        },

        setProblems(problems: StockProblem[]): void {
            this.problems = problems;
            this.errorMessage =
                "Beberapa item tidak tersedia. Keranjang tetap disimpan.";
        },

        clearProblems(): void {
            this.problems = [];
            this.errorMessage = "";
        },
    },
});
