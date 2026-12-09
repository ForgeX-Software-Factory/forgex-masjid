import { useParams } from 'react-router'
import { Alert } from '../../components/Alert'
import { Spinner } from '../../components/Spinner'
import { StatusBadge } from '../../components/StatusBadge'
import { describeError } from '../../core/api/describeError'
import { ar } from '../../core/localization/ar'
import { canEditProfile, hasPermission } from '../../core/permissions/permissions'
import { AnnouncementsPanel } from '../announcements/AnnouncementsPanel'
import { CompetitionsPanel } from '../competitions/CompetitionsPanel'
import { MembersPanel } from '../members/MembersPanel'
import { SeasonsPanel } from '../ramadan/SeasonsPanel'
import { useCurrentUser, useManagedMosque, useUpdateMosque } from './api'
import { MosqueForm } from './MosqueForm'
import { MosqueStatusPanel } from './MosqueStatusPanel'

export function MosqueDetailPage() {
  const { mosqueId = '' } = useParams()
  const me = useCurrentUser()
  const mosque = useManagedMosque(mosqueId)
  const update = useUpdateMosque(mosqueId)

  if (mosque.isPending || me.isPending) return <Spinner />
  if (mosque.isError || me.isError) {
    return (
      <Alert tone="error" onRetry={() => void (mosque.isError ? mosque.refetch() : me.refetch())}>
        {describeError(mosque.error ?? me.error)}
      </Alert>
    )
  }

  const data = mosque.data
  const user = me.data
  const editable = canEditProfile(data, user)

  return (
    <section className="flex flex-col gap-6">
      {/* Current mosque context is always visible to avoid cross-mosque confusion. */}
      <header className="rounded-lg border-s-4 border-brand-600 bg-white p-4 shadow-sm">
        <p className="text-xs text-slate-500">{ar.mosques.currentMosque}</p>
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-bold">{data.name}</h1>
          <StatusBadge status={data.status} />
        </div>
        <p className="mt-1 text-sm text-slate-600">
          {ar.mosques.shareLink}:{' '}
          {data.share_url ? (
            <span dir="ltr" className="font-mono">
              {data.share_url}
            </span>
          ) : (
            ar.mosques.noShareLink
          )}
        </p>
      </header>

      <section aria-labelledby="profile-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
        <h2 id="profile-heading" className="text-lg font-semibold">
          {ar.mosques.profile}
        </h2>
        {!editable && <Alert>{ar.mosques.readOnly}</Alert>}
        {update.isSuccess && <Alert tone="success">{ar.mosques.saved}</Alert>}
        <MosqueForm
          mode="edit"
          mosque={data}
          readOnly={!editable}
          submitting={update.isPending}
          error={update.error}
          onSubmit={(payload) => update.mutate(payload)}
        />
      </section>

      {user.is_platform_admin && <MosqueStatusPanel mosque={data} user={user} />}
      {hasPermission(data, 'khatmah.manage') && <SeasonsPanel mosque={data} />}
      {hasPermission(data, 'competition.manage') && <CompetitionsPanel mosque={data} />}
      {hasPermission(data, 'announcement.publish') && <AnnouncementsPanel mosque={data} />}
      {hasPermission(data, 'members.manage') && <MembersPanel mosqueId={data.id} currentUserId={user.id} />}
    </section>
  )
}
