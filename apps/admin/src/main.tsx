import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { createBrowserRouter, RouterProvider } from 'react-router'
import { AppProviders } from './app/AppProviders'
import { ConfigErrorPage } from './app/ConfigErrorPage'
import { routes } from './app/routes'
import { createApiClient } from './core/api/client'
import { createSupabaseAuthGateway } from './core/auth/supabaseGateway'
import { readConfig } from './core/config'
import type { Services } from './core/servicesContext'
import './index.css'

const root = createRoot(document.getElementById('root')!)
const config = readConfig()

if ('missing' in config) {
  root.render(<ConfigErrorPage missing={config.missing} />)
} else {
  const auth = createSupabaseAuthGateway(config.supabaseUrl, config.supabasePublishableKey)
  const api = createApiClient(config.apiBaseUrl, {
    getAccessToken: async () => (await auth.getSession())?.accessToken ?? null,
    refreshAccessToken: async () => (await auth.refreshSession())?.accessToken ?? null,
    onSessionExpired: () => void auth.signOut(),
  })
  const services: Services = { api, auth }

  root.render(
    <StrictMode>
      <AppProviders services={services}>
        <RouterProvider router={createBrowserRouter(routes)} />
      </AppProviders>
    </StrictMode>,
  )
}
