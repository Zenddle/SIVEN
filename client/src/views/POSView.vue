<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import api from "@/api/client";
import { useCartStore, type StockProblem } from "@/stores/cart";
import { useCatalogStore } from "@/stores/catalog";
import { mapApiError } from "@/utils/errorMapper";
import { formatEstimated, formatSen, priceToSen } from "@/utils/money";

const catalog = useCatalogStore();
const cart = useCartStore();

const submitting = ref(false);
const invoice = ref<{
    invoice_no: string;
    total_amount: string;
    channel: string;
} | null>(null);
const notice = ref("");
const validationErrors = ref<Array<{ field: string; message: string }>>([]);

let searchTimer: ReturnType<typeof setTimeout> | undefined;

const estimatedText = computed(() => formatEstimated(cart.totalCents));

const officialTotal = computed(() =>
    invoice.value ? formatSen(priceToSen(invoice.value.total_amount)) : "",
);

const problemText = (problem: StockProblem): string =>
    `${problem.name}: diminta ${problem.requested}, tersedia ${problem.available}`;

function toValidationErrors(
    details: unknown,
): Array<{ field: string; message: string }> {
    if (!details || typeof details !== "object") {
        return [];
    }

    return Object.entries(details as Record<string, unknown>).flatMap(
        ([field, value]) => {
            const values = Array.isArray(value) ? value : [value];

            return values
                .filter((item) => item !== null && item !== undefined)
                .map((item) => ({ field, message: String(item) }));
        },
    );
}

watch(
    () =>
        `${cart.items.map((item) => `${item.id}:${item.quantity}`).join("|")}::${cart.problems.length}`,
    () => {
        validationErrors.value = [];
    },
);

watch(
    () => catalog.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            catalog.page = 1;
            void catalog.load();
        }, 300);
    },
);

onMounted(() => {
    void catalog.load();
});

