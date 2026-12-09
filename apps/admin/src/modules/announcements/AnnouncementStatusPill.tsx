import type { AnnouncementEffectiveStatus } from '../../core/api/types'
import { ar } from '../../core/localization/ar'

const colors: Record<AnnouncementEffectiveStatus, string> = {
  draft: 'bg-amber-100 text-amber-900',
  scheduled: 'bg-sky-100 text-sky-900',
  published: 'bg-emerald-100 text-emerald-900',
  expired: 'bg-slate-200 text-slate-800',
  archived: 'bg-slate-200 text-slate-600',
}

export function AnnouncementStatusPill({ status }: { status: AnnouncementEffectiveStatus }) {
  return (
    <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${colors[status]}`}>{ar.announcements.status[status]}</span>
  )
}
