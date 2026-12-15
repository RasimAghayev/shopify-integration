<script setup lang="ts">
const { status, progress, message, hasErrors } = useSync()

const statusText = computed(() => {
  switch (status.value) {
    case 'idle': return 'Ready to sync'
    case 'syncing': return 'Syncing...'
    case 'completed': return 'Sync completed'
    case 'error': return 'Sync failed'
    default: return 'Unknown'
  }
})

const statusClasses = {
  idle: 'border-gray-200 bg-gray-50',
  syncing: 'border-blue-500 bg-blue-50',
  completed: 'border-emerald-500 bg-emerald-50',
  error: 'border-red-500 bg-red-50'
} as const

const statusClass = computed(() => statusClasses[status.value] ?? statusClasses.idle)
</script>

<template>
  <div class="p-4 rounded-lg border" :class="statusClass">
    <div class="flex justify-between items-center">
      <span class="font-semibold text-gray-700">{{ statusText }}</span>
      <span v-if="status === 'syncing'" class="font-mono text-gray-500">
        {{ progress }}%
      </span>
    </div>

    <p v-if="message" class="text-sm text-gray-500 mt-2">{{ message }}</p>

    <div v-if="status === 'syncing'" class="h-2 bg-gray-200 rounded-full overflow-hidden mt-3">
      <div class="h-full bg-blue-500 transition-[width] duration-300" :style="{ width: `${progress}%` }" />
    </div>

    <div v-if="hasErrors" class="mt-2 text-sm text-red-500">
      Errors occurred during sync
    </div>
  </div>
</template>
