<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/api/client'

interface Product {
  id: number
  name: string
  sku: string
  price: string
  stock: number
  is_active: boolean
}

interface CartItem extends Product {
  quantity: number
}

const authStore = useAuthStore()
const products = ref<Product[]>([])
const cart = ref<CartItem[]>([])
const search = ref('')
const page = ref(1)
const loading = ref(false)
const error = ref<string | null>(null)

const filteredProducts = computed(() => {
  const term = search.value.toLowerCase()
  return products.value.filter(p =>
    p.name.toLowerCase().includes(term) ||
    p.sku.toLowerCase().includes(term)
  )
})

const estimatedTotal = computed(() => {
  return cart.value.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0)
})

const loadProducts = async () => {
  loading.value = true
  error.value = null
  try {
    const response = await api.get('/products', {
      params: { page: page.value, only_active: true }
    })
    products.value = response.data.data
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Gagal memuat produk'
  } finally {
    loading.value = false
  }
}

const addToCart = (product: Product) => {
  if (product.stock <= 0) return

  const existing = cart.value.find(item => item.id === product.id)
  if (existing) {
    if (existing.quantity >= product.stock) return
    existing.quantity++
  } else {
    cart.value.push({ ...product, quantity: 1 })
  }
}

const removeFromCart = (productId: number) => {
  cart.value = cart.value.filter(item => item.id !== productId)
}

const updateQuantity = (productId: number, delta: number) => {
  const item = cart.value.find(item => item.id === productId)
  if (item) {
    const product = products.value.find(p => p.id === productId)
    if (product) {
      const newQty = Math.max(1, Math.min(item.quantity + delta, product.stock))
      item.quantity = newQty
    }
  }
}

const checkout = async () => {
  if (cart.value.length === 0) return

  loading.value = true
  error.value = null

  try {
    const items = cart.value.map(({ id, quantity }) => ({
      product_id: id,
      quantity,
    }))

    const response = await api.post('/sales', { items })
    alert(`Checkout sukses! Invoice: ${response.data.data.invoice_number}`)
    cart.value = []
  } catch (err: any) {
    if (err.response?.status === 409) {
      // Item gagal - perlu update UI dengan informasi masalah
      alert('Beberapa item tidak tersedia: ' + JSON.stringify(err.response.data))
    } else {
      error.value = err.response?.data?.message || 'Checkout gagal'
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadProducts()
})
</script>

<template>
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Product List -->
    <div class="lg:col-span-2">
      <div class="mb-4">
        <input
          v-model="search"
          type="text"
          placeholder="Cari produk berdasarkan nama atau SKU..."
          class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
        />
      </div>

      <div v-if="loading" class="text-center py-8">Memuat produk...</div>
      <div v-else-if="error" class="text-red-600 text-center py-4">{{ error }}</div>
      <div v-else-if="filteredProducts.length === 0" class="text-center py-8 text-gray-500">
        Tidak ada produk ditemukan
      </div>
      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="product in filteredProducts" :key="product.id" class="bg-white p-4 rounded-lg shadow">
          <h3 class="font-bold">{{ product.name }}</h3>
          <p class="text-sm text-gray-500">SKU: {{ product.sku }}</p>
          <p class="text-lg font-semibold text-green-600 mt-2">Rp {{ Number(product.price).toLocaleString('id-ID') }}</p>
          <p class="text-sm text-gray-600 mt-1">Stok: {{ product.stock }}</p>
          <button
            v-if="product.stock > 0"
            @click="addToCart(product)"
            class="mt-3 w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700"
          >
            Tambah ke Keranjang
          </button>
          <button
            v-else
            disabled
            class="mt-3 w-full bg-gray-300 text-gray-500 py-2 rounded cursor-not-allowed"
          >
            Habis
          </button>
        </div>
      </div>
    </div>

    <!-- Cart Panel -->
    <div class="lg:col-span-1">
      <div class="bg-white rounded-lg shadow p-4 sticky top-8">
        <h2 class="text-xl font-bold mb-4">Keranjang Belanja</h2>

        <div v-if="cart.length === 0" class="text-gray-500 text-center py-4">
          Keranjang kosong
        </div>

        <div v-for="item in cart" :key="item.id" class="border-b pb-4 mb-4">
          <div class="flex justify-between items-start">
            <div>
              <h4 class="font-medium">{{ item.name }}</h4>
              <p class="text-sm text-gray-600">Rp {{ Number(item.price).toLocaleString('id-ID') }}</p>
            </div>
            <button @click="removeFromCart(item.id)" class="text-red-600 hover:text-red-800">✕</button>
          </div>
          <div class="flex items-center mt-2">
            <button
              @click="updateQuantity(item.id, -1)"
              class="w-8 h-8 flex items-center justify-center border rounded"
            >
              -
            </button>
            <span class="mx-2 w-8 text-center">{{ item.quantity }}</span>
            <button
              @click="updateQuantity(item.id, 1)"
              class="w-8 h-8 flex items-center justify-center border rounded"
            >
              +
            </button>
          </div>
        </div>

        <div class="border-t pt-4 mt-4">
          <div class="flex justify-between items-center">
            <span class="font-medium">Total Perkiraan:</span>
            <span class="font-bold text-xl">Rp {{ estimatedTotal.toLocaleString('id-ID') }}</span>
          </div>
          <button
            @click="checkout"
            :disabled="cart.length === 0 || loading"
            class="mt-4 w-full bg-green-600 text-white py-3 rounded hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Bayar Sekarang
          </button>
          <p v-if="error" class="text-red-600 text-sm mt-2">{{ error }}</p>
        </div>
      </div>
    </div>
  </div>
</template>
