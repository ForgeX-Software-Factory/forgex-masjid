import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { ar } from '../core/localization/ar'
import { ConfirmDialog } from './ConfirmDialog'

function Harness({ onConfirm = () => {} }: { onConfirm?: () => void }) {
  const [open, setOpen] = useState(false)
  return (
    <>
      <button type="button" onClick={() => setOpen(true)}>
        open
      </button>
      <ConfirmDialog open={open} title="تأكيد" confirmLabel="نشر" onConfirm={onConfirm} onCancel={() => setOpen(false)} />
    </>
  )
}

describe('ConfirmDialog', () => {
  it('starts on cancel, keeps focus inside and returns it to the opener', async () => {
    render(<Harness onConfirm={vi.fn()} />)
    const opener = screen.getByRole('button', { name: 'open' })
    await userEvent.click(opener)

    const cancel = screen.getByRole('button', { name: ar.cancel })
    const confirm = screen.getByRole('button', { name: 'نشر' })
    expect(screen.getByRole('dialog', { name: 'تأكيد' })).toBeInTheDocument()
    expect(cancel).toHaveFocus()

    await userEvent.tab()
    expect(confirm).toHaveFocus()
    await userEvent.tab()
    expect(cancel).toHaveFocus()
    await userEvent.tab({ shift: true })
    expect(confirm).toHaveFocus()

    await userEvent.keyboard('{Escape}')
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(opener).toHaveFocus()
  })
})
