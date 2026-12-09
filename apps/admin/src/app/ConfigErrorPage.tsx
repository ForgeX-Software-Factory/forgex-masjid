import { ar } from '../core/localization/ar'

export function ConfigErrorPage({ missing }: { missing: string[] }) {
  return (
    <main className="mx-auto max-w-lg p-8">
      <h1 className="text-xl font-bold">{ar.config.title}</h1>
      <p className="mt-2">{ar.config.body}</p>
      <ul className="mt-2 list-disc ps-6 font-mono text-sm" dir="ltr">
        {missing.map((name) => (
          <li key={name}>{name}</li>
        ))}
      </ul>
    </main>
  )
}
