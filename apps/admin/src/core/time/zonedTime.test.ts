import { describe, expect, it } from 'vitest'
import { fromZonedInput, toZonedInput } from './zonedTime'

describe('zoned time', () => {
  it('converts mosque wall time to UTC regardless of the browser timezone', () => {
    expect(fromZonedInput('2027-02-10T21:00', 'Asia/Riyadh')).toBe('2027-02-10T18:00:00Z')
    expect(fromZonedInput('2027-02-10T00:30', 'Asia/Riyadh')).toBe('2027-02-09T21:30:00Z')
    expect(fromZonedInput('2027-02-10T21:00', 'UTC')).toBe('2027-02-10T21:00:00Z')
  })

  it('shows UTC instants as mosque wall time', () => {
    expect(toZonedInput('2027-02-10T18:00:00Z', 'Asia/Riyadh')).toBe('2027-02-10T21:00')
    expect(toZonedInput('2027-02-10T18:00:00+00:00', 'Europe/London')).toBe('2027-02-10T18:00')
  })

  it('handles daylight saving time', () => {
    // London is UTC+1 in summer.
    expect(fromZonedInput('2027-07-01T12:00', 'Europe/London')).toBe('2027-07-01T11:00:00Z')
    expect(toZonedInput('2027-07-01T11:00:00Z', 'Europe/London')).toBe('2027-07-01T12:00')
  })

  it('round-trips', () => {
    for (const zone of ['Asia/Riyadh', 'Africa/Cairo', 'America/New_York', 'Asia/Kolkata']) {
      expect(toZonedInput(fromZonedInput('2027-03-05T19:45', zone), zone)).toBe('2027-03-05T19:45')
    }
  })
})
