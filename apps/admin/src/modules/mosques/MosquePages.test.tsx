import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../../core/api/ApiError'
import { ar } from '../../core/localization/ar'
import { fakeApi, fakeAuth, mosque, page, renderApp, user } from '../../test/harness'

const MOSQUE = mosque()

describe('mosque administration pages', () => {
  it('redirects signed-out users to sign in', async () => {
    renderApp('/mosques', fakeApi({}).api, fakeAuth(null))
    expect(await screen.findByRole('heading', { name: ar.signIn.title })).toBeInTheDocument()
  })

  it('lists managed mosques and hides creation from non-platform staff', async () => {
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      'GET /admin/mosques': () => page([MOSQUE]),
    })
    renderApp('/mosques', api)

    expect(await screen.findByRole('link', { name: MOSQUE.name })).toHaveAttribute('href', `/mosques/${MOSQUE.id}`)
    expect(screen.queryByRole('link', { name: ar.mosques.new })).not.toBeInTheDocument()
  })

  it('offers a skip link to the main content as the first focus stop', async () => {
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      'GET /admin/mosques': () => page([MOSQUE]),
    })
    renderApp('/mosques', api)
    await screen.findByRole('link', { name: MOSQUE.name })

    await userEvent.tab()
    const skip = screen.getByRole('link', { name: ar.skipToContent })
    expect(skip).toHaveFocus()
    expect(skip).toHaveAttribute('href', '#main')
    expect(screen.getByRole('main')).toHaveAttribute('id', 'main')
  })

  it('offers mosque creation to platform admins', async () => {
    const { api } = fakeApi({
      'GET /me': () => ({ data: user({ is_platform_admin: true }) }),
      'GET /admin/mosques': () => page([]),
    })
    renderApp('/mosques', api)

    expect(await screen.findByRole('link', { name: ar.mosques.new })).toBeInTheDocument()
    expect(screen.getByText(ar.mosques.empty)).toBeInTheDocument()
  })

  it('shows a forbidden message distinct from session expiry', async () => {
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => new ApiError(403, 'FORBIDDEN', 'no'),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    expect(await screen.findByText(ar.errors.forbidden)).toBeInTheDocument()
  })

  it('renders read-only profile without member management for a content manager', async () => {
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({
        data: { ...MOSQUE, my_permissions: ['announcement.publish', 'competition.manage', 'khatmah.manage'] },
      }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    expect(await screen.findByRole('heading', { level: 1, name: MOSQUE.name })).toBeInTheDocument()
    expect(screen.getByText(ar.mosques.readOnly)).toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: ar.members.title })).not.toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: ar.mosques.statusSection })).not.toBeInTheDocument()
  })

  it('saves profile edits for a mosque admin', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/mosques/${MOSQUE.id}/members`]: () => page([]),
      [`PATCH /admin/mosques/${MOSQUE.id}`]: (body) => ({ data: { ...MOSQUE, ...(body as object) } }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    const city = await screen.findByLabelText(ar.fields.city)
    await userEvent.clear(city)
    await userEvent.type(city, 'مكة')
    await userEvent.click(screen.getByRole('button', { name: ar.save }))

    expect(await screen.findByText(ar.mosques.saved)).toBeInTheDocument()
    const patch = calls.find((call) => call.method === 'PATCH')
    expect(patch?.body).toMatchObject({ city: 'مكة' })
    expect(patch?.body).not.toHaveProperty('status')
  })

  it('requires confirmation before a platform admin suspends a mosque', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user({ is_platform_admin: true }) }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/mosques/${MOSQUE.id}/members`]: () => page([]),
      [`PATCH /admin/mosques/${MOSQUE.id}`]: () => ({ data: { ...MOSQUE, status: 'suspended' } }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.mosques.statusAction.suspended }))
    expect(calls.some((call) => call.method === 'PATCH')).toBe(false)

    const dialog = screen.getByRole('dialog')
    await userEvent.click(within(dialog).getByRole('button', { name: ar.mosques.statusAction.suspended }))

    await waitFor(() => expect(calls.find((call) => call.method === 'PATCH')?.body).toEqual({ status: 'suspended' }))
  })
})
