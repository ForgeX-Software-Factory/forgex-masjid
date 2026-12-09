import { useState, type FormEvent } from 'react'
import { Link, useParams } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { TextField } from '../../components/Field'
import { Spinner } from '../../components/Spinner'
import { ApiError } from '../../core/api/ApiError'
import { describeError } from '../../core/api/describeError'
import type { AdminSeason, SeasonStatus } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { useCurrentUser, useManagedMosque } from '../mosques/api'
import { useCreatePlan, useSeason, useUpdateSeason } from './api'
import { SeasonForm } from './SeasonForm'
import { PlanStatusPill, SeasonStatusPill } from './StatusPill'

export function SeasonPage() {
  const { seasonId = '' } = useParams()
  const season = useSeason(seasonId)

  if (season.isPending) return <Spinner />
  if (season.isError) {
    return (
      <Alert tone="error" onRetry={() => void season.refetch()}>
        {describeError(season.error)}
      </Alert>
    )
  }

  return <SeasonView season={season.data} />
}

function SeasonView({ season }: { season: AdminSeason }) {
  const mosque = useManagedMosque(season.mosque_id)
  const me = useCurrentUser()
  const update = useUpdateSeason(season.id)
  const [pending, setPending] = useState<{ status: SeasonStatus; allowOverlap: boolean } | null>(null)

  const overlapBlocked = update.error instanceof ApiError && update.error.code === 'SEASON_OVERLAP'
  const nextStatus: SeasonStatus | null = season.status === 'draft' ? 'published' : season.status === 'published' ? 'archived' : null

  return (
    <section className="flex flex-col gap-6">
      {/* Mosque and season context are always visible. */}
      <header className="rounded-lg border-s-4 border-brand-600 bg-white p-4 shadow-sm">
        <p className="text-xs text-slate-500">
          {mosque.data ? (
            <Link to={`/mosques/${mosque.data.id}`} className="hover:underline">
              {mosque.data.name}
            </Link>
          ) : (
            ar.mosques.currentMosque
          )}{' '}
          · {ar.ramadan.season}
        </p>
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-bold">{season.label}</h1>
          <SeasonStatusPill status={season.status} />
        </div>
        <p className="mt-1 text-sm text-slate-600">
          {season.today.day_number !== null
            ? ar.ramadan.todayInSeason(season.today.day_number, season.today.date)
            : ar.ramadan.todayOutside(season.today.date)}{' '}
          <span dir="ltr">({season.timezone})</span>
        </p>
      </header>

      {season.status === 'archived' && <Alert>{ar.ramadan.archivedNotice}</Alert>}

      <section className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
        {update.isError && <Alert tone="error">{describeError(update.error)}</Alert>}
        {update.isSuccess && <Alert tone="success">{ar.ramadan.seasonSaved}</Alert>}
        <SeasonForm
          season={season}
          defaultTimezone={season.timezone}
          submitLabel={ar.save}
          submitting={update.isPending}
          error={update.error}
          onSubmit={(input) => update.mutate(input)}
        />
        {nextStatus && (
          <div className="flex flex-wrap gap-3 border-t border-slate-100 pt-4">
            <Button
              variant={nextStatus === 'published' ? 'primary' : 'danger'}
              disabled={update.isPending}
              onClick={() => setPending({ status: nextStatus, allowOverlap: false })}
            >
              {nextStatus === 'published' ? ar.ramadan.publishSeason : ar.ramadan.archiveSeason}
            </Button>
            {overlapBlocked && me.data?.is_platform_admin && (
              <Button variant="secondary" onClick={() => setPending({ status: 'published', allowOverlap: true })}>
                {ar.ramadan.approveOverlap}
              </Button>
            )}
          </div>
        )}
      </section>

      <PlansSection season={season} />

      <ConfirmDialog
        open={pending !== null}
        title={
          pending?.allowOverlap
            ? ar.ramadan.approveOverlapConfirm
            : pending?.status === 'published'
              ? ar.ramadan.publishSeasonConfirm(season.label)
              : ar.ramadan.archiveSeasonConfirm(season.label)
        }
        confirmLabel={pending?.status === 'published' ? ar.ramadan.publishSeason : ar.ramadan.archiveSeason}
        danger={pending?.status === 'archived'}
        busy={update.isPending}
        onCancel={() => setPending(null)}
        onConfirm={() => {
          if (!pending) return
          update.mutate(
            { status: pending.status, ...(pending.allowOverlap ? { allow_overlap: true } : {}) },
            { onSettled: () => setPending(null) },
          )
        }}
      />
    </section>
  )
}

function PlansSection({ season }: { season: AdminSeason }) {
  const create = useCreatePlan(season.id)
  const [name, setName] = useState('')
  const plans = season.plans ?? []

  const submit = (event: FormEvent) => {
    event.preventDefault()
    create.mutate({ name: name.trim() }, { onSuccess: () => setName('') })
  }

  return (
    <section aria-labelledby="plans-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
      <h2 id="plans-heading" className="text-lg font-semibold">
        {ar.ramadan.plans}
      </h2>
      {plans.length === 0 ? (
        <Alert>{ar.ramadan.noPlans}</Alert>
      ) : (
        <ul className="divide-y divide-slate-100">
          {plans.map((plan) => (
            <li key={plan.id} className="flex items-center justify-between gap-3 py-3">
              <Link to={`/khatmah-plans/${plan.id}`} className="font-medium text-brand-700 hover:underline">
                {plan.name}
              </Link>
              <PlanStatusPill status={plan.status} />
            </li>
          ))}
        </ul>
      )}
      {season.status !== 'archived' && (
        <form onSubmit={submit} className="grid items-end gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_auto]">
          <TextField
            label={ar.ramadan.planName}
            value={name}
            onChange={(e) => setName(e.target.value)}
            error={create.error instanceof ApiError ? create.error.details.name?.[0] : undefined}
          />
          <Button type="submit" disabled={create.isPending || name.trim() === ''}>
            {ar.ramadan.newPlan}
          </Button>
        </form>
      )}
      {create.isError && !(create.error instanceof ApiError && create.error.status === 422) && (
        <Alert tone="error">{describeError(create.error)}</Alert>
      )}
    </section>
  )
}
