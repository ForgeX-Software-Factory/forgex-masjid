import { useId, useState } from 'react'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { describeError } from '../../core/api/describeError'
import type { DistributionInput, PrayerSlot, ProposedScheduleRow } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { useProposeDistribution } from './api'

const prayers: PrayerSlot[] = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'other']
const field = 'w-24 rounded border border-slate-300 px-2 py-1 text-sm'

interface DistributionPanelProps {
  planId: string
  dayCount: number
  hasRows: boolean
  onProposal(rows: ProposedScheduleRow[]): void
}

/**
 * Asks the server for a balanced split of the whole Qur'an over the chosen
 * days and prayers. The proposal only fills the editor; saving stays manual.
 */
export function DistributionPanel({ planId, dayCount, hasRows, onProposal }: DistributionPanelProps) {
  const id = useId()
  const propose = useProposeDistribution(planId)
  const [input, setInput] = useState<DistributionInput>({ first_day: 1, days: dayCount, sessions: ['isha'], unit: 'page' })
  const [confirming, setConfirming] = useState(false)
  const [proposedCount, setProposedCount] = useState<number | null>(null)

  const run = () =>
    propose.mutate(input, {
      onSuccess: (rows) => {
        onProposal(rows)
        setProposedCount(rows.length)
      },
      onSettled: () => setConfirming(false),
    })

  const toggle = (slot: PrayerSlot) =>
    setInput((current) => ({
      ...current,
      // Keep sessions in the day's prayer order.
      sessions: prayers.filter((p) => (p === slot ? !current.sessions.includes(slot) : current.sessions.includes(p))),
    }))

  return (
    <details className="rounded-lg border border-slate-200 bg-slate-50 p-4">
      <summary className="cursor-pointer font-semibold">{ar.ramadan.distribution.title}</summary>
      <p className="mt-2 text-sm text-slate-600">{ar.ramadan.distribution.hint}</p>
      <form
        className="mt-4 flex flex-wrap items-end gap-4"
        onSubmit={(event) => {
          event.preventDefault()
          setProposedCount(null)
          if (hasRows) setConfirming(true)
          else run()
        }}
      >
        <label className="flex flex-col gap-1 text-sm" htmlFor={`${id}-first`}>
          {ar.ramadan.distribution.firstDay}
          <input id={`${id}-first`} className={field} dir="ltr" type="number" min={1} max={dayCount} value={input.first_day}
            onChange={(e) => setInput({ ...input, first_day: Number(e.target.value) })} />
        </label>
        <label className="flex flex-col gap-1 text-sm" htmlFor={`${id}-days`}>
          {ar.ramadan.distribution.days}
          <input id={`${id}-days`} className={field} dir="ltr" type="number" min={1} max={dayCount} value={input.days}
            onChange={(e) => setInput({ ...input, days: Number(e.target.value) })} />
        </label>
        <fieldset className="flex flex-col gap-1 text-sm">
          <legend className="mb-1">{ar.ramadan.distribution.sessions}</legend>
          <div className="flex flex-wrap gap-3">
            {prayers.map((slot) => (
              <label key={slot} className="flex items-center gap-1">
                <input type="checkbox" checked={input.sessions.includes(slot)} onChange={() => toggle(slot)} />
                {ar.ramadan.prayers[slot]}
              </label>
            ))}
          </div>
        </fieldset>
        <fieldset className="flex flex-col gap-1 text-sm">
          <legend className="mb-1">{ar.ramadan.distribution.unit}</legend>
          <div className="flex flex-wrap gap-3">
            {(['page', 'hizb_quarter'] as const).map((unit) => (
              <label key={unit} className="flex items-center gap-1">
                <input type="radio" name={`${id}-unit`} checked={input.unit === unit} onChange={() => setInput({ ...input, unit })} />
                {ar.ramadan.distribution.units[unit]}
              </label>
            ))}
          </div>
        </fieldset>
        <Button type="submit" variant="secondary" disabled={propose.isPending || input.sessions.length === 0}>
          {ar.ramadan.distribution.propose}
        </Button>
      </form>
      {input.sessions.length === 0 && <p className="mt-2 text-sm text-amber-800">{ar.ramadan.distribution.needSession}</p>}
      {propose.isError && <div className="mt-3"><Alert tone="error">{describeError(propose.error)}</Alert></div>}
      {proposedCount !== null && <div className="mt-3"><Alert tone="success">{ar.ramadan.distribution.proposed(proposedCount)}</Alert></div>}
      <ConfirmDialog
        open={confirming}
        title={ar.ramadan.distribution.title}
        confirmLabel={ar.ramadan.distribution.replace}
        busy={propose.isPending}
        onCancel={() => setConfirming(false)}
        onConfirm={run}
      >
        {ar.ramadan.distribution.replaceConfirm}
      </ConfirmDialog>
    </details>
  )
}
