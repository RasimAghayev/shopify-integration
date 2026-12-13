export interface ApiRequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE' | 'get' | 'post' | 'put' | 'patch' | 'delete'
  body?: Record<string, unknown> | unknown[]
  params?: Record<string, string | number | boolean>
  headers?: Record<string, string>
}

/**
 * Base URL of the backend API, from NUXT_PUBLIC_API_BASE.
 * Throws a clear error instead of silently calling localhost in production.
 */
export function apiBaseUrl(): string {
  const base = useRuntimeConfig().public.apiBase as string | undefined
  if (!base) {
    throw new Error('NUXT_PUBLIC_API_BASE is not configured')
  }
  return base.replace(/\/$/, '')
}

/**
 * Authenticated $fetch wrapper: injects the bearer token (when configured
 * via NUXT_PUBLIC_API_TOKEN) into every request.
 */
export async function apiRequest<T>(path: string, options: ApiRequestOptions = {}): Promise<T> {
  const headers: Record<string, string> = { ...options.headers }
  const token = useRuntimeConfig().public.apiToken as string | undefined
  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  return $fetch<T>(`${apiBaseUrl()}${path}`, { ...options, headers })
}

/**
 * Extract a human-readable message from an unknown thrown value
 * (ofetch FetchError carrying the backend's { error, message, errors } body).
 */
export function extractApiError(e: unknown, fallback: string): string {
  if (e && typeof e === 'object') {
    const err = e as { data?: unknown, message?: unknown, statusMessage?: unknown }

    if (err.data && typeof err.data === 'object') {
      const data = err.data as { message?: unknown, error?: unknown, errors?: unknown }

      if (typeof data.message === 'string' && data.message) {
        return data.message
      }

      if (data.errors && typeof data.errors === 'object') {
        const first = Object.values(data.errors as Record<string, unknown>)[0]
        if (Array.isArray(first) && typeof first[0] === 'string') {
          return first[0]
        }
      }

      if (typeof data.error === 'string' && data.error) {
        return data.error
      }
    }

    if (typeof err.statusMessage === 'string' && err.statusMessage) {
      return err.statusMessage
    }

    if (e instanceof Error && e.message) {
      return e.message
    }
  }

  return fallback
}
