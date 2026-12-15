<script setup lang="ts">
import { useId } from 'vue'

interface Props {
  modelValue: string
  type?: 'text' | 'email' | 'password' | 'number'
  placeholder?: string
  label?: string
  error?: string
  disabled?: boolean
  required?: boolean
}

withDefaults(defineProps<Props>(), {
  type: 'text',
  placeholder: '',
  label: undefined,
  error: undefined,
  disabled: false,
  required: false
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

// Stable, SSR-consistent id (Math.random() in a computed differs between
// server render and client hydration).
const inputId = useId()

function handleInput(event: Event) {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
}
</script>

<template>
  <div class="flex flex-col gap-1">
    <label v-if="label" :for="inputId" class="text-sm font-medium text-gray-700">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
    </label>
    <input
      :id="inputId"
      :type="type"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :required="required"
      :class="[
        'px-3 py-2.5 border rounded-md text-sm transition-[border-color,box-shadow] duration-150 focus:outline-none disabled:bg-gray-100 disabled:cursor-not-allowed',
        error
          ? 'border-red-500 focus:ring-[3px] focus:ring-red-500/10'
          : 'border-gray-300 focus:border-blue-600 focus:ring-[3px] focus:ring-blue-600/10',
      ]"
      @input="handleInput"
    >
    <p v-if="error" class="text-xs text-red-500 m-0">{{ error }}</p>
  </div>
</template>
