import type { MosqueStatus } from '../core/api/types'
import { ar } from '../core/localization/ar'

const colors: Record<MosqueStatus, string> = {
  pending: 'bg-amber-100 text-amber-900',
  active: 'bg-emerald-100 text-emerald-900',
  suspended: 'bg-red-100 text-red-900',
  archived: 'bg-slate-200 text-slate-700',
}

export function StatusBadge({ status }: { status: MosqueStatus }) {
  return <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${colors[status]}`}>{ar.status[status]}</span>
}
