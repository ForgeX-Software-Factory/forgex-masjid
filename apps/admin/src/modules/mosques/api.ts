import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type {
  AdminMosque,
  CreateMosqueInput,
  CurrentUser,
  Envelope,
  MosqueStatus,
  Paginated,
  UpdateMosqueInput,
} from '../../core/api/types'
import { useServices } from '../../core/servicesContext'

export const mosqueKeys = {
  all: ['admin-mosques'] as const,
  list: (filters: MosqueListFilters) => ['admin-mosques', 'list', filters] as const,
  detail: (id: string) => ['admin-mosques', 'detail', id] as const,
}

export interface MosqueListFilters {
  search: string
  status: MosqueStatus | ''
  page: number
}

export function useCurrentUser() {
  const { api } = useServices()
  return useQuery({
    queryKey: ['me'],
    queryFn: async () => (await api.get<Envelope<CurrentUser>>('/me')).data,
    staleTime: 5 * 60_000,
  })
}

export function useManagedMosques(filters: MosqueListFilters) {
  const { api } = useServices()
  return useQuery({
    queryKey: mosqueKeys.list(filters),
    queryFn: ({ signal }) =>
      api.get<Paginated<AdminMosque>>('/admin/mosques', {
        query: { search: filters.search, status: filters.status, page: filters.page },
        signal,
      }),
    placeholderData: keepPreviousData,
  })
}

export function useManagedMosque(id: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: mosqueKeys.detail(id),
    queryFn: async ({ signal }) => (await api.get<Envelope<AdminMosque>>(`/admin/mosques/${id}`, { signal })).data,
  })
}

export function useCreateMosque() {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: CreateMosqueInput) => (await api.post<Envelope<AdminMosque>>('/admin/mosques', input)).data,
    onSuccess: (mosque) => {
      queryClient.setQueryData(mosqueKeys.detail(mosque.id), mosque)
      void queryClient.invalidateQueries({ queryKey: mosqueKeys.all })
    },
  })
}

export function useUpdateMosque(id: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: UpdateMosqueInput) =>
      (await api.patch<Envelope<AdminMosque>>(`/admin/mosques/${id}`, input)).data,
    onSuccess: (mosque) => {
      queryClient.setQueryData(mosqueKeys.detail(id), mosque)
      void queryClient.invalidateQueries({ queryKey: mosqueKeys.all })
    },
  })
}
