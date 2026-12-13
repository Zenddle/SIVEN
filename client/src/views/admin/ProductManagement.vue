<script setup lang="ts">
import { onMounted, ref } from "vue";
import api from "@/api/client";
import { mapApiError } from "@/utils/errorMapper";

interface Product {
    id: number;
    sku: string;
    name: string;
    price: string;
    stock: number;
    is_active: boolean;
}

const products = ref<Product[]>([]);
const loading = ref(false);
const error = ref("");
const saving = ref(false);
const showForm = ref(false);
const editingId = ref<number | null>(null);

const form = ref({
    sku: "",
    name: "",
    price: "",
    initial_stock: 0,
});

const load = async (): Promise<void> => {
    loading.value = true;
    error.value = "";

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

const startCreate = (): void => {
    editingId.value = null;
    form.value = { sku: "", name: "", price: "", initial_stock: 0 };
    showForm.value = true;
};

const startEdit = (product: Product): void => {
    editingId.value = product.id;
    form.value = {
        sku: product.sku,
        name: product.name,
        price: product.price,
        initial_stock: product.stock,
    };
    showForm.value = true;
};

const submit = async (): Promise<void> => {
    saving.value = true;
    error.value = "";

    try {
        if (editingId.value === null) {
            await api.post("/products", {
                sku: form.value.sku,
                name: form.value.name,
                price: form.value.price,
                initial_stock: Number(form.value.initial_stock),
            });
        } else {
            await api.put(`/products/${editingId.value}`, {
                sku: form.value.sku,
                name: form.value.name,
                price: form.value.price,
            });
        }

        showForm.value = false;
        await load();
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    } finally {
        saving.value = false;
    }
};

const toggleStatus = async (product: Product): Promise<void> => {
    error.value = "";

    try {
        await api.patch(
            `/products/${product.id}/${product.is_active ? "deactivate" : "activate"}`,
        );
        await load();
    } catch (err: unknown) {
        error.value = mapApiError(err).message;
    }
};

onMounted(() => {
    void load();
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold">Manajemen Produk</h1>
            <button
                class="bg-blue-600 text-white px-3 py-1.5 rounded"
                @click="startCreate"
            >
                Tambah Produk
            </button>
        </div>

        <p
            v-if="error"
            class="text-red-600 bg-red-50 border border-red-200 rounded p-3"
        >
            {{ error }}
        </p>

        <div
            v-if="showForm"
            class="bg-white rounded shadow p-4 grid grid-cols-1 md:grid-cols-2 gap-3"
        >
            <div>
                <label class="block text-sm font-medium">SKU</label>
                <input
                    v-model="form.sku"
                    class="w-full border rounded px-2 py-1 mt-1"
                />
            </div>
            <div>
                <label class="block text-sm font-medium">Nama</label>
                <input
                    v-model="form.name"
                    class="w-full border rounded px-2 py-1 mt-1"
                />
            </div>
            <div>
                <label class="block text-sm font-medium">Harga</label>
                <input
                    v-model="form.price"
                    type="number"
                    min="0"
                    step="0.01"
                    class="w-full border rounded px-2 py-1 mt-1"
                />
            </div>
            <div>
                <label class="block text-sm font-medium">
                    Stok awal{{
                        editingId === null ? "" : " (hanya untuk create)"
                    }}
                </label>
                <input
                    v-model.number="form.initial_stock"
                    type="number"
                    min="0"
                    class="w-full border rounded px-2 py-1 mt-1"
                />
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button
                    class="bg-blue-600 text-white px-3 py-1.5 rounded"
                    :disabled="saving"
                    @click="submit"
                >
                    {{
                        saving
                            ? "Menyimpan..."
                            : editingId === null
                              ? "Simpan"
                              : "Update"
                    }}
                </button>
                <button
                    class="bg-gray-200 px-3 py-1.5 rounded"
                    @click="showForm = false"
                >
                    Batal
                </button>
            </div>
        </div>

        <div class="bg-white rounded shadow overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="p-3">SKU</th>
                        <th class="p-3">Nama</th>
                        <th class="p-3 text-right">Harga</th>
                        <th class="p-3 text-right">Stok</th>
                        <th class="p-3">Status</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in products"
                        :key="product.id"
                        class="border-t"
                    >
                        <td class="p-3">{{ product.sku }}</td>
                        <td class="p-3">{{ product.name }}</td>
                        <td class="p-3 text-right">
                            Rp
                            {{ Number(product.price).toLocaleString("id-ID") }}
                        </td>
                        <td class="p-3 text-right">{{ product.stock }}</td>
                        <td class="p-3">
                            {{ product.is_active ? "Aktif" : "Nonaktif" }}
                        </td>
                        <td class="p-3 text-right space-x-2">
                            <button
                                class="text-blue-600 hover:underline"
                                @click="startEdit(product)"
                            >
                                Ubah
                            </button>
                            <button
                                class="hover:underline"
                                :class="
                                    product.is_active
                                        ? 'text-red-600'
                                        : 'text-green-600'
                                "
                                @click="toggleStatus(product)"
                            >
                                {{
                                    product.is_active
                                        ? "Nonaktifkan"
                                        : "Aktifkan"
                                }}
                            </button>
                        </td>
                    </tr>
                    <tr v-if="products.length === 0 && !loading">
                        <td colspan="6" class="p-6 text-center text-gray-500">
                            Belum ada produk.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p v-if="loading" class="text-sm text-gray-500">Memuat produk...</p>
    </div>
</template>
