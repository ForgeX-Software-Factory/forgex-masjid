import { describe, expect, it } from 'vitest'
import { draftToInput, emptyDraft, withCorrect, withOption, withoutOption, withType } from './questionModel'

describe('question model', () => {
  it('keeps exactly one correct option', () => {
    let draft = withOption(emptyDraft())
    draft = withCorrect(draft, draft.options[2].key)
    expect(draft.options.map((option) => option.is_correct)).toEqual([false, false, true])

    draft = withoutOption(draft, draft.options[2].key)
    expect(draft.options.map((option) => option.is_correct)).toEqual([true, false])
  })

  it('uses fixed true/false options', () => {
    const draft = withType(withOption(emptyDraft()), 'true_false')
    expect(draft.options.map((option) => [option.option_text, option.is_correct])).toEqual([
      ['صح', true],
      ['خطأ', false],
    ])
  })

  it('converts a draft to the API payload', () => {
    const draft = { ...emptyDraft(), question_text: '  سؤال ', points: '2.5', explanation: ' ' }
    draft.options[0].option_text = ' أ '
    draft.options[1].option_text = 'ب'
    expect(draftToInput(draft)).toEqual({
      question_text: 'سؤال',
      question_type: 'single_choice',
      points: 2.5,
      explanation: null,
      options: [
        { option_text: 'أ', is_correct: true },
        { option_text: 'ب', is_correct: false },
      ],
    })
  })
})
