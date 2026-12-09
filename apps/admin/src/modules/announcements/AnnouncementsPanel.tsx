import { useState } from 'react'
import { Link } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { Spinner } from '../../components/Spinner'
import { describeError } from '../../core/api/describeError'
import type { AdminMosque } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { formatZoned } from '../../core/time/zonedTime'
import { AnnouncementForm } from './AnnouncementForm'
import { AnnouncementStatusPill } from './AnnouncementStatusPill'
import { useAnnouncements, useCreateAnnouncement } from './api'

/** Announcements of one mosque, shown to staff with announcement.publish. */
export function AnnouncementsPanel({ mosque }: { mosque: AdminMosque }) {
  const announcements = useAnnouncements(mosque.id)
  const create = useCreateAnnouncement(mosque.id)
  const [creating, setCreating] = useState(false)

  return (
    <section aria-labelledby="announcements-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 id="announcements-heading" className="text-lg font-semibold">
          {ar.announcements.title}
        </h2>
        {!creating && (
          <Button variant="secondary" onClick={() => setCreating(true)}>
            {ar.announcements.new}
          </Button>
        )}
      </div>

      {creating && (
        <div className="rounded-md border border-slate-200 p-4">
          {create.isError && <Alert tone="error">{describeError(create.error)}</Alert>}
          <AnnouncementForm
            timezone={mosque.timezone}
            submitLabel={ar.announcements.create}
            submitting={create.isPending}
            error={create.error}
            onSubmit={(input) => create.mutate(input, { onSuccess: () => setCreating(false) })}
          />
        </div>
      )}
      {create.isSuccess && !creating && <Alert tone="success">{ar.announcements.created}</Alert>}

      {announcements.isPending ? (
        <Spinner />
      ) : announcements.isError ? (
        <Alert tone="error" onRetry={() => void announcements.refetch()}>
          {describeError(announcements.error)}
        </Alert>
      ) : announcements.data.data.length === 0 ? (
        <Alert>{ar.announcements.none}</Alert>
      ) : (
        <ul className="divide-y divide-slate-100">
          {announcements.data.data.map((announcement) => (
            <li key={announcement.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
              <div>
                <Link to={`/announcements/${announcement.id}`} className="font-medium text-brand-700 hover:underline">
                  {announcement.title}
                </Link>
                <p className="text-sm text-slate-600">
                  {announcement.publish_at
                    ? ar.announcements.publishedAt(formatZoned(announcement.publish_at, mosque.timezone))
                    : ar.announcements.notPublished}
                  {announcement.expires_at && ` · ${ar.announcements.expiresAt(formatZoned(announcement.expires_at, mosque.timezone))}`}
                </p>
              </div>
              <AnnouncementStatusPill status={announcement.effective_status} />
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}
