import { createRouter, createWebHistory, type NavigationGuard } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// Public routes
const Login = () => import('@/views/LoginView.vue')
const Register = () => import('@/views/RegisterView.vue')

// Protected routes - Kasir
const POSView = () => import('@/views/POSView.vue')
const SalesHistoryView = () => import('@/views/SalesHistoryView.vue')

// Protected routes - Admin
const AdminDashboard = () => import('@/views/admin/DashboardView.vue')
const ProductManagement = () => import('@/views/admin/ProductManagement.vue')
const StockIn = () => import('@/views/admin/StockIn.vue')
const AdjustStock = () => import('@/views/admin/AdjustStock.vue')
const OnlineOrders = () => import('@/views/admin/OnlineOrders.vue')

const routes = [
  { path: '/login', component: Login },
  { path: '/register', component: Register },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    children: [
      // Kasir routes
      { path: '/pos', component: POSView, meta: { role: ['admin', 'kasir'] } },
      { path: '/sales', component: SalesHistoryView, meta: { role: ['admin', 'kasir'] } },
      // Admin routes
      { path: '/admin', component: AdminDashboard, meta: { role: ['admin'] } },
      { path: '/admin/products', component: ProductManagement, meta: { role: ['admin'] } },
      { path: '/admin/stock-in', component: StockIn, meta: { role: ['admin'] } },
      { path: '/admin/adjust-stock', component: AdjustStock, meta: { role: ['admin'] } },
      { path: '/admin/online-orders', component: OnlineOrders, meta: { role: ['admin'] } },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

// Guard - cek autentikasi dan role
router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()
  const requiresAuth = to.matched.some((record) => record.path !== '/login' && record.path !== '/register')
  const userRole = authStore.user?.role

  if (requiresAuth) {
    if (!authStore.isAuthenticated) {
      next('/login')
      return
    }

    // Cek role jika route punya constraint role
    const allowedRoles = to.meta?.role as string[]
    if (allowedRoles && !allowedRoles.includes(userRole || '')) {
      next('/pos') // Default ke POS jika role tidak match
      return
    }
  }

  // Jika sudah login, arahkan dari /login ke /pos
  if ((to.path === '/login' || to.path === '/register') && authStore.isAuthenticated) {
    next('/pos')
    return
  }

  next()
})

export default router
