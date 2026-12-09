import { zodResolver } from '@hookform/resolvers/zod'
import { useEffect, useMemo } from 'react'
import { useForm } from 'react-hook-form'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { SelectField, TextAreaField, TextField } from '../../components/Field'
import { ApiError } from '../../core/api/ApiError'
import { describeError } from '../../core/api/describeError'
import type { AdminMosque, CreateMosqueInput } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { fieldNames, initialValues, mosqueFormSchema, toPayload, type MosqueFormValues } from './mosqueFormModel'

function timezones(): string[] {
  try {
    return Intl.supportedValuesOf('timeZone')
  } catch {
    return ['Asia/Riyadh']
  }
}

interface MosqueFormProps {
  mode: 'create' | 'edit'
  mosque?: AdminMosque
  readOnly?: boolean
  submitting: boolean
  error: unknown
  onSubmit(payload: CreateMosqueInput): void
}

export function MosqueForm({ mode, mosque, readOnly = false, submitting, error, onSubmit }: MosqueFormProps) {
  const zones = useMemo(() => timezones(), [])
  const {
    register,
    handleSubmit,
    setError,
    reset,
    formState: { errors },
  } = useForm<MosqueFormValues>({ resolver: zodResolver(mosqueFormSchema), defaultValues: initialValues(mosque) })

  useEffect(() => {
    reset(initialValues(mosque))
  }, [mosque, reset])

  // Map the API's 422 field errors onto the form.
  useEffect(() => {
    if (!(error instanceof ApiError) || error.status !== 422) return
    for (const [field, messages] of Object.entries(error.details)) {
      if ((fieldNames as string[]).includes(field)) {
        setError(field as keyof MosqueFormValues, { type: 'server', message: messages[0] })
      }
    }
  }, [error, setError])

  const disabled = readOnly || submitting

  return (
    <form noValidate onSubmit={handleSubmit((values) => onSubmit(toPayload(values, mode)))} className="flex flex-col gap-4">
      {error != null && <Alert tone="error">{describeError(error)}</Alert>}
      <fieldset disabled={disabled} className="grid gap-4 md:grid-cols-2">
        <TextField label={ar.fields.name} required error={errors.name?.message} {...register('name')} />
        {mode === 'create' ? (
          <TextField label={ar.fields.slug} hint={ar.fields.slugHint} dir="ltr" error={errors.slug?.message} {...register('slug')} />
        ) : (
          <TextField label={ar.fields.slug} hint={ar.fields.slugHint} dir="ltr" readOnly value={mosque?.slug ?? ''} />
        )}
        <div className="md:col-span-2">
          <TextAreaField label={ar.fields.description} error={errors.description?.message} {...register('description')} />
        </div>
        <TextField label={ar.fields.address_text} error={errors.address_text?.message} {...register('address_text')} />
        <TextField label={ar.fields.city} error={errors.city?.message} {...register('city')} />
        <TextField label={ar.fields.country_code} dir="ltr" maxLength={2} error={errors.country_code?.message} {...register('country_code')} />
        <TextField
          label={ar.fields.timezone}
          dir="ltr"
          list="forgex-timezones"
          error={errors.timezone?.message}
          {...register('timezone')}
        />
        <datalist id="forgex-timezones">
          {zones.map((zone) => (
            <option key={zone} value={zone} />
          ))}
        </datalist>
        <TextField label={ar.fields.latitude} dir="ltr" inputMode="decimal" error={errors.latitude?.message} {...register('latitude')} />
        <TextField label={ar.fields.longitude} dir="ltr" inputMode="decimal" error={errors.longitude?.message} {...register('longitude')} />
        <TextField label={ar.fields.public_phone} dir="ltr" inputMode="tel" error={errors.public_phone?.message} {...register('public_phone')} />
        {mode === 'create' && (
          <SelectField label={ar.fields.initialStatus} error={errors.status?.message} {...register('status')}>
            <option value="pending">{ar.status.pending}</option>
            <option value="active">{ar.status.active}</option>
          </SelectField>
        )}
      </fieldset>
      {!readOnly && (
        <div>
          <Button type="submit" disabled={submitting}>
            {submitting ? ar.saving : ar.save}
          </Button>
        </div>
      )}
    </form>
  )
}
