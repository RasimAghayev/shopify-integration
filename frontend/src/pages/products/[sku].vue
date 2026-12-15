<script setup lang="ts">
import StatusBadge from "../../components/ui/StatusBadge.vue";
import Button from "../../components/ui/Button.vue";
import { formatPrice, formatDate } from '~/utils/formatters'
import DOMPurify from 'dompurify'

definePageMeta({
  layout: 'default'
})

const route = useRoute()
const router = useRouter()
const sku = computed(() => route.params.sku as string)

const { currentProduct, loading, error, fetchProduct } = useProducts()

// Product descriptions come from Shopify (merchant-controlled HTML).
// Sanitize before v-html so a compromised/malicious catalog entry cannot
// inject script into this admin UI.
const sanitizedDescription = computed(() =>
  currentProduct.value?.description
    ? DOMPurify.sanitize(currentProduct.value.description, {
        ALLOWED_TAGS: ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'h4'],
        ALLOWED_ATTR: ['href', 'title', 'target']
      })
    : ''
)

async function handleSync() {
  if (currentProduct.value?.shopifyId) {
    router.push(`/sync?shopifyId=${currentProduct.value.shopifyId}`)
  }
}

function goBack() {
  router.push('/products')
}

onMounted(() => {
  fetchProduct(sku.value)
})

watch(sku, (newSku) => {
  if (newSku) {
    fetchProduct(newSku)
  }
})
</script>

<template>
  <div class="max-w-[1200px]">
    <div class="mb-6">
      <button
        class="inline-flex items-center gap-2 px-4 py-2 bg-transparent border-none text-gray-500 text-sm cursor-pointer rounded-md transition-all duration-200 hover:bg-gray-100 hover:text-gray-900"
        @click="goBack"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 12H5M12 19l-7-7 7-7"/>
        </svg>
        Back to Products
      </button>
    </div>

    <div v-if="loading" class="flex flex-col items-center justify-center p-16 text-gray-500 gap-4">
      <div class="w-8 h-8 rounded-full border-[3px] border-gray-200 border-t-blue-500 animate-spin" />
      Loading product...
    </div>

    <div v-else-if="error" class="flex flex-col items-center justify-center p-16 text-gray-500 gap-4 text-center">
      <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      <h2 class="mt-0 mb-0 text-gray-900">Product Not Found</h2>
      <p class="m-0">{{ error }}</p>
      <Button @click="goBack">Go Back</Button>
    </div>

    <template v-else-if="currentProduct">
      <div class="flex flex-wrap justify-between items-start mb-8 gap-4">
        <div class="flex flex-col gap-2">
          <span class="font-mono text-sm text-gray-500">{{ currentProduct.sku }}</span>
          <h1 class="text-3xl font-bold text-gray-900 m-0">{{ currentProduct.title }}</h1>
          <StatusBadge :status="currentProduct.status" />
        </div>
        <div class="flex gap-3">
          <Button
            v-if="currentProduct.shopifyId"
            variant="secondary"
            @click="handleSync"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
              <path d="M3 3v5h5"/>
              <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
              <path d="M16 21h5v-5"/>
            </svg>
            Sync from Shopify
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-8">
        <div class="flex flex-col gap-6">
          <section class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-base font-semibold text-gray-900 mt-0 mb-4">Description</h2>
            <div
              v-if="currentProduct.description"
              class="text-gray-600 leading-relaxed [&_p]:mb-4 [&_p:last-child]:mb-0"
              v-html="sanitizedDescription"
            />
            <p v-else class="text-gray-400 italic">No description available</p>
          </section>

          <section class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-base font-semibold text-gray-900 mt-0 mb-4">Variants</h2>
            <div v-if="currentProduct.variants?.length > 0" class="flex flex-col gap-3">
              <div
                v-for="variant in currentProduct.variants"
                :key="variant.id"
                class="flex justify-between items-center p-3 bg-gray-50 rounded-md"
              >
                <span class="font-mono text-sm">{{ variant.sku }}</span>
                <span class="font-semibold">{{ formatPrice(variant.price) }}</span>
                <span class="text-gray-500 text-sm">Stock: {{ variant.inventory }}</span>
              </div>
            </div>
            <p v-else class="text-gray-400 italic">No variants</p>
          </section>
        </div>

        <aside class="flex flex-col gap-4">
          <div class="bg-white border border-gray-200 rounded-lg p-5">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mt-0 mb-3">Pricing</h3>
            <div class="flex flex-col">
              <span class="text-2xl font-bold text-gray-900">{{ formatPrice(currentProduct.price) }}</span>
            </div>
          </div>

          <div class="bg-white border border-gray-200 rounded-lg p-5">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mt-0 mb-3">Inventory</h3>
            <div class="flex flex-col gap-1">
              <span
                class="text-xl font-semibold"
                :class="currentProduct.inStock ? 'text-gray-900' : 'text-red-500'"
              >
                {{ currentProduct.inventory }} units
              </span>
              <span
                class="text-sm font-medium"
                :class="currentProduct.inStock ? 'text-emerald-500' : 'text-red-500'"
              >
                {{ currentProduct.inStock ? 'In Stock' : 'Out of Stock' }}
              </span>
            </div>
          </div>

          <div class="bg-white border border-gray-200 rounded-lg p-5">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mt-0 mb-3">Shopify</h3>
            <div class="flex flex-col">
              <span v-if="currentProduct.shopifyId" class="font-mono text-sm text-gray-600">
                ID: {{ currentProduct.shopifyId }}
              </span>
              <span v-else class="text-gray-400 italic">Not linked to Shopify</span>
            </div>
          </div>

          <div class="bg-white border border-gray-200 rounded-lg p-5">
            <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mt-0 mb-3">Timestamps</h3>
            <div class="flex flex-col gap-2">
              <div class="flex justify-between text-sm">
                <span class="text-gray-500">Created:</span>
                <span class="text-gray-900">{{ formatDate(currentProduct.createdAt) }}</span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-gray-500">Updated:</span>
                <span class="text-gray-900">{{ formatDate(currentProduct.updatedAt) }}</span>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </template>
  </div>
</template>
