import type { Competition } from '../../core/api/types'
import { ar } from '../../core/localization/ar'

/**
 * What a participant sees inside an attempt: questions and options only. The
 * answer key and explanations are deliberately not rendered.
 */
export function ParticipantPreview({ competition }: { competition: Competition }) {
  const questions = competition.questions ?? []
  const t = ar.competitions.questions

  return (
    <div className="flex flex-col gap-4">
      <p className="rounded-md bg-sky-50 p-3 text-sm text-sky-900">{ar.competitions.preview.notice}</p>
      {questions.length === 0 ? (
        <p className="text-sm text-slate-600">{t.none}</p>
      ) : (
        <ol className="flex flex-col gap-4">
          {questions.map((question, index) => (
            <li key={question.id}>
              <fieldset className="rounded-md border border-slate-200 p-4">
                <legend className="px-1 font-medium">
                  {index + 1}. {question.question_text}
                </legend>
                <p className="mb-2 text-xs text-slate-500">{t.pointsShort(question.points)}</p>
                <div className="flex flex-col gap-2">
                  {question.options.map((item) => (
                    <label key={item.id} className="flex items-center gap-2 text-sm">
                      <input type="radio" name={`preview-${question.id}`} />
                      {item.option_text}
                    </label>
                  ))}
                </div>
              </fieldset>
            </li>
          ))}
        </ol>
      )}
    </div>
  )
}
