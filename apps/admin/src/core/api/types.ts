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

export type SeasonStatus = 'draft' | 'published' | 'archived'

export type PlanStatus = 'draft' | 'published' | 'archived'

export type PrayerSlot = 'fajr' | 'dhuhr' | 'asr' | 'maghrib' | 'isha' | 'other'

export interface Season {
  id: string
  label: string
  hijri_year: number | null
  start_date: string
  end_date: string
  timezone: string
  status: SeasonStatus
  day_count: number
  today: { date: string; day_number: number | null }
}

export interface ScheduleItem {
  id: string
  day_number: number
  schedule_date: string | null
  prayer_slot: PrayerSlot | null
  display_order: number
  juz_start: number | null
  juz_end: number | null
  reading_reference: string | null
  notes: string | null
}

export interface KhatmahPlan {
  id: string
  season_id: string
  name: string
  description: string | null
  status: PlanStatus
  published_at: string | null
  created_at: string
  updated_at: string
  season?: Season
  items?: ScheduleItem[]
}

export interface AdminSeason extends Season {
  mosque_id: string
  created_at: string
  updated_at: string
  plans?: KhatmahPlan[]
}

export interface SeasonInput {
  label?: string
  hijri_year?: number | null
  start_date?: string
  end_date?: string
  timezone?: string
  status?: SeasonStatus
  allow_overlap?: boolean
}

export type ScheduleItemInput = Omit<ScheduleItem, 'id' | 'schedule_date'>
