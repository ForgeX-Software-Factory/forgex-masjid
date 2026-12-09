import type { ReactNode } from 'react'
import { ar } from '../core/localization/ar'
import { Button } from './Button'

type Tone = 'error' | 'success' | 'info'

const tones: Record<Tone, string> = {
  error: 'border-red-200 bg-red-50 text-red-900',
  success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
  info: 'border-slate-200 bg-white text-slate-700',
}

export function Alert({ tone = 'info', children, onRetry }: { tone?: Tone; children: ReactNode; onRetry?: () => void }) {
  return (
    <div
      role={tone === 'error' ? 'alert' : 'status'}
      className={`flex flex-wrap items-center justify-between gap-3 rounded-md border p-4 text-sm ${tones[tone]}`}
    >
      <div>{children}</div>
      {onRetry && (
        <Button variant="secondary" onClick={onRetry}>
          {ar.retry}
        </Button>
      )}
    </div>
  )
}
