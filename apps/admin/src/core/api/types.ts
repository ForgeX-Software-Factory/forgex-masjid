export type MosqueStatus = 'pending' | 'active' | 'suspended' | 'archived'

export type PermissionCode =
  | 'announcement.publish'
  | 'competition.manage'
  | 'khatmah.manage'
  | 'members.manage'
  | 'mosque.update'

export type MosqueRoleCode = 'mosque_admin' | 'content_manager'

export type MembershipStatus = 'invited' | 'active' | 'revoked'

export interface CurrentUser {
  id: string
  display_name: string
  preferred_locale: string
  is_platform_admin: boolean
}

export interface AdminMosque {
  id: string
  slug: string
  name: string
  description: string | null
  address_text: string | null
  city: string | null
  country_code: string
  latitude: number | null
  longitude: number | null
  timezone: string
  public_phone: string | null
  share_url: string | null
  status: MosqueStatus
  created_at: string
  updated_at: string
  my_permissions: PermissionCode[]
}

export interface MosqueMember {
  id: string
  status: MembershipStatus
  role: { code: MosqueRoleCode; name: string }
  user: { id: string; display_name: string }
  created_at: string
  updated_at: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}

export interface Envelope<T> {
  data: T
}

export interface MosqueProfileInput {
  name?: string
  description?: string | null
  address_text?: string | null
  city?: string | null
  country_code?: string
  latitude?: number | null
  longitude?: number | null
  timezone?: string
  public_phone?: string | null
}

export interface CreateMosqueInput extends MosqueProfileInput {
  name: string
  slug?: string
  status?: 'pending' | 'active'
}

export interface UpdateMosqueInput extends MosqueProfileInput {
  status?: MosqueStatus
}
