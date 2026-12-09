import { describe, expect, it, vi } from 'vitest'
import { ApiError } from './ApiError'
import { createApiClient, type TokenSource } from './client'

const json = (status: number, body: unknown) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

function tokens(overrides: Partial<TokenSource> = {}): TokenSource {
  return {
    getAccessToken: vi.fn(async () => 'old-token'),
    refreshAccessToken: vi.fn(async () => 'new-token'),
    onSessionExpired: vi.fn(),
    ...overrides,
  }
}

describe('createApiClient', () => {
  it('attaches the bearer token and drops empty query values', async () => {
    const fetchMock = vi.fn(async () => json(200, { data: [] }))
    const client = createApiClient('https://api.test/api/v1', tokens(), fetchMock)

    await client.get('/admin/mosques', { query: { search: 'نور', status: '', page: 2 } })

    const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit]
    expect(url).toBe('https://api.test/api/v1/admin/mosques?search=%D9%86%D9%88%D8%B1&page=2')
    expect((init.headers as Record<string, string>).Authorization).toBe('Bearer old-token')
  })

  it('refreshes once on 401 and retries with the new token', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(401, { error: { code: 'UNAUTHENTICATED', message: 'x', details: {} } }))
      .mockResolvedValueOnce(json(200, { data: { id: '1' } }))
    const source = tokens()
    const client = createApiClient('https://api.test', source, fetchMock)

    await expect(client.get('/me')).resolves.toEqual({ data: { id: '1' } })
    expect(source.refreshAccessToken).toHaveBeenCalledTimes(1)
    expect((fetchMock.mock.calls[1][1] as RequestInit).headers).toMatchObject({ Authorization: 'Bearer new-token' })
    expect(source.onSessionExpired).not.toHaveBeenCalled()
  })

  it('does not loop when the retried request is still unauthorized', async () => {
    const unauthorized = () => json(401, { error: { code: 'UNAUTHENTICATED', message: 'x', details: {} } })
    const fetchMock = vi.fn(async () => unauthorized())
    const source = tokens()
    const client = createApiClient('https://api.test', source, fetchMock)

    await expect(client.get('/me')).rejects.toMatchObject({ status: 401, code: 'UNAUTHENTICATED' })
    expect(fetchMock).toHaveBeenCalledTimes(2)
    expect(source.onSessionExpired).toHaveBeenCalledTimes(1)
  })

  it('does not attempt a refresh for anonymous requests', async () => {
    const fetchMock = vi.fn(async () => json(401, { error: { code: 'UNAUTHENTICATED', message: 'x', details: {} } }))
    const source = tokens({ getAccessToken: vi.fn(async () => null) })
    const client = createApiClient('https://api.test', source, fetchMock)

    await expect(client.get('/me')).rejects.toBeInstanceOf(ApiError)
    expect(source.refreshAccessToken).not.toHaveBeenCalled()
  })

  it('parses validation errors and reports network failures', async () => {
    const client = createApiClient(
      'https://api.test',
      tokens(),
      vi.fn(async () => json(422, { error: { code: 'VALIDATION_ERROR', message: 'bad', details: { name: ['required'] } } })),
    )
    await expect(client.post('/admin/mosques', {})).rejects.toMatchObject({ status: 422, details: { name: ['required'] } })

    const offline = createApiClient('https://api.test', tokens(), vi.fn(async () => Promise.reject(new TypeError('offline'))))
    await expect(offline.get('/me')).rejects.toMatchObject({ status: 0, code: 'NETWORK_ERROR' })
  })

  it('returns undefined for 204 responses', async () => {
    const client = createApiClient('https://api.test', tokens(), vi.fn(async () => new Response(null, { status: 204 })))
    await expect(client.delete('/mosques/1/follow')).resolves.toBeUndefined()
  })
})
