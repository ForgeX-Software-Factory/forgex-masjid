import { ar } from '../localization/ar'
import { ApiError } from './ApiError'

const conflictMessages: Record<string, string> = {
  MOSQUE_ARCHIVED: ar.errors.MOSQUE_ARCHIVED,
  MOSQUE_NOT_EDITABLE: ar.errors.MOSQUE_NOT_EDITABLE,
  INVALID_STATUS_TRANSITION: ar.errors.INVALID_STATUS_TRANSITION,
  MEMBERSHIP_EXISTS: ar.errors.MEMBERSHIP_EXISTS,
  CANNOT_MODIFY_OWN_MEMBERSHIP: ar.errors.CANNOT_MODIFY_OWN_MEMBERSHIP,
  SEASON_ARCHIVED: ar.errors.SEASON_ARCHIVED,
  SEASON_DATES_LOCKED: ar.errors.SEASON_DATES_LOCKED,
  SEASON_OVERLAP: ar.errors.SEASON_OVERLAP,
  SCHEDULE_OUTSIDE_SEASON: ar.errors.SCHEDULE_OUTSIDE_SEASON,
  INVALID_SEASON_DATES: ar.errors.INVALID_SEASON_DATES,
  KHATMAH_PLAN_PUBLISHED: ar.errors.KHATMAH_PLAN_PUBLISHED,
  KHATMAH_PLAN_EMPTY: ar.errors.KHATMAH_PLAN_EMPTY,
  KHATMAH_PLAN_ALREADY_PUBLISHED: ar.errors.KHATMAH_PLAN_ALREADY_PUBLISHED,
}

/** User-facing Arabic message for an API failure; 401 and 403 are kept distinct. */
export function describeError(error: unknown): string {
  if (!(error instanceof ApiError)) return ar.errors.generic

  switch (error.status) {
    case 0:
      return ar.errors.network
    case 401:
      return ar.errors.unauthenticated
    case 403:
      return ar.errors.forbidden
    case 404:
      return ar.errors.notFound
    case 409:
      return conflictMessages[error.code] ?? ar.errors.generic
    case 422:
      return ar.errors.validation
    case 429:
      return ar.errors.rateLimited
    case 503:
      return ar.errors.authUnavailable
    default:
      return ar.errors.generic
  }
}
