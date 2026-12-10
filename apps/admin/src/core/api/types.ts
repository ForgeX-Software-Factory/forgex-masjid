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

/** A point in the mushaf: surah 1–114 and an ayah that exists in it. */
export interface AyahPoint {
  surah: number
  ayah: number
}

export type Revelation = 'meccan' | 'medinan'

/**
 * One end of a range with the source surah name and revelation type. [text]
 * is the verbatim Tanzil Uthmani ayah text, sent only on schedule items and
 * only when the server enables it; it is displayed unaltered (docs/09).
 */
export interface AyahPointNamed extends AyahPoint {
  surah_name: string
  revelation: Revelation
  text?: string
}

/** An inclusive ayah range in mushaf order (ADR-013). */
export interface AyahRange {
  start: AyahPointNamed
  end: AyahPointNamed
  ayah_count: number
}

export interface AyahCoverage {
  total_ayahs: number
  covered_ayahs: number
  is_complete: boolean
  gaps: AyahRange[]
  overlaps: AyahRange[]
}

export interface Surah {
  number: number
  name: string
  ayah_count: number
  revelation: Revelation
}

export interface ScheduleItem {
  id: string
  day_number: number
  schedule_date: string | null
  prayer_slot: PrayerSlot | null
  display_order: number
  juz_start: number | null
  juz_end: number | null
  ayah_range: AyahRange | null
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
  coverage?: AyahCoverage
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

export type ScheduleItemInput = Omit<ScheduleItem, 'id' | 'schedule_date' | 'ayah_range'> & {
  ayah_start: AyahPoint | null
  ayah_end: AyahPoint | null
}

/** A proposed row from the balanced distribution; nothing is saved yet. */
export interface ProposedScheduleRow {
  day_number: number
  prayer_slot: PrayerSlot
  display_order: number
  ayah_start: AyahPoint
  ayah_end: AyahPoint
  ayah_range: AyahRange
}

export interface DistributionInput {
  first_day: number
  days: number
  sessions: PrayerSlot[]
  unit: 'page' | 'hizb_quarter'
}

/** Stored statuses plus "open", which the API derives from the window in server time. */
export type CompetitionStatus = 'draft' | 'scheduled' | 'open' | 'closed' | 'results_published' | 'archived'

export type QuestionType = 'single_choice' | 'true_false'

export interface QuestionOption {
  id: string
  option_text: string
  display_order: number
  is_correct: boolean
}

export interface Question {
  id: string
  competition_id: string
  question_text: string
  question_type: QuestionType
  points: string
  display_order: number
  explanation: string | null
  options: QuestionOption[]
}

export interface Competition {
  id: string
  mosque_id: string
  season_id: string | null
  title: string
  description: string | null
  status: CompetitionStatus
  effective_status: CompetitionStatus
  starts_at: string
  ends_at: string
  results_reveal_at: string | null
  max_attempts: number
  shuffle_questions: boolean
  shuffle_options: boolean
  published_at: string | null
  closed_at: string | null
  results_published_at: string | null
  answers_revealed: boolean
  question_count?: number
  attempt_count?: number
  questions?: Question[]
  server_time: string
  created_at: string
  updated_at: string
}

export interface CompetitionInput {
  title?: string
  description?: string | null
  season_id?: string | null
  starts_at?: string
  ends_at?: string
  results_reveal_at?: string | null
  max_attempts?: number
  shuffle_questions?: boolean
  shuffle_options?: boolean
}

export interface QuestionInput {
  question_text?: string
  question_type?: QuestionType
  points?: number
  explanation?: string | null
  options?: { option_text: string; is_correct: boolean }[]
}

export type CompetitionTransition = 'publish' | 'unpublish' | 'close' | 'publish-results' | 'archive'

export interface ResultRow {
  rank: number
  user_profile_id: string
  display_name: string | null
  score: string
  max_score: string
  submitted_at: string
}

export interface ResultsPage {
  data: ResultRow[]
  meta: { current_page: number; last_page: number; per_page: number; total: number; in_progress: number; submitted: number }
}

/** Stored announcement status; scheduled and expired are derived by the API. */
export type AnnouncementStatus = 'draft' | 'published' | 'archived'

export type AnnouncementEffectiveStatus = 'draft' | 'scheduled' | 'published' | 'expired' | 'archived'

export interface Announcement {
  id: string
  mosque_id: string
  title: string
  body: string
  status: AnnouncementStatus
  effective_status: AnnouncementEffectiveStatus
  publish_at: string | null
  expires_at: string | null
  notify_followers: boolean
  notification_dispatched_at: string | null
  notifications?: { queued: number; sent: number; failed: number }
  server_time: string
  created_at: string
  updated_at: string
}

export interface AnnouncementInput {
  title?: string
  body?: string
  publish_at?: string | null
  expires_at?: string | null
  notify_followers?: boolean
}

export type AnnouncementTransition = 'publish' | 'unpublish' | 'archive'
