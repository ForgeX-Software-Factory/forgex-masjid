import type { ReactNode } from 'react'
import { Navigate, useLocation } from 'react-router'
import { Spinner } from '../../components/Spinner'
import { useAuth } from './authContext'

export function RequireAuth({ children }: { children: ReactNode }) {
  const { state } = useAuth()
  const location = useLocation()

  if (state.status === 'loading') return <Spinner />
  if (state.status === 'signedOut') return <Navigate to="/sign-in" replace state={{ from: location.pathname }} />

  return children
}
