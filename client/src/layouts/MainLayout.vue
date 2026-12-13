<script setup lang="ts">
import { RouterLink, RouterView, useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const authStore = useAuthStore();
const router = useRouter();

async function handleLogout(): Promise<void> {
    await authStore.logout();
    await router.push("/login");
}
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <header class="bg-white shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center gap-6">
                        <span class="font-bold text-xl text-gray-900"
                            >SIVEN</span
                        >
                        <nav class="flex items-center gap-4 text-sm">
                            <RouterLink
                                to="/pos"
                                class="text-gray-700 hover:text-gray-900"
                                >POS</RouterLink
                            >
                            <RouterLink
                                to="/sales"
                                class="text-gray-700 hover:text-gray-900"
                                >Riwayat</RouterLink
                            >
                            <RouterLink
                                v-if="authStore.user?.role === 'admin'"
                                to="/admin"
                                class="text-gray-700 hover:text-gray-900"
                            >
                                Admin
                            </RouterLink>
                            <template v-if="authStore.user?.role === 'admin'">
                                <RouterLink
                                    to="/admin/products"
                                    class="text-gray-500 hover:text-gray-800"
                                >
                                    Produk
                                </RouterLink>
                                <RouterLink
                                    to="/admin/stock-in"
                                    class="text-gray-500 hover:text-gray-800"
                                >
                                    Stok Masuk
                                </RouterLink>
                                <RouterLink
                                    to="/admin/adjust-stock"
                                    class="text-gray-500 hover:text-gray-800"
                                >
                                    Adjust
                                </RouterLink>
                                <RouterLink
                                    to="/admin/stock-movements"
                                    class="text-gray-500 hover:text-gray-800"
                                >
                                    Mutasi
                                </RouterLink>
                                <RouterLink
                                    to="/admin/online-orders"
                                    class="text-gray-500 hover:text-gray-800"
                                >
                                    Online
                                </RouterLink>
                            </template>
                        </nav>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="text-gray-700">{{
                            authStore.user?.name
                        }}</span>
                        <button
                            class="text-red-600 hover:text-red-900 font-medium"
                            @click="handleLogout"
                        >
                            Logout
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <RouterView />
        </main>
    </div>
</template>
