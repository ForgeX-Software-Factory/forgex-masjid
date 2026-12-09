import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../../core/api/ApiError'
import type { Announcement } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fakeApi, mosque, page, renderApp, user } from '../../test/harness'
import { availableTransitions, scheduleLocked } from './transitions'

const MOSQUE = mosque({ my_permissions: ['announcement.publish'] })
const t = ar.announcements

const announcement = (overrides: Partial<Announcement> = {}): Announcement => ({
  id: 'a1',
  mosque_id: MOSQUE.id,
  title: 'درس بعد العشاء',
  body: 'يقام درس في التفسير بعد صلاة العشاء.',
  status: 'draft',
  effective_status: 'draft',
  publish_at: null,
  expires_at: null,
  notify_followers: true,
  notification_dispatched_at: null,
  notifications: { queued: 0, sent: 0, failed: 0 },
  server_time: '2026-12-09T00:00:00+00:00',
  created_at: '2026-12-09T00:00:00+00:00',
  updated_at: '2026-12-09T00:00:00+00:00',
  ...overrides,
})

const pageApi = (current: Announcement, extra: Record<string, (body?: unknown) => unknown> = {}) =>
  fakeApi({
    'GET /me': () => ({ data: user() }),
    [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
    [`GET /admin/announcements/${current.id}`]: () => ({ data: current }),
    ...extra,
  })

describe('announcement administration', () => {
  it('lists announcements and creates one with times in the mosque timezone', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/mosques/${MOSQUE.id}/announcements`]: () => page([announcement()]),
      [`POST /admin/mosques/${MOSQUE.id}/announcements`]: (body) => ({ data: { ...announcement(), ...(body as object) } }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    expect(await screen.findByRole('link', { name: 'درس بعد العشاء' })).toHaveAttribute('href', '/announcements/a1')
    expect(screen.getByText(t.notPublished)).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: t.new }))
    expect(screen.getByLabelText(t.fields.notifyFollowers)).toBeChecked()
    await userEvent.type(screen.getByLabelText(t.fields.title), 'صلاة التراويح')
    await userEvent.type(screen.getByLabelText(t.fields.body), 'تبدأ الساعة التاسعة.')
    await userEvent.type(screen.getByLabelText(t.fields.expiresAt), '2027-02-20T21:00')
    await userEvent.click(screen.getByLabelText(t.fields.notifyFollowers))
    await userEvent.click(screen.getByRole('button', { name: t.create }))

    expect(await screen.findByText(t.created)).toBeInTheDocument()
    // Asia/Riyadh is UTC+3.
    expect(calls.find((call) => call.method === 'POST')?.body).toEqual({
      title: 'صلاة التراويح',
      body: 'تبدأ الساعة التاسعة.',
      publish_at: null,
      expires_at: '2027-02-20T18:00:00Z',
      notify_followers: false,
    })
  })

  it('sends only editable, changed fields once the announcement is visible', async () => {
    const visible = announcement({
      status: 'published',
      effective_status: 'published',
      publish_at: '2026-12-08T09:00:00+00:00',
      expires_at: '2026-12-08T10:00:00+00:00',
    })
    const { api, calls } = pageApi(visible, {
      'PATCH /admin/announcements/a1': (body) => ({ data: { ...visible, ...(body as object) } }),
    })
    renderApp('/announcements/a1', api)

    const title = await screen.findByLabelText(t.fields.title)
    expect(screen.getByLabelText(t.fields.publishAt)).toBeDisabled()
    expect(screen.getByLabelText(t.fields.notifyFollowers)).toBeDisabled()
    expect(screen.getByText(t.lockedHint, { exact: false })).toBeInTheDocument()

    await userEvent.clear(title)
    await userEvent.type(title, 'عنوان جديد')
    await userEvent.click(screen.getByRole('button', { name: ar.save }))

    expect(await screen.findByText(t.saved)).toBeInTheDocument()
    expect(calls.find((call) => call.method === 'PATCH')?.body).toEqual({
      title: 'عنوان جديد',
      body: visible.body,
    })
  })

  it('publishes only after a confirmation that mentions the follower notification', async () => {
    const { api, calls } = pageApi(announcement(), {
      'POST /admin/announcements/a1/publish': () => ({
        data: announcement({
          status: 'published',
          effective_status: 'published',
          publish_at: '2026-12-09T09:00:00+00:00',
          notification_dispatched_at: '2026-12-09T09:00:00+00:00',
          notifications: { queued: 1, sent: 5, failed: 2 },
        }),
      }),
    })
    renderApp('/announcements/a1', api)

    expect(await screen.findByText(t.notifications.pending)).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: t.actions.publish }))
    expect(calls.some((call) => call.path.endsWith('/publish'))).toBe(false)
    expect(screen.getByText(t.confirm.publish('درس بعد العشاء', true))).toBeInTheDocument()

    const buttons = screen.getAllByRole('button', { name: t.actions.publish })
    await userEvent.click(buttons[buttons.length - 1])

    expect(await screen.findByText(t.notifications.counts(5, 2, 1))).toBeInTheDocument()
    expect(screen.getByText(t.notifications.failedHint)).toBeInTheDocument()
    expect(calls.filter((call) => call.path.endsWith('/publish'))).toHaveLength(1)
  })

  it('shows conflicts from the API', async () => {
    const { api } = pageApi(announcement({ status: 'published', effective_status: 'scheduled', publish_at: '2027-01-01T00:00:00Z' }), {
      'POST /admin/announcements/a1/unpublish': () =>
        new ApiError(409, 'ANNOUNCEMENT_ALREADY_VISIBLE', 'A visible announcement cannot return to draft.'),
    })
    renderApp('/announcements/a1', api)

    await userEvent.click(await screen.findByRole('button', { name: t.actions.unpublish }))
    const buttons = screen.getAllByRole('button', { name: t.actions.unpublish })
    await userEvent.click(buttons[buttons.length - 1])

    expect(await screen.findByText(ar.errors.ANNOUNCEMENT_ALREADY_VISIBLE)).toBeInTheDocument()
  })

  it('archived announcements are read-only', async () => {
    const { api } = pageApi(announcement({ status: 'archived', effective_status: 'archived', notify_followers: false }))
    renderApp('/announcements/a1', api)

    expect(await screen.findByText(t.archivedNotice)).toBeInTheDocument()
    expect(await screen.findByLabelText(t.fields.title)).toBeDisabled()
    expect(screen.queryByRole('button', { name: ar.save })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: t.actions.archive })).not.toBeInTheDocument()
    expect(screen.getByText(t.notifications.off)).toBeInTheDocument()
  })

  it('offers transitions by effective status', () => {
    expect(availableTransitions(announcement())).toEqual(['publish', 'archive'])
    expect(availableTransitions(announcement({ effective_status: 'scheduled' }))).toEqual(['unpublish', 'archive'])
    expect(availableTransitions(announcement({ effective_status: 'published' }))).toEqual(['archive'])
    expect(availableTransitions(announcement({ effective_status: 'expired' }))).toEqual(['archive'])
    expect(availableTransitions(announcement({ effective_status: 'archived' }))).toEqual([])
    expect(scheduleLocked(undefined)).toBe(false)
    expect(scheduleLocked(announcement({ effective_status: 'scheduled' }))).toBe(false)
    expect(scheduleLocked(announcement({ effective_status: 'expired' }))).toBe(true)
  })
})
