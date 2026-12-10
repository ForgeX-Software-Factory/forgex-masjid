import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type {
  AdminSeason,
  DistributionInput,
  Envelope,
  KhatmahPlan,
  Paginated,
  ProposedScheduleRow,
  ScheduleItemInput,
  SeasonInput,
  Surah,
} from '../../core/api/types'
import { useServices } from '../../core/servicesContext'

const keys = {
  seasons: (mosqueId: string) => ['admin-mosques', mosqueId, 'seasons'] as const,
  season: (seasonId: string) => ['seasons', seasonId] as const,
  plan: (planId: string) => ['khatmah-plans', planId] as const,
}

export function useSeasons(mosqueId: string, enabled = true) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.seasons(mosqueId),
    enabled,
    queryFn: ({ signal }) => api.get<Paginated<AdminSeason>>(`/admin/mosques/${mosqueId}/seasons`, { signal }),
  })
}

export function useSeason(seasonId: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.season(seasonId),
    queryFn: async ({ signal }) => (await api.get<Envelope<AdminSeason>>(`/admin/seasons/${seasonId}`, { signal })).data,
  })
}

export function useCreateSeason(mosqueId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: SeasonInput) =>
      (await api.post<Envelope<AdminSeason>>(`/admin/mosques/${mosqueId}/seasons`, input)).data,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: keys.seasons(mosqueId) }),
  })
}

export function useUpdateSeason(seasonId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: SeasonInput) =>
      (await api.patch<Envelope<AdminSeason>>(`/admin/seasons/${seasonId}`, input)).data,
    onSuccess: (season) => {
      queryClient.setQueryData(keys.season(seasonId), season)
      void queryClient.invalidateQueries({ queryKey: keys.seasons(season.mosque_id) })
    },
  })
}

export function useCreatePlan(seasonId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: { name: string; description?: string | null }) =>
      (await api.post<Envelope<KhatmahPlan>>(`/admin/seasons/${seasonId}/khatmah-plans`, input)).data,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: keys.season(seasonId) }),
  })
}

export function usePlan(planId: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.plan(planId),
    queryFn: async ({ signal }) => (await api.get<Envelope<KhatmahPlan>>(`/admin/khatmah-plans/${planId}`, { signal })).data,
  })
}

function usePlanMutation<TInput>(planId: string, send: (input: TInput) => Promise<Envelope<KhatmahPlan>>) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: TInput) => (await send(input)).data,
    onSuccess: (plan) => {
      queryClient.setQueryData(keys.plan(planId), plan)
      void queryClient.invalidateQueries({ queryKey: keys.season(plan.season_id) })
    },
  })
}

export function useUpdatePlan(planId: string) {
  const { api } = useServices()
  return usePlanMutation(planId, (input: { name?: string; description?: string | null }) =>
    api.patch<Envelope<KhatmahPlan>>(`/admin/khatmah-plans/${planId}`, input),
  )
}

export function useReplaceSchedule(planId: string) {
  const { api } = useServices()
  return usePlanMutation(planId, (items: ScheduleItemInput[]) =>
    api.put<Envelope<KhatmahPlan>>(`/admin/khatmah-plans/${planId}/schedule`, { items }),
  )
}

/** The 114 surahs with ayah counts; immutable reference data, fetched once. */
export function useSurahs() {
  const { api } = useServices()
  return useQuery({
    queryKey: ['quran', 'surahs'] as const,
    staleTime: Infinity,
    gcTime: Infinity,
    retry: 1,
    queryFn: async ({ signal }) => (await api.get<{ data: Surah[] }>('/quran/surahs', { signal })).data,
  })
}

/** Asks the server for a balanced ayah-range schedule; nothing is saved. */
export function useProposeDistribution(planId: string) {
  const { api } = useServices()
  return useMutation({
    mutationFn: async (input: DistributionInput) =>
      (await api.post<{ data: ProposedScheduleRow[] }>(`/admin/khatmah-plans/${planId}/schedule/distribution`, input)).data,
  })
}

export function usePublishPlan(planId: string) {
  const { api } = useServices()
  return usePlanMutation(planId, (action: 'publish' | 'unpublish') =>
    api.post<Envelope<KhatmahPlan>>(`/admin/khatmah-plans/${planId}/${action}`),
  )
}
