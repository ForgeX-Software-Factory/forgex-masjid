import { useMemo, useState } from 'react'
import { Link, useParams } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Spinner } from '../../components/Spinner'
import { ApiError } from '../../core/api/ApiError'
import { describeError } from '../../core/api/describeError'
import type { KhatmahPlan } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { usePlan, usePublishPlan, useReplaceSchedule, useSurahs } from './api'
import { CoveragePanel } from './CoveragePanel'
import { DistributionPanel } from './DistributionPanel'
import { ScheduleEditor } from './ScheduleEditor'
import { itemsFromRows, rowErrors, rowsFromItems, rowsFromProposal, type ScheduleRow } from './scheduleModel'
import { SchedulePreview } from './SchedulePreview'
import { PlanStatusPill, SeasonStatusPill } from './StatusPill'

export function PlanPage() {
  const { planId = '' } = useParams()
  const plan = usePlan(planId)

  if (plan.isPending) return <Spinner />
  if (plan.isError) {
    return (
      <Alert tone="error" onRetry={() => void plan.refetch()}>
        {describeError(plan.error)}
      </Alert>
    )
  }

  return <PlanView plan={plan.data} />
}

type Tab = 'edit' | 'preview'

function PlanView({ plan }: { plan: KhatmahPlan }) {
  const season = plan.season
  const replace = useReplaceSchedule(plan.id)
  const publish = usePublishPlan(plan.id)
  const surahs = useSurahs()
  const items = useMemo(() => plan.items ?? [], [plan.items])
  const [rows, setRows] = useState<ScheduleRow[]>(() => rowsFromItems(items))
  const [dirty, setDirty] = useState(false)
  const [tab, setTab] = useState<Tab>('edit')
  const [confirming, setConfirming] = useState<'publish' | 'unpublish' | null>(null)

  // Reload the editor when a saved schedule arrives from the server.
  const [source, setSource] = useState(items)
  if (source !== items) {
    setSource(items)
    setRows(rowsFromItems(items))
    setDirty(false)
  }

  const archived = season?.status === 'archived'
  const published = plan.status === 'published'
  const readOnly = archived || published
  const errors = replace.error instanceof ApiError && replace.error.status === 422 ? rowErrors(replace.error.details) : {}

  return (
    <section className="flex flex-col gap-6">
      <header className="rounded-lg border-s-4 border-brand-600 bg-white p-4 shadow-sm">
        {season && (
          <p className="text-xs text-slate-500">
            <Link to={`/seasons/${season.id}`} className="hover:underline">
              {season.label}
            </Link>{' '}
            <SeasonStatusPill status={season.status} />
          </p>
        )}
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-bold">{plan.name}</h1>
          <PlanStatusPill status={plan.status} />
        </div>
      </header>

      {archived && <Alert>{ar.ramadan.archivedNotice}</Alert>}
      {!archived && published && <Alert>{ar.ramadan.publishedLockedHint}</Alert>}
      {(publish.isError || (replace.isError && Object.keys(errors).length === 0)) && (
        <Alert tone="error">{describeError(publish.error ?? replace.error)}</Alert>
      )}
      {replace.isError && Object.keys(errors).length > 0 && <Alert tone="error">{ar.errors.validation}</Alert>}
      {replace.isSuccess && !dirty && <Alert tone="success">{ar.ramadan.scheduleSaved}</Alert>}

      <div role="tablist" aria-label={plan.name} className="flex gap-2 border-b border-slate-200">
        {(['edit', 'preview'] as const).map((value) => (
          <button
            key={value}
            role="tab"
            type="button"
            aria-selected={tab === value}
            onClick={() => setTab(value)}
            className={`-mb-px border-b-2 px-4 py-2 text-sm ${tab === value ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent text-slate-600'}`}
          >
            {value === 'edit' ? ar.ramadan.editSchedule : ar.ramadan.preview}
          </button>
        ))}
      </div>

      <div role="tabpanel" className="rounded-lg border border-slate-200 bg-white p-6">
        {tab === 'edit' ? (
          <div className="flex flex-col gap-4">
          {plan.coverage && <CoveragePanel coverage={plan.coverage} />}
          {!readOnly && (
            <DistributionPanel
              planId={plan.id}
              dayCount={season?.day_count ?? 30}
              hasRows={rows.length > 0}
              onProposal={(proposal) => {
                setRows(rowsFromProposal(proposal))
                setDirty(true)
              }}
            />
          )}
          <ScheduleEditor
            rows={rows}
            surahs={surahs.data}
            dayCount={season?.day_count ?? 30}
            errors={errors}
            readOnly={readOnly}
            onChange={(next) => {
              setRows(next)
              setDirty(true)
            }}
          />
          </div>
        ) : (
          <div className="flex flex-col gap-4">
            {!(published && season?.status === 'published') && <Alert>{ar.ramadan.previewNotPublic}</Alert>}
            <SchedulePreview items={items} season={season} />
          </div>
        )}
      </div>

      {!archived && (
        <div className="flex flex-wrap items-center gap-3">
          {!published && (
            <Button disabled={!dirty || replace.isPending} onClick={() =>
                replace.mutate(itemsFromRows(rows), {
                  // Structural sharing may keep the old items reference, so reset explicitly.
                  onSuccess: (saved) => {
                    setRows(rowsFromItems(saved.items ?? []))
                    setDirty(false)
                  },
                })
              }
            >
              {replace.isPending ? ar.saving : ar.ramadan.saveSchedule}
            </Button>
          )}
          {dirty && <span className="text-sm text-amber-800">{ar.ramadan.unsaved}</span>}
          <Button
            variant={published ? 'danger' : 'secondary'}
            disabled={publish.isPending || (!published && dirty)}
            onClick={() => setConfirming(published ? 'unpublish' : 'publish')}
          >
            {published ? ar.ramadan.unpublishPlan : ar.ramadan.publishPlan}
          </Button>
        </div>
      )}

      <ConfirmDialog
        open={confirming !== null}
        title={confirming === 'publish' ? ar.ramadan.publishPlanConfirm(plan.name) : ar.ramadan.unpublishPlanConfirm(plan.name)}
        confirmLabel={confirming === 'publish' ? ar.ramadan.publishPlan : ar.ramadan.unpublishPlan}
        danger={confirming === 'unpublish'}
        busy={publish.isPending}
        onCancel={() => setConfirming(null)}
        onConfirm={() => {
          if (!confirming) return
          publish.mutate(confirming, { onSettled: () => setConfirming(null) })
        }}
      />
    </section>
  )
}
