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
      ayah_range: null,
      reading_reference: null,
      notes: null,
    },
  ],
  ...overrides,
})

const SURAHS = [
  { number: 1, name: 'سُورَةُ ٱلْفَاتِحَةِ', ayah_count: 7, revelation: 'meccan' },
  { number: 2, name: 'سُورَةُ البَقَرَةِ', ayah_count: 286, revelation: 'medinan' },
  { number: 3, name: 'سُورَةُ آلِ عِمۡرَانَ', ayah_count: 200, revelation: 'medinan' },
  ...Array.from({ length: 111 }, (_, i) => ({ number: i + 4, name: `سورة ${i + 4}`, ayah_count: 10, revelation: 'meccan' })),
]

const BAQARAH_RANGE = { start: { surah: 2, ayah: 142, surah_name: 'سُورَةُ البَقَرَةِ', revelation: 'medinan' as const }, end: { surah: 2, ayah: 252, surah_name: 'سُورَةُ البَقَرَةِ', revelation: 'medinan' as const }, ayah_count: 111 }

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
        { day_number: 1, prayer_slot: 'isha', display_order: 0, juz_start: 1, juz_end: 1, ayah_start: null, ayah_end: null, reading_reference: null, notes: null },
        { day_number: 2, prayer_slot: 'isha', display_order: 0, juz_start: 3, juz_end: 2, ayah_start: null, ayah_end: null, reading_reference: null, notes: null },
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

  it('picks exact ayah ranges by surah and ayah and maps ayah errors', async () => {
    let saves = 0
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      'GET /quran/surahs': () => ({ data: SURAHS }),
      [`GET /admin/khatmah-plans/${PLAN.id}`]: () => ({ data: PLAN }),
      [`PUT /admin/khatmah-plans/${PLAN.id}/schedule`]: () =>
        ++saves === 1 ? new ApiError(422, 'VALIDATION_FAILED', 'invalid', { 'items.1.ayah_end.ayah': ['Surah 2 has 286 ayahs.'] }) : { data: PLAN },
    })
    renderApp(`/khatmah-plans/${PLAN.id}`, api)

    await userEvent.click(await screen.findByRole('button', { name: ar.ramadan.addDay }))
    const day2 = `${ar.ramadan.dayN(2)} (#2)`
    const from = (part: string) => screen.getByLabelText(`${ar.ramadan.ayahFrom} — ${part} — ${day2}`)
    const to = (part: string) => screen.getByLabelText(`${ar.ramadan.ayahTo} — ${part} — ${day2}`)

    // The ayah list waits for a surah, then offers exactly that surah's ayahs.
    expect(from(ar.ramadan.ayah)).toBeDisabled()
    await userEvent.selectOptions(from(ar.ramadan.surah), '2')
    expect(from(ar.ramadan.ayah)).toBeEnabled()
    expect(from(ar.ramadan.ayah)).toHaveValue('1')
    expect(within(from(ar.ramadan.ayah)).getAllByRole('option')).toHaveLength(286)
    await userEvent.selectOptions(from(ar.ramadan.ayah), '142')
    await userEvent.selectOptions(to(ar.ramadan.surah), '2')
    expect(to(ar.ramadan.ayah)).toHaveValue('286')

    // The number of ayahs between the two ends updates as they change.
    const count = screen.getByLabelText(`${ar.ramadan.ayahCount} — ${day2}`)
    expect(count).toHaveTextContent('145 آية')
    await userEvent.selectOptions(to(ar.ramadan.ayah), '100')
    expect(screen.getByText(ar.ramadan.rangeBackwards)).toBeInTheDocument()
    await userEvent.selectOptions(to(ar.ramadan.surah), '3')
    expect(to(ar.ramadan.ayah)).toHaveValue('200')
    expect(screen.getByLabelText(`${ar.ramadan.ayahCount} — ${day2}`)).toHaveTextContent('345 آية')
    await userEvent.selectOptions(to(ar.ramadan.surah), '2')
    expect(within(to(ar.ramadan.surah)).getByRole('option', { name: '2. سُورَةُ البَقَرَةِ' })).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: ar.ramadan.saveSchedule }))

    expect(await screen.findByText('Surah 2 has 286 ayahs.')).toBeInTheDocument()
    expect(to(ar.ramadan.ayah)).toHaveAttribute('aria-invalid', 'true')
    const saved = calls.find((call) => call.method === 'PUT')?.body as { items: unknown[] } | undefined
    expect(saved?.items[1]).toEqual({
      day_number: 2,
      prayer_slot: null,
      display_order: 0,
      juz_start: null,
      juz_end: null,
      ayah_start: { surah: 2, ayah: 142 },
      ayah_end: { surah: 2, ayah: 286 },
      reading_reference: null,
      notes: null,
    })
  })

  it('fills the editor from a balanced proposal after confirmation without saving', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      'GET /quran/surahs': () => ({ data: SURAHS }),
      [`GET /admin/khatmah-plans/${PLAN.id}`]: () => ({ data: PLAN }),
      [`POST /admin/khatmah-plans/${PLAN.id}/schedule/distribution`]: () => ({
        data: [
          { day_number: 1, prayer_slot: 'fajr', display_order: 1, ayah_start: { surah: 1, ayah: 1 }, ayah_end: { surah: 2, ayah: 141 }, ayah_range: BAQARAH_RANGE },
          { day_number: 1, prayer_slot: 'isha', display_order: 2, ayah_start: { surah: 2, ayah: 142 }, ayah_end: { surah: 2, ayah: 252 }, ayah_range: BAQARAH_RANGE },
        ],
      }),
    })
    renderApp(`/khatmah-plans/${PLAN.id}`, api)

    await userEvent.click(await screen.findByText(ar.ramadan.distribution.title))
    await userEvent.click(screen.getByRole('checkbox', { name: ar.ramadan.prayers.fajr }))
    await userEvent.click(screen.getByRole('radio', { name: ar.ramadan.distribution.units.hizb_quarter }))
    const days = screen.getByLabelText(ar.ramadan.distribution.days)
    await userEvent.clear(days)
    await userEvent.type(days, '15')
    await userEvent.click(screen.getByRole('button', { name: ar.ramadan.distribution.propose }))

    // The editor already has a row, so replacing it needs confirmation.
    expect(calls.some((call) => call.path.endsWith('/distribution'))).toBe(false)
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: ar.ramadan.distribution.replace }))

    expect(await screen.findByText(ar.ramadan.distribution.proposed(2))).toBeInTheDocument()
    expect(calls.find((call) => call.path.endsWith('/distribution'))?.body).toEqual({ first_day: 1, days: 15, sessions: ['fajr', 'isha'], unit: 'hizb_quarter' })
    const row2 = `${ar.ramadan.dayN(1)} (#2)`
    expect(screen.getByLabelText(`${ar.ramadan.ayahFrom} — ${ar.ramadan.ayah} — ${row2}`)).toHaveValue('142')
    expect(screen.getByText(ar.ramadan.unsaved)).toBeInTheDocument()
    expect(calls.some((call) => call.method === 'PUT')).toBe(false)
  })

  it('shows coverage gaps and previews ayah ranges by surah name', async () => {
    const withRange = plan({
      // A placeholder stands in for ayah text: tests never contain Qur'anic text.
      items: [{ ...PLAN.items![0], juz_start: 2, juz_end: 2, notes: 'بعد صلاة العشاء', ayah_range: { ...BAQARAH_RANGE, start: { ...BAQARAH_RANGE.start, text: 'OPENING-AYAH-PLACEHOLDER' } } }],
      coverage: { total_ayahs: 6236, covered_ayahs: 111, is_complete: false, gaps: [{ ...BAQARAH_RANGE, start: { surah: 1, ayah: 1, surah_name: 'سُورَةُ ٱلْفَاتِحَةِ', revelation: 'meccan' as const }, end: { surah: 2, ayah: 141, surah_name: 'سُورَةُ البَقَرَةِ', revelation: 'medinan' as const }, ayah_count: 148 }], overlaps: [] },
    })
    const { api } = fakeApi({
      'GET /me': () => ({ data: user() }),
      'GET /quran/surahs': () => ({ data: SURAHS }),
      [`GET /admin/khatmah-plans/${PLAN.id}`]: () => ({ data: withRange }),
    })
    renderApp(`/khatmah-plans/${PLAN.id}`, api)

    const coverage = await screen.findByRole('region', { name: ar.ramadan.coverage.title })
    expect(within(coverage).getByText(ar.ramadan.coverage.partial(111, 6236))).toBeInTheDocument()
    expect(within(coverage).getByText('سُورَةُ ٱلْفَاتِحَةِ 1 – سُورَةُ البَقَرَةِ 141')).toBeInTheDocument()

    await userEvent.click(screen.getByRole('tab', { name: ar.ramadan.preview }))
    expect(screen.getByText('سُورَةُ البَقَرَةِ: الآيات 142–252')).toBeInTheDocument()
    expect(screen.getByText('(الجزء 2)')).toBeInTheDocument()
    expect(screen.getByText('(111 آية)')).toBeInTheDocument()

    await userEvent.click(screen.getByText('سُورَةُ البَقَرَةِ: الآيات 142–252'))
    const start = screen.getByRole('region', { name: ar.ramadan.details.start })
    const end = screen.getByRole('region', { name: ar.ramadan.details.end })
    expect(within(start).getByText('سُورَةُ البَقَرَةِ')).toBeVisible()
    expect(within(start).getByText(ar.ramadan.details.ayahN(142))).toBeVisible()
    expect(within(start).getByText(ar.ramadan.details.revelation.medinan)).toBeVisible()
    expect(within(start).getByText('OPENING-AYAH-PLACEHOLDER')).toHaveAttribute('dir', 'rtl')
    expect(within(end).getByText(ar.ramadan.details.ayahN(252))).toBeVisible()
    expect(within(end).queryByText('OPENING-AYAH-PLACEHOLDER')).not.toBeInTheDocument()
    expect(screen.getByRole('link', { name: ar.ramadan.details.textSourceLink })).toHaveAttribute('href', 'https://tanzil.net')
  })
})
