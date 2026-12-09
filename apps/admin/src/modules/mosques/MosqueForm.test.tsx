import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { ApiError } from '../../core/api/ApiError'
import { ar } from '../../core/localization/ar'
import { mosque } from '../../test/harness'
import { MosqueForm } from './MosqueForm'
import { toPayload, type MosqueFormValues } from './mosqueFormModel'

const values: MosqueFormValues = {
  name: ' مسجد ',
  slug: '',
  description: '',
  address_text: '',
  city: 'جدة',
  country_code: 'sa',
  latitude: '21.5',
  longitude: '39.2',
  timezone: 'Asia/Riyadh',
  public_phone: '',
  status: 'active',
}

describe('toPayload', () => {
  it('normalizes values and sends slug/status only when creating', () => {
    expect(toPayload(values, 'create')).toMatchObject({
      name: 'مسجد',
      country_code: 'SA',
      latitude: 21.5,
      description: null,
      status: 'active',
    })
    expect(toPayload(values, 'create')).not.toHaveProperty('slug')
    expect(toPayload({ ...values, slug: 'al-noor' }, 'create').slug).toBe('al-noor')

    const edit = toPayload(values, 'edit')
    expect(edit).not.toHaveProperty('status')
    expect(edit).not.toHaveProperty('slug')
  })
})

describe('MosqueForm', () => {
  it('requires a name before submitting', async () => {
    const onSubmit = vi.fn()
    render(<MosqueForm mode="create" submitting={false} error={null} onSubmit={onSubmit} />)

    await userEvent.click(screen.getByRole('button', { name: ar.save }))

    expect(await screen.findByText('الاسم مطلوب')).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('shows server validation errors next to the matching field', () => {
    const error = new ApiError(422, 'VALIDATION_ERROR', 'bad', { timezone: ['The timezone field must be a valid timezone.'] })
    render(<MosqueForm mode="edit" mosque={mosque()} submitting={false} error={error} onSubmit={vi.fn()} />)

    expect(screen.getByText('The timezone field must be a valid timezone.')).toBeInTheDocument()
    expect(screen.getByLabelText(ar.fields.timezone)).toHaveAttribute('aria-invalid', 'true')
  })

  it('disables every input when read-only and hides the save button', () => {
    render(<MosqueForm mode="edit" mosque={mosque()} readOnly submitting={false} error={null} onSubmit={vi.fn()} />)

    expect(screen.getByLabelText(ar.fields.name)).toBeDisabled()
    expect(screen.queryByRole('button', { name: ar.save })).not.toBeInTheDocument()
  })
})
