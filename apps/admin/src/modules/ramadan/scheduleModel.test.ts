import { describe, expect, it } from 'vitest'
import type { ScheduleItem } from '../../core/api/types'
import { emptyRow, groupByDay, itemsFromRows, juzLabel, nextDay, rowErrors, rowsFromItems } from './scheduleModel'

const item = (overrides: Partial<ScheduleItem>): ScheduleItem => ({
  id: 'x',
  day_number: 1,
  schedule_date: '2027-02-08',
  prayer_slot: null,
  display_order: 0,
  juz_start: null,
  juz_end: null,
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
      { day_number: 1, prayer_slot: 'fajr', display_order: 0, juz_start: 1, juz_end: 1, reading_reference: null, notes: null },
      { day_number: 1, prayer_slot: null, display_order: 1, juz_start: 2, juz_end: 2, reading_reference: 'البقرة 1–50', notes: null },
      { day_number: 2, prayer_slot: null, display_order: 0, juz_start: 3, juz_end: 4, reading_reference: null, notes: null },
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
})
