import type { ScheduleItem, Season } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { ayahRangeLabel, groupByDay, juzLabel } from './scheduleModel'

/**
 * Renders the schedule as worshippers will see it: ayah ranges (surah names
 * and ayah numbers), juz references and short reading references only —
 * never Qur'anic text (docs/09, ADR-013).
 */
export function SchedulePreview({ items, season }: { items: ScheduleItem[]; season?: Season }) {
  const groups = groupByDay(items)
  const today = season?.today.day_number ?? null

  if (groups.length === 0) return <p className="text-sm text-slate-600">{ar.ramadan.emptySchedule}</p>

  return (
    <ol className="grid gap-3 md:grid-cols-2">
      {groups.map((group) => (
        <li
          key={group.day}
          aria-current={group.day === today ? 'date' : undefined}
          className={`rounded-lg border p-4 ${group.day === today ? 'border-brand-600 bg-brand-50' : 'border-slate-200 bg-white'}`}
        >
          <div className="flex items-baseline justify-between gap-2">
            <h3 className="font-semibold">
              {ar.ramadan.dayN(group.day)}
              {group.day === today && <span className="ms-2 text-xs text-brand-700">({ar.ramadan.today})</span>}
            </h3>
            {group.date && (
              <span className="text-xs text-slate-500" dir="ltr">
                {group.date}
              </span>
            )}
          </div>
          <ul className="mt-2 flex flex-col gap-1 text-sm">
            {group.items.map((item) => (
              <li key={item.id} className="flex flex-wrap gap-x-2">
                {item.prayer_slot && <span className="font-medium">{ar.ramadan.prayers[item.prayer_slot]}:</span>}
                {item.ayah_range && <span>{ayahRangeLabel(item.ayah_range)}</span>}
                {juzLabel(item.juz_start, item.juz_end) && (
                  <span className={item.ayah_range ? 'text-slate-500' : undefined}>
                    {item.ayah_range ? `(${juzLabel(item.juz_start, item.juz_end)})` : juzLabel(item.juz_start, item.juz_end)}
                  </span>
                )}
                {item.reading_reference && <span>{item.reading_reference}</span>}
                {item.notes && <span className="text-slate-500">— {item.notes}</span>}
              </li>
            ))}
          </ul>
        </li>
      ))}
    </ol>
  )
}
