<script setup lang="ts">
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const authStore = useAuthStore();
const route = useRoute();
const router = useRouter();

const email = ref("");
const password = ref("");
const loading = ref(false);

const submit = async (): Promise<void> => {
    if (loading.value) {
        return;
    }

    loading.value = true;
    authStore.clearError();

    try {
        await authStore.login(email.value, password.value);

        const redirect =
            typeof route.query.redirect === "string" &&
            route.query.redirect !== "/"
                ? route.query.redirect
                : "";
        const defaultTarget =
            authStore.user?.role === "admin" ? "/admin" : "/pos";
        const requestedTarget = redirect || defaultTarget;
        const target =
            requestedTarget.startsWith("/admin") &&
            authStore.user?.role !== "admin"
                ? "/pos"
                : requestedTarget;

        await router.push(target);
    } catch {
        // The store exposes the mapped error message.
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-100 px-4">
        <form
            class="w-full max-w-sm bg-white p-6 rounded-lg shadow"
            @submit.prevent="submit"
        >
            <h1 class="text-2xl font-bold text-gray-900">SIVEN Koperasi</h1>
            <p class="text-sm text-gray-500 mt-1 mb-5">
                Masuk untuk kasir atau admin.
            </p>

            <label for="email" class="block text-sm font-medium text-gray-700"
                >Email</label
            >
            <input
                id="email"
                v-model="email"
                type="email"
                required
                autocomplete="email"
                class="w-full border border-gray-300 rounded px-3 py-2 mt-1 mb-3"
            />

            <label
                for="password"
                class="block text-sm font-medium text-gray-700"
                >Password</label
            >
            <input
                id="password"
                v-model="password"
                type="password"
                required
                autocomplete="current-password"
                class="w-full border border-gray-300 rounded px-3 py-2 mt-1"
            />

            <p v-if="authStore.error" class="text-red-600 text-sm mt-3">
                {{ authStore.error }}
            </p>

            <button
                type="submit"
                :disabled="loading"
                class="mt-5 w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                {{ loading ? "Memuat..." : "Masuk" }}
            </button>
        </form>
    </div>
</template>
