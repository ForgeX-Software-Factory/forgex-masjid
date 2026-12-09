import type { Announcement, AnnouncementTransition } from '../../core/api/types'

/** Lifecycle actions offered for the current (effective) status; the API enforces them. */
export function availableTransitions(announcement: Announcement): AnnouncementTransition[] {
  switch (announcement.effective_status) {
    case 'draft':
      return ['publish', 'archive']
    case 'scheduled':
      return ['unpublish', 'archive']
    case 'published':
    case 'expired':
      return ['archive']
    case 'archived':
      return []
  }
}

/** Publish time and follower notification are fixed once the announcement is visible. */
export function scheduleLocked(announcement: Announcement | undefined): boolean {
  return announcement !== undefined && announcement.effective_status !== 'draft' && announcement.effective_status !== 'scheduled'
}
