<script setup lang="ts">
import type { Product } from '~/types/product'
import { formatPrice } from '~/utils/formatters'
import StatusBadge from "../ui/StatusBadge.vue";

const { products, loading, error } = useProducts()

const emit = defineEmits<{
  view: [product: Product]
  sync: [product: Product]
}>()
</script>

<template>
  <div class="w-full">
    <div v-if="error" class="p-4 bg-red-100 text-red-800 rounded-md mb-4">
      {{ error }}
    </div>

    <div v-if="loading" class="text-center p-8 text-gray-500">
      Loading products...
    </div>

    <table v-else-if="products.length > 0" class="w-full border-collapse" data-testid="product-table">
      <thead>
        <tr>
          <th class="px-4 py-3 text-left border-b border-gray-200 font-semibold text-gray-700 bg-gray-50">SKU</th>
          <th class="px-4 py-3 text-left border-b border-gray-200 font-semibold text-gray-700 bg-gray-50">Title</th>
          <th class="px-4 py-3 text-left border-b border-gray-200 font-semibold text-gray-700 bg-gray-50">Status</th>
          <th class="px-4 py-3 text-left border-b border-gray-200 font-semibold text-gray-700 bg-gray-50">Price</th>
          <th class="px-4 py-3 text-left border-b border-gray-200 font-semibold text-gray-700 bg-gray-50">Stock</th>
          <th class="px-4 py-3 text-left border-b border-gray-200 font-semibold text-gray-700 bg-gray-50">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="product in products"
          :key="product.id"
          class="hover:bg-gray-50"
          data-testid="product-row"
        >
          <td class="px-4 py-3 text-left border-b border-gray-200 font-mono">{{ product.sku }}</td>
          <td class="px-4 py-3 text-left border-b border-gray-200">{{ product.title }}</td>
          <td class="px-4 py-3 text-left border-b border-gray-200">
            <StatusBadge :status="product.status" />
          </td>
          <td class="px-4 py-3 text-left border-b border-gray-200">{{ formatPrice(product.price) }}</td>
          <td class="px-4 py-3 text-left border-b border-gray-200" :class="{ 'text-red-500': !product.inStock }">
            {{ product.inventory }}
          </td>
          <td class="px-4 py-3 text-left border-b border-gray-200 flex gap-1">
            <button
              class="inline-flex items-center justify-center w-8 h-8 p-0 bg-transparent border-none rounded-md text-gray-500 cursor-pointer transition-all duration-200 hover:bg-gray-100 hover:text-gray-900 active:bg-gray-200"
              title="View Details"
              @click="emit('view', product)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
            <button
              class="inline-flex items-center justify-center w-8 h-8 p-0 bg-transparent border-none rounded-md text-gray-500 cursor-pointer transition-all duration-200 hover:bg-gray-100 hover:text-gray-900 active:bg-gray-200"
              title="Sync from Shopify"
              @click="emit('sync', product)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                <path d="M3 3v5h5"/>
                <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                <path d="M16 21h5v-5"/>
              </svg>
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-else class="text-center p-12 text-gray-500">
      No products found. Start by syncing products from Shopify.
    </div>
  </div>
</template>
