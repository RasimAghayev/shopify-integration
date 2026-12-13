export interface ApiResponse<T> {
  data: T
  meta?: PaginationMeta
}

export interface PaginationMeta {
  total: number
  page: number
  per_page: number
  last_page: number
}

export interface ApiError {
  error: string
  message: string
  errors?: Record<string, string[]>
}

export interface SyncRequest {
  shopifyId: string
  forceUpdate?: boolean
}

export interface BulkSyncRequest {
  shopifyIds: string[]
  skipDuplicates?: boolean
}

export interface BulkSyncResult {
  success_count: number
  failed_count: number
  skipped_count: number
  total: number
  total_processed: number
  success_rate: number
  errors: Array<{ shopify_id: string, error: string }>
}

export interface UpdateInventoryRequest {
  sku: string
  quantity: number
  reason?: string
}
