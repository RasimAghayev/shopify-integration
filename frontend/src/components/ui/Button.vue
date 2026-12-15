<script setup lang="ts">
interface Props {
  variant?: 'primary' | 'secondary' | 'danger' | 'ghost'
  size?: 'sm' | 'md' | 'lg'
  disabled?: boolean
  loading?: boolean
  type?: 'button' | 'submit' | 'reset'
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  size: 'md',
  disabled: false,
  loading: false,
  type: 'button'
})

const emit = defineEmits<{
  click: [event: MouseEvent]
}>()

const variantClasses = {
  primary: 'bg-blue-600 text-white border-transparent enabled:hover:bg-blue-700',
  secondary: 'bg-white text-gray-700 border-gray-300 enabled:hover:bg-gray-50',
  danger: 'bg-red-500 text-white border-transparent enabled:hover:bg-red-600',
  ghost: 'bg-transparent text-gray-500 border-transparent enabled:hover:bg-gray-100'
} as const

const sizeClasses = {
  sm: 'px-3 py-2 text-sm h-8',
  md: 'px-4 py-2.5 text-sm h-10',
  lg: 'px-6 py-3 text-base h-12'
} as const

const classes = computed(() => [
  'inline-flex items-center justify-center gap-2 font-medium rounded-md transition-all duration-150 border',
  props.loading ? 'cursor-wait' : props.disabled ? 'cursor-not-allowed' : 'cursor-pointer',
  (props.disabled || props.loading) && 'opacity-50',
  sizeClasses[props.size],
  variantClasses[props.variant]
])

function handleClick(event: MouseEvent) {
  if (!props.disabled && !props.loading) {
    emit('click', event)
  }
}
</script>

<template>
  <button
    :type="type"
    :class="classes"
    :disabled="disabled || loading"
    @click="handleClick"
  >
    <span v-if="loading" class="animate-spin">...</span>
    <slot />
  </button>
</template>
