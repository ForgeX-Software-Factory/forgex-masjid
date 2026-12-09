import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../../core/api/ApiError'
import type { AdminSeason, KhatmahPlan } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fakeApi, mosque, page, renderApp, user } from '../../test/harness'

const MOSQUE = mosque()

const season = (overrides: Partial<AdminSeason> = {}): AdminSeason => ({
  id: '33333333-3333-4333-8333-333333333333',
  mosque_id: MOSQUE.id,
  label: 'رمضان 1448',
  hijri_year: 1448,
  start_date: '2027-02-08',
  end_date: '2027-03-09',
  timezone: 'Asia/Riyadh',
  status: 'draft',
  day_count: 30,
  today: { date: '2026-12-09', day_number: null },
  created_at: '2026-12-09T00:00:00Z',
  updated_at: '2026-12-09T00:00:00Z',
  plans: [],
  ...overrides,
})

const SEASON = season()

const plan = (overrides: Partial<KhatmahPlan> = {}): KhatmahPlan => ({
  id: '44444444-4444-4444-8444-444444444444',
  season_id: SEASON.id,
  name: 'ختمة التراويح',
  description: null,
  status: 'draft',
  published_at: null,
  created_at: '2026-12-09T00:00:00Z',
  updated_at: '2026-12-09T00:00:00Z',
  season: SEASON,
  items: [
    {
      id: 'i1',
      day_number: 1,
      schedule_date: '2027-02-08',
      prayer_slot: 'isha',
      display_order: 0,
      juz_start: 1,
      juz_end: 1,
      reading_reference: null,
      notes: null,
    },
  ],
  ...overrides,
})

const PLAN = plan()

