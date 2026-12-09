import { useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { SelectField, TextAreaField, TextField } from '../../components/Field'
import { ApiError } from '../../core/api/ApiError'
import type { Competition, CompetitionInput, Season } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fromZonedInput, toZonedInput } from '../../core/time/zonedTime'

interface CompetitionFormProps {
  competition?: Competition
  /** The mosque's timezone: times are entered and shown in it. */
  timezone: string
  seasons: Season[]
  submitLabel: string
  submitting: boolean
  error: unknown
  onSubmit(input: CompetitionInput): void
}

interface Values {
  title: string
  description: string
  season_id: string
  starts_at: string
  ends_at: string
  results_reveal_at: string
  max_attempts: string
  shuffle_questions: boolean
  shuffle_options: boolean
}

function initial(competition: Competition | undefined, timezone: string): Values {
  const zoned = (iso: string | null | undefined) => (iso ? toZonedInput(iso, timezone) : '')
  return {
    title: competition?.title ?? '',
    description: competition?.description ?? '',
    season_id: competition?.season_id ?? '',
    starts_at: zoned(competition?.starts_at),
    ends_at: zoned(competition?.ends_at),
    results_reveal_at: zoned(competition?.results_reveal_at),
    max_attempts: String(competition?.max_attempts ?? 1),
    shuffle_questions: competition?.shuffle_questions ?? false,
    shuffle_options: competition?.shuffle_options ?? false,
  }
}

/**
 * Create or edit a competition. After publication only the title, description
 * and reveal time are editable; archived competitions are read-only. The API
 * validates everything.
 */
export function CompetitionForm({ competition, timezone, seasons, submitLabel, submitting, error, onSubmit }: CompetitionFormProps) {
  const [values, setValues] = useState<Values>(() => initial(competition, timezone))

  // Reset the form when a saved competition arrives from the server.
  const [source, setSource] = useState(competition)
  if (source !== competition) {
    setSource(competition)
    setValues(initial(competition, timezone))
  }

  const archived = competition?.status === 'archived'
  const locked = archived || (competition !== undefined && competition.status !== 'draft')
  const fieldError = (field: string) => (error instanceof ApiError ? error.details[field]?.[0] : undefined)
  const set = (field: keyof Values) => (event: { target: { value: string } }) =>
    setValues((current) => ({ ...current, [field]: event.target.value }))
  const toggle = (field: 'shuffle_questions' | 'shuffle_options') => (event: { target: { checked: boolean } }) =>
    setValues((current) => ({ ...current, [field]: event.target.checked }))
  const utc = (value: string) => (value === '' ? null : fromZonedInput(value, timezone))

  const submit = (event: FormEvent) => {
    event.preventDefault()
    const always: CompetitionInput = {
      title: values.title.trim(),
      description: values.description.trim() || null,
      results_reveal_at: utc(values.results_reveal_at),
    }
    onSubmit(
      locked
        ? always
        : {
            ...always,
            season_id: values.season_id || null,
            starts_at: utc(values.starts_at) ?? '',
            ends_at: utc(values.ends_at) ?? '',
            max_attempts: Number(values.max_attempts),
            shuffle_questions: values.shuffle_questions,
            shuffle_options: values.shuffle_options,
          },
    )
  }

  return (
    <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2" noValidate>
      <div className="sm:col-span-2">
        <TextField
          label={ar.competitions.fields.title}
          value={values.title}
          onChange={set('title')}
          maxLength={200}
          required
          disabled={archived}
          error={fieldError('title')}
        />
      </div>
      <div className="sm:col-span-2">
        <TextAreaField
          label={ar.competitions.fields.description}
          value={values.description}
          onChange={set('description')}
          maxLength={5000}
          disabled={archived}
          error={fieldError('description')}
        />
      </div>
      <TextField
        type="datetime-local"
        label={ar.competitions.fields.startsAt}
        value={values.starts_at}
        onChange={set('starts_at')}
        required
        disabled={locked}
        error={fieldError('starts_at')}
      />
      <TextField
        type="datetime-local"
        label={ar.competitions.fields.endsAt}
        value={values.ends_at}
        onChange={set('ends_at')}
        required
        disabled={locked}
        error={fieldError('ends_at')}
      />
      <TextField
        type="datetime-local"
        label={ar.competitions.fields.revealAt}
        value={values.results_reveal_at}
        onChange={set('results_reveal_at')}
        disabled={archived}
        error={fieldError('results_reveal_at')}
      />
      <TextField
        type="number"
        label={ar.competitions.fields.maxAttempts}
        value={values.max_attempts}
        onChange={set('max_attempts')}
        min={1}
        max={10}
        disabled={locked}
        error={fieldError('max_attempts')}
      />
      <SelectField
        label={ar.competitions.fields.season}
        value={values.season_id}
        onChange={set('season_id')}
        disabled={locked}
        error={fieldError('season_id')}
      >
        <option value="">{ar.competitions.fields.noSeason}</option>
        {seasons.map((season) => (
          <option key={season.id} value={season.id}>
            {season.label}
          </option>
        ))}
      </SelectField>
      <div className="flex flex-col justify-end gap-2 text-sm">
        <label className="flex items-center gap-2">
          <input type="checkbox" checked={values.shuffle_questions} onChange={toggle('shuffle_questions')} disabled={locked} />
          {ar.competitions.fields.shuffleQuestions}
        </label>
        <label className="flex items-center gap-2">
          <input type="checkbox" checked={values.shuffle_options} onChange={toggle('shuffle_options')} disabled={locked} />
          {ar.competitions.fields.shuffleOptions}
        </label>
      </div>
      <p className="text-xs text-slate-500 sm:col-span-2">
        {ar.competitions.timesIn(timezone)} {locked && !archived && ar.competitions.lockedHint}
      </p>
      {!archived && (
        <div className="sm:col-span-2">
          <Button type="submit" disabled={submitting}>
            {submitting ? ar.saving : submitLabel}
          </Button>
        </div>
      )}
    </form>
  )
}
