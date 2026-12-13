import { defineStore } from 'pinia'
import type { Product, ProductFilters } from '~/types/product'
import type { PaginationMeta, ApiResponse } from '~/types/api'
import { apiRequest, extractApiError } from '~/utils/api'

interface ProductState {
  products: Product[]
  currentProduct: Product | null
  loading: boolean
  error: string | null
  pagination: PaginationMeta | null
  filters: ProductFilters
}

export const useProductStore = defineStore('product', {
  state: (): ProductState => ({
    products: [],
    currentProduct: null,
    loading: false,
    error: null,
    pagination: null,
    filters: {}
  }),

  getters: {
    filteredProducts: (state): Product[] => {
      let result = state.products

      if (state.filters.search) {
        const search = state.filters.search.toLowerCase()
        result = result.filter(p =>
          p.sku.toLowerCase().includes(search) ||
          p.title.toLowerCase().includes(search)
        )
      }

      if (state.filters.status) {
        result = result.filter(p => p.status === state.filters.status)
      }

      if (state.filters.inStock !== undefined) {
        result = result.filter(p => p.inStock === state.filters.inStock)
      }

      return result
    },

    totalProducts: (state): number => state.pagination?.total ?? 0,

    hasProducts: (state): boolean => state.products.length > 0
  },

  actions: {
    async fetchProducts(page = 1, perPage = 10) {
      this.loading = true
      this.error = null

      try {
        const response = await apiRequest<ApiResponse<Product[]>>('/v1/products', {
          params: { page, per_page: perPage }
        })

        this.products = response.data
        this.pagination = response.meta ?? null
      } catch (e) {
        this.error = extractApiError(e, 'Failed to fetch products')
        console.error(e)
      } finally {
        this.loading = false
      }
    },

    async fetchProduct(sku: string) {
      this.loading = true
      this.error = null

      try {
        const response = await apiRequest<{ data: Product }>(
          `/v1/products/${encodeURIComponent(sku)}`
        )

        this.currentProduct = response.data
      } catch (e) {
        this.error = extractApiError(e, 'Failed to fetch product')
        console.error(e)
      } finally {
        this.loading = false
      }
    },

    // Sync operations live in the sync store (useSyncStore) — single owner.

    async deleteProduct(sku: string) {
      try {
        await apiRequest(`/v1/products/${encodeURIComponent(sku)}`, {
          method: 'DELETE'
        })

        this.products = this.products.filter(p => p.sku !== sku)
      } catch (e) {
        this.error = extractApiError(e, 'Failed to delete product')
        throw e
      }
    },

    setFilters(filters: ProductFilters) {
      this.filters = { ...this.filters, ...filters }
    },

    clearFilters() {
      this.filters = {}
    },

    clearError() {
      this.error = null
    }
  }
})
