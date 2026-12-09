import { createContext, useContext } from 'react'
import type { AuthSession } from './AuthGateway'

export type AuthState =
  | { status: 'loading'; session: null }
  | { status: 'signedOut'; session: null }
  | { status: 'signedIn'; session: AuthSession }

export interface AuthContextValue {
  state: AuthState
  signIn(email: string, password: string): Promise<{ error: string | null }>
  signOut(): Promise<void>
}

export const AuthContext = createContext<AuthContextValue | null>(null)

export function useAuth(): AuthContextValue {
  const value = useContext(AuthContext)
  if (!value) throw new Error('useAuth must be used inside AuthProvider')
  return value
}
