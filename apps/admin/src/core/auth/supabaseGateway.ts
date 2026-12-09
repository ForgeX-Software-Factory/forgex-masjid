import { createClient, type Session } from '@supabase/supabase-js'
import type { AuthGateway, AuthSession } from './AuthGateway'

function toSession(session: Session | null): AuthSession | null {
  return session ? { accessToken: session.access_token, email: session.user.email ?? null } : null
}

export function createSupabaseAuthGateway(url: string, publishableKey: string): AuthGateway {
  const client = createClient(url, publishableKey, {
    auth: { persistSession: true, autoRefreshToken: true, detectSessionInUrl: true },
  })

  return {
    async getSession() {
      const { data } = await client.auth.getSession()
      return toSession(data.session)
    },
    async refreshSession() {
      const { data, error } = await client.auth.refreshSession()
      return error ? null : toSession(data.session)
    },
    onSessionChange(listener) {
      const { data } = client.auth.onAuthStateChange((_event, session) => listener(toSession(session)))
      return () => data.subscription.unsubscribe()
    },
    async signInWithPassword(email, password) {
      const { error } = await client.auth.signInWithPassword({ email, password })
      return { error: error ? error.message : null }
    },
    async signOut() {
      await client.auth.signOut()
    },
  }
}
