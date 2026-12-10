import type { FieldErrors } from '../../core/api/ApiError'
import type { AyahPoint, AyahRange, PrayerSlot, ProposedScheduleRow, ScheduleItem, ScheduleItemInput, Surah } from '../../core/api/types'

/** One editable row. Number fields stay strings while the user types. */
export interface ScheduleRow {
  key: string
  day_number: string
  prayer_slot: PrayerSlot | ''
  juz_start: string
  juz_end: string
  /** Exact ayah range (ADR-013): surah and ayah numbers as typed. */
  from_surah: string
  from_ayah: string
  to_surah: string
  to_ayah: string
  reading_reference: string
  notes: string
}

let nextKey = 0
const newKey = () => `row-${++nextKey}`

export function emptyRow(day: number): ScheduleRow {
  return {
    key: newKey(),
    day_number: String(day),
    prayer_slot: '',
    juz_start: '',
    juz_end: '',
    from_surah: '',
    from_ayah: '',
    to_surah: '',
    to_ayah: '',
    reading_reference: '',
    notes: '',
  }
}

/** A fresh copy of a row with a new identity, e.g. when duplicating. */
export function copyRow(row: ScheduleRow): ScheduleRow {
  return { ...row, key: newKey() }
}

/** Editor rows from a proposed distribution. */
export function rowsFromProposal(proposal: ProposedScheduleRow[]): ScheduleRow[] {
  return proposal.map((item) => ({
    ...emptyRow(item.day_number),
    prayer_slot: item.prayer_slot,
    from_surah: String(item.ayah_start.surah),
    from_ayah: String(item.ayah_start.ayah),
    to_surah: String(item.ayah_end.surah),
    to_ayah: String(item.ayah_end.ayah),
  }))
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
      from_surah: item.ayah_range ? String(item.ayah_range.start.surah) : '',
      from_ayah: item.ayah_range ? String(item.ayah_range.start.ayah) : '',
      to_surah: item.ayah_range ? String(item.ayah_range.end.surah) : '',
      to_ayah: item.ayah_range ? String(item.ayah_range.end.ayah) : '',
      reading_reference: item.reading_reference ?? '',
      notes: item.notes ?? '',
    }))
}

const intOrNull = (value: string) => (value.trim() === '' ? null : Number(value))
const textOrNull = (value: string) => (value.trim() === '' ? null : value.trim())

/**
 * Converts rows to the API payload in row order. display_order follows the
 * order of rows within each day. A juz range of one juz may be entered in
 * either field. A row with any ayah field sends an ayah range and no juz:
 * the API derives the juz from the ayahs. The API validates everything else.
 */
export function itemsFromRows(rows: ScheduleRow[]): ScheduleItemInput[] {
  const perDay = new Map<number, number>()
  return rows.map((row) => {
    const day = Number(row.day_number)
    const order = perDay.get(day) ?? 0
    perDay.set(day, order + 1)
    const start = intOrNull(row.juz_start)
    const end = intOrNull(row.juz_end)
    const ayahStart = point(row.from_surah, row.from_ayah)
    const ayahEnd = point(row.to_surah, row.to_ayah)
    const hasRange = ayahStart !== null || ayahEnd !== null
    return {
      day_number: day,
      prayer_slot: row.prayer_slot === '' ? null : row.prayer_slot,
      display_order: order,
      juz_start: hasRange ? null : (start ?? end),
      juz_end: hasRange ? null : (end ?? start),
      ayah_start: ayahStart,
      ayah_end: ayahEnd,
      reading_reference: textOrNull(row.reading_reference),
      notes: textOrNull(row.notes),
    }
  })
}

function point(surah: string, ayah: string): AyahPoint | null {
  if (surah.trim() === '' && ayah.trim() === '') return null
  return { surah: Number(surah), ayah: Number(ayah) }
}

/**
 * Maps `items.{index}.{field}` API errors to row index → field → message.
 * Nested ayah errors (`items.0.ayah_start.ayah`) belong to their point.
 */
export function rowErrors(details: FieldErrors): Record<number, Record<string, string>> {
  const result: Record<number, Record<string, string>> = {}
  for (const [path, messages] of Object.entries(details)) {
    const match = /^items\.(\d+)\.(\w+)(?:\.\w+)?$/.exec(path)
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

/**
 * Arabic label of an ayah range with the source surah names, e.g.
 * "سُورَةُ البَقَرَةِ: الآيات 142–252" or "سُورَةُ البَقَرَةِ 253 – سُورَةُ آلِ عِمۡرَانَ 92".
 */
export function ayahRangeLabel(range: AyahRange): string {
  const { start, end } = range
  if (start.surah === end.surah) {
    return start.ayah === end.ayah ? `${start.surah_name}: الآية ${start.ayah}` : `${start.surah_name}: الآيات ${start.ayah}–${end.ayah}`
  }
  return `${start.surah_name} ${start.ayah} – ${end.surah_name} ${end.ayah}`
}

export type AyahSpan = { kind: 'incomplete' } | { kind: 'backwards' } | { kind: 'count'; count: number }

/**
 * Number of ayahs from the row's first ayah to its last, inclusive, in mushaf
 * order. Needs both ends and the surah list; a range that ends before it
 * starts is reported as backwards. The API checks the same rule on save.
 */
export function ayahSpan(row: ScheduleRow, surahs: Surah[] | undefined): AyahSpan {
  if (!surahs || [row.from_surah, row.from_ayah, row.to_surah, row.to_ayah].some((value) => value.trim() === '')) {
    return { kind: 'incomplete' }
  }
  const position = (surah: string, ayah: string) => {
    const number = Number(surah)
    const before = surahs.filter((item) => item.number < number).reduce((sum, item) => sum + item.ayah_count, 0)
    return before + Number(ayah)
  }
  const count = position(row.to_surah, row.to_ayah) - position(row.from_surah, row.from_ayah) + 1
  return count < 1 ? { kind: 'backwards' } : { kind: 'count', count }
}

/** Arabic count of ayahs with the correct noun form: آية واحدة، آيتان، 3 آيات، 11 آية. */
export function ayahCountLabel(count: number): string {
  if (count === 1) return 'آية واحدة'
  if (count === 2) return 'آيتان'
  const lastTwo = count % 100
  return lastTwo >= 3 && lastTwo <= 10 ? `${count} آيات` : `${count} آية`
}

/** Next day to add when the user appends a row: the last row's day + 1, capped to the season. */
export function nextDay(rows: ScheduleRow[], dayCount: number): number {
  const last = rows.length > 0 ? Number(rows[rows.length - 1].day_number) || 0 : 0
  return Math.min(Math.max(last + 1, 1), dayCount)
}
