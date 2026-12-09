import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../../core/api/ApiError'
import type { MosqueMember } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fakeApi, mosque, page, renderApp, user } from '../../test/harness'

const MOSQUE = mosque()
const ME = user()
const member = (overrides: Partial<MosqueMember>): MosqueMember => ({
  id: 'm-1',
  status: 'active',
  role: { code: 'content_manager', name: 'Content manager' },
  user: { id: 'u-2', display_name: 'الإمام' },
  created_at: '2026-12-09T00:00:00Z',
  updated_at: '2026-12-09T00:00:00Z',
  ...overrides,
})

function setup(extra: Record<string, (body?: unknown) => unknown> = {}) {
  return fakeApi({
    'GET /me': () => ({ data: ME }),
    [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
    [`GET /admin/mosques/${MOSQUE.id}/members`]: () =>
      page([member({ id: 'self', user: { id: ME.id, display_name: 'أنا' }, role: { code: 'mosque_admin', name: 'Admin' } }), member({})]),
    ...extra,
  })
}

describe('MembersPanel', () => {
  it('does not offer to revoke your own membership', async () => {
    renderApp(`/mosques/${MOSQUE.id}`, setup().api)

    const list = await screen.findByRole('list')
    const items = within(list).getAllByRole('listitem')
    expect(within(items[0]).queryByRole('button')).not.toBeInTheDocument()
    expect(within(items[1]).getByRole('button', { name: ar.members.revoke })).toBeInTheDocument()
  })

  it('revokes another member only after confirmation', async () => {
    const { api, calls } = setup({
      [`PATCH /admin/mosques/${MOSQUE.id}/members/m-1`]: () => ({ data: member({ status: 'revoked' }) }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.members.revoke }))
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: ar.members.revoke }))

    await waitFor(() =>
      expect(calls.find((call) => call.method === 'PATCH')).toMatchObject({
        path: `/admin/mosques/${MOSQUE.id}/members/m-1`,
        body: { status: 'revoked' },
      }),
    )
  })

  it('assigns a member by profile id and shows server field errors', async () => {
    const { api, calls } = setup({
      [`POST /admin/mosques/${MOSQUE.id}/members`]: () =>
        new ApiError(422, 'VALIDATION_ERROR', 'bad', { user_profile_id: ['The selected user profile id is invalid.'] }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    await userEvent.type(await screen.findByLabelText(ar.members.profileId), 'not-a-real-id')
    await userEvent.selectOptions(screen.getByLabelText(ar.members.role), 'mosque_admin')
    await userEvent.click(screen.getByRole('button', { name: ar.members.add }))

    expect(await screen.findByText('The selected user profile id is invalid.')).toBeInTheDocument()
    expect(calls.find((call) => call.method === 'POST')?.body).toEqual({
      user_profile_id: 'not-a-real-id',
      role_code: 'mosque_admin',
    })
  })
})
