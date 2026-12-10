import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../../core/api/ApiError'
import type { Competition, Question } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fakeApi, mosque, page, renderApp, user } from '../../test/harness'
import { availableTransitions } from './transitions'

const MOSQUE = mosque({ my_permissions: ['competition.manage'] })
const t = ar.competitions

const question = (overrides: Partial<Question> = {}): Question => ({
  id: 'q1',
  competition_id: 'c1',
  question_text: 'في أي عام كانت الهجرة؟',
  question_type: 'single_choice',
  points: '2.00',
  display_order: 1,
  explanation: 'شرح سري',
  options: [
    { id: 'o1', option_text: '610م', display_order: 1, is_correct: false },
    { id: 'o2', option_text: '622م', display_order: 2, is_correct: true },
  ],
  ...overrides,
})

const competition = (overrides: Partial<Competition> = {}): Competition => ({
  id: 'c1',
  mosque_id: MOSQUE.id,
  season_id: null,
  title: 'مسابقة السيرة',
  description: null,
  status: 'draft',
  effective_status: 'draft',
  starts_at: '2027-02-10T18:00:00+00:00',
  ends_at: '2027-02-10T20:00:00+00:00',
  results_reveal_at: null,
  max_attempts: 1,
  shuffle_questions: false,
  shuffle_options: false,
  published_at: null,
  closed_at: null,
  results_published_at: null,
  answers_revealed: false,
  question_count: 1,
  attempt_count: 0,
  questions: [question()],
  server_time: '2026-12-09T00:00:00+00:00',
  created_at: '2026-12-09T00:00:00+00:00',
  updated_at: '2026-12-09T00:00:00+00:00',
  ...overrides,
})

