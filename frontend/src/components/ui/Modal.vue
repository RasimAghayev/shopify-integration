<script setup lang="ts">
interface Props {
  open: boolean
  title: string
  size?: 'sm' | 'md' | 'lg'
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md'
})

const emit = defineEmits<{
  close: []
}>()

function handleOverlayClick() {
  emit('close')
}

function handleEscape(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    emit('close')
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleEscape)
  if (import.meta.client) {
    document.body.style.overflow = ''
  }
})

watch(() => props.open, (isOpen) => {
  if (!import.meta.client) return
  document.body.style.overflow = isOpen ? 'hidden' : ''
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-200"
      leave-to-class="opacity-0"
    >
      <div
        v-if="open"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        @click.self="handleOverlayClick"
      >
        <div
          :class="[
            'bg-white rounded-lg shadow-2xl max-h-[90vh] flex flex-col',
            size === 'sm' ? 'w-96' : size === 'lg' ? 'w-[48rem]' : 'w-[32rem]',
          ]"
        >
          <header class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900 m-0">{{ title }}</h2>
            <button
              class="bg-transparent border-none text-2xl text-gray-500 cursor-pointer p-0 leading-none hover:text-gray-700"
              @click="emit('close')"
            >
              &times;
            </button>
          </header>
          <div class="p-6 overflow-y-auto">
            <slot />
          </div>
          <footer
            v-if="$slots.footer"
            class="flex justify-end gap-3 px-6 py-4 border-t border-gray-200"
          >
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
