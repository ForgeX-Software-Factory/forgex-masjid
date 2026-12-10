import { Button } from '../../components/Button'
import type { PrayerSlot, Surah } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { ayahCountLabel, ayahSpan, copyRow, emptyRow, nextDay, type ScheduleRow } from './scheduleModel'

const prayers: PrayerSlot[] = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'other']

interface ScheduleEditorProps {
  rows: ScheduleRow[]
  /** Surah names and ayah counts; numbers are shown while they load. */
  surahs: Surah[] | undefined
  dayCount: number
  errors: Record<number, Record<string, string>>
  readOnly: boolean
  onChange(rows: ScheduleRow[]): void
}

const cell = 'w-full rounded border border-slate-300 px-2 py-1 text-sm disabled:bg-slate-100 aria-[invalid=true]:border-red-600'

/**
 * Bulk editor for schedule rows. Any number of rows per day; rows keep their
 * order within a day. Nothing assumes a fixed number of juz or prayers. A row
 * may name an exact ayah range (surah and ayah, ADR-013) or whole juz.
 */
export function ScheduleEditor({ rows, surahs, dayCount, errors, readOnly, onChange }: ScheduleEditorProps) {
  const update = (index: number, field: keyof ScheduleRow, value: string) =>
    onChange(rows.map((row, i) => (i === index ? { ...row, [field]: value } : row)))
  const updateMany = (index: number, values: Partial<ScheduleRow>) =>
    onChange(rows.map((row, i) => (i === index ? { ...row, ...values } : row)))
  const surahNumbers = surahs?.map((surah) => surah.number) ?? Array.from({ length: 114 }, (_, i) => i + 1)
  const ayahCount = (surah: string) => surahs?.find((item) => item.number === Number(surah))?.ayah_count
  const insertAfter = (index: number, row: ScheduleRow) => onChange([...rows.slice(0, index + 1), row, ...rows.slice(index + 1)])
  const remove = (index: number) => onChange(rows.filter((_, i) => i !== index))

  return (
    <div className="flex flex-col gap-3">
      {rows.length === 0 ? (
        <p className="text-sm text-slate-600">{ar.ramadan.emptySchedule}</p>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[90rem] text-sm">
            <caption className="sr-only">{ar.ramadan.editSchedule}</caption>
            <thead className="bg-slate-100 text-slate-700">
              <tr>
                <th scope="col" className="w-20 p-2 text-start">{ar.ramadan.day}</th>
                <th scope="col" className="w-28 p-2 text-start">{ar.ramadan.prayer}</th>
                <th scope="col" className="w-64 p-2 text-start">{ar.ramadan.ayahFrom}</th>
                <th scope="col" className="w-64 p-2 text-start">{ar.ramadan.ayahTo}</th>
                <th scope="col" className="w-24 p-2 text-start">{ar.ramadan.ayahCount}</th>
                <th scope="col" className="w-20 p-2 text-start">{ar.ramadan.juzStart}</th>
                <th scope="col" className="w-20 p-2 text-start">{ar.ramadan.juzEnd}</th>
                <th scope="col" className="p-2 text-start">{ar.ramadan.reference}</th>
                <th scope="col" className="p-2 text-start">{ar.ramadan.notes}</th>
                <th scope="col" className="w-40 p-2"><span className="sr-only">actions</span></th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row, index) => {
                const rowError = errors[index] ?? {}
                const messages = Object.values(rowError)
                const label = (field: string) => `${field} — ${ar.ramadan.dayN(Number(row.day_number) || 0)} (#${index + 1})`
                return (
                  <tr key={row.key} className="border-t border-slate-100 align-top">
                    <td className="p-2">
                      <input
                        aria-label={label(ar.ramadan.day)}
                        aria-invalid={rowError.day_number ? true : undefined}
                        className={cell}
                        dir="ltr"
                        inputMode="numeric"
                        disabled={readOnly}
                        value={row.day_number}
                        onChange={(e) => update(index, 'day_number', e.target.value)}
                      />
                    </td>
                    <td className="p-2">
                      <select
                        aria-label={label(ar.ramadan.prayer)}
                        aria-invalid={rowError.prayer_slot ? true : undefined}
                        className={cell}
                        disabled={readOnly}
                        value={row.prayer_slot}
                        onChange={(e) => update(index, 'prayer_slot', e.target.value)}
                      >
                        <option value="">{ar.ramadan.noPrayer}</option>
                        {prayers.map((slot) => (
                          <option key={slot} value={slot}>
                            {ar.ramadan.prayers[slot]}
                          </option>
                        ))}
                      </select>
                    </td>
                    {(['from', 'to'] as const).map((end) => {
                      const surahField = end === 'from' ? 'from_surah' : 'to_surah'
                      const ayahField = end === 'from' ? 'from_ayah' : 'to_ayah'
                      const errorKey = end === 'from' ? 'ayah_start' : 'ayah_end'
                      const heading = end === 'from' ? ar.ramadan.ayahFrom : ar.ramadan.ayahTo
                      const max = ayahCount(row[surahField])
                      return (
                        <td key={end} className="p-2">
                          <div className="flex gap-1">
                            <select
                              aria-label={label(`${heading} — ${ar.ramadan.surah}`)}
                              aria-invalid={rowError[errorKey] ? true : undefined}
                              className={`${cell} min-w-0 flex-1`}
                              disabled={readOnly}
                              value={row[surahField]}
                              onChange={(e) => {
                                // A new surah starts at its first ayah or ends at its last one.
                                const count = ayahCount(e.target.value)
                                const ayah = e.target.value === '' ? '' : end === 'from' ? '1' : count ? String(count) : row[ayahField]
                                updateMany(index, { [surahField]: e.target.value, [ayahField]: ayah })
                              }}
                            >
                              <option value="">—</option>
                              {surahNumbers.map((number) => (
                                <option key={number} value={number}>
                                  {number}. {surahs?.[number - 1]?.name ?? ar.ramadan.surahN(number)}
                                </option>
                              ))}
                            </select>
                            {surahs ? (
                              // Once a surah is chosen, its ayahs are listed for selection.
                              <select
                                aria-label={label(`${heading} — ${ar.ramadan.ayah}`)}
                                aria-invalid={rowError[errorKey] ? true : undefined}
                                className={`${cell} w-20`}
                                disabled={readOnly || max === undefined}
                                title={max === undefined ? ar.ramadan.chooseSurahFirst : undefined}
                                value={row[ayahField]}
                                onChange={(e) => update(index, ayahField, e.target.value)}
                              >
                                {max === undefined ? (
                                  <option value="">—</option>
                                ) : (
                                  <>
                                    {row[ayahField] === '' && <option value="">—</option>}
                                    {Array.from({ length: max }, (_, i) => (
                                      <option key={i + 1} value={i + 1}>
                                        {i + 1}
                                      </option>
                                    ))}
                                  </>
                                )}
                              </select>
                            ) : (
                              // Surah list unavailable: fall back to typing the number.
                              <input
                                aria-label={label(`${heading} — ${ar.ramadan.ayah}`)}
                                aria-invalid={rowError[errorKey] ? true : undefined}
                                className={`${cell} w-20`}
                                dir="ltr"
                                type="number"
                                min={1}
                                inputMode="numeric"
                                disabled={readOnly}
                                value={row[ayahField]}
                                onChange={(e) => update(index, ayahField, e.target.value)}
                              />
                            )}
                          </div>
                        </td>
                      )
                    })}
                    <td className="p-2">
                      {(() => {
                        const span = ayahSpan(row, surahs)
                        if (span.kind === 'incomplete') return <span className="text-slate-400">—</span>
                        if (span.kind === 'backwards') {
                          return <span className="text-xs font-medium text-red-700">{ar.ramadan.rangeBackwards}</span>
                        }
                        return (
                          <output aria-label={label(ar.ramadan.ayahCount)} className="font-medium text-brand-700">
                            {ayahCountLabel(span.count)}
                          </output>
                        )
                      })()}
                    </td>
                    {(['juz_start', 'juz_end'] as const).map((field) => (
                      <td key={field} className="p-2">
                        <input
                          aria-label={label(field === 'juz_start' ? ar.ramadan.juzStart : ar.ramadan.juzEnd)}
                          aria-invalid={rowError[field] ? true : undefined}
                          className={cell}
                          dir="ltr"
                          inputMode="numeric"
                          disabled={readOnly}
                          value={row[field]}
                          onChange={(e) => update(index, field, e.target.value)}
                        />
                      </td>
                    ))}
                    <td className="p-2">
                      <input
                        aria-label={label(ar.ramadan.reference)}
                        aria-invalid={rowError.reading_reference ? true : undefined}
                        title={ar.ramadan.referenceHint}
                        maxLength={200}
                        className={cell}
                        disabled={readOnly}
                        value={row.reading_reference}
                        onChange={(e) => update(index, 'reading_reference', e.target.value)}
                      />
                    </td>
                    <td className="p-2">
                      <input
                        aria-label={label(ar.ramadan.notes)}
                        aria-invalid={rowError.notes ? true : undefined}
                        maxLength={500}
                        className={cell}
                        disabled={readOnly}
                        value={row.notes}
                        onChange={(e) => update(index, 'notes', e.target.value)}
                      />
                      {messages.length > 0 && (
                        <ul className="mt-1 text-xs text-red-700" role="alert">
                          {messages.map((message) => (
                            <li key={message}>{message}</li>
                          ))}
                        </ul>
                      )}
                    </td>
                    <td className="p-2">
                      {!readOnly && (
                        <div className="flex gap-1">
                          <Button variant="secondary" className="min-h-8 px-2 py-1 text-xs" onClick={() => insertAfter(index, copyRow(row))}>
                            {ar.ramadan.duplicateRow}
                          </Button>
                          <Button variant="secondary" className="min-h-8 px-2 py-1 text-xs" onClick={() => remove(index)}>
                            {ar.ramadan.removeRow}
                          </Button>
                        </div>
                      )}
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}
      {!readOnly && (
        <div className="flex flex-wrap gap-2">
          <Button
            variant="secondary"
            onClick={() => onChange([...rows, emptyRow(rows.length > 0 ? Number(rows[rows.length - 1].day_number) || 1 : 1)])}
          >
            {ar.ramadan.addRow}
          </Button>
          <Button variant="secondary" onClick={() => onChange([...rows, emptyRow(nextDay(rows, dayCount))])}>
            {ar.ramadan.addDay}
          </Button>
        </div>
      )}
      <p className="text-xs text-slate-500">{ar.ramadan.ayahRangeHint}</p>
      <p className="text-xs text-slate-500">{ar.ramadan.referenceHint}</p>
    </div>
  )
}
