import { useState } from 'react'
import { Link } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { Spinner } from '../../components/Spinner'
import { describeError } from '../../core/api/describeError'
import type { AdminMosque } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { formatZoned } from '../../core/time/zonedTime'
import { useSeasons } from '../ramadan/api'
import { useCompetitions, useCreateCompetition } from './api'
import { CompetitionForm } from './CompetitionForm'
import { CompetitionStatusPill } from './CompetitionStatusPill'

/** Competitions of one mosque, shown to staff with competition.manage. */
export function CompetitionsPanel({ mosque }: { mosque: AdminMosque }) {
  const competitions = useCompetitions(mosque.id)
  const create = useCreateCompetition(mosque.id)
  const canSeeSeasons = mosque.my_permissions.includes('khatmah.manage')
  const seasons = useSeasons(mosque.id, canSeeSeasons)
  const [creating, setCreating] = useState(false)

  return (
    <section aria-labelledby="competitions-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 id="competitions-heading" className="text-lg font-semibold">
          {ar.competitions.title}
        </h2>
        {!creating && (
          <Button variant="secondary" onClick={() => setCreating(true)}>
            {ar.competitions.new}
          </Button>
        )}
      </div>

      {creating && (
        <div className="rounded-md border border-slate-200 p-4">
          {create.isError && <Alert tone="error">{describeError(create.error)}</Alert>}
          <CompetitionForm
            timezone={mosque.timezone}
            seasons={canSeeSeasons ? (seasons.data?.data ?? []) : []}
            submitLabel={ar.competitions.create}
            submitting={create.isPending}
            error={create.error}
            onSubmit={(input) => create.mutate(input, { onSuccess: () => setCreating(false) })}
          />
        </div>
      )}
      {create.isSuccess && !creating && <Alert tone="success">{ar.competitions.created}</Alert>}

      {competitions.isPending ? (
        <Spinner />
      ) : competitions.isError ? (
        <Alert tone="error" onRetry={() => void competitions.refetch()}>
          {describeError(competitions.error)}
        </Alert>
      ) : competitions.data.data.length === 0 ? (
        <Alert>{ar.competitions.none}</Alert>
      ) : (
        <ul className="divide-y divide-slate-100">
          {competitions.data.data.map((competition) => (
            <li key={competition.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
              <div>
                <Link to={`/competitions/${competition.id}`} className="font-medium text-brand-700 hover:underline">
                  {competition.title}
                </Link>
                <p className="text-sm text-slate-600">
                  {ar.competitions.window(
                    formatZoned(competition.starts_at, mosque.timezone),
                    formatZoned(competition.ends_at, mosque.timezone),
                  )}{' '}
                  · {ar.competitions.counts(competition.question_count ?? 0, competition.attempt_count ?? 0)}
                </p>
              </div>
              <CompetitionStatusPill status={competition.effective_status} />
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}
