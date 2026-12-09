import { createContext, useContext } from 'react'
import type { ApiClient } from './api/client'
import type { AuthGateway } from './auth/AuthGateway'

export interface Services {
  api: ApiClient
  auth: AuthGateway
}

export const ServicesContext = createContext<Services | null>(null)

export function useServices(): Services {
  const services = useContext(ServicesContext)
  if (!services) throw new Error('useServices must be used inside ServicesProvider')
  return services
}