const pageApi = (current: Competition, extra: Record<string, (body?: unknown) => unknown> = {}) =>
  fakeApi({
    'GET /me': () => ({ data: user() }),
    [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
    [`GET /admin/competitions/${current.id}`]: () => ({ data: current }),
    ...extra,
  })

describe('competition administration', () => {
  it('lists competitions and creates one with times entered in the mosque timezone', async () => {
    const { api, calls } = fakeApi({
      'GET /me': () => ({ data: user() }),
      [`GET /admin/mosques/${MOSQUE.id}`]: () => ({ data: MOSQUE }),
      [`GET /admin/mosques/${MOSQUE.id}/competitions`]: () => page([competition()]),
      [`POST /admin/mosques/${MOSQUE.id}/competitions`]: (body) => ({ data: { ...competition(), ...(body as object) } }),
    })
    renderApp(`/mosques/${MOSQUE.id}`, api)

    expect(await screen.findByRole('link', { name: 'مسابقة السيرة' })).toHaveAttribute('href', '/competitions/c1')

    await userEvent.click(screen.getByRole('button', { name: t.new }))
    await userEvent.type(screen.getByLabelText(t.fields.title), 'مسابقة رمضان')
    await userEvent.type(screen.getByLabelText(t.fields.startsAt), '2027-02-10T21:00')
    await userEvent.type(screen.getByLabelText(t.fields.endsAt), '2027-02-10T23:30')
    await userEvent.click(screen.getByRole('button', { name: t.create }))

    expect(await screen.findByText(t.created)).toBeInTheDocument()
    // Asia/Riyadh is UTC+3: wall time 21:00 is 18:00 UTC.
    expect(calls.find((call) => call.method === 'POST')?.body).toMatchObject({
      title: 'مسابقة رمضان',
      starts_at: '2027-02-10T18:00:00Z',
      ends_at: '2027-02-10T20:30:00Z',
      results_reveal_at: null,
      max_attempts: 1,
      season_id: null,
    })
  })

  it('adds a true/false question with exactly one correct option', async () => {
    const { api, calls } = pageApi(competition(), {
      'POST /admin/competitions/c1/questions': () => ({ data: question({ id: 'q2' }) }),
    })
    renderApp('/competitions/c1', api)

    await userEvent.click(await screen.findByRole('button', { name: t.questions.add }))
    await userEvent.type(screen.getByLabelText(t.questions.text), 'الصيام ركن من أركان الإسلام.')
    await userEvent.selectOptions(screen.getByLabelText(t.questions.type), 'true_false')
    await userEvent.click(screen.getByLabelText(`${t.questions.correct} — ${t.questions.option(1)}`))
    await userEvent.click(screen.getByRole('button', { name: t.questions.saveQuestion }))

    await screen.findByRole('button', { name: t.questions.add })
    expect(calls.find((call) => call.method === 'POST')?.body).toEqual({
      question_text: 'الصيام ركن من أركان الإسلام.',
      question_type: 'true_false',
      points: 1,
      explanation: null,
      options: [
        { option_text: t.questions.trueLabel, is_correct: true },
        { option_text: t.questions.falseLabel, is_correct: false },
      ],
    })
  })

  it('shows option errors from the API next to the question form', async () => {
    const { api } = pageApi(competition(), {
      'POST /admin/competitions/c1/questions': () =>
        new ApiError(422, 'VALIDATION_ERROR', 'invalid', { 'options.1.option_text': ['الخيار مطلوب.'], options: ['حدد خيارًا صحيحًا واحدًا.'] }),
    })
    renderApp('/competitions/c1', api)

    await userEvent.click(await screen.findByRole('button', { name: t.questions.add }))
    await userEvent.type(screen.getByLabelText(t.questions.text), 'سؤال')
    await userEvent.click(screen.getByRole('button', { name: t.questions.saveQuestion }))

    expect(await screen.findByText('حدد خيارًا صحيحًا واحدًا.')).toBeInTheDocument()
    expect(screen.getByLabelText(t.questions.option(2))).toHaveAttribute('aria-invalid', 'true')
  })

  it('publishes only after confirmation', async () => {
    const { api, calls } = pageApi(competition(), {
      'POST /admin/competitions/c1/publish': () => ({ data: competition({ status: 'scheduled', effective_status: 'scheduled' }) }),
    })
    renderApp('/competitions/c1', api)

    await userEvent.click(await screen.findByRole('button', { name: t.actions.publish }))
    expect(calls.some((call) => call.path.endsWith('/publish'))).toBe(false)
    await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: t.actions.publish }))

    expect(await screen.findByText(t.questions.lockedHint)).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: t.questions.add })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: t.actions.unpublish })).toBeInTheDocument()
  })

  it('limits edits of a published competition to title, description and reveal time', async () => {
    const scheduled = competition({ status: 'scheduled', effective_status: 'open' })
    const { api, calls } = pageApi(scheduled, {
      'PATCH /admin/competitions/c1': (body) => ({ data: { ...scheduled, ...(body as object) } }),
    })
    renderApp('/competitions/c1', api)

    expect(await screen.findByLabelText(t.fields.startsAt)).toBeDisabled()
    expect(screen.getByLabelText(t.fields.maxAttempts)).toBeDisabled()
    expect(screen.getByLabelText(t.fields.startsAt)).toHaveValue('2027-02-10T21:00')

    const title = screen.getByLabelText(t.fields.title)
    await userEvent.clear(title)
    await userEvent.type(title, 'عنوان جديد')
    await userEvent.click(screen.getByRole('button', { name: ar.save }))

    expect(await screen.findByText(t.saved)).toBeInTheDocument()
    expect(calls.find((call) => call.method === 'PATCH')?.body).toEqual({
      title: 'عنوان جديد',
      description: null,
      results_reveal_at: null,
    })
    expect(screen.getByRole('button', { name: t.actions.close })).toBeInTheDocument()
  })

  it('previews questions without the answer key', async () => {
    const { api } = pageApi(competition())
    renderApp('/competitions/c1', api)

    await userEvent.click(await screen.findByRole('tab', { name: t.tabs.preview }))
    const panel = screen.getByRole('tabpanel')
    expect(within(panel).getByText('622م')).toBeInTheDocument()
    expect(within(panel).queryByText('شرح سري')).not.toBeInTheDocument()
    expect(within(panel).queryByText(`(${t.questions.correct})`, { exact: false })).not.toBeInTheDocument()
  })

  it('moves between tabs with the keyboard in right-to-left order', async () => {
    const { api } = pageApi(competition())
    renderApp('/competitions/c1', api)

    const questionsTab = await screen.findByRole('tab', { name: t.tabs.questions })
    expect(screen.getByRole('tabpanel')).toHaveAccessibleName(t.tabs.questions)
    questionsTab.focus()
    document.documentElement.dir = 'rtl'
    await userEvent.keyboard('{ArrowLeft}')
    const previewTab = screen.getByRole('tab', { name: t.tabs.preview })
    expect(previewTab).toHaveFocus()
    expect(previewTab).toHaveAttribute('aria-selected', 'true')
    expect(screen.getByRole('tabpanel')).toHaveAccessibleName(t.tabs.preview)
    await userEvent.keyboard('{End}')
    expect(screen.getByRole('tab', { name: t.tabs.results })).toHaveFocus()
    await userEvent.keyboard('{ArrowRight}')
    expect(previewTab).toHaveFocus()
    document.documentElement.dir = ''
  })

  it('ranks results with the published tie-break rule', async () => {
    const { api } = pageApi(competition({ status: 'closed', effective_status: 'closed' }), {
      'GET /admin/competitions/c1/results?page=1': () => ({
        data: [
          { rank: 1, user_profile_id: 'u1', display_name: 'عبدالله', score: '5.00', max_score: '5.00', submitted_at: '2027-02-10T18:30:00+00:00' },
          { rank: 2, user_profile_id: 'u2', display_name: null, score: '5.00', max_score: '5.00', submitted_at: '2027-02-10T18:40:00+00:00' },
        ],
        meta: { current_page: 1, last_page: 1, per_page: 100, total: 2, in_progress: 1, submitted: 3 },
      }),
    })
    renderApp('/competitions/c1', api)

    await userEvent.click(await screen.findByRole('tab', { name: t.tabs.results }))
    expect(await screen.findByText(t.results.rule)).toBeInTheDocument()
    const rows = screen.getAllByRole('row')
    expect(within(rows[1]).getByText('عبدالله')).toBeInTheDocument()
    expect(within(rows[2]).getByText(t.results.anonymous)).toBeInTheDocument()
    expect(screen.getByText(t.results.summary(3, 1))).toBeInTheDocument()
    expect(screen.getByRole('button', { name: t.actions['publish-results'] })).toBeInTheDocument()
  })

  it('offers lifecycle actions that match the effective status', () => {
    const at = (effective: Competition['effective_status']) => availableTransitions(competition({ effective_status: effective }))
    expect(at('draft')).toEqual(['publish', 'archive'])
    expect(at('scheduled')).toEqual(['unpublish', 'close'])
    expect(at('open')).toEqual(['close'])
    expect(at('closed')).toEqual(['publish-results', 'archive'])
    expect(at('archived')).toEqual([])
  })
})
