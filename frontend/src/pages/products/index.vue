<script setup lang="ts">
import type { Product } from '~/types/product'
import Input from "../../components/ui/Input.vue";
import Button from "../../components/ui/Button.vue";

definePageMeta({
  layout: 'default'
})

const router = useRouter()
const { fetchProducts } = useProducts()

const searchQuery = ref('')

function handleView(product: Product) {
  router.push(`/products/${product.sku}`)
}

function handleSync(product: Product) {
  if (!product.shopifyId) return
  router.push(`/sync?shopifyId=${product.shopifyId}`)
}

onMounted(() => {
  fetchProducts()
})
</script>

<template>
  <div class="w-full">
    <header class="flex flex-wrap items-center justify-between gap-4 mb-8">
      <h1 class="text-3xl font-bold text-gray-900 m-0">Products</h1>
      <div class="flex items-center gap-4">
        <Input
          v-model="searchQuery"
          type="text"
          placeholder="Search products..."
          data-testid="search-input"
        />
        <NuxtLink to="/sync">
          <Button>Sync Products</Button>
        </NuxtLink>
      </div>
    </header>

    <ProductList
      @view="handleView"
      @sync="handleSync"
    />
  </div>
</template>
