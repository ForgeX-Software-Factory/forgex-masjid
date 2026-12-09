import { useState, type FormEvent } from 'react'
import { Navigate, useLocation } from 'react-router'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { useAuth } from '../../core/auth/authContext'
import { ar } from '../../core/localization/ar'

export function SignInPage() {
  const { state, signIn } = useAuth()
  const location = useLocation()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [failed, setFailed] = useState(false)
  const [submitting, setSubmitting] = useState(false)

  if (state.status === 'signedIn') {
    const from = (location.state as { from?: string } | null)?.from
    return <Navigate to={from && from !== '/sign-in' ? from : '/mosques'} replace />
  }

  const submit = async (event: FormEvent) => {
    event.preventDefault()
    setSubmitting(true)
    setFailed(false)
    const { error } = await signIn(email.trim(), password)
    setSubmitting(false)
    // Never echo provider error text; it can reveal whether an account exists.
    if (error) setFailed(true)
  }

  return (
    <main className="flex min-h-screen items-center justify-center p-4">
      <form onSubmit={submit} className="flex w-full max-w-sm flex-col gap-4 rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
        <div>
          <p className="text-sm text-slate-500">
            {ar.appName} · {ar.dashboard}
          </p>
          <h1 className="text-2xl font-bold">{ar.signIn.title}</h1>
        </div>
        {failed && <Alert tone="error">{ar.signIn.failed}</Alert>}
        <TextField
          label={ar.signIn.email}
          type="email"
          dir="ltr"
          autoComplete="email"
          required
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <TextField
          label={ar.signIn.password}
          type="password"
          dir="ltr"
          autoComplete="current-password"
          required
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        <Button type="submit" disabled={submitting}>
          {submitting ? ar.signIn.submitting : ar.signIn.submit}
        </Button>
      </form>
    </main>
  )
}
