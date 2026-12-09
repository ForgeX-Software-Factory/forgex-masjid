import type { PlanStatus, SeasonStatus } from '../../core/api/types'
import { ar } from '../../core/localization/ar'

const colors: Record<SeasonStatus, string> = {
  draft: 'bg-amber-100 text-amber-900',
  published: 'bg-emerald-100 text-emerald-900',
  archived: 'bg-slate-200 text-slate-700',
}

export function SeasonStatusPill({ status }: { status: SeasonStatus }) {
  return <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${colors[status]}`}>{ar.ramadan.seasonStatus[status]}</span>
}

export function PlanStatusPill({ status }: { status: PlanStatus }) {
  return <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${colors[status]}`}>{ar.ramadan.planStatus[status]}</span>
}
