<script setup lang="ts">
import Button from "../components/ui/Button.vue";

definePageMeta({
  layout: 'default'
})

const { products, fetchProducts } = useProducts()

const stats = ref({
  totalProducts: 0,
  syncedToday: 0,
  lowStock: 0
})

onMounted(async () => {
  await fetchProducts()
  stats.value.totalProducts = products.value.length
  stats.value.lowStock = products.value.filter(p => p.inventory < 10).length
})
</script>

<template>
  <div class="max-w-5xl">
    <h1 class="text-3xl font-bold text-gray-900 mt-0 mb-8">Dashboard</h1>

    <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-6 mb-12">
      <div class="bg-white border border-gray-200 rounded-lg p-6">
        <h3 class="text-sm font-medium text-gray-500 mt-0 mb-2">Total Products</h3>
        <p class="text-4xl font-bold text-gray-900 m-0">{{ stats.totalProducts }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-lg p-6">
        <h3 class="text-sm font-medium text-gray-500 mt-0 mb-2">Synced Today</h3>
        <p class="text-4xl font-bold text-gray-900 m-0">{{ stats.syncedToday }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-lg p-6">
        <h3 class="text-sm font-medium text-gray-500 mt-0 mb-2">Low Stock</h3>
        <p class="text-4xl font-bold text-amber-500 m-0">{{ stats.lowStock }}</p>
      </div>
    </div>

    <section class="bg-white border border-gray-200 rounded-lg p-6">
      <h2 class="text-lg font-semibold text-gray-900 mt-0 mb-4">Quick Actions</h2>
      <div class="flex gap-4">
        <NuxtLink to="/sync">
          <Button variant="primary">Sync Products</Button>
        </NuxtLink>
        <NuxtLink to="/products">
          <Button variant="secondary">View Products</Button>
        </NuxtLink>
      </div>
    </section>
  </div>
</template>
