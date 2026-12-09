import { useId, useState, type KeyboardEvent } from 'react'
import { Link, useParams } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Spinner } from '../../components/Spinner'
import { describeError } from '../../core/api/describeError'
import type { Competition, CompetitionTransition } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { formatZoned } from '../../core/time/zonedTime'
import { useManagedMosque } from '../mosques/api'
import { useSeasons } from '../ramadan/api'
import { useCompetition, useCompetitionTransition, useUpdateCompetition } from './api'
import { CompetitionForm } from './CompetitionForm'
import { CompetitionStatusPill } from './CompetitionStatusPill'
import { availableTransitions } from './transitions'
import { ParticipantPreview } from './ParticipantPreview'
import { QuestionsSection } from './QuestionsSection'
import { ResultsSection } from './ResultsSection'

export function CompetitionPage() {
  const { competitionId = '' } = useParams()
  const competition = useCompetition(competitionId)

  if (competition.isPending) return <Spinner />
  if (competition.isError) {
    return (
      <Alert tone="error" onRetry={() => void competition.refetch()}>
        {describeError(competition.error)}
      </Alert>
    )
  }

  return <CompetitionView competition={competition.data} />
}

type Tab = 'questions' | 'preview' | 'results'

function CompetitionView({ competition }: { competition: Competition }) {
  const mosque = useManagedMosque(competition.mosque_id)
  const timezone = mosque.data?.timezone ?? 'UTC'
  const canSeeSeasons = mosque.data?.my_permissions.includes('khatmah.manage') ?? false
  const seasons = useSeasons(competition.mosque_id, canSeeSeasons)
  const update = useUpdateCompetition(competition.id)
  const transition = useCompetitionTransition(competition.id)
  const [confirming, setConfirming] = useState<CompetitionTransition | null>(null)
  const [tab, setTab] = useState<Tab>('questions')
  const archived = competition.status === 'archived'
  const tabsId = useId()
  const tabs = ['questions', 'preview', 'results'] as const
  // Arrow keys move between tabs; in right-to-left layouts ArrowLeft is "next".
  const onTabKey = (event: KeyboardEvent<HTMLButtonElement>) => {
    const rtl = getComputedStyle(event.currentTarget).direction === 'rtl'
    const step = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1 }[event.key as 'ArrowLeft' | 'ArrowRight']
    let next: number | undefined
    if (step !== undefined) next = (tabs.indexOf(tab) + step + tabs.length) % tabs.length
    if (event.key === 'Home') next = 0
    if (event.key === 'End') next = tabs.length - 1
    if (next === undefined) return
    event.preventDefault()
    setTab(tabs[next])
    document.getElementById(`${tabsId}-tab-${tabs[next]}`)?.focus()
  }

  return (
    <section className="flex flex-col gap-6">
      {/* Mosque context is always visible to avoid cross-mosque confusion. */}
      <header className="rounded-lg border-s-4 border-brand-600 bg-white p-4 shadow-sm">
        <p className="text-xs text-slate-500">
          {mosque.data ? (
            <Link to={`/mosques/${mosque.data.id}`} className="hover:underline">
              {mosque.data.name}
            </Link>
          ) : (
            ar.mosques.currentMosque
          )}{' '}
          · {ar.competitions.competition}
        </p>
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-bold">{competition.title}</h1>
          <CompetitionStatusPill status={competition.effective_status} />
        </div>
        {mosque.data && (
          <p className="mt-1 text-sm text-slate-600">
            {ar.competitions.window(formatZoned(competition.starts_at, timezone), formatZoned(competition.ends_at, timezone))}{' '}
            <span dir="ltr">({timezone})</span>
          </p>
        )}
      </header>

      {archived && <Alert>{ar.competitions.archivedNotice}</Alert>}
      {transition.isError && <Alert tone="error">{describeError(transition.error)}</Alert>}

      {mosque.data && (
        <section className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
          {update.isError && <Alert tone="error">{describeError(update.error)}</Alert>}
          {update.isSuccess && <Alert tone="success">{ar.competitions.saved}</Alert>}
          <CompetitionForm
            competition={competition}
            timezone={timezone}
            seasons={seasons.data?.data ?? []}
            submitLabel={ar.save}
            submitting={update.isPending}
            error={update.error}
            onSubmit={(input) => update.mutate(input)}
          />
        </section>
      )}

      {availableTransitions(competition).length > 0 && (
        <div className="flex flex-wrap gap-3">
          {availableTransitions(competition).map((action) => (
            <Button
              key={action}
              variant={action === 'publish' || action === 'publish-results' ? 'primary' : action === 'archive' || action === 'close' ? 'danger' : 'secondary'}
              disabled={transition.isPending}
              onClick={() => setConfirming(action)}
            >
              {ar.competitions.actions[action]}
            </Button>
          ))}
        </div>
      )}

      <div role="tablist" aria-label={competition.title} className="flex gap-2 border-b border-slate-200">
        {tabs.map((value) => (
          <button
            key={value}
            id={`${tabsId}-tab-${value}`}
            role="tab"
            type="button"
            aria-selected={tab === value}
            aria-controls={`${tabsId}-panel`}
            tabIndex={tab === value ? 0 : -1}
            onKeyDown={onTabKey}
            onClick={() => setTab(value)}
            className={`-mb-px border-b-2 px-4 py-2 text-sm ${tab === value ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent text-slate-600'}`}
          >
            {ar.competitions.tabs[value]}
          </button>
        ))}
      </div>

      <div
        role="tabpanel"
        id={`${tabsId}-panel`}
        aria-labelledby={`${tabsId}-tab-${tab}`}
        tabIndex={0}
        className="rounded-lg border border-slate-200 bg-white p-6"
      >
        {tab === 'questions' && <QuestionsSection competition={competition} />}
        {tab === 'preview' && <ParticipantPreview competition={competition} />}
        {tab === 'results' && <ResultsSection competition={competition} timezone={timezone} />}
      </div>

      <ConfirmDialog
        open={confirming !== null}
        title={confirming ? ar.competitions.confirm[confirming](competition.title) : ''}
        confirmLabel={confirming ? ar.competitions.actions[confirming] : ar.confirm}
        danger={confirming === 'close' || confirming === 'archive'}
        busy={transition.isPending}
        onCancel={() => setConfirming(null)}
        onConfirm={() => confirming && transition.mutate(confirming, { onSettled: () => setConfirming(null) })}
      />
    </section>
  )
}