const checkout = async (): Promise<void> => {
    if (cart.items.length === 0 || submitting.value) {
        return;
    }

    submitting.value = true;
    cart.clearProblems();
    invoice.value = null;
    notice.value = "";

    try {
        const items = cart.items.map(({ id, quantity }) => ({
            product_id: id,
            quantity,
        }));
        const response = await api.post("/sales", { items });
        const sale = response.data.data;

        invoice.value = {
            invoice_no: sale.invoice_no,
            total_amount: sale.total_amount,
            channel: sale.channel,
        };
        cart.clear();
        await catalog.load();
    } catch (error) {
        const mapped = mapApiError(error);
        const status = (error as { response?: { status?: number } }).response
            ?.status;

        if (status === 409) {
            cart.setProblems((mapped.details ?? []) as StockProblem[]);
            notice.value =
                "Transaksi dibatalkan. Keranjang tetap ada; stok telah diperbarui.";
            await catalog.load();
        } else if (status === 422) {
            validationErrors.value = toValidationErrors(mapped.details);
            cart.errorMessage = "Perbaiki data pada formulir.";
            notice.value = "Perbaiki item yang ditandai, lalu coba lagi.";
        } else if (status === 503) {
            cart.errorMessage = mapped.message;
            notice.value =
                "Server sibuk. Coba lagi; jangan kosongkan keranjang.";
        } else if (!status) {
            cart.errorMessage =
                "Koneksi putus. Keranjang tidak dikosongkan; cek riwayat penjualan sebelum mencoba lagi.";
        } else {
            cart.errorMessage = mapped.message;
        }
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <div class="mb-4 flex flex-col sm:flex-row sm:items-center gap-3">
                <input
                    v-model="catalog.search"
                    type="text"
                    placeholder="Cari produk berdasarkan nama atau SKU..."
                    class="flex-1 px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                />
                <span class="text-sm text-gray-600">
                    {{ catalog.meta.total }} produk
                </span>
            </div>

            <div v-if="catalog.loading" class="text-center py-8">
                Memuat produk...
            </div>
            <div
                v-else-if="catalog.error"
                class="text-red-600 text-center py-4"
            >
                {{ catalog.error }}
            </div>
            <div
                v-else-if="catalog.products.length === 0"
                class="text-center py-8 text-gray-500"
            >
                Tidak ada produk ditemukan
            </div>
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="product in catalog.products"
                    :key="product.id"
                    class="bg-white p-4 rounded-lg shadow"
                >
                    <h3 class="font-bold">{{ product.name }}</h3>
                    <p class="text-sm text-gray-500">SKU: {{ product.sku }}</p>
                    <p class="text-lg font-semibold text-green-600 mt-2">
                        Rp {{ Number(product.price).toLocaleString("id-ID") }}
                    </p>
                    <p class="text-sm text-gray-600 mt-1">
                        Stok: {{ product.stock }}
                    </p>
                    <button
                        :disabled="product.stock <= 0"
                        class="mt-3 w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        @click="cart.add(product)"
                    >
                        Tambah ke Keranjang
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-3 mt-4">
                <button
                    class="bg-white border rounded px-3 py-1.5"
                    :disabled="catalog.page <= 1 || catalog.loading"
                    @click="catalog.previousPage()"
                >
                    Sebelumnya
                </button>
                <span class="text-sm text-gray-600">
                    Halaman {{ catalog.meta.current_page }} /
                    {{ catalog.meta.last_page }}
                </span>
                <button
                    class="bg-white border rounded px-3 py-1.5"
                    :disabled="
                        catalog.page >= catalog.meta.last_page ||
                        catalog.loading
                    "
                    @click="catalog.nextPage()"
                >
                    Berikutnya
                </button>
            </div>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-4 sticky top-8">
                <h2 class="text-xl font-bold mb-4">Keranjang Belanja</h2>

                <div
                    v-if="cart.items.length === 0"
                    class="text-gray-500 text-center py-4"
                >
                    Keranjang kosong
                </div>

                <div
                    v-for="item in cart.items"
                    :key="item.id"
                    class="border-b pb-4 mb-4"
                >
                    <div class="flex justify-between items-start">
                        <div>
                            <h4 class="font-medium">{{ item.name }}</h4>
                            <p class="text-sm text-gray-600">
                                Rp
                                {{ Number(item.price).toLocaleString("id-ID") }}
                            </p>
                        </div>
                        <button
                            class="text-red-600 hover:text-red-800"
                            @click="cart.remove(item.id)"
                        >
                            ✕
                        </button>
                    </div>
                    <div class="flex items-center mt-2">
                        <button
                            class="w-8 h-8 flex items-center justify-center border rounded"
                            @click="
                                cart.setQuantity(item.id, item.quantity - 1)
                            "
                        >
                            -
                        </button>
                        <span class="mx-2 w-8 text-center">{{
                            item.quantity
                        }}</span>
                        <button
                            class="w-8 h-8 flex items-center justify-center border rounded"
                            :disabled="item.quantity >= item.stock"
                            @click="
                                cart.setQuantity(item.id, item.quantity + 1)
                            "
                        >
                            +
                        </button>
                    </div>
                </div>

                <div
                    v-if="cart.problems.length > 0"
                    class="bg-red-50 border border-red-200 rounded p-3 mt-2"
                >
                    <p class="text-sm font-medium text-red-700">
                        Item bermasalah
                    </p>
                    <ul class="text-sm text-red-700 list-disc list-inside mt-1">
                        <li
                            v-for="problem in cart.problems"
                            :key="problem.product_id"
                        >
                            {{ problemText(problem) }}
                        </li>
                    </ul>
                </div>

                <div class="border-t pt-4 mt-4">
                    <div class="flex justify-between items-center">
                        <span class="font-medium">Total Perkiraan:</span>
                        <span class="font-bold text-xl">{{
                            estimatedText
                        }}</span>
                    </div>
                    <div
                        v-if="invoice"
                        class="flex justify-between items-center mt-2 text-sm text-green-700"
                    >
                        <span>Total Resmi ({{ invoice.channel }}):</span>
                        <span class="font-bold">{{ officialTotal }}</span>
                    </div>
                    <button
                        :disabled="cart.items.length === 0 || submitting"
                        class="mt-4 w-full bg-green-600 text-white py-3 rounded hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        @click="checkout"
                    >
                        {{ submitting ? "Memproses..." : "Bayar Sekarang" }}
                    </button>
                    <p v-if="notice" class="text-sm text-blue-700 mt-2">
                        {{ notice }}
                    </p>
                    <p
                        v-if="cart.errorMessage"
                        class="text-red-600 text-sm mt-2"
                    >
                        {{ cart.errorMessage }}
                    </p>
                    <div
                        v-if="validationErrors.length > 0"
                        class="bg-amber-50 border border-amber-200 rounded p-3 mt-2"
                    >
                        <p class="text-sm font-medium text-amber-800">
                            Perbaiki data:
                        </p>
                        <ul
                            class="text-sm text-amber-800 list-disc list-inside mt-1"
                        >
                            <li
                                v-for="error in validationErrors"
                                :key="`${error.field}-${error.message}`"
                            >
                                {{ error.field }}: {{ error.message }}
                            </li>
                        </ul>
                    </div>
                </div>

                <div
                    v-if="invoice"
                    class="mt-4 bg-green-50 border border-green-200 rounded p-3"
                >
                    <p class="font-bold">Pembayaran berhasil</p>
                    <p class="text-sm">Invoice: {{ invoice.invoice_no }}</p>
                    <p class="text-sm">Total resmi: {{ officialTotal }}</p>
                    <button
                        class="mt-2 text-sm text-blue-600 hover:underline"
                        @click="invoice = null"
                    >
                        Belanja lagi
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
