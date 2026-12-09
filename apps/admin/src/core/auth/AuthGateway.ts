export interface AuthSession {
  accessToken: string
  email: string | null
}

/** Identity provider boundary. Supabase is used for authentication only. */
export interface AuthGateway {
  getSession(): Promise<AuthSession | null>
  refreshSession(): Promise<AuthSession | null>
  onSessionChange(listener: (session: AuthSession | null) => void): () => void
  signInWithPassword(email: string, password: string): Promise<{ error: string | null }>
  signOut(): Promise<void>
}
