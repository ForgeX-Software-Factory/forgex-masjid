import { useState } from 'react'
import { Link } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { Spinner } from '../../components/Spinner'
import { describeError } from '../../core/api/describeError'
import type { AdminMosque } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { useCreateSeason, useSeasons } from './api'
import { SeasonForm } from './SeasonForm'
import { SeasonStatusPill } from './StatusPill'

/** Ramadan seasons of one mosque, shown to staff with khatmah.manage. */
export function SeasonsPanel({ mosque }: { mosque: AdminMosque }) {
  const seasons = useSeasons(mosque.id)
  const create = useCreateSeason(mosque.id)
  const [creating, setCreating] = useState(false)

  return (
    <section aria-labelledby="seasons-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 id="seasons-heading" className="text-lg font-semibold">
          {ar.ramadan.seasons}
        </h2>
        {!creating && (
          <Button variant="secondary" onClick={() => setCreating(true)}>
            {ar.ramadan.newSeason}
          </Button>
        )}
      </div>

      {creating && (
        <div className="rounded-md border border-slate-200 p-4">
          {create.isError && <Alert tone="error">{describeError(create.error)}</Alert>}
          <SeasonForm
            defaultTimezone={mosque.timezone}
            submitLabel={ar.ramadan.create}
            submitting={create.isPending}
            error={create.error}
            onSubmit={(input) => create.mutate(input, { onSuccess: () => setCreating(false) })}
          />
        </div>
      )}
      {create.isSuccess && !creating && <Alert tone="success">{ar.ramadan.created}</Alert>}

      {seasons.isPending ? (
        <Spinner />
      ) : seasons.isError ? (
        <Alert tone="error" onRetry={() => void seasons.refetch()}>
          {describeError(seasons.error)}
        </Alert>
      ) : seasons.data.data.length === 0 ? (
        <Alert>{ar.ramadan.noSeasons}</Alert>
      ) : (
        <ul className="divide-y divide-slate-100">
          {seasons.data.data.map((season) => (
            <li key={season.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
              <div>
                <Link to={`/seasons/${season.id}`} className="font-medium text-brand-700 hover:underline">
                  {season.label}
                </Link>
                <p className="text-sm text-slate-600" dir="ltr">
                  {season.start_date} → {season.end_date} · {ar.ramadan.days(season.day_count)}
                </p>
              </div>
              <SeasonStatusPill status={season.status} />
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}
