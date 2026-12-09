import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { Announcement, AnnouncementInput, AnnouncementTransition, Envelope, Paginated } from '../../core/api/types'
import { useServices } from '../../core/servicesContext'

const keys = {
  list: (mosqueId: string) => ['admin-mosques', mosqueId, 'announcements'] as const,
  announcement: (id: string) => ['announcements', id] as const,
}

export function useAnnouncements(mosqueId: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.list(mosqueId),
    queryFn: ({ signal }) => api.get<Paginated<Announcement>>(`/admin/mosques/${mosqueId}/announcements`, { signal }),
  })
}

export function useCreateAnnouncement(mosqueId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: AnnouncementInput) =>
      (await api.post<Envelope<Announcement>>(`/admin/mosques/${mosqueId}/announcements`, input)).data,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: keys.list(mosqueId) }),
  })
}

export function useAnnouncement(id: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.announcement(id),
    queryFn: async ({ signal }) => (await api.get<Envelope<Announcement>>(`/admin/announcements/${id}`, { signal })).data,
  })
}

/** Mutations returning the whole announcement update the cache directly. */
function useAnnouncementMutation<TInput>(id: string, send: (input: TInput) => Promise<Envelope<Announcement>>) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: TInput) => (await send(input)).data,
    onSuccess: (announcement) => {
      queryClient.setQueryData(keys.announcement(id), announcement)
      void queryClient.invalidateQueries({ queryKey: keys.list(announcement.mosque_id) })
    },
  })
}

export function useUpdateAnnouncement(id: string) {
  const { api } = useServices()
  return useAnnouncementMutation(id, (input: AnnouncementInput) =>
    api.patch<Envelope<Announcement>>(`/admin/announcements/${id}`, input),
  )
}

export function useAnnouncementTransition(id: string) {
  const { api } = useServices()
  return useAnnouncementMutation(id, (action: AnnouncementTransition) =>
    api.post<Envelope<Announcement>>(`/admin/announcements/${id}/${action}`),
  )
}
