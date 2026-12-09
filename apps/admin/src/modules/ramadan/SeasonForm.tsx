import { useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { ApiError } from '../../core/api/ApiError'
import type { AdminSeason, SeasonInput } from '../../core/api/types'
import { ar } from '../../core/localization/ar'

interface SeasonFormProps {
  season?: AdminSeason
  defaultTimezone: string
  submitLabel: string
  submitting: boolean
  error: unknown
  onSubmit(input: SeasonInput): void
}

interface Values {
  label: string
  hijri_year: string
  start_date: string
  end_date: string
  timezone: string
}

function initial(season: AdminSeason | undefined, timezone: string): Values {
  return {
    label: season?.label ?? '',
    hijri_year: season?.hijri_year?.toString() ?? '',
    start_date: season?.start_date ?? '',
    end_date: season?.end_date ?? '',
    timezone: season?.timezone ?? timezone,
  }
}

/**
 * Create or edit a season. Dates and timezone are editable only while the
 * season is a draft; archived seasons are fully read-only. The API validates.
 */
export function SeasonForm({ season, defaultTimezone, submitLabel, submitting, error, onSubmit }: SeasonFormProps) {
  const [values, setValues] = useState<Values>(() => initial(season, defaultTimezone))

  // Reset the form when a saved season arrives from the server.
  const [source, setSource] = useState(season)
  if (source !== season) {
    setSource(season)
    setValues(initial(season, defaultTimezone))
  }

  const archived = season?.status === 'archived'
  const datesLocked = season !== undefined && season.status !== 'draft'
  const fieldError = (field: string) => (error instanceof ApiError ? error.details[field]?.[0] : undefined)
  const set = (field: keyof Values) => (event: { target: { value: string } }) =>
    setValues((current) => ({ ...current, [field]: event.target.value }))

  const submit = (event: FormEvent) => {
    event.preventDefault()
    const input: SeasonInput = {
      label: values.label.trim(),
      hijri_year: values.hijri_year.trim() === '' ? null : Number(values.hijri_year),
    }
    if (!datesLocked) {
      input.start_date = values.start_date
      input.end_date = values.end_date
      input.timezone = values.timezone.trim()
    }
    onSubmit(input)
  }

  return (
    <form onSubmit={submit} noValidate className="flex flex-col gap-4">
      <fieldset disabled={archived || submitting} className="grid gap-4 md:grid-cols-2">
        <TextField
          label={ar.ramadan.label}
          hint={ar.ramadan.labelHint}
          required
          value={values.label}
          onChange={set('label')}
          error={fieldError('label')}
        />
        <TextField
          label={ar.ramadan.hijriYear}
          inputMode="numeric"
          dir="ltr"
          value={values.hijri_year}
          onChange={set('hijri_year')}
          error={fieldError('hijri_year')}
        />
        <TextField
          label={ar.ramadan.startDate}
          type="date"
          required
          disabled={datesLocked}
          value={values.start_date}
          onChange={set('start_date')}
          error={fieldError('start_date')}
        />
        <TextField
          label={ar.ramadan.endDate}
          type="date"
          required
          disabled={datesLocked}
          value={values.end_date}
          onChange={set('end_date')}
          error={fieldError('end_date')}
        />
        <TextField
          label={ar.ramadan.timezone}
          dir="ltr"
          disabled={datesLocked}
          hint={datesLocked ? ar.ramadan.datesLockedHint : undefined}
          value={values.timezone}
          onChange={set('timezone')}
          error={fieldError('timezone')}
        />
      </fieldset>
      {!archived && (
        <div>
          <Button type="submit" disabled={submitting || values.label.trim() === ''}>
            {submitting ? ar.saving : submitLabel}
          </Button>
        </div>
      )}
    </form>
  )
}
