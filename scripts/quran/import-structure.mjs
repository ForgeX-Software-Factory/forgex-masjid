#!/usr/bin/env node
// Imports the Qur'an STRUCTURE metadata (no ayah text) used for ayah-range
// khatmah schedules: surah numbers, Arabic names, ayah counts and Meccan or
// Medinan classification, and the
// first ayah of every juz, mushaf page and quarter-hizb.
//
// Source: https://api.alquran.cloud/v1/meta (see docs/QURAN-METADATA-MANIFEST.md).
// The output is committed and is the only copy the application reads; nothing
// calls alquran.cloud at run time. Re-run only to re-verify, then review the diff.
//
//   node scripts/quran/import-structure.mjs [--from saved-meta.json]
import { createHash } from 'node:crypto'
import { readFileSync, writeFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

const SOURCE = 'https://api.alquran.cloud/v1/meta'
const out = fileURLToPath(new URL('../../apps/api/resources/quran/structure.json', import.meta.url))

const fromIndex = process.argv.indexOf('--from')
const raw = fromIndex > 0
  ? readFileSync(process.argv[fromIndex + 1], 'utf8')
  : await (await fetch(SOURCE)).text()
const meta = JSON.parse(raw)
if (meta.code !== 200) throw new Error(`Unexpected response code ${meta.code}`)
const data = meta.data

const fail = (message) => {
  throw new Error(`Metadata check failed: ${message}`)
}

const revelation = { Meccan: 'meccan', Medinan: 'medinan' }
const surahs = data.surahs.references.map((s) => ({
  number: s.number,
  name: s.name,
  ayahs: s.numberOfAyahs,
  revelation: revelation[s.revelationType] ?? fail(`surah ${s.number}: unknown revelation type ${s.revelationType}`),
}))
if (surahs.length !== 114) fail(`expected 114 surahs, got ${surahs.length}`)
surahs.forEach((s, i) => s.number === i + 1 || fail(`surah order at ${i + 1}`))
const meccan = surahs.filter((s) => s.revelation === 'meccan').length
if (meccan !== 86) fail(`expected 86 Meccan surahs (Madinah mushaf headings), got ${meccan}`)
const total = surahs.reduce((sum, s) => sum + s.ayahs, 0)
if (total !== 6236 || data.ayahs.count !== 6236) fail(`expected 6236 ayahs, got ${total}/${data.ayahs.count}`)

const starts = (key, count) => {
  const refs = data[key].references.map((r) => [r.surah, r.ayah])
  if (refs.length !== count || data[key].count !== count) fail(`${key}: expected ${count}, got ${refs.length}`)
  let previous = 0
  for (const [surah, ayah] of refs) {
    const s = surahs[surah - 1] ?? fail(`${key}: unknown surah ${surah}`)
    if (ayah < 1 || ayah > s.ayahs) fail(`${key}: ayah ${surah}:${ayah} out of range`)
    const global = surahs.slice(0, surah - 1).reduce((sum, x) => sum + x.ayahs, 0) + ayah
    if (global <= previous) fail(`${key}: boundaries not strictly increasing at ${surah}:${ayah}`)
    previous = global
  }
  if (refs[0][0] !== 1 || refs[0][1] !== 1) fail(`${key}: must start at 1:1`)
  return refs
}

const structure = {
  source: {
    url: SOURCE,
    description: 'Qur\'an structure metadata (Hafs, Madinah mushaf pagination). Contains no ayah text.',
    retrieved_at: new Date().toISOString().slice(0, 10),
    source_sha256: createHash('sha256').update(raw).digest('hex'),
  },
  total_ayahs: 6236,
  surahs,
  juz_starts: starts('juzs', 30),
  page_starts: starts('pages', 604),
  hizb_quarter_starts: starts('hizbQuarters', 240),
}

const json = `${JSON.stringify(structure, null, 1)}\n`
writeFileSync(out, json)
console.log(`Wrote ${out}`)
console.log(`structure.json sha256 ${createHash('sha256').update(json).digest('hex')}`)
console.log(`source sha256        ${structure.source.source_sha256}`)
