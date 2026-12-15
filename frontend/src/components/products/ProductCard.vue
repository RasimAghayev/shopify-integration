<script setup lang="ts">
import type { Product } from '~/types/product'
import { formatPrice } from '~/utils/formatters'
import StatusBadge from "../ui/StatusBadge.vue";

interface Props {
  product: Product
}

defineProps<Props>()

const emit = defineEmits<{
  view: [product: Product]
  sync: [product: Product]
}>()
</script>

<template>
  <div class="bg-white border border-gray-200 rounded-lg p-5 flex flex-col gap-3" data-testid="product-card">
    <div class="flex justify-between items-center">
      <span class="font-mono text-sm text-gray-500">{{ product.sku }}</span>
      <StatusBadge :status="product.status" />
    </div>

    <h3 class="text-base font-semibold text-gray-900 m-0">{{ product.title }}</h3>

    <p v-if="product.description" class="text-sm text-gray-500 m-0 line-clamp-2">
      {{ product.description }}
    </p>

    <div class="flex justify-between items-center">
      <span class="font-semibold text-gray-900">{{ formatPrice(product.price) }}</span>
      <span :class="['text-sm', product.inStock ? 'text-gray-500' : 'text-red-500']">
        Stock: {{ product.inventory }}
      </span>
    </div>

    <div class="flex gap-2 mt-2">
      <button
        class="inline-flex items-center justify-center w-9 h-9 p-0 bg-blue-500 border border-blue-500 rounded-md text-white cursor-pointer transition-all duration-200 hover:bg-blue-600 hover:border-blue-600 active:bg-blue-600"
        title="View Details"
        @click="emit('view', product)"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
          <circle cx="12" cy="12" r="3"/>
        </svg>
      </button>
      <button
        class="inline-flex items-center justify-center w-9 h-9 p-0 bg-transparent border border-gray-200 rounded-md text-gray-500 cursor-pointer transition-all duration-200 hover:bg-gray-100 hover:text-gray-900 hover:border-gray-300 active:bg-gray-200"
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
    </div>
  </div>
</template>

