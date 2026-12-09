import { defineStore } from 'pinia'
import api from '@/api/client'

export interface User {
  id: number
  name: string
  email: string
  role: 'admin' | 'kasir'
}

export interface AuthState {
  user: User | null
  token: string | null
  isAuthenticated: boolean
  isLoading: boolean
  error: string | null
}

export const useAuthStore = defineStore('auth', {
  state: (): AuthState => ({
    user: null,
    token: localStorage.getItem('auth_token'),
    isAuthenticated: false,
    isLoading: false,
    error: null,
  }),

  getters: {
    hasRole: (state) => (role: string) => state.user?.role === role,
  },

  actions: {
    async login(email: string, password: string) {
      this.isLoading = true
      this.error = null

      try {
        const response = await api.post('/auth/login', { email, password })
        const { token, user } = response.data

        this.token = token
        this.user = user
        this.isAuthenticated = true
        this.isLoading = false

        localStorage.setItem('auth_token', token)
      } catch (error: any) {
        this.isLoading = false
        this.error = error.response?.data?.message || 'Login gagal'
        throw error
      }
    },

    async logout() {
      try {
        await api.post('/auth/logout')
      } catch {
        // Ignore error, we still want to clear local state
      }

      this.user = null
      this.token = null
      this.isAuthenticated = false
      localStorage.removeItem('auth_token')
    },

    async fetchUser() {
      try {
        const response = await api.get('/me')
        this.user = response.data.user
        this.isAuthenticated = true
      } catch {
        this.logout()
      }
    },

    clearError() {
      this.error = null
    },
  },
})
