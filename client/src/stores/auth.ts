import { defineStore } from "pinia";
import api from "@/api/client";
import { mapApiError } from "@/utils/errorMapper";

export interface User {
    id: number;
    name: string;
    email: string;
    role: "admin" | "kasir";
}

export interface AuthState {
    user: User | null;
    token: string | null;
    isAuthenticated: boolean;
    isLoading: boolean;
    error: string | null;
}

export const useAuthStore = defineStore("auth", {
    state: (): AuthState => ({
        user: null,
        token: localStorage.getItem("auth_token"),
        isAuthenticated: !!localStorage.getItem("auth_token"),
        isLoading: false,
        error: null,
    }),

    getters: {
        hasRole: (state) => (role: string) => state.user?.role === role,
    },

    actions: {
        async login(email: string, password: string) {
            this.isLoading = true;
            this.error = null;

            try {
                const response = await api.post("/login", { email, password });
                const payload = response.data.data ?? response.data;
                const token = payload.token as string;
                const user = payload.user ?? payload;

                this.token = token;
                this.user = user;
                this.isAuthenticated = true;
                this.isLoading = false;

                localStorage.setItem("auth_token", token);
            } catch (error: unknown) {
                this.isLoading = false;
                this.error = mapApiError(error).message;
                throw error;
            }
        },

        async logout() {
            try {
                await api.post("/logout");
            } catch {
                // Ignore error, we still want to clear local state
            }

            this.user = null;
            this.token = null;
            this.isAuthenticated = false;
            localStorage.removeItem("auth_token");
        },

        async fetchUser() {
            try {
                const response = await api.get("/me");
                const payload = response.data.data ?? response.data;
                this.user = (payload.user ?? payload) as User;
                this.isAuthenticated = true;
            } catch {
                this.logout();
            }
        },

        clearError() {
            this.error = null;
        },
    },
});
