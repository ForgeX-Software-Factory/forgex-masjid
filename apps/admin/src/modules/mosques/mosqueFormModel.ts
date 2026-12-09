import { z } from 'zod'
import type { AdminMosque, CreateMosqueInput } from '../../core/api/types'

/**
 * Client-side checks are limited to presence and number parsing so users get
 * instant feedback; the API is the authority and its 422 field errors are
 * shown next to the matching inputs.
 */
const optionalNumber = z
  .string()
  .trim()
  .refine((value) => value === '' || Number.isFinite(Number(value)), { message: 'يجب أن يكون رقمًا' })

export const mosqueFormSchema = z.object({
  name: z.string().trim().min(1, 'الاسم مطلوب'),
  slug: z.string().trim(),
  description: z.string(),
  address_text: z.string(),
  city: z.string(),
  country_code: z.string().trim(),
  latitude: optionalNumber,
  longitude: optionalNumber,
  timezone: z.string().trim(),
  public_phone: z.string().trim(),
  status: z.enum(['pending', 'active']),
})

export type MosqueFormValues = z.infer<typeof mosqueFormSchema>

export const fieldNames = Object.keys(mosqueFormSchema.shape) as (keyof MosqueFormValues)[]

export function initialValues(mosque?: AdminMosque): MosqueFormValues {
  return {
    name: mosque?.name ?? '',
    slug: mosque?.slug ?? '',
    description: mosque?.description ?? '',
    address_text: mosque?.address_text ?? '',
    city: mosque?.city ?? '',
    country_code: mosque?.country_code ?? 'SA',
    latitude: mosque?.latitude?.toString() ?? '',
    longitude: mosque?.longitude?.toString() ?? '',
    timezone: mosque?.timezone ?? 'Asia/Riyadh',
    public_phone: mosque?.public_phone ?? '',
    status: 'pending',
  }
}

const nullable = (value: string) => (value.trim() === '' ? null : value.trim())
const numberOrNull = (value: string) => (value.trim() === '' ? null : Number(value))

/** Converts form values to the API payload. Create sends slug/status; edit never does. */
export function toPayload(values: MosqueFormValues, mode: 'create' | 'edit'): CreateMosqueInput {
  const payload: CreateMosqueInput = {
    name: values.name.trim(),
    description: nullable(values.description),
    address_text: nullable(values.address_text),
    city: nullable(values.city),
    country_code: values.country_code.trim().toUpperCase(),
    latitude: numberOrNull(values.latitude),
    longitude: numberOrNull(values.longitude),
    timezone: values.timezone.trim(),
    public_phone: nullable(values.public_phone),
  }
  if (mode === 'create') {
    payload.status = values.status
    if (values.slug.trim() !== '') payload.slug = values.slug.trim()
  }
  return payload
}
