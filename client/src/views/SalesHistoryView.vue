<script setup lang="ts">
import { onMounted } from "vue";
import { useSalesStore } from "@/stores/sales";

const sales = useSalesStore();

const formatRp = (value: string): string =>
    `Rp ${Number(value).toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const formatDate = (value: string | null): string => {
    if (!value) {
        return "-";
    }

    return new Date(value).toLocaleString("id-ID");
};

const openDetail = async (id: number): Promise<void> => {
    sales.clearSelected();
    await sales.detail(id);
};

const closeDetail = (): void => {
    sales.clearSelected();
};

const applyFilters = (): void => {
    sales.page = 1;
    void sales.load();
};

const resetFilters = (): void => {
    sales.resetFilters();
    void sales.load();
};

onMounted(() => {
    void sales.load();
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-2">
            <div>
                <label class="block text-xs font-medium text-gray-600"
                    >Dari</label
                >
                <input
                    v-model="sales.dateFrom"
                    type="date"
                    class="border rounded px-2 py-1"
                />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600"
                    >Sampai</label
                >
                <input
                    v-model="sales.dateTo"
                    type="date"
                    class="border rounded px-2 py-1"
                />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600"
                    >Kanal</label
                >
                <select
                    v-model="sales.channel"
                    class="border rounded px-2 py-1"
                >
                    <option value="">Semua</option>
                    <option value="pos">POS</option>
                    <option value="online">Online</option>
                </select>
            </div>
            <button
                class="bg-gray-800 text-white px-3 py-1.5 rounded"
                @click="applyFilters"
            >
                Filter
            </button>
            <button
                class="bg-gray-200 px-3 py-1.5 rounded"
                @click="resetFilters"
            >
                Reset
            </button>
            <span class="text-sm text-gray-600 ml-auto"
                >Total: {{ sales.meta.total }} penjualan</span
            >
        </div>

        <p
            v-if="sales.error"
            class="text-red-600 bg-red-50 border border-red-200 rounded p-3"
        >
            {{ sales.error }}
        </p>

        <div class="bg-white rounded shadow overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="p-3">Invoice</th>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Kanal</th>
                        <th class="p-3 text-right">Total</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="sale in sales.sales"
                        :key="sale.id"
                        class="border-t hover:bg-gray-50 cursor-pointer"
                        @click="openDetail(sale.id)"
                    >
                        <td class="p-3 font-medium">{{ sale.invoice_no }}</td>
                        <td class="p-3">{{ formatDate(sale.created_at) }}</td>
                        <td class="p-3">{{ sale.channel }}</td>
                        <td class="p-3 text-right">
                            {{ formatRp(sale.total_amount) }}
                        </td>
                        <td class="p-3 text-right text-gray-500">Detail →</td>
                    </tr>
                    <tr v-if="sales.sales.length === 0 && !sales.loading">
                        <td colspan="5" class="p-6 text-center text-gray-500">
                            Belum ada penjualan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center gap-3">
            <button
                class="bg-white border rounded px-3 py-1.5"
                :disabled="sales.page <= 1 || sales.loading"
                @click="sales.previousPage()"
            >
                Sebelumnya
            </button>
            <span class="text-sm text-gray-600"
                >Halaman {{ sales.page }} / {{ sales.meta.last_page }}</span
            >
            <button
                class="bg-white border rounded px-3 py-1.5"
                :disabled="sales.page >= sales.meta.last_page || sales.loading"
                @click="sales.nextPage()"
            >
                Berikutnya
            </button>
        </div>

        <div
            v-if="sales.selected"
            class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50"
            @click.self="closeDetail"
        >
            <div
                class="bg-white w-full max-w-2xl rounded-lg p-5 max-h-[80vh] overflow-auto"
            >
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-lg font-bold">
                        Detail {{ sales.selected.invoice_no }}
                    </h2>
                    <button
                        class="text-gray-500 hover:text-gray-800"
                        @click="closeDetail"
                    >
                        ✕
                    </button>
                </div>
                <p class="text-sm text-gray-600 mb-3">
                    Kanal: {{ sales.selected.channel }} · Total:
                    <strong>{{ formatRp(sales.selected.total_amount) }}</strong>
                </p>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="p-2">Produk</th>
                            <th class="p-2 text-right">Qty</th>
                            <th class="p-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in sales.selected.items"
                            :key="item.id"
                            class="border-t"
                        >
                            <td class="p-2">
                                {{
                                    item.product?.name ??
                                    `Product ${item.product_id}`
                                }}
                            </td>
                            <td class="p-2 text-right">{{ item.quantity }}</td>
                            <td class="p-2 text-right">
                                {{ formatRp(item.subtotal) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p class="text-xs text-gray-500 mt-3">
                    Dibuat {{ formatDate(sales.selected.created_at) }} oleh user
                    #{{ sales.selected.user_id }}.
                </p>
            </div>
        </div>
    </div>
</template>
