<script setup lang="ts">
</script>

<template>
  <div class="min-h-screen flex flex-col bg-gray-50">
    <header class="bg-white border-b border-gray-200 px-6">
      <nav class="flex items-center justify-between h-16 max-w-7xl mx-auto">
        <NuxtLink to="/" class="text-xl font-bold text-gray-900 no-underline">Shopify Integration</NuxtLink>
        <ul class="flex gap-8 list-none m-0 p-0">
          <li>
            <NuxtLink
              to="/products"
              class="text-gray-500 no-underline font-medium transition-colors duration-150 hover:text-blue-600 [&.router-link-active]:text-blue-600"
            >
              Products
            </NuxtLink>
          </li>
          <li>
            <NuxtLink
              to="/sync"
              class="text-gray-500 no-underline font-medium transition-colors duration-150 hover:text-blue-600 [&.router-link-active]:text-blue-600"
            >
              Sync
            </NuxtLink>
          </li>
        </ul>
      </nav>
    </header>

    <main class="flex-1 p-8 max-w-7xl mx-auto w-full">
      <slot />
    </main>

    <footer class="bg-white border-t border-gray-200 p-6 text-center">
      <p class="m-0 text-gray-500 text-sm">Shopify Integration System</p>
    </footer>
  </div>
</template>
