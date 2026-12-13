<script setup lang="ts">
import { RouterLink } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const authStore = useAuthStore();
</script>

<template>
    <div class="max-w-xl mx-auto mt-20 bg-white rounded shadow p-8 text-center">
        <h1 class="text-2xl font-bold text-gray-900">Akses ditolak</h1>
        <p class="text-gray-600 mt-2">
            Anda tidak memiliki izin untuk halaman ini.
        </p>
        <p class="text-sm text-gray-500 mt-1">
            Role akun: {{ authStore.user?.role ?? "tamu" }}
        </p>
        <div class="mt-6 flex justify-center gap-3">
            <RouterLink
                to="/pos"
                class="bg-blue-600 text-white px-4 py-2 rounded"
            >
                Kasir
            </RouterLink>
            <RouterLink
                v-if="authStore.user?.role === 'admin'"
                to="/admin"
                class="bg-gray-800 text-white px-4 py-2 rounded"
            >
                Admin
            </RouterLink>
            <RouterLink
                v-if="!authStore.user"
                to="/login"
                class="bg-gray-200 px-4 py-2 rounded"
            >
                Masuk
            </RouterLink>
        </div>
    </div>
</template>
