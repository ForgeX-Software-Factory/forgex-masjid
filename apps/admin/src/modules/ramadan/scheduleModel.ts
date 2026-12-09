import type { FieldErrors } from '../../core/api/ApiError'
import type { PrayerSlot, ScheduleItem, ScheduleItemInput } from '../../core/api/types'

/** One editable row. Number fields stay strings while the user types. */
export interface ScheduleRow {
  key: string
  day_number: string
  prayer_slot: PrayerSlot | ''
  juz_start: string
  juz_end: string
  reading_reference: string
  notes: string
}

let nextKey = 0
const newKey = () => `row-${++nextKey}`

export function emptyRow(day: number): ScheduleRow {
  return { key: newKey(), day_number: String(day), prayer_slot: '', juz_start: '', juz_end: '', reading_reference: '', notes: '' }
}

export function rowsFromItems(items: ScheduleItem[]): ScheduleRow[] {
  return [...items]
    .sort((a, b) => a.day_number - b.day_number || a.display_order - b.display_order)
    .map((item) => ({
      key: newKey(),
      day_number: String(item.day_number),
      prayer_slot: item.prayer_slot ?? '',
      juz_start: item.juz_start?.toString() ?? '',
      juz_end: item.juz_end?.toString() ?? '',
      reading_reference: item.reading_reference ?? '',
      notes: item.notes ?? '',
    }))
}

const intOrNull = (value: string) => (value.trim() === '' ? null : Number(value))
const textOrNull = (value: string) => (value.trim() === '' ? null : value.trim())

/**
 * Converts rows to the API payload in row order. display_order follows the
 * order of rows within each day. A juz range of one juz may be entered in
 * either field. The API validates everything else.
 */
export function itemsFromRows(rows: ScheduleRow[]): ScheduleItemInput[] {
  const perDay = new Map<number, number>()
  return rows.map((row) => {
    const day = Number(row.day_number)
    const order = perDay.get(day) ?? 0
    perDay.set(day, order + 1)
    const start = intOrNull(row.juz_start)
    const end = intOrNull(row.juz_end)
    return {
      day_number: day,
      prayer_slot: row.prayer_slot === '' ? null : row.prayer_slot,
      display_order: order,
      juz_start: start ?? end,
      juz_end: end ?? start,
      reading_reference: textOrNull(row.reading_reference),
      notes: textOrNull(row.notes),
    }
  })
}

/** Maps `items.{index}.{field}` API errors to row index → field → message. */
export function rowErrors(details: FieldErrors): Record<number, Record<string, string>> {
  const result: Record<number, Record<string, string>> = {}
  for (const [path, messages] of Object.entries(details)) {
    const match = /^items\.(\d+)\.(\w+)$/.exec(path)
    if (!match) continue
    const index = Number(match[1])
    result[index] = { ...result[index], [match[2]]: messages[0] }
  }
  return result
}

export interface DayGroup<T> {
  day: number
  date: string | null
  items: T[]
}

/** Groups schedule items by day for preview, in day then display order. */
export function groupByDay(items: ScheduleItem[]): DayGroup<ScheduleItem>[] {
  const groups = new Map<number, DayGroup<ScheduleItem>>()
  for (const item of [...items].sort((a, b) => a.day_number - b.day_number || a.display_order - b.display_order)) {
    const group = groups.get(item.day_number) ?? { day: item.day_number, date: item.schedule_date, items: [] }
    group.items.push(item)
    groups.set(item.day_number, group)
  }
  return [...groups.values()]
}

/** Arabic juz label, e.g. "الجزء 3" or "الأجزاء 4–6". */
export function juzLabel(start: number | null, end: number | null): string | null {
  if (start === null) return null
  return end === null || end === start ? `الجزء ${start}` : `الأجزاء ${start}–${end}`
}

/** Next day to add when the user appends a row: the last row's day + 1, capped to the season. */
export function nextDay(rows: ScheduleRow[], dayCount: number): number {
  const last = rows.length > 0 ? Number(rows[rows.length - 1].day_number) || 0 : 0
  return Math.min(Math.max(last + 1, 1), dayCount)
}
