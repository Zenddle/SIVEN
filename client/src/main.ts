import { createApp } from "vue";
import { createPinia } from "pinia";
import App from "./App.vue";
import router from "./router";
import { useAuthStore } from "./stores/auth";
import "./style.css";

const app = createApp(App);

const bootstrap = async (): Promise<void> => {
    app.use(createPinia());

    const authStore = useAuthStore();

    // Restore the authenticated user before the router's first navigation so the
    // role guard does not redirect an authenticated session into a loop.
    if (authStore.token) {
        try {
            await authStore.fetchUser();
        } catch {
            authStore.logout();
        }
    }

    app.use(router);
    app.mount("#app");
};

void bootstrap();
