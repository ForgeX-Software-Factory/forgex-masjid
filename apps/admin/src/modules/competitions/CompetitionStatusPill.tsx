import type { CompetitionStatus } from '../../core/api/types'
import { ar } from '../../core/localization/ar'

const colors: Record<CompetitionStatus, string> = {
  draft: 'bg-amber-100 text-amber-900',
  scheduled: 'bg-sky-100 text-sky-900',
  open: 'bg-emerald-100 text-emerald-900',
  closed: 'bg-slate-200 text-slate-800',
  results_published: 'bg-violet-100 text-violet-900',
  archived: 'bg-slate-200 text-slate-600',
}

export function CompetitionStatusPill({ status }: { status: CompetitionStatus }) {
  return (
    <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${colors[status]}`}>{ar.competitions.status[status]}</span>
  )
}
