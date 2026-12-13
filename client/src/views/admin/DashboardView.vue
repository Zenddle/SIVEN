<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import api from "@/api/client";
import { mapApiError } from "@/utils/errorMapper";

interface Product {
    id: number;
    name: string;
    sku: string;
    price: string;
    stock: number;
    is_active: boolean;
}

interface Sale {
    id: number;
    invoice_no: string;
    total_amount: string;
    channel: string;
    created_at: string | null;
}

const products = ref<Product[]>([]);
const recentSales = ref<Sale[]>([]);
const loading = ref(false);
const error = ref("");

const lowStock = computed(
    () => products.value.filter((product) => product.stock < 10).length,
);
const activeProducts = computed(
    () => products.value.filter((product) => product.is_active).length,
);

const formatRp = (value: string): string =>
    `Rp ${Number(value).toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const load = async (): Promise<void> => {
    loading.value = true;
    error.value = "";

    try {
        const [productResponse, saleResponse] = await Promise.all([
            api.get("/products", { params: { per_page: 100, only_active: 0 } }),
            api.get("/sales", { params: { per_page: 10 } }),
        ]);

        products.value = productResponse.data.data as Product[];
        recentSales.value = saleResponse.data.data as Sale[];
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    void load();
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold">Dashboard Admin</h1>
            <button
                class="bg-gray-800 text-white px-3 py-1.5 rounded"
                :disabled="loading"
                @click="load"
            >
                Perbarui
            </button>
        </div>

        <p
            v-if="error"
            class="text-red-600 bg-red-50 border border-red-200 rounded p-3"
        >
            {{ error }}
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded shadow p-4">
                <p class="text-sm text-gray-500">Total produk</p>
                <p class="text-2xl font-bold">{{ products.length }}</p>
            </div>
            <div class="bg-white rounded shadow p-4">
                <p class="text-sm text-gray-500">Produk aktif</p>
                <p class="text-2xl font-bold">{{ activeProducts }}</p>
            </div>
            <div class="bg-white rounded shadow p-4">
                <p class="text-sm text-gray-500">Stok rendah (&lt; 10)</p>
                <p class="text-2xl font-bold text-red-600">{{ lowStock }}</p>
            </div>
            <div class="bg-white rounded shadow p-4">
                <p class="text-sm text-gray-500">Penjualan terbaru</p>
                <p class="text-2xl font-bold">{{ recentSales.length }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white rounded shadow p-4">
                <h2 class="font-bold mb-3">Produk</h2>
                <table class="w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr>
                            <th class="p-2">Nama</th>
                            <th class="p-2 text-right">Stok</th>
                            <th class="p-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="product in products.slice(0, 10)"
                            :key="product.id"
                            class="border-t"
                        >
                            <td class="p-2">{{ product.name }}</td>
                            <td class="p-2 text-right">{{ product.stock }}</td>
                            <td class="p-2">
                                {{ product.is_active ? "Aktif" : "Nonaktif" }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded shadow p-4">
                <h2 class="font-bold mb-3">Penjualan terbaru</h2>
                <table class="w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr>
                            <th class="p-2">Invoice</th>
                            <th class="p-2">Kanal</th>
                            <th class="p-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="sale in recentSales"
                            :key="sale.id"
                            class="border-t"
                        >
                            <td class="p-2">{{ sale.invoice_no }}</td>
                            <td class="p-2">{{ sale.channel }}</td>
                            <td class="p-2 text-right">
                                {{ formatRp(sale.total_amount) }}
                            </td>
                        </tr>
                        <tr v-if="recentSales.length === 0">
                            <td
                                colspan="3"
                                class="p-4 text-center text-gray-500"
                            >
                                Belum ada penjualan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
