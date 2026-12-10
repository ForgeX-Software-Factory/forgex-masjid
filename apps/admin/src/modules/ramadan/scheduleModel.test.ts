import { describe, expect, it } from 'vitest'
import type { ScheduleItem } from '../../core/api/types'
import { ayahCountLabel, ayahRangeLabel, ayahSpan, emptyRow, groupByDay, itemsFromRows, juzLabel, nextDay, rowErrors, rowsFromItems, rowsFromProposal } from './scheduleModel'

const item = (overrides: Partial<ScheduleItem>): ScheduleItem => ({
  id: 'x',
  day_number: 1,
  schedule_date: '2027-02-08',
  prayer_slot: null,
  display_order: 0,
  juz_start: null,
  juz_end: null,
  ayah_range: null,
  reading_reference: null,
  notes: null,
  ...overrides,
})

describe('schedule model', () => {
  it('orders rows by day then display order', () => {
    const rows = rowsFromItems([
      item({ day_number: 2, display_order: 0, juz_start: 2 }),
      item({ day_number: 1, display_order: 1, juz_start: 9 }),
      item({ day_number: 1, display_order: 0, juz_start: 1 }),
    ])
    expect(rows.map((row) => [row.day_number, row.juz_start])).toEqual([
      ['1', '1'],
      ['1', '9'],
      ['2', '2'],
    ])
  })

  it('numbers display_order per day in row order and fills a single juz into both fields', () => {
    const rows = [
      { ...emptyRow(1), prayer_slot: 'fajr' as const, juz_start: '1' },
      { ...emptyRow(1), juz_end: '2', reading_reference: '  البقرة 1–50 ' },
      { ...emptyRow(2), juz_start: '3', juz_end: '4', notes: '' },
    ]
    expect(itemsFromRows(rows)).toEqual([
      { day_number: 1, prayer_slot: 'fajr', display_order: 0, juz_start: 1, juz_end: 1, ayah_start: null, ayah_end: null, reading_reference: null, notes: null },
      { day_number: 1, prayer_slot: null, display_order: 1, juz_start: 2, juz_end: 2, ayah_start: null, ayah_end: null, reading_reference: 'البقرة 1–50', notes: null },
      { day_number: 2, prayer_slot: null, display_order: 0, juz_start: 3, juz_end: 4, ayah_start: null, ayah_end: null, reading_reference: null, notes: null },
    ])
  })

  it('maps item field errors to row indexes and ignores other fields', () => {
    expect(rowErrors({ 'items.2.juz_end': ['bad end'], 'items.2.day_number': ['bad day'], items: ['too many'] })).toEqual({
      2: { juz_end: 'bad end', day_number: 'bad day' },
    })
  })

  it('groups items by day for the preview', () => {
    const groups = groupByDay([
      item({ id: 'b', day_number: 2, schedule_date: '2027-02-09' }),
      item({ id: 'a2', day_number: 1, display_order: 1 }),
      item({ id: 'a1', day_number: 1, display_order: 0 }),
    ])
    expect(groups.map((group) => [group.day, group.date, group.items.map((i) => i.id)])).toEqual([
      [1, '2027-02-08', ['a1', 'a2']],
      [2, '2027-02-09', ['b']],
    ])
  })

  it('labels juz references without any Qur’anic text', () => {
    expect(juzLabel(null, null)).toBeNull()
    expect(juzLabel(3, 3)).toBe('الجزء 3')
    expect(juzLabel(4, 6)).toBe('الأجزاء 4–6')
  })

  it('caps the next day to the season length', () => {
    expect(nextDay([], 30)).toBe(1)
    expect(nextDay([emptyRow(5)], 30)).toBe(6)
    expect(nextDay([emptyRow(30)], 30)).toBe(30)
  })

  it('sends ayah ranges as points and leaves the juz to the server', () => {
    const rows = [{ ...emptyRow(1), from_surah: '2', from_ayah: '142', to_surah: '2', to_ayah: '252', juz_start: '9' }]
    expect(itemsFromRows(rows)[0]).toMatchObject({
      ayah_start: { surah: 2, ayah: 142 },
      ayah_end: { surah: 2, ayah: 252 },
      juz_start: null,
      juz_end: null,
    })
    // A half-filled range is still sent so the API can name the missing part.
    expect(itemsFromRows([{ ...emptyRow(1), from_surah: '3', from_ayah: '1' }])[0]).toMatchObject({ ayah_start: { surah: 3, ayah: 1 }, ayah_end: null })
  })

  it('round-trips ayah ranges and maps nested ayah errors to their point', () => {
    const range = { start: { surah: 2, ayah: 142, surah_name: 'البقرة', revelation: 'medinan' as const }, end: { surah: 3, ayah: 92, surah_name: 'آل عمران', revelation: 'medinan' as const }, ayah_count: 237 }
    const [row] = rowsFromItems([item({ ayah_range: range })])
    expect([row.from_surah, row.from_ayah, row.to_surah, row.to_ayah]).toEqual(['2', '142', '3', '92'])
    expect(rowErrors({ 'items.0.ayah_start.ayah': ['Surah 2 has 286 ayahs.'] })).toEqual({ 0: { ayah_start: 'Surah 2 has 286 ayahs.' } })
  })

  it('labels ranges within one surah and across surahs', () => {
    const point = (surah: number, ayah: number, surah_name: string) => ({ surah, ayah, surah_name, revelation: 'meccan' as const })
    expect(ayahRangeLabel({ start: point(2, 142, 'البقرة'), end: point(2, 252, 'البقرة'), ayah_count: 111 })).toBe('البقرة: الآيات 142–252')
    expect(ayahRangeLabel({ start: point(2, 5, 'البقرة'), end: point(2, 5, 'البقرة'), ayah_count: 1 })).toBe('البقرة: الآية 5')
    expect(ayahRangeLabel({ start: point(2, 253, 'البقرة'), end: point(3, 92, 'آل عمران'), ayah_count: 126 })).toBe('البقرة 253 – آل عمران 92')
  })

  it('turns a proposal into editable rows', () => {
    const rows = rowsFromProposal([
      { day_number: 1, prayer_slot: 'fajr', display_order: 1, ayah_start: { surah: 1, ayah: 1 }, ayah_end: { surah: 2, ayah: 141 }, ayah_range: { start: { surah: 1, ayah: 1, surah_name: '', revelation: 'meccan' as const }, end: { surah: 2, ayah: 141, surah_name: '', revelation: 'meccan' as const }, ayah_count: 148 } },
    ])
    expect(rows[0]).toMatchObject({ day_number: '1', prayer_slot: 'fajr', from_surah: '1', from_ayah: '1', to_surah: '2', to_ayah: '141', juz_start: '' })
  })

  it('counts the ayahs between both ends across surahs', () => {
    const surahs = [
      { number: 1, name: 'الفاتحة', ayah_count: 7, revelation: 'meccan' as const },
      { number: 2, name: 'البقرة', ayah_count: 286, revelation: 'medinan' as const },
      { number: 3, name: 'آل عمران', ayah_count: 200, revelation: 'medinan' as const },
    ]
    const row = (from: [string, string], to: [string, string]) => ({ ...emptyRow(1), from_surah: from[0], from_ayah: from[1], to_surah: to[0], to_ayah: to[1] })
    expect(ayahSpan(row(['1', '1'], ['2', '141']), surahs)).toEqual({ kind: 'count', count: 148 })
    expect(ayahSpan(row(['2', '253'], ['3', '92']), surahs)).toEqual({ kind: 'count', count: 126 })
    expect(ayahSpan(row(['2', '5'], ['2', '5']), surahs)).toEqual({ kind: 'count', count: 1 })
    expect(ayahSpan(row(['3', '1'], ['2', '286']), surahs)).toEqual({ kind: 'backwards' })
    expect(ayahSpan(row(['2', '1'], ['', '']), surahs)).toEqual({ kind: 'incomplete' })
    expect(ayahSpan(row(['2', '1'], ['2', '9']), undefined)).toEqual({ kind: 'incomplete' })
  })

  it('uses the Arabic noun form that matches the count', () => {
    expect([1, 2, 3, 10, 11, 99, 100, 103, 111].map(ayahCountLabel)).toEqual([
      'آية واحدة', 'آيتان', '3 آيات', '10 آيات', '11 آية', '99 آية', '100 آية', '103 آيات', '111 آية',
    ])
  })
})
