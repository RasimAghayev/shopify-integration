<script setup lang="ts">
import SyncStatus from "../../components/sync/SyncStatus.vue";
import Input from "../../components/ui/Input.vue";
import Button from "../../components/ui/Button.vue";
import Modal from "../../components/ui/Modal.vue";
import { isValidShopifyId } from '~/utils/validators'

definePageMeta({
  layout: 'default'
})

const { isSyncing, syncProduct, syncBulk, reset } = useSync()

const shopifyId = ref('')
const showBulkModal = ref(false)
const bulkIds = ref('')

const isValidId = computed(() => isValidShopifyId(shopifyId.value))

async function handleSingleSync() {
  if (!shopifyId.value.trim()) return

  try {
    await syncProduct(shopifyId.value.trim())
    shopifyId.value = ''
  } catch (e) {
    console.error(e)
  }
}

async function handleBulkSync() {
  const ids = [...new Set(
    bulkIds.value
      .split('\n')
      .map(id => id.trim())
      .filter(id => isValidShopifyId(id))
  )]

  if (ids.length === 0) return

  try {
    await syncBulk(ids)
    showBulkModal.value = false
    bulkIds.value = ''
  } catch (e) {
    console.error(e)
  }
}

onMounted(() => {
  const route = useRoute()
  if (route.query.shopifyId) {
    shopifyId.value = route.query.shopifyId as string
  }
})

onUnmounted(() => {
  reset()
})
</script>

<template>
  <div class="max-w-2xl">
    <h1 class="text-3xl font-bold text-gray-900 mt-0 mb-8">Product Sync</h1>

    <SyncStatus />

    <section class="bg-white border border-gray-200 rounded-lg p-6 mt-6">
      <h2 class="text-lg font-semibold text-gray-900 mt-0 mb-2">Single Product Sync</h2>
      <p class="text-gray-500 text-sm mt-0 mb-4">
        Enter a Shopify product ID to sync a single product.
      </p>
      <div class="flex gap-3">
        <Input
          v-model="shopifyId"
          type="text"
          placeholder="Enter Shopify Product ID"
          data-testid="shopify-id-input"
          :disabled="isSyncing"
        />
        <Button
          :loading="isSyncing"
          :disabled="!isValidId"
          data-testid="sync-submit"
          @click="handleSingleSync"
        >
          Sync Product
        </Button>
      </div>
    </section>

    <section class="bg-white border border-gray-200 rounded-lg p-6 mt-6">
      <h2 class="text-lg font-semibold text-gray-900 mt-0 mb-2">Bulk Sync</h2>
      <p class="text-gray-500 text-sm mt-0 mb-4">
        Sync multiple products from your Shopify store at once.
      </p>
      <Button
        variant="secondary"
        :disabled="isSyncing"
        data-testid="sync-button"
        @click="showBulkModal = true"
      >
        Start Bulk Sync
      </Button>
    </section>

    <Modal
      :open="showBulkModal"
      title="Bulk Product Sync"
      size="md"
      @close="showBulkModal = false"
    >
      <p>Enter Shopify product IDs (one per line):</p>
      <textarea
        v-model="bulkIds"
        class="w-full p-3 border border-gray-300 rounded-md font-mono text-sm resize-y mt-4 focus:outline-none focus:border-blue-600 focus:ring-[3px] focus:ring-blue-600/10"
        placeholder="123456789&#10;987654321&#10;..."
        rows="6"
      />

      <template #footer>
        <Button variant="ghost" @click="showBulkModal = false">
          Cancel
        </Button>
        <Button :loading="isSyncing" @click="handleBulkSync">
          Start Sync
        </Button>
      </template>
    </Modal>
  </div>
</template>

