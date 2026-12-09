import type { Competition, CompetitionTransition } from '../../core/api/types'

/** Lifecycle actions offered for the current (effective) status; the API enforces them. */
export function availableTransitions(competition: Competition): CompetitionTransition[] {
  switch (competition.effective_status) {
    case 'draft':
      return ['publish', 'archive']
    case 'scheduled':
      return ['unpublish', 'close']
    case 'open':
      return ['close']
    case 'closed':
      return ['publish-results', 'archive']
    case 'results_published':
      return ['archive']
    case 'archived':
      return []
  }
}
