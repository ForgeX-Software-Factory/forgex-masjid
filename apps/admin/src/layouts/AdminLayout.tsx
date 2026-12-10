import { NavLink, Outlet } from 'react-router'
import { Button } from '../components/Button'
import { useAuth } from '../core/auth/authContext'
import { ar } from '../core/localization/ar'
import { useCurrentUser } from '../modules/mosques/api'

export function AdminLayout() {
  const { signOut } = useAuth()
  const me = useCurrentUser()

  return (
    <div className="min-h-screen">
      <a
        href="#main"
        className="sr-only rounded-md bg-white px-4 py-2 text-brand-700 shadow focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50"
      >
        {ar.skipToContent}
      </a>
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3">
          <div className="flex items-center gap-6">
            <span className="font-bold text-brand-700">{ar.appName}</span>
            <nav aria-label={ar.dashboard}>
              <NavLink
                to="/mosques"
                className={({ isActive }) => `text-sm ${isActive ? 'font-semibold text-brand-700' : 'text-slate-700'}`}
              >
                {ar.nav.mosques}
              </NavLink>
            </nav>
          </div>
          <div className="flex items-center gap-3 text-sm">
            {me.data && (
              <span>
                {me.data.display_name}
                {me.data.is_platform_admin && (
                  <span className="ms-2 rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand-700">{ar.platformAdmin}</span>
                )}
              </span>
            )}
            <Button variant="secondary" onClick={() => void signOut()}>
              {ar.signOut}
            </Button>
          </div>
        </div>
      </header>
      <main id="main" tabIndex={-1} className="mx-auto max-w-6xl px-4 py-8 focus:outline-none">
        <Outlet />
      </main>
    </div>
  )
}
