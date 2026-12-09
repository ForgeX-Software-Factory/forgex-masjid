import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { SelectField, TextField } from '../../components/Field'
import { Spinner } from '../../components/Spinner'
import { StatusBadge } from '../../components/StatusBadge'
import { describeError } from '../../core/api/describeError'
import type { MosqueStatus } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { useCurrentUser, useManagedMosques } from './api'

const statuses: MosqueStatus[] = ['pending', 'active', 'suspended', 'archived']

export function MosqueListPage() {
  const [params, setParams] = useSearchParams()
  const search = params.get('search') ?? ''
  const status = (statuses as string[]).includes(params.get('status') ?? '') ? (params.get('status') as MosqueStatus) : ''
  const page = Math.max(1, Number(params.get('page')) || 1)
  const [searchDraft, setSearchDraft] = useState(search)

  const me = useCurrentUser()
  const mosques = useManagedMosques({ search, status, page })

  const update = (next: Record<string, string>) => {
    const merged = new URLSearchParams(params)
    for (const [key, value] of Object.entries(next)) {
      if (value === '') merged.delete(key)
      else merged.set(key, value)
    }
    setParams(merged)
  }

  return (
    <section className="flex flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <h1 className="text-2xl font-bold">{ar.mosques.title}</h1>
        {me.data?.is_platform_admin && (
          <Link to="/mosques/new" className="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
            {ar.mosques.new}
          </Link>
        )}
      </div>

      <form
        role="search"
        className="grid items-end gap-4 sm:grid-cols-[1fr_12rem_auto]"
        onSubmit={(event) => {
          event.preventDefault()
          update({ search: searchDraft.trim(), page: '' })
        }}
      >
        <TextField label={ar.mosques.search} type="search" value={searchDraft} onChange={(e) => setSearchDraft(e.target.value)} />
        <SelectField label={ar.mosques.statusFilter} value={status} onChange={(e) => update({ status: e.target.value, page: '' })}>
          <option value="">{ar.mosques.allStatuses}</option>
          {statuses.map((value) => (
            <option key={value} value={value}>
              {ar.status[value]}
            </option>
          ))}
        </SelectField>
        <Button type="submit" variant="secondary">
          {ar.mosques.search}
        </Button>
      </form>

      {mosques.isPending ? (
        <Spinner />
      ) : mosques.isError ? (
        <Alert tone="error" onRetry={() => void mosques.refetch()}>
          {describeError(mosques.error)}
        </Alert>
      ) : mosques.data.data.length === 0 ? (
        <Alert>
          <p>{ar.mosques.empty}</p>
          {!me.data?.is_platform_admin && <p className="mt-1 text-slate-500">{ar.mosques.emptyHint}</p>}
        </Alert>
      ) : (
        <>
          <div className="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table className="w-full text-start text-sm">
              <thead className="bg-slate-100 text-slate-700">
                <tr>
                  <th scope="col" className="p-3 text-start">{ar.mosques.columns.name}</th>
                  <th scope="col" className="p-3 text-start">{ar.mosques.columns.city}</th>
                  <th scope="col" className="p-3 text-start">{ar.mosques.columns.status}</th>
                </tr>
              </thead>
              <tbody>
                {mosques.data.data.map((mosque) => (
                  <tr key={mosque.id} className="border-t border-slate-100">
                    <td className="p-3">
                      <Link to={`/mosques/${mosque.id}`} className="font-medium text-brand-700 underline-offset-2 hover:underline">
                        {mosque.name}
                      </Link>
                    </td>
                    <td className="p-3">{mosque.city ?? '—'}</td>
                    <td className="p-3">
                      <StatusBadge status={mosque.status} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <nav aria-label="pagination" className="flex items-center justify-between gap-4 text-sm">
            <Button variant="secondary" disabled={page <= 1} onClick={() => update({ page: String(page - 1) })}>
              {ar.previous}
            </Button>
            <span>{ar.pageOf(mosques.data.meta.current_page, mosques.data.meta.last_page)}</span>
            <Button
              variant="secondary"
              disabled={page >= mosques.data.meta.last_page}
              onClick={() => update({ page: String(page + 1) })}
            >
              {ar.next}
            </Button>
          </nav>
        </>
      )}
    </section>
  )
}
