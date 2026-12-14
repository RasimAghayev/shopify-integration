<script setup lang="ts">
import type { ProductStatus } from '~/types/product'

interface Props {
  status: ProductStatus | 'syncing' | 'error'
}

const props = defineProps<Props>()

const statusConfig = {
  active: { class: 'bg-emerald-100 text-emerald-800', label: 'Active' },
  draft: { class: 'bg-amber-100 text-amber-800', label: 'Draft' },
  archived: { class: 'bg-gray-200 text-gray-700', label: 'Archived' },
  syncing: { class: 'bg-blue-100 text-blue-800', label: 'Syncing' },
  error: { class: 'bg-red-100 text-red-800', label: 'Error' }
}

const config = computed(() => statusConfig[props.status])
</script>

<template>
  <span :class="['inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full', config.class]">
    {{ config.label }}
  </span>
</template>
