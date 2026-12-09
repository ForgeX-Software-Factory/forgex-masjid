import { useState } from 'react'
import { Alert } from '../../components/Alert'
import { Button } from '../../components/Button'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { describeError } from '../../core/api/describeError'
import type { Competition, Question } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { useCreateQuestion, useDeleteQuestion, useReorderQuestions, useUpdateQuestion } from './api'
import { QuestionEditor } from './QuestionEditor'
import { draftFromQuestion, emptyDraft } from './questionModel'

/** Questions with their answer key. Editable only while the competition is a draft. */
export function QuestionsSection({ competition }: { competition: Competition }) {
  const questions = competition.questions ?? []
  const editable = competition.status === 'draft'
  const create = useCreateQuestion(competition.id)
  const update = useUpdateQuestion(competition.id)
  const remove = useDeleteQuestion(competition.id)
  const reorder = useReorderQuestions(competition.id)
  const [editing, setEditing] = useState<string | 'new' | null>(null)
  const [deleting, setDeleting] = useState<Question | null>(null)
  const t = ar.competitions.questions

  const move = (index: number, offset: number) => {
    const ids = questions.map((question) => question.id)
    ;[ids[index], ids[index + offset]] = [ids[index + offset], ids[index]]
    reorder.mutate(ids)
  }

  return (
    <div className="flex flex-col gap-4">
      {!editable && <Alert>{t.lockedHint}</Alert>}
      {(reorder.isError || remove.isError) && <Alert tone="error">{describeError(reorder.error ?? remove.error)}</Alert>}
      {questions.length === 0 && editing !== 'new' && <p className="text-sm text-slate-600">{t.none}</p>}

      <ol className="flex flex-col gap-3">
        {questions.map((question, index) =>
          editing === question.id ? (
            <li key={question.id}>
              <QuestionEditor
                initial={draftFromQuestion(question)}
                saving={update.isPending}
                error={update.error}
                onCancel={() => setEditing(null)}
                onSave={(input) =>
                  update.mutate({ id: question.id, input }, { onSuccess: () => setEditing(null) })
                }
              />
            </li>
          ) : (
            <li key={question.id} className="rounded-md border border-slate-200 p-4">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="flex-1">
                  <p className="font-medium">
                    {index + 1}. {question.question_text}
                  </p>
                  <p className="text-xs text-slate-500">
                    {t.types[question.question_type]} · {t.pointsShort(question.points)}
                  </p>
                </div>
                {editable && (
                  <div className="flex flex-wrap gap-1">
                    <Button variant="secondary" className="min-h-8 px-2 py-1 text-xs" onClick={() => setEditing(question.id)}>
                      {t.edit}
                    </Button>
                    <Button
                      variant="secondary"
                      className="min-h-8 px-2 py-1 text-xs"
                      disabled={index === 0 || reorder.isPending}
                      aria-label={`${t.moveUp} ${index + 1}`}
                      onClick={() => move(index, -1)}
                    >
                      ↑
                    </Button>
                    <Button
                      variant="secondary"
                      className="min-h-8 px-2 py-1 text-xs"
                      disabled={index === questions.length - 1 || reorder.isPending}
                      aria-label={`${t.moveDown} ${index + 1}`}
                      onClick={() => move(index, 1)}
                    >
                      ↓
                    </Button>
                    <Button variant="secondary" className="min-h-8 px-2 py-1 text-xs" onClick={() => setDeleting(question)}>
                      {t.remove}
                    </Button>
                  </div>
                )}
              </div>
              <ul className="mt-2 flex flex-col gap-1 text-sm">
                {question.options.map((item) => (
                  <li key={item.id} className={item.is_correct ? 'font-semibold text-emerald-800' : 'text-slate-700'}>
                    {item.is_correct ? '✓ ' : '• '}
                    {item.option_text}
                    {item.is_correct && <span className="sr-only"> ({t.correct})</span>}
                  </li>
                ))}
              </ul>
              {question.explanation && <p className="mt-2 text-xs text-slate-600">{question.explanation}</p>}
            </li>
          ),
        )}
      </ol>

      {editable &&
        (editing === 'new' ? (
          <QuestionEditor
            initial={emptyDraft()}
            saving={create.isPending}
            error={create.error}
            onCancel={() => setEditing(null)}
            onSave={(input) => create.mutate(input, { onSuccess: () => setEditing(null) })}
          />
        ) : (
          <Button
            variant="secondary"
            className="self-start"
            onClick={() => {
              create.reset()
              setEditing('new')
            }}
          >
            {t.add}
          </Button>
        ))}

      <ConfirmDialog
        open={deleting !== null}
        title={t.removeConfirm}
        confirmLabel={t.remove}
        danger
        busy={remove.isPending}
        onCancel={() => setDeleting(null)}
        onConfirm={() => deleting && remove.mutate(deleting.id, { onSettled: () => setDeleting(null) })}
      >
        {deleting?.question_text}
      </ConfirmDialog>
    </div>
  )
}
