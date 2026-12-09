import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { Envelope, MembershipStatus, MosqueMember, MosqueRoleCode, Paginated } from '../../core/api/types'
import { useServices } from '../../core/servicesContext'

const membersKey = (mosqueId: string) => ['admin-mosques', mosqueId, 'members'] as const

export function useMosqueMembers(mosqueId: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: membersKey(mosqueId),
    queryFn: ({ signal }) => api.get<Paginated<MosqueMember>>(`/admin/mosques/${mosqueId}/members`, { signal }),
  })
}

export function useAssignMember(mosqueId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: { user_profile_id: string; role_code: MosqueRoleCode }) =>
      (await api.post<Envelope<MosqueMember>>(`/admin/mosques/${mosqueId}/members`, input)).data,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: membersKey(mosqueId) }),
  })
}

export function useUpdateMember(mosqueId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, ...input }: { id: string; status?: Exclude<MembershipStatus, 'invited'>; role_code?: MosqueRoleCode }) =>
      (await api.patch<Envelope<MosqueMember>>(`/admin/mosques/${mosqueId}/members/${id}`, input)).data,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: membersKey(mosqueId) }),
  })
}
