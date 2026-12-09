import type { AdminMosque, CurrentUser, MosqueStatus, PermissionCode } from '../api/types'

/**
 * UI visibility helpers only. The API enforces every permission; these just
 * avoid offering actions that would be rejected.
 */
export function hasPermission(mosque: Pick<AdminMosque, 'my_permissions'>, permission: PermissionCode): boolean {
  return mosque.my_permissions.includes(permission)
}

export function canEditProfile(mosque: AdminMosque, user: CurrentUser): boolean {
  if (mosque.status === 'archived') return false
  if (user.is_platform_admin) return true
  return hasPermission(mosque, 'mosque.update') && (mosque.status === 'pending' || mosque.status === 'active')
}

const transitions: Record<MosqueStatus, MosqueStatus[]> = {
  pending: ['active', 'archived'],
  active: ['suspended', 'archived'],
  suspended: ['active', 'archived'],
  archived: [],
}

export function availableStatusChanges(mosque: AdminMosque, user: CurrentUser): MosqueStatus[] {
  return user.is_platform_admin ? transitions[mosque.status] : []
}
