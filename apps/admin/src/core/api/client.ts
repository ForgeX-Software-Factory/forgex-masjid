import { ApiError } from './ApiError'

export interface TokenSource {
  /** Current access token, or null when signed out. */
  getAccessToken(): Promise<string | null>
  /** Force a session refresh; resolves to the new token or null if the session ended. */
  refreshAccessToken(): Promise<string | null>
  /** Called when the API still rejects the identity after one refresh. */
  onSessionExpired(): void
}

type Query = Record<string, string | number | undefined | null>

export interface RequestOptions {
  query?: Query
  body?: unknown
  signal?: AbortSignal
}

export interface ApiClient {
  get<T>(path: string, options?: RequestOptions): Promise<T>
  post<T>(path: string, body?: unknown): Promise<T>
  patch<T>(path: string, body: unknown): Promise<T>
  put<T>(path: string, body: unknown): Promise<T>
  delete<T = void>(path: string): Promise<T>
}

export function createApiClient(baseUrl: string, tokens: TokenSource, fetchImpl: typeof fetch = fetch): ApiClient {
  async function send(method: string, path: string, options: RequestOptions, token: string | null): Promise<Response> {
    const headers: Record<string, string> = { Accept: 'application/json' }
    if (token) headers.Authorization = `Bearer ${token}`
    if (options.body !== undefined) headers['Content-Type'] = 'application/json'

    try {
      return await fetchImpl(buildUrl(baseUrl, path, options.query), {
        method,
        headers,
        body: options.body === undefined ? undefined : JSON.stringify(options.body),
        signal: options.signal,
      })
    } catch (error) {
      if (error instanceof DOMException && error.name === 'AbortError') throw error
      throw ApiError.network()
    }
  }

  async function request<T>(method: string, path: string, options: RequestOptions = {}): Promise<T> {
    const token = await tokens.getAccessToken()
    let response = await send(method, path, options, token)

    // Retry exactly once after a refresh; never loop.
    if (response.status === 401 && token) {
      const refreshed = await tokens.refreshAccessToken()
      if (refreshed) response = await send(method, path, options, refreshed)
      if (response.status === 401) tokens.onSessionExpired()
    }

    if (!response.ok) throw await ApiError.fromResponse(response)
    if (response.status === 204) return undefined as T

    return (await response.json()) as T
  }

  return {
    get: (path, options) => request('GET', path, options),
    post: (path, body) => request('POST', path, { body }),
    patch: (path, body) => request('PATCH', path, { body }),
    put: (path, body) => request('PUT', path, { body }),
    delete: (path) => request('DELETE', path),
  }
}

function buildUrl(baseUrl: string, path: string, query?: Query): string {
  const url = new URL(baseUrl + path)
  for (const [key, value] of Object.entries(query ?? {})) {
    if (value !== undefined && value !== null && value !== '') url.searchParams.set(key, String(value))
  }
  return url.toString()
}
