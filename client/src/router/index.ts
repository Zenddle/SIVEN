import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "@/stores/auth";

// Public routes
const Login = () => import("@/views/LoginView.vue");

// Protected routes - Kasir
const POSView = () => import("@/views/POSView.vue");
const SalesHistoryView = () => import("@/views/SalesHistoryView.vue");

// Protected routes - Admin
const AdminDashboard = () => import("@/views/admin/DashboardView.vue");
const ProductManagement = () => import("@/views/admin/ProductManagement.vue");
const StockIn = () => import("@/views/admin/StockIn.vue");
const AdjustStock = () => import("@/views/admin/AdjustStock.vue");
const OnlineOrders = () => import("@/views/admin/OnlineOrders.vue");
const StockMovements = () => import("@/views/admin/StockMovementsView.vue");
const Forbidden = () => import("@/views/ForbiddenView.vue");

const routes = [
    { path: "/login", component: Login, meta: { public: true } },
    { path: "/forbidden", component: Forbidden, meta: { public: true } },
    {
        path: "/",
        component: () => import("@/layouts/MainLayout.vue"),
        children: [
            // Kasir routes
            {
                path: "/pos",
                component: POSView,
                meta: { role: ["admin", "kasir"] },
            },
            {
                path: "/sales",
                component: SalesHistoryView,
                meta: { role: ["admin", "kasir"] },
            },
            // Admin routes
            {
                path: "/admin",
                component: AdminDashboard,
                meta: { role: ["admin"] },
            },
            {
                path: "/admin/products",
                component: ProductManagement,
                meta: { role: ["admin"] },
            },
            {
                path: "/admin/stock-in",
                component: StockIn,
                meta: { role: ["admin"] },
            },
            {
                path: "/admin/adjust-stock",
                component: AdjustStock,
                meta: { role: ["admin"] },
            },
            {
                path: "/admin/stock-movements",
                component: StockMovements,
                meta: { role: ["admin"] },
            },
            {
                path: "/admin/online-orders",
                component: OnlineOrders,
                meta: { role: ["admin"] },
            },
        ],
    },
];

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes,
});

// Guard - cek autentikasi dan role
router.beforeEach((to) => {
    const authStore = useAuthStore();

    if (to.meta.public) {
        return true;
    }

    if (!authStore.isAuthenticated) {
        return { path: "/login", query: { redirect: to.fullPath } };
    }

    if (to.path === "/") {
        return authStore.user?.role === "admin" ? "/admin" : "/pos";
    }

    const allowedRoles = to.meta.role as string[] | undefined;

    if (allowedRoles && !allowedRoles.includes(authStore.user?.role ?? "")) {
        if (!authStore.user) {
            return { path: "/login", query: { redirect: to.fullPath } };
        }

        return "/forbidden";
    }

    return true;
});

export default router;
