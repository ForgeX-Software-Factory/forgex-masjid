import { useState } from 'react'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { StatusBadge } from '../../components/StatusBadge'
import { describeError } from '../../core/api/describeError'
import type { AdminMosque, CurrentUser, MosqueStatus } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { availableStatusChanges } from '../../core/permissions/permissions'
import { useUpdateMosque } from './api'

export function MosqueStatusPanel({ mosque, user }: { mosque: AdminMosque; user: CurrentUser }) {
  const update = useUpdateMosque(mosque.id)
  const [pending, setPending] = useState<MosqueStatus | null>(null)
  const options = availableStatusChanges(mosque, user)

  return (
    <section aria-labelledby="status-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
      <div className="flex items-center gap-3">
        <h2 id="status-heading" className="text-lg font-semibold">
          {ar.mosques.statusSection}
        </h2>
        <StatusBadge status={mosque.status} />
      </div>
      {update.isError && <Alert tone="error">{describeError(update.error)}</Alert>}
      {options.length > 0 && (
        <div className="flex flex-wrap gap-3">
          {options.map((status) => (
            <Button
              key={status}
              variant={status === 'active' ? 'primary' : 'danger'}
              onClick={() => setPending(status)}
              disabled={update.isPending}
            >
              {ar.mosques.statusAction[status]}
            </Button>
          ))}
        </div>
      )}
      <ConfirmDialog
        open={pending !== null}
        title={pending ? ar.mosques.statusConfirm(mosque.name, ar.mosques.statusAction[pending]) : ''}
        confirmLabel={pending ? ar.mosques.statusAction[pending] : ar.confirm}
        danger={pending !== 'active'}
        busy={update.isPending}
        onCancel={() => setPending(null)}
        onConfirm={() => {
          if (!pending) return
          update.mutate({ status: pending }, { onSettled: () => setPending(null) })
        }}
      >
        {pending === 'archived' && ar.mosques.archiveWarning}
      </ConfirmDialog>
    </section>
  )
}
