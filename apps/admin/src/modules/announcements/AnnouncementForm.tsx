import { useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { TextAreaField, TextField } from '../../components/Field'
import { ApiError } from '../../core/api/ApiError'
import type { Announcement, AnnouncementInput } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fromZonedInput, toZonedInput } from '../../core/time/zonedTime'
import { scheduleLocked } from './transitions'

interface AnnouncementFormProps {
  announcement?: Announcement
  /** The mosque's timezone: times are entered and shown in it. */
  timezone: string
  submitLabel: string
  submitting: boolean
  error: unknown
  onSubmit(input: AnnouncementInput): void
}

interface Values {
  title: string
  body: string
  publish_at: string
  expires_at: string
  notify_followers: boolean
}

function initial(announcement: Announcement | undefined, timezone: string): Values {
  const zoned = (iso: string | null | undefined) => (iso ? toZonedInput(iso, timezone) : '')
  return {
    title: announcement?.title ?? '',
    body: announcement?.body ?? '',
    publish_at: zoned(announcement?.publish_at),
    expires_at: zoned(announcement?.expires_at),
    // New announcements notify followers unless the manager opts out.
    notify_followers: announcement?.notify_followers ?? true,
  }
}

/**
 * Create or edit an announcement. Once visible, only the text and expiry are
 * editable; archived announcements are read-only. Times are sent only when
 * changed, so editing an old announcement never re-validates them. The API
 * validates everything.
 */
export function AnnouncementForm({ announcement, timezone, submitLabel, submitting, error, onSubmit }: AnnouncementFormProps) {
  const [values, setValues] = useState<Values>(() => initial(announcement, timezone))

  // Reset the form when a saved announcement arrives from the server.
  const [source, setSource] = useState(announcement)
  if (source !== announcement) {
    setSource(announcement)
    setValues(initial(announcement, timezone))
  }

  const archived = announcement?.status === 'archived'
  const locked = archived || scheduleLocked(announcement)
  const fieldError = (field: string) => (error instanceof ApiError ? error.details[field]?.[0] : undefined)
  const set = (field: 'title' | 'body' | 'publish_at' | 'expires_at') => (event: { target: { value: string } }) =>
    setValues((current) => ({ ...current, [field]: event.target.value }))
  const utc = (value: string) => (value === '' ? null : fromZonedInput(value, timezone))

  const submit = (event: FormEvent) => {
    event.preventDefault()
    const original = initial(announcement, timezone)
    const input: AnnouncementInput = { title: values.title.trim(), body: values.body.trim() }
    if (announcement === undefined || values.expires_at !== original.expires_at) {
      input.expires_at = utc(values.expires_at)
    }
    if (!locked) {
      if (announcement === undefined || values.publish_at !== original.publish_at) {
        input.publish_at = utc(values.publish_at)
      }
      if (announcement === undefined || values.notify_followers !== original.notify_followers) {
        input.notify_followers = values.notify_followers
      }
    }
    onSubmit(input)
  }

  return (
    <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2" noValidate>
      <div className="sm:col-span-2">
        <TextField
          label={ar.announcements.fields.title}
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
          label={ar.announcements.fields.body}
          value={values.body}
          onChange={set('body')}
          maxLength={5000}
          required
          disabled={archived}
          error={fieldError('body')}
        />
      </div>
      <TextField
        type="datetime-local"
        label={ar.announcements.fields.publishAt}
        value={values.publish_at}
        onChange={set('publish_at')}
        disabled={locked}
        hint={locked ? undefined : ar.announcements.fields.publishAtHint}
        error={fieldError('publish_at')}
      />
      <TextField
        type="datetime-local"
        label={ar.announcements.fields.expiresAt}
        value={values.expires_at}
        onChange={set('expires_at')}
        disabled={archived}
        error={fieldError('expires_at')}
      />
      <label className="flex items-center gap-2 text-sm sm:col-span-2">
        <input
          type="checkbox"
          checked={values.notify_followers}
          onChange={(event) => setValues((current) => ({ ...current, notify_followers: event.target.checked }))}
          disabled={locked}
        />
        {ar.announcements.fields.notifyFollowers}
      </label>
      <p className="text-xs text-slate-500 sm:col-span-2">
        {ar.announcements.timesIn(timezone)} {locked && !archived && ar.announcements.lockedHint}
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
