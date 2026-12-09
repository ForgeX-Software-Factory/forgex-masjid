import { useQueryClient } from '@tanstack/react-query'
import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { useServices } from '../servicesContext'
import type { AuthSession } from './AuthGateway'
import { AuthContext, type AuthState } from './authContext'

function stateFor(session: AuthSession | null): AuthState {
  return session ? { status: 'signedIn', session } : { status: 'signedOut', session: null }
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const { auth } = useServices()
  const queryClient = useQueryClient()
  const [state, setState] = useState<AuthState>({ status: 'loading', session: null })

  useEffect(() => {
    let active = true
    void auth.getSession().then((session) => {
      if (active) setState(stateFor(session))
    })
    const unsubscribe = auth.onSessionChange((session) => {
      // Drop every cached user-specific response when the identity changes.
      if (!session) queryClient.clear()
      setState(stateFor(session))
    })
    return () => {
      active = false
      unsubscribe()
    }
  }, [auth, queryClient])

  const signIn = useCallback((email: string, password: string) => auth.signInWithPassword(email, password), [auth])
  const signOut = useCallback(async () => {
    await auth.signOut()
    queryClient.clear()
    setState({ status: 'signedOut', session: null })
  }, [auth, queryClient])

  const value = useMemo(() => ({ state, signIn, signOut }), [state, signIn, signOut])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
