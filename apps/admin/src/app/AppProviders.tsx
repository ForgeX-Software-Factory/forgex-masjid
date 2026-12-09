import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import { useState, type ReactNode } from 'react'
import { AuthProvider } from '../core/auth/AuthProvider'
import { ServicesProvider } from '../core/services'
import type { Services } from '../core/servicesContext'
import { createQueryClient } from './queryClient'

export function AppProviders({
  services,
  queryClient,
  children,
}: {
  services: Services
  queryClient?: QueryClient
  children: ReactNode
}) {
  const [client] = useState(() => queryClient ?? createQueryClient())

  return (
    <QueryClientProvider client={client}>
      <ServicesProvider services={services}>
        <AuthProvider>{children}</AuthProvider>
      </ServicesProvider>
    </QueryClientProvider>
  )
}
