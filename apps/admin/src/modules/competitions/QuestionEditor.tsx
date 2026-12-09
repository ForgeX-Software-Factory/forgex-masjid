import { useId, useState, type FormEvent } from 'react'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { SelectField, TextAreaField, TextField } from '../../components/Field'
import { ApiError } from '../../core/api/ApiError'
import { describeError } from '../../core/api/describeError'
import type { QuestionInput, QuestionType } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { draftToInput, withCorrect, withOption, withoutOption, withType, type QuestionDraft } from './questionModel'

const MAX_OPTIONS = 10

interface QuestionEditorProps {
  initial: QuestionDraft
  saving: boolean
  error: unknown
  onSave(input: QuestionInput): void
  onCancel(): void
}

/** Question form with options; exactly one option is marked correct via radio buttons. */
export function QuestionEditor({ initial, saving, error, onSave, onCancel }: QuestionEditorProps) {
  const [draft, setDraft] = useState(initial)
  const group = useId()
  const t = ar.competitions.questions
  const details = error instanceof ApiError && error.status === 422 ? error.details : {}
  const fieldError = (field: string) => details[field]?.[0]
  const trueFalse = draft.question_type === 'true_false'

  const submit = (event: FormEvent) => {
    event.preventDefault()
    onSave(draftToInput(draft))
  }

  return (
    <form onSubmit={submit} className="flex flex-col gap-4 rounded-md border border-brand-200 bg-brand-50/40 p-4" noValidate>
      {error !== null && error !== undefined && !(error instanceof ApiError && error.status === 422) && (
        <Alert tone="error">{describeError(error)}</Alert>
      )}
      <TextAreaField
        label={t.text}
        value={draft.question_text}
        onChange={(e) => setDraft({ ...draft, question_text: e.target.value })}
        maxLength={1000}
        rows={2}
        error={fieldError('question_text')}
      />
      <div className="grid gap-4 sm:grid-cols-2">
        <SelectField
          label={t.type}
          value={draft.question_type}
          onChange={(e) => setDraft(withType(draft, e.target.value as QuestionType))}
          error={fieldError('question_type')}
        >
          {(['single_choice', 'true_false'] as const).map((type) => (
            <option key={type} value={type}>
              {t.types[type]}
            </option>
          ))}
        </SelectField>
        <TextField
          type="number"
          label={t.points}
          value={draft.points}
          min={0}
          max={1000}
          step="0.5"
          onChange={(e) => setDraft({ ...draft, points: e.target.value })}
          error={fieldError('points')}
        />
      </div>

      <fieldset className="flex flex-col gap-2">
        <legend className="mb-1 text-sm font-medium text-slate-800">{t.options}</legend>
        {draft.options.map((item, index) => (
          <div key={item.key} className="flex items-center gap-2">
            <input
              type="radio"
              name={group}
              aria-label={`${t.correct} — ${t.option(index + 1)}`}
              checked={item.is_correct}
              onChange={() => setDraft(withCorrect(draft, item.key))}
            />
            <input
              aria-label={t.option(index + 1)}
              aria-invalid={fieldError(`options.${index}.option_text`) ? true : undefined}
              className="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100 aria-[invalid=true]:border-red-600"
              value={item.option_text}
              maxLength={300}
              disabled={trueFalse}
              onChange={(e) =>
                setDraft({
                  ...draft,
                  options: draft.options.map((other) => (other.key === item.key ? { ...other, option_text: e.target.value } : other)),
                })
              }
            />
            {!trueFalse && draft.options.length > 2 && (
              <Button variant="secondary" className="min-h-8 px-2 py-1 text-xs" onClick={() => setDraft(withoutOption(draft, item.key))}>
                {t.removeOption}
              </Button>
            )}
          </div>
        ))}
        {fieldError('options') && <p className="text-xs text-red-700">{fieldError('options')}</p>}
        {!trueFalse && draft.options.length < MAX_OPTIONS && (
          <Button variant="secondary" className="self-start" onClick={() => setDraft(withOption(draft))}>
            {t.addOption}
          </Button>
        )}
      </fieldset>

      <TextAreaField
        label={t.explanation}
        value={draft.explanation}
        onChange={(e) => setDraft({ ...draft, explanation: e.target.value })}
        maxLength={2000}
        rows={2}
        error={fieldError('explanation')}
      />

      <div className="flex gap-2">
        <Button type="submit" disabled={saving}>
          {saving ? ar.saving : t.saveQuestion}
        </Button>
        <Button variant="secondary" onClick={onCancel} disabled={saving}>
          {ar.cancel}
        </Button>
      </div>
    </form>
  )
}
