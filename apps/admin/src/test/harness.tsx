import { render } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { vi } from 'vitest'
import { AppProviders } from '../app/AppProviders'
import { createQueryClient } from '../app/queryClient'
import { routes } from '../app/routes'
import { ApiError } from '../core/api/ApiError'
import type { ApiClient } from '../core/api/client'
import type { AdminMosque, CurrentUser } from '../core/api/types'
import type { AuthGateway, AuthSession } from '../core/auth/AuthGateway'

type Handler = (body?: unknown) => unknown

/** Fake API keyed by "METHOD /path"; throws ApiError results, returns others. */
export function fakeApi(handlers: Record<string, Handler>) {
  const calls: { method: string; path: string; body?: unknown }[] = []
  const call = async (method: string, path: string, body?: unknown) => {
    calls.push({ method, path, body })
    const handler = handlers[`${method} ${path}`]
    if (!handler) throw new ApiError(404, 'NOT_FOUND', `No fake for ${method} ${path}`)
    const result = handler(body)
    if (result instanceof ApiError) throw result
    return result
  }
  const api: ApiClient = {
    get: (path) => call('GET', path) as never,
    post: (path, body) => call('POST', path, body) as never,
    patch: (path, body) => call('PATCH', path, body) as never,
    put: (path, body) => call('PUT', path, body) as never,
    delete: (path) => call('DELETE', path) as never,
  }
  return { api, calls }
}

export function fakeAuth(session: AuthSession | null = { accessToken: 'token', email: 'admin@example.test' }): AuthGateway {
  return {
    getSession: vi.fn(async () => session),
    refreshSession: vi.fn(async () => session),
    onSessionChange: vi.fn(() => () => {}),
    signInWithPassword: vi.fn(async () => ({ error: null })),
    signOut: vi.fn(async () => {}),
  }
}

export function renderApp(path: string, api: ApiClient, auth: AuthGateway = fakeAuth()) {
  const queryClient = createQueryClient()
  queryClient.setDefaultOptions({ queries: { retry: false } })
  const router = createMemoryRouter(routes, { initialEntries: [path] })
  return render(
    <AppProviders services={{ api, auth }} queryClient={queryClient}>
      <RouterProvider router={router} />
    </AppProviders>,
  )
}

export const user = (overrides: Partial<CurrentUser> = {}): CurrentUser => ({
  id: '11111111-1111-4111-8111-111111111111',
  display_name: 'مستخدم',
  preferred_locale: 'ar',
  is_platform_admin: false,
  ...overrides,
})

export const mosque = (overrides: Partial<AdminMosque> = {}): AdminMosque => ({
  id: '22222222-2222-4222-8222-222222222222',
  slug: 'al-noor',
  name: 'مسجد النور',
  description: null,
  address_text: null,
  city: 'الرياض',
  country_code: 'SA',
  latitude: null,
  longitude: null,
  timezone: 'Asia/Riyadh',
  public_phone: null,
  share_url: 'https://masjid.example/m/al-noor',
  status: 'active',
  created_at: '2026-12-09T00:00:00Z',
  updated_at: '2026-12-09T00:00:00Z',
  my_permissions: ['announcement.publish', 'competition.manage', 'khatmah.manage', 'members.manage', 'mosque.update'],
  ...overrides,
})

export const page = <T,>(data: T[]) => ({ data, meta: { current_page: 1, last_page: 1, per_page: 20, total: data.length } })
