import { useState, type FormEvent } from 'react'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { SelectField, TextField } from '../../components/Field'
import { Spinner } from '../../components/Spinner'
import { ApiError } from '../../core/api/ApiError'
import { describeError } from '../../core/api/describeError'
import type { MosqueMember, MosqueRoleCode } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { useAssignMember, useMosqueMembers, useUpdateMember } from './api'

const roles: MosqueRoleCode[] = ['mosque_admin', 'content_manager']

export function MembersPanel({ mosqueId, currentUserId }: { mosqueId: string; currentUserId: string }) {
  const members = useMosqueMembers(mosqueId)
  const assign = useAssignMember(mosqueId)
  const updateMember = useUpdateMember(mosqueId)
  const [profileId, setProfileId] = useState('')
  const [role, setRole] = useState<MosqueRoleCode>('content_manager')
  const [toRevoke, setToRevoke] = useState<MosqueMember | null>(null)

  const fieldError = (field: string) =>
    assign.error instanceof ApiError ? assign.error.details[field]?.[0] : undefined

  const submit = (event: FormEvent) => {
    event.preventDefault()
    assign.mutate({ user_profile_id: profileId.trim(), role_code: role }, { onSuccess: () => setProfileId('') })
  }

  return (
    <section aria-labelledby="members-heading" className="flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-6">
      <h2 id="members-heading" className="text-lg font-semibold">
        {ar.members.title}
      </h2>

      {members.isPending ? (
        <Spinner />
      ) : members.isError ? (
        <Alert tone="error" onRetry={() => void members.refetch()}>
          {describeError(members.error)}
        </Alert>
      ) : members.data.data.length === 0 ? (
        <Alert>{ar.members.empty}</Alert>
      ) : (
        <ul className="divide-y divide-slate-100">
          {members.data.data.map((member) => {
            const isSelf = member.user.id === currentUserId
            return (
              <li key={member.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                <div>
                  <p className="font-medium">
                    {member.user.display_name} {isSelf && <span className="text-slate-500">{ar.members.you}</span>}
                  </p>
                  <p className="text-sm text-slate-600">
                    {ar.members.roles[member.role.code] ?? member.role.name} · {ar.members.statuses[member.status]}
                  </p>
                </div>
                {!isSelf &&
                  (member.status === 'active' ? (
                    <Button variant="danger" onClick={() => setToRevoke(member)} disabled={updateMember.isPending}>
                      {ar.members.revoke}
                    </Button>
                  ) : (
                    <Button
                      variant="secondary"
                      onClick={() => updateMember.mutate({ id: member.id, status: 'active' })}
                      disabled={updateMember.isPending}
                    >
                      {ar.members.reactivate}
                    </Button>
                  ))}
              </li>
            )
          })}
        </ul>
      )}
      {updateMember.isError && <Alert tone="error">{describeError(updateMember.error)}</Alert>}

      <form onSubmit={submit} className="grid items-end gap-4 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_12rem_auto]">
        <TextField
          label={ar.members.profileId}
          hint={ar.members.profileIdHint}
          dir="ltr"
          required
          value={profileId}
          onChange={(e) => setProfileId(e.target.value)}
          error={fieldError('user_profile_id')}
        />
        <SelectField
          label={ar.members.role}
          value={role}
          onChange={(e) => setRole(e.target.value as MosqueRoleCode)}
          error={fieldError('role_code')}
        >
          {roles.map((code) => (
            <option key={code} value={code}>
              {ar.members.roles[code]}
            </option>
          ))}
        </SelectField>
        <Button type="submit" disabled={assign.isPending || profileId.trim() === ''}>
          {ar.members.add}
        </Button>
      </form>
      {assign.isError && <Alert tone="error">{describeError(assign.error)}</Alert>}
      {assign.isSuccess && <Alert tone="success">{ar.members.added}</Alert>}

      <ConfirmDialog
        open={toRevoke !== null}
        title={toRevoke ? ar.members.revokeConfirm(toRevoke.user.display_name) : ''}
        confirmLabel={ar.members.revoke}
        danger
        busy={updateMember.isPending}
        onCancel={() => setToRevoke(null)}
        onConfirm={() => {
          if (!toRevoke) return
          updateMember.mutate({ id: toRevoke.id, status: 'revoked' }, { onSettled: () => setToRevoke(null) })
        }}
      />
    </section>
  )
}
