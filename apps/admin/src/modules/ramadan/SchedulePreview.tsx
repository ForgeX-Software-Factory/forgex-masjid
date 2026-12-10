import type { AyahPointNamed, ScheduleItem, Season } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { ayahCountLabel, ayahRangeLabel, groupByDay, juzLabel } from './scheduleModel'

const t = ar.ramadan.details

/**
 * Renders the schedule as worshippers will see it: each reading shows its
 * ayah range (surah names and ayah numbers) and juz, and expands to the
 * surahs' revelation type, the opening and closing ayahs, the reference and
 * notes. Ayah text appears only when the server sends it, verbatim from the
 * Tanzil Uthmani edition (docs/09, ADR-013).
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
          <ul className="mt-2 flex flex-col gap-2 text-sm">
            {group.items.map((item) => (
              <li key={item.id}>
                <ScheduleItemDetails item={item} />
              </li>
            ))}
          </ul>
        </li>
      ))}
    </ol>
  )
}

function ScheduleItemDetails({ item }: { item: ScheduleItem }) {
  const range = item.ayah_range
  const juz = juzLabel(item.juz_start, item.juz_end)
  const hasText = range !== null && (range.start.text !== undefined || range.end.text !== undefined)

  return (
    <details className="rounded-md border border-slate-100 px-2 py-1 open:bg-slate-50">
      <summary className="flex cursor-pointer flex-wrap gap-x-2" title={t.show}>
        {item.prayer_slot && <span className="font-medium">{ar.ramadan.prayers[item.prayer_slot]}:</span>}
        {range && <span>{ayahRangeLabel(range)}</span>}
        {range && <span className="text-slate-500">({ayahCountLabel(range.ayah_count)})</span>}
        {juz && <span className={range ? 'text-slate-500' : undefined}>{range ? `(${juz})` : juz}</span>}
        {item.reading_reference && <span>{item.reading_reference}</span>}
        {item.notes && <span className="text-slate-500">— {item.notes}</span>}
      </summary>
      <div className="mt-2 flex flex-col gap-3 pb-2">
        {range && (
          <div className="grid gap-2 sm:grid-cols-2">
            <AyahPointCard label={t.start} point={range.start} />
            <AyahPointCard label={t.end} point={range.end} />
          </div>
        )}
        {item.reading_reference && (
          <div>
            <h4 className="text-xs font-semibold text-slate-600">{t.reference}</h4>
            <p>{item.reading_reference}</p>
          </div>
        )}
        <div>
          <h4 className="text-xs font-semibold text-slate-600">{t.notes}</h4>
          <p className={item.notes ? undefined : 'text-slate-500'}>{item.notes ?? t.noNotes}</p>
        </div>
        {hasText && (
          <p className="border-t border-slate-200 pt-2 text-xs text-slate-500">
            {t.textSource}{' '}
            <a href="https://tanzil.net" target="_blank" rel="noopener noreferrer" className="underline" dir="ltr">
              {t.textSourceLink}
            </a>
            <br />
            {t.fontPending}
          </p>
        )}
      </div>
    </details>
  )
}

function AyahPointCard({ label, point }: { label: string; point: AyahPointNamed }) {
  return (
    <section aria-label={label} className="rounded-md border border-slate-200 bg-white p-3">
      <h4 className="text-xs font-semibold text-slate-600">{label}</h4>
      <p className="font-semibold">{point.surah_name}</p>
      <p className="flex flex-wrap items-center gap-2">
        <span>{t.ayahN(point.ayah)}</span>
        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs">{t.revelation[point.revelation]}</span>
      </p>
      {point.text !== undefined && (
        // Verbatim source text: never truncated, clamped or restyled per glyph.
        <p dir="rtl" lang="ar" className="mt-2 text-xl leading-loose" data-quran-text>
          {point.text}
        </p>
      )}
    </section>
  )
}
