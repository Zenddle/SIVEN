<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import api from "@/api/client";
import { mapApiError } from "@/utils/errorMapper";

interface Product {
    id: number;
    name: string;
    sku: string;
    stock: number;
    is_active: boolean;
}

interface Movement {
    id: number;
    product_id: number;
    product?: { id: number; name: string };
    sale_id: number | null;
    type: string;
    quantity_change: number;
    stock_after: number;
    note: string | null;
    created_by: number;
    created_at: string | null;
}

interface PaginationMeta {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
}

const products = ref<Product[]>([]);
const movements = ref<Movement[]>([]);
const meta = ref<PaginationMeta>({
    current_page: 1,
    per_page: 50,
    total: 0,
    last_page: 1,
});
const selectedId = ref("");
const page = ref(1);
const loadingProducts = ref(false);
const loading = ref(false);
const error = ref("");

const typeLabel = (type: string): string => {
    switch (type) {
        case "initial":
            return "Stok awal";
        case "restock":
            return "Stok masuk";
        case "adjustment":
            return "Penyesuaian";
        case "sale":
            return "Penjualan";
        default:
            return type;
    }
};

const formatQuantity = (value: number): string =>
    `${value > 0 ? "+" : ""}${value}`;

const formatDate = (value: string | null): string => {
    if (!value) {
        return "-";
    }

    return new Date(value).toLocaleString("id-ID");
};

const loadProducts = async (): Promise<void> => {
    loadingProducts.value = true;
    error.value = "";

    try {
        const response = await api.get("/products", {
            params: { per_page: 100, only_active: 0 },
        });
        products.value = response.data.data;
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    } finally {
        loadingProducts.value = false;
    }
};

const loadMovements = async (): Promise<void> => {
    if (!selectedId.value) {
        movements.value = [];
        meta.value = { current_page: 1, per_page: 50, total: 0, last_page: 1 };
        return;
    }

    loading.value = true;
    error.value = "";

    try {
        const response = await api.get(
            `/products/${selectedId.value}/stock-movements`,
            {
                params: { page: page.value },
            },
        );

        movements.value = response.data.data;
        meta.value = response.data.meta;
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    } finally {
        loading.value = false;
    }
};

watch(
    () => selectedId.value,
    () => {
        page.value = 1;
        void loadMovements();
    },
);

const nextPage = (): void => {
    if (page.value < meta.value.last_page) {
        page.value += 1;
        void loadMovements();
    }
};

const previousPage = (): void => {
    if (page.value > 1) {
        page.value -= 1;
        void loadMovements();
    }
};

onMounted(() => {
    void loadProducts().then(() => {
        if (products.value.length > 0) {
            selectedId.value = String(products.value[0].id);
        }
    });
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold">Riwayat Mutasi Stok</h1>
        </div>

        <div class="bg-white rounded shadow p-4 max-w-xl">
            <label class="block text-sm font-medium">Produk</label>
            <select
                v-model="selectedId"
                class="w-full border rounded px-2 py-1 mt-1"
            >
                <option value="">Pilih produk</option>
                <option
                    v-for="product in products"
                    :key="product.id"
                    :value="String(product.id)"
                >
                    {{ product.name }} (stok {{ product.stock }})
                </option>
            </select>
            <p v-if="loadingProducts" class="text-sm text-gray-500 mt-2">
                Memuat produk...
            </p>
        </div>

        <p
            v-if="error"
            class="text-red-600 bg-red-50 border border-red-200 rounded p-3"
        >
            {{ error }}
        </p>

        <div
            v-if="selectedId && !loading"
            class="bg-white rounded shadow overflow-hidden"
        >
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="p-3">Jenis</th>
                        <th class="p-3 text-right">Perubahan</th>
                        <th class="p-3 text-right">Stok setelah</th>
                        <th class="p-3">Catatan</th>
                        <th class="p-3">User</th>
                        <th class="p-3">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="movement in movements"
                        :key="movement.id"
                        class="border-t"
                    >
                        <td class="p-3">{{ typeLabel(movement.type) }}</td>
                        <td class="p-3 text-right">
                            <span
                                :class="
                                    movement.quantity_change > 0
                                        ? 'text-green-700'
                                        : 'text-red-700'
                                "
                            >
                                {{ formatQuantity(movement.quantity_change) }}
                            </span>
                        </td>
                        <td class="p-3 text-right">
                            {{ movement.stock_after }}
                        </td>
                        <td class="p-3 text-gray-600">
                            {{ movement.note ?? "-" }}
                        </td>
                        <td class="p-3">#{{ movement.created_by }}</td>
                        <td class="p-3">
                            {{ formatDate(movement.created_at) }}
                        </td>
                    </tr>
                    <tr v-if="movements.length === 0">
                        <td colspan="6" class="p-6 text-center text-gray-500">
                            Belum ada mutasi.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="selectedId && loading" class="text-sm text-gray-500">
            Memuat mutasi...
        </div>

        <div
            v-if="selectedId && meta.last_page > 1"
            class="flex items-center gap-3"
        >
            <button
                class="bg-white border rounded px-3 py-1.5"
                :disabled="page <= 1 || loading"
                @click="previousPage"
            >
                Sebelumnya
            </button>
            <span class="text-sm text-gray-600">
                Halaman {{ page }} / {{ meta.last_page }} ·
                {{ meta.total }} mutasi
            </span>
            <button
                class="bg-white border rounded px-3 py-1.5"
                :disabled="page >= meta.last_page || loading"
                @click="nextPage"
            >
                Berikutnya
            </button>
        </div>
    </div>
</template>
