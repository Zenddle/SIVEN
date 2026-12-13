<script setup lang="ts">
import { onMounted, ref } from "vue";
import api from "@/api/client";
import { mapApiError } from "@/utils/errorMapper";

interface Product {
    id: number;
    name: string;
    stock: number;
}

interface OnlineResult {
    invoice_no: string;
    total_amount: string;
    channel: string;
}

const products = ref<Product[]>([]);
const product_id = ref("");
const quantity = ref(1);
const result = ref<OnlineResult | null>(null);
const loading = ref(false);
const saving = ref(false);
const error = ref("");

const loadProducts = async (): Promise<void> => {
    loading.value = true;

    try {
        const response = await api.get("/products", {
            params: { per_page: 100, only_active: 0 },
        });
        products.value = response.data.data;
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    } finally {
        loading.value = false;
    }
};

const submit = async (): Promise<void> => {
    error.value = "";
    result.value = null;

    if (!product_id.value) {
        error.value = "Pilih produk.";
        return;
    }

    saving.value = true;

    try {
        const response = await api.post("/online-orders", {
            items: [
                {
                    product_id: Number(product_id.value),
                    quantity: Number(quantity.value),
                },
            ],
        });

        result.value = response.data.data;
        await loadProducts();
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    } finally {
        saving.value = false;
    }
};

onMounted(() => {
    void loadProducts();
});
</script>

<template>
    <div class="max-w-2xl space-y-4">
        <h1 class="text-xl font-bold">Simulasi Pesanan Online</h1>
        <p class="text-sm text-gray-600">
            Hanya admin. Pesanan memakai <code>channel=online</code> dan
            menurunkan stok yang sama.
        </p>

        <div class="bg-white rounded shadow p-4 space-y-3">
            <div>
                <label class="block text-sm font-medium">Produk</label>
                <select
                    v-model="product_id"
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
            </div>
            <div>
                <label class="block text-sm font-medium">Quantity</label>
                <input
                    v-model.number="quantity"
                    type="number"
                    min="1"
                    class="w-full border rounded px-2 py-1 mt-1"
                />
            </div>
            <button
                class="bg-blue-600 text-white px-3 py-1.5 rounded disabled:opacity-50"
                :disabled="saving"
                @click="submit"
            >
                {{ saving ? "Memproses..." : "Buat Pesanan Online" }}
            </button>
        </div>

        <p
            v-if="error"
            class="text-red-600 bg-red-50 border border-red-200 rounded p-3"
        >
            {{ error }}
        </p>

        <div
            v-if="result"
            class="bg-green-50 border border-green-200 rounded p-3"
        >
            <p>
                Invoice: <strong>{{ result.invoice_no }}</strong>
            </p>
            <p>
                Total:
                <strong
                    >Rp
                    {{
                        Number(result.total_amount).toLocaleString("id-ID")
                    }}</strong
                >
            </p>
            <p class="text-sm text-gray-600">Kanal: {{ result.channel }}</p>
        </div>

        <p v-if="loading" class="text-sm text-gray-500">Memuat produk...</p>
    </div>
</template>
