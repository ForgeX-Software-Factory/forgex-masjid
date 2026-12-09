import { Navigate, useNavigate } from 'react-router'
import { Alert } from '../../components/Alert'
import { Spinner } from '../../components/Spinner'
import { ar } from '../../core/localization/ar'
import { useCreateMosque, useCurrentUser } from './api'
import { MosqueForm } from './MosqueForm'

export function MosqueCreatePage() {
  const me = useCurrentUser()
  const create = useCreateMosque()
  const navigate = useNavigate()

  if (me.isPending) return <Spinner />
  if (!me.data?.is_platform_admin) return <Navigate to="/mosques" replace />

  return (
    <section className="flex flex-col gap-6">
      <h1 className="text-2xl font-bold">{ar.mosques.createTitle}</h1>
      {create.isSuccess && <Alert tone="success">{ar.mosques.created}</Alert>}
      <div className="rounded-lg border border-slate-200 bg-white p-6">
        <MosqueForm
          mode="create"
          submitting={create.isPending}
          error={create.error}
          onSubmit={(payload) =>
            create.mutate(payload, { onSuccess: (mosque) => navigate(`/mosques/${mosque.id}`, { replace: true }) })
          }
        />
      </div>
    </section>
  )
}
