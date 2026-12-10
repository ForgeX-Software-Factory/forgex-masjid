import type { AyahCoverage } from '../../core/api/types'
import { ar } from '../../core/localization/ar'
import { ayahRangeLabel } from './scheduleModel'

/** How the saved schedule's ayah ranges cover the Qur'an: gaps and repeats. */
export function CoveragePanel({ coverage }: { coverage: AyahCoverage }) {
  const t = ar.ramadan.coverage
  const tone = coverage.is_complete ? 'border-green-600 bg-green-50' : 'border-amber-500 bg-amber-50'

  return (
    <section aria-label={t.title} className={`rounded-lg border-s-4 p-4 text-sm ${coverage.covered_ayahs === 0 ? 'border-slate-300 bg-white' : tone}`}>
      <h2 className="font-semibold">{t.title}</h2>
      <p className="mt-1">
        {coverage.covered_ayahs === 0
          ? t.none
          : coverage.is_complete
            ? t.complete
            : t.partial(coverage.covered_ayahs, coverage.total_ayahs)}
      </p>
      {coverage.covered_ayahs > 0 &&
        ([
          [t.gaps, coverage.gaps],
          [t.overlaps, coverage.overlaps],
        ] as const).map(([title, ranges]) =>
          ranges.length === 0 ? null : (
            <div key={title} className="mt-2">
              <h3 className="font-medium">{title}</h3>
              <ul className="list-inside list-disc">
                {ranges.map((range) => (
                  <li key={`${range.start.surah}:${range.start.ayah}`}>{ayahRangeLabel(range)}</li>
                ))}
              </ul>
            </div>
          ),
        )}
    </section>
  )
}
