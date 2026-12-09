import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type {
  Competition,
  CompetitionInput,
  CompetitionTransition,
  Envelope,
  Paginated,
  Question,
  QuestionInput,
  ResultsPage,
} from '../../core/api/types'
import { useServices } from '../../core/servicesContext'

const keys = {
  list: (mosqueId: string) => ['admin-mosques', mosqueId, 'competitions'] as const,
  competition: (id: string) => ['competitions', id] as const,
  results: (id: string, page: number) => ['competitions', id, 'results', page] as const,
}

export function useCompetitions(mosqueId: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.list(mosqueId),
    queryFn: ({ signal }) => api.get<Paginated<Competition>>(`/admin/mosques/${mosqueId}/competitions`, { signal }),
  })
}

export function useCreateCompetition(mosqueId: string) {
  const { api } = useServices()
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: CompetitionInput) =>
      (await api.post<Envelope<Competition>>(`/admin/mosques/${mosqueId}/competitions`, input)).data,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: keys.list(mosqueId) }),
  })
}

export function useCompetition(id: string) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.competition(id),
    queryFn: async ({ signal }) => (await api.get<Envelope<Competition>>(`/admin/competitions/${id}`, { signal })).data,
  })
}

/** Mutations returning the whole competition update the cache directly. */
function useCompetitionMutation<TInput>(id: string, send: (input: TInput) => Promise<Envelope<Competition>>) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: async (input: TInput) => (await send(input)).data,
    onSuccess: (competition) => {
      queryClient.setQueryData(keys.competition(id), competition)
      void queryClient.invalidateQueries({ queryKey: keys.list(competition.mosque_id) })
    },
  })
}

export function useUpdateCompetition(id: string) {
  const { api } = useServices()
  return useCompetitionMutation(id, (input: CompetitionInput) => api.patch<Envelope<Competition>>(`/admin/competitions/${id}`, input))
}

export function useCompetitionTransition(id: string) {
  const { api } = useServices()
  return useCompetitionMutation(id, (action: CompetitionTransition) =>
    api.post<Envelope<Competition>>(`/admin/competitions/${id}/${action}`),
  )
}

export function useReorderQuestions(id: string) {
  const { api } = useServices()
  return useCompetitionMutation(id, (questionIds: string[]) =>
    api.put<Envelope<Competition>>(`/admin/competitions/${id}/question-order`, { question_ids: questionIds }),
  )
}

/** Question mutations return a single question, so the competition is refetched. */
function useQuestionMutation<TInput>(competitionId: string, send: (input: TInput) => Promise<unknown>) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: send,
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: keys.competition(competitionId), exact: true }),
  })
}

export function useCreateQuestion(competitionId: string) {
  const { api } = useServices()
  return useQuestionMutation(competitionId, (input: QuestionInput) =>
    api.post<Envelope<Question>>(`/admin/competitions/${competitionId}/questions`, input),
  )
}

export function useUpdateQuestion(competitionId: string) {
  const { api } = useServices()
  return useQuestionMutation(competitionId, ({ id, input }: { id: string; input: QuestionInput }) =>
    api.patch<Envelope<Question>>(`/admin/questions/${id}`, input),
  )
}

export function useDeleteQuestion(competitionId: string) {
  const { api } = useServices()
  return useQuestionMutation(competitionId, (id: string) => api.delete<void>(`/admin/questions/${id}`))
}

export function useCompetitionResults(id: string, page: number) {
  const { api } = useServices()
  return useQuery({
    queryKey: keys.results(id, page),
    queryFn: ({ signal }) => api.get<ResultsPage>(`/admin/competitions/${id}/results?page=${page}`, { signal }),
  })
}
