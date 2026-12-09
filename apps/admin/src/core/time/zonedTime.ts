/**
 * Conversions between UTC instants and wall-clock times in an IANA timezone,
 * using Intl only. Competition times are entered and shown in the mosque's
 * timezone, independent of the browser's timezone.
 */

/** Offset of [timeZone] from UTC at [instant], in minutes (e.g. +180 for Asia/Riyadh). */
function offsetMinutes(instant: Date, timeZone: string): number {
  const parts = Object.fromEntries(
    new Intl.DateTimeFormat('en-US', {
      timeZone,
      hourCycle: 'h23',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    })
      .formatToParts(instant)
      .map((part) => [part.type, part.value]),
  )
  const asUtc = Date.UTC(
    Number(parts.year),
    Number(parts.month) - 1,
    Number(parts.day),
    Number(parts.hour),
    Number(parts.minute),
    Number(parts.second),
  )
  return Math.round((asUtc - Math.floor(instant.getTime() / 1000) * 1000) / 60000)
}

/** `YYYY-MM-DDTHH:mm` wall time in [timeZone] for an ISO instant (for datetime-local inputs). */
export function toZonedInput(iso: string, timeZone: string): string {
  const instant = new Date(iso)
  const local = new Date(instant.getTime() + offsetMinutes(instant, timeZone) * 60000)
  return local.toISOString().slice(0, 16)
}

/** ISO UTC instant for a `YYYY-MM-DDTHH:mm` wall time in [timeZone]. */
export function fromZonedInput(value: string, timeZone: string): string {
  const [date, time] = value.split('T')
  const [year, month, day] = date.split('-').map(Number)
  const [hour, minute] = time.split(':').map(Number)
  const wall = Date.UTC(year, month - 1, day, hour, minute)
  // Two passes settle the offset around DST changes.
  let instant = wall - offsetMinutes(new Date(wall), timeZone) * 60000
  instant = wall - offsetMinutes(new Date(instant), timeZone) * 60000
  return new Date(instant).toISOString().replace('.000Z', 'Z')
}

/** Human-readable date and time in [timeZone], Arabic locale with Latin digits. */
export function formatZoned(iso: string, timeZone: string): string {
  return new Intl.DateTimeFormat('ar-SA-u-nu-latn-ca-gregory', {
    timeZone,
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(new Date(iso))
}
