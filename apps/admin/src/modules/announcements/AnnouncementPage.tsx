import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Spinner } from '../../components/Spinner'
import { describeError } from '../../core/api/describeError'
import type { Announcement, AnnouncementTransition } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { formatZoned } from '../../core/time/zonedTime'
import { useManagedMosque } from '../mosques/api'
import { AnnouncementForm } from './AnnouncementForm'
import { AnnouncementStatusPill } from './AnnouncementStatusPill'
import { useAnnouncement, useAnnouncementTransition, useUpdateAnnouncement } from './api'
import { availableTransitions } from './transitions'

export function AnnouncementPage() {
  const { announcementId = '' } = useParams()
  const announcement = useAnnouncement(announcementId)

  if (announcement.isPending) return <Spinner />
  if (announcement.isError) {
    return (
      <Alert tone="error" onRetry={() => void announcement.refetch()}>
        {describeError(announcement.error)}
      </Alert>
    )
  }

  return <AnnouncementView announcement={announcement.data} />
}

function AnnouncementView({ announcement }: { announcement: Announcement }) {
  const mosque = useManagedMosque(announcement.mosque_id)
  const timezone = mosque.data?.timezone ?? 'UTC'
  const update = useUpdateAnnouncement(announcement.id)
  const transition = useAnnouncementTransition(announcement.id)
  const [confirming, setConfirming] = useState<AnnouncementTransition | null>(null)
  const actions = availableTransitions(announcement)

  return (
    <section className="flex flex-col gap-6">
      {/* Mosque context is always visible to avoid cross-mosque confusion. */}
      <header className="rounded-lg border-s-4 border-brand-600 bg-white p-4 shadow-sm">
        <p className="text-xs text-slate-500">
          {mosque.data ? (
            <Link to={`/mosques/${mosque.data.id}`} className="hover:underline">
              {mosque.data.name}
            </Link>
          ) : (
            ar.mosques.currentMosque
          )}{' '}
          · {ar.announcements.announcement}
        </p>
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-bold">{announcement.title}</h1>
          <AnnouncementStatusPill status={announcement.effective_status} />
        </div>
        {mosque.data && (
          <p className="mt-1 text-sm text-slate-600">
            {announcement.publish_at
              ? ar.announcements.publishedAt(formatZoned(announcement.publish_at, timezone))
              : ar.announcements.notPublished}
            {announcement.expires_at && ` · ${ar.announcements.expiresAt(formatZoned(announcement.expires_at, timezone))}`}{' '}
            <span dir="ltr">({timezone})</span>
          </p>
        )}
      </header>

      {announcement.status === 'archived' && <Alert>{ar.announcements.archivedNotice}</Alert>}
      {transition.isError && <Alert tone="error">{describeError(transition.error)}</Alert>}

      {mosque.data && (
        <section className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
          {update.isError && <Alert tone="error">{describeError(update.error)}</Alert>}
          {update.isSuccess && <Alert tone="success">{ar.announcements.saved}</Alert>}
          <AnnouncementForm
            announcement={announcement}
            timezone={timezone}
            submitLabel={ar.save}
            submitting={update.isPending}
            error={update.error}
            onSubmit={(input) => update.mutate(input)}
          />
        </section>
      )}

      {actions.length > 0 && (
        <div className="flex flex-wrap gap-3">
          {actions.map((action) => (
            <Button
              key={action}
              variant={action === 'publish' ? 'primary' : action === 'archive' ? 'danger' : 'secondary'}
              disabled={transition.isPending}
              onClick={() => setConfirming(action)}
            >
              {ar.announcements.actions[action]}
            </Button>
          ))}
        </div>
      )}

      <NotificationSummary announcement={announcement} timezone={timezone} />

      <section aria-labelledby="announcement-preview" className="rounded-lg border border-slate-200 bg-white p-6">
        <h2 id="announcement-preview" className="mb-3 text-sm font-semibold text-slate-600">
          {ar.announcements.preview}
        </h2>
        <article className="rounded-md bg-slate-50 p-4">
          <h3 className="text-lg font-semibold">{announcement.title}</h3>
          <p className="mt-2 whitespace-pre-line text-slate-800">{announcement.body}</p>
        </article>
      </section>

      <ConfirmDialog
        open={confirming !== null}
        title={
          confirming === 'publish'
            ? ar.announcements.confirm.publish(announcement.title, announcement.notify_followers)
            : confirming
              ? ar.announcements.confirm[confirming](announcement.title)
              : ''
        }
        confirmLabel={confirming ? ar.announcements.actions[confirming] : ar.confirm}
        danger={confirming === 'archive'}
        busy={transition.isPending}
        onCancel={() => setConfirming(null)}
        onConfirm={() => confirming && transition.mutate(confirming, { onSettled: () => setConfirming(null) })}
      />
    </section>
  )
}

function NotificationSummary({ announcement, timezone }: { announcement: Announcement; timezone: string }) {
  const counts = announcement.notifications
  return (
    <section aria-labelledby="announcement-notifications" className="flex flex-col gap-2 rounded-lg border border-slate-200 bg-white p-6">
      <h2 id="announcement-notifications" className="text-lg font-semibold">
        {ar.announcements.notifications.title}
      </h2>
      {!announcement.notify_followers ? (
        <p className="text-sm text-slate-600">{ar.announcements.notifications.off}</p>
      ) : announcement.notification_dispatched_at === null ? (
        <p className="text-sm text-slate-600">{ar.announcements.notifications.pending}</p>
      ) : (
        <>
          <p className="text-sm text-slate-600">
            {ar.announcements.notifications.dispatched(formatZoned(announcement.notification_dispatched_at, timezone))}
          </p>
          {counts && (
            <p className="text-sm font-medium">{ar.announcements.notifications.counts(counts.sent, counts.failed, counts.queued)}</p>
          )}
          {counts && counts.failed > 0 && <p className="text-xs text-slate-500">{ar.announcements.notifications.failedHint}</p>}
        </>
      )}
    </section>
  )
}
