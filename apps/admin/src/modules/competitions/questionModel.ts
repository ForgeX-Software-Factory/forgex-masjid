import type { Question, QuestionInput, QuestionType } from '../../core/api/types'
import { ar } from '../../core/localization/ar'

export interface OptionDraft {
  key: string
  option_text: string
  is_correct: boolean
}

/** An editable question. Points stay a string while the user types. */
export interface QuestionDraft {
  question_text: string
  question_type: QuestionType
  points: string
  explanation: string
  options: OptionDraft[]
}

let nextKey = 0
const option = (text = '', correct = false): OptionDraft => ({ key: `opt-${++nextKey}`, option_text: text, is_correct: correct })

const trueFalseOptions = (trueIsCorrect = true) => [
  option(ar.competitions.questions.trueLabel, trueIsCorrect),
  option(ar.competitions.questions.falseLabel, !trueIsCorrect),
]

export function emptyDraft(): QuestionDraft {
  return { question_text: '', question_type: 'single_choice', points: '1', explanation: '', options: [option('', true), option()] }
}

export function draftFromQuestion(question: Question): QuestionDraft {
  return {
    question_text: question.question_text,
    question_type: question.question_type,
    points: String(Number(question.points)),
    explanation: question.explanation ?? '',
    options: question.options.map((item) => option(item.option_text, item.is_correct)),
  }
}

/** Switching to true/false replaces the options with "صح"/"خطأ"; switching back keeps them editable. */
export function withType(draft: QuestionDraft, type: QuestionType): QuestionDraft {
  if (type === draft.question_type) return draft
  return { ...draft, question_type: type, options: type === 'true_false' ? trueFalseOptions() : draft.options }
}

/** Marks one option as the single correct answer. */
export function withCorrect(draft: QuestionDraft, key: string): QuestionDraft {
  return { ...draft, options: draft.options.map((item) => ({ ...item, is_correct: item.key === key })) }
}

export function withOption(draft: QuestionDraft): QuestionDraft {
  return { ...draft, options: [...draft.options, option()] }
}

export function withoutOption(draft: QuestionDraft, key: string): QuestionDraft {
  const options = draft.options.filter((item) => item.key !== key)
  // Keep exactly one correct option when the correct one is removed.
  if (options.length > 0 && !options.some((item) => item.is_correct)) options[0] = { ...options[0], is_correct: true }
  return { ...draft, options }
}

export function draftToInput(draft: QuestionDraft): QuestionInput {
  return {
    question_text: draft.question_text.trim(),
    question_type: draft.question_type,
    points: Number(draft.points),
    explanation: draft.explanation.trim() || null,
    options: draft.options.map((item) => ({ option_text: item.option_text.trim(), is_correct: item.is_correct })),
  }
}
