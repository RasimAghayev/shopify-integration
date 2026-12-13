// @ts-check
import { createConfigForNuxt } from '@nuxt/eslint-config/flat'

export default createConfigForNuxt({
  features: {
    tooling: true,
    stylistic: false
  }
}).append({
  rules: {
    'vue/multi-word-component-names': 'off',
    // v-html is used exactly once, on DOMPurify-sanitized output (product
    // detail page). Keep the sanitizer mandatory there.
    'vue/no-v-html': 'off'
  }
})
