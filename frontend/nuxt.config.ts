import tailwindcss from '@tailwindcss/vite'

export default defineNuxtConfig({
  devtools: { enabled: true },

  srcDir: 'src',

  modules: [
    '@pinia/nuxt'
  ],

  runtimeConfig: {
    public: {
      // No localhost fallback: fail fast (see utils/api.ts) when unset.
      // Set NUXT_PUBLIC_API_BASE in the environment (see .env.example).
      apiBase: process.env.NUXT_PUBLIC_API_BASE || '',
      // Bearer token for the admin API (NUXT_PUBLIC_API_TOKEN). This is a
      // public runtime value by design for this internal admin UI; keep the
      // deployment internal and rotate the token via the backend env.
      apiToken: process.env.NUXT_PUBLIC_API_TOKEN || ''
    }
  },

  typescript: {
    strict: true,
    typeCheck: true
  },

  vite: {
    plugins: [tailwindcss()]
  },

  components: {
    dirs: [
      '~/components/ui',
      '~/components/products',
      '~/components/sync',
      '~/components'
    ]
  },

  imports: {
    dirs: [
      'composables',
      'stores',
      'utils'
    ]
  },

  app: {
    head: {
      title: 'Shopify Integration',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' }
      ]
    }
  },

  css: ['~/assets/css/main.css'],

  compatibilityDate: '2024-01-01'
})
