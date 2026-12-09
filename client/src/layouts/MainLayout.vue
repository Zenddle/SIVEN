import { defineComponent, h, type Component } from 'vue'
import { RouterView } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

export default defineComponent({
  name: 'MainLayout',
  setup() {
    const authStore = useAuthStore()

    return () =>
      h('div', { class: 'min-h-screen bg-gray-50' }, [
        // Header
        h('header', { class: 'bg-white shadow-sm' },
          h('div', { class: 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8' },
            h('div', { class: 'flex justify-between h-16' },
              h('div', { class: 'flex' },
                h('div', { class: 'flex-shrink-0 flex items-center' },
                  h('span', { class: 'font-bold text-xl text-gray-900' }, 'SIVEN')
                )
              ),
              h('div', { class: 'flex items-center space-x-4' },
                h('span', { class: 'text-gray-700' }, authStore.user?.name),
                h('button', {
                  onClick: () => authStore.logout(),
                  class: 'text-red-600 hover:text-red-900 font-medium',
                }, 'Logout')
              )
            )
          )
        ),

        // Main content
        h('main', { class: 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8' },
          h(RouterView)
        ),
      ])
  },
})
