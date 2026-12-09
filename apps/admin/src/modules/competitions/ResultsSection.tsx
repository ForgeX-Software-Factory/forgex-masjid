import { useState } from 'react'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { Spinner } from '../../components/Spinner'
import { describeError } from '../../core/api/describeError'
import type { Competition } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { formatZoned } from '../../core/time/zonedTime'
import { useCompetitionResults } from './api'

/** Ranked results for staff; available before results are published to participants. */
export function ResultsSection({ competition, timezone }: { competition: Competition; timezone: string }) {
  const [page, setPage] = useState(1)
  const results = useCompetitionResults(competition.id, page)
  const t = ar.competitions.results

  if (results.isPending) return <Spinner />
  if (results.isError) {
    return (
      <Alert tone="error" onRetry={() => void results.refetch()}>
        {describeError(results.error)}
      </Alert>
    )
  }

  const { data, meta } = results.data

  return (
    <div className="flex flex-col gap-3">
      <p className="text-sm text-slate-700">{t.rule}</p>
      <p className="text-sm text-slate-600">{t.summary(meta.submitted, meta.in_progress)}</p>
      {!competition.answers_revealed && <Alert>{t.hiddenFromParticipants}</Alert>}
      {data.length === 0 ? (
        <p className="text-sm text-slate-600">{t.none}</p>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <caption className="sr-only">{ar.competitions.tabs.results}</caption>
            <thead className="bg-slate-100 text-slate-700">
              <tr>
                <th scope="col" className="p-2 text-start">{t.rank}</th>
                <th scope="col" className="p-2 text-start">{t.participant}</th>
                <th scope="col" className="p-2 text-start">{t.score}</th>
                <th scope="col" className="p-2 text-start">{t.submittedAt}</th>
              </tr>
            </thead>
            <tbody>
              {data.map((row) => (
                <tr key={row.user_profile_id} className="border-t border-slate-100">
                  <td className="p-2">{row.rank}</td>
                  <td className="p-2">{row.display_name ?? t.anonymous}</td>
                  <td className="p-2" dir="ltr">
                    {row.score} / {row.max_score}
                  </td>
                  <td className="p-2">{formatZoned(row.submitted_at, timezone)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      {meta.last_page > 1 && (
        <div className="flex items-center gap-3">
          <Button variant="secondary" disabled={page <= 1} onClick={() => setPage(page - 1)}>
            {ar.previous}
          </Button>
          <span className="text-sm">{ar.pageOf(page, meta.last_page)}</span>
          <Button variant="secondary" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)}>
            {ar.next}
          </Button>
        </div>
      )}
    </div>
  )
}