describe('Ramadan administration', () => {
  it('lists seasons on the mosque page and creates one with the mosque timezone', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/mosques/${MOSQUE.id}/members`]: () => page([]),
      [`GET /admin/mosques/${MOSQUE.id}/seasons`]: () => page([SEASON]),
      [`POST /admin/mosques/${MOSQUE.id}/seasons`]: (body) => ({ data: { ...SEASON, ...(body as object) } }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    expect(await screen.findByRole('link', { name: SEASON.label })).toHaveAttribute('href', `/seasons/${SEASON.id}`)

    await userEvent.click(screen.getByRole('button', { name: ar.ramadan.newSeason }))
    await userEvent.type(screen.getByLabelText(ar.ramadan.label), 'رمضان 1449')
    await userEvent.type(screen.getByLabelText(ar.ramadan.startDate), '2028-01-28')
    await userEvent.type(screen.getByLabelText(ar.ramadan.endDate), '2028-02-26')
    await userEvent.click(screen.getByRole('button', { name: ar.ramadan.create }))

    expect(await screen.findByText(ar.ramadan.created)).toBeInTheDocument()
    const post = calls.find((call) => call.method === 'POST')
    expect(post?.body).toMatchObject({ label: 'رمضان 1449', start_date: '2028-01-28', end_date: '2028-02-26', timezone: 'Asia/Riyadh' })
  })

  it('publishes a season only after confirmation', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/seasons/${SEASON.id}`]: () => ({ data: SEASON }),
      [`PATCH /admin/seasons/${SEASON.id}`]: (body) => ({ data: { ...SEASON, ...(body as object) } }),
    })
    renderApp(`/seasons/${SEASON.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.ramadan.publishSeason }))
    expect(calls.some((call) => call.method === 'PATCH')).toBe(false)

    const dialog = screen.getByRole('dialog')
    await userEvent.click(within(dialog).getByRole('button', { name: ar.ramadan.publishSeason }))

    expect(await screen.findByText(ar.ramadan.seasonSaved)).toBeInTheDocument()
    expect(calls.find((call) => call.method === 'PATCH')?.body).toEqual({ status: 'published' })
  })

  it('offers overlap approval to platform admins after SEASON_OVERLAP', async () => {
    let attempts = 0
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user({ is_platform_admin: true }) }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/seasons/${SEASON.id}`]: () => ({ data: SEASON }),
      [`PATCH /admin/seasons/${SEASON.id}`]: (body) =>
        ++attempts === 1 ? new ApiError(409, 'SEASON_OVERLAP', 'overlap') : { data: { ...SEASON, status: 'published' }, body },
    })
    renderApp(`/seasons/${SEASON.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.ramadan.publishSeason }))
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: ar.ramadan.publishSeason }))
    await userEvent.click(await screen.findByRole('button', { name: ar.ramadan.approveOverlap }))
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: ar.ramadan.publishSeason }))

    expect(await screen.findByText(ar.ramadan.seasonSaved)).toBeInTheDocument()
    expect(calls.filter((call) => call.method === 'PATCH').map((call) => call.body)).toEqual([
      { status: 'published' },
      { status: 'published', allow_overlap: true },
    ])
  })

  it('shows archived seasons as read-only history', async () => {
    const archived = season({ status: 'archived', plans: [plan({ status: 'archived', items: undefined, season: undefined })] })
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/seasons/${SEASON.id}`]: () => ({ data: archived }),
    })
    renderApp(`/seasons/${SEASON.id}`, api)

    expect(await screen.findByText(ar.ramadan.archivedNotice)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: PLAN.name })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: ar.ramadan.newPlan })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: ar.ramadan.archiveSeason })).not.toBeInTheDocument()
  })

  it('saves the whole schedule with PUT and maps row errors from the API', async () => {
    let saves = 0
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/khatmah-plans/${PLAN.id}`]: () => ({ data: PLAN }),
      [`PUT /admin/khatmah-plans/${PLAN.id}/schedule`]: () =>
        ++saves === 1
          ? new ApiError(422, 'VALIDATION_FAILED', 'invalid', { 'items.1.juz_end': ['يجب ألا يقل عن بداية الجزء.'] })
          : { data: PLAN },
    })
    renderApp(`/khatmah-plans/${PLAN.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.ramadan.addDay }))
    const day2 = `${ar.ramadan.dayN(2)} (#2)`
    await userEvent.type(screen.getByLabelText(`${ar.ramadan.juzStart} — ${day2}`), '3')
    await userEvent.type(screen.getByLabelText(`${ar.ramadan.juzEnd} — ${day2}`), '2')
    await userEvent.selectOptions(screen.getByLabelText(`${ar.ramadan.prayer} — ${day2}`), 'isha')
    await userEvent.click(screen.getByRole('button', { name: ar.ramadan.saveSchedule }))

    expect(await screen.findByText('يجب ألا يقل عن بداية الجزء.')).toBeInTheDocument()
    expect(screen.getByLabelText(`${ar.ramadan.juzEnd} — ${day2}`)).toHaveAttribute('aria-invalid', 'true')
    expect(calls.find((call) => call.method === 'PUT')?.body).toEqual({
      items: [
        { day_number: 1, prayer_slot: 'isha', display_order: 0, juz_start: 1, juz_end: 1, reading_reference: null, notes: null },
        { day_number: 2, prayer_slot: 'isha', display_order: 0, juz_start: 3, juz_end: 2, reading_reference: null, notes: null },
      ],
    })

    await userEvent.clear(screen.getByLabelText(`${ar.ramadan.juzEnd} — ${day2}`))
    await userEvent.type(screen.getByLabelText(`${ar.ramadan.juzEnd} — ${day2}`), '4')
    await userEvent.click(screen.getByRole('button', { name: ar.ramadan.saveSchedule }))
    expect(await screen.findByText(ar.ramadan.scheduleSaved)).toBeInTheDocument()
  })

  it('confirms before publishing a plan and locks the editor once published', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/khatmah-plans/${PLAN.id}`]: () => ({ data: PLAN }),
      [`POST /admin/khatmah-plans/${PLAN.id}/publish`]: () => ({ data: { ...PLAN, status: 'published' } }),
    })
    renderApp(`/khatmah-plans/${PLAN.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.ramadan.publishPlan }))
    expect(calls.some((call) => call.method === 'POST')).toBe(false)
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: ar.ramadan.publishPlan }))

    expect(await screen.findByText(ar.ramadan.publishedLockedHint)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: ar.ramadan.unpublishPlan })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: ar.ramadan.saveSchedule })).not.toBeInTheDocument()
    expect(screen.getByLabelText(`${ar.ramadan.juzStart} — ${ar.ramadan.dayN(1)} (#1)`)).toBeDisabled()
  })

  it('previews the schedule as juz references grouped by day', async () => {
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/khatmah-plans/${PLAN.id}`]: () => ({ data: PLAN }),
    })
    renderApp(`/khatmah-plans/${PLAN.id}`, api)

    await userEvent.click(await screen.findByRole('tab', { name: ar.ramadan.preview }))
    expect(screen.getByText(ar.ramadan.previewNotPublic)).toBeInTheDocument()
    expect(screen.getByText('الجزء 1')).toBeInTheDocument()
    expect(screen.getByText(new RegExp(ar.ramadan.prayers.isha))).toBeInTheDocument()
  })
})
