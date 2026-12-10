# Qur'an Structure Metadata — Provenance

Ayah-range khatmah schedules (ADR-013) use **structure metadata only**:
- surah numbers, Arabic surah names and ayah counts
- the first ayah of each juz, mushaf page and quarter-hizb

**No ayah text is stored, shown or generated.** Displaying Qur'anic text still requires the separate gate in [09-QURAN-TEXT-AND-FONT.md](09-QURAN-TEXT-AND-FONT.md).

| Field | Value |
|---|---|
| Source | Al Quran Cloud API, `GET https://api.alquran.cloud/v1/meta` (documentation: https://alquran.cloud/api) |
| Content used | `surahs` (number, `name`, `numberOfAyahs`), `juzs`, `pages`, `hizbQuarters` boundary references |
| Riwayah / pagination | Hafs 'an 'Asim; Madinah mushaf pagination (604 pages) |
| Retrieved | 2026-12-10 |
| Source response SHA-256 | `9444749ea0b261054d4f744d4aec38286e666b25f1cf8aa78ce0a24f789caa5c` |
| Committed file | `apps/api/resources/quran/structure.json` |
| Committed file SHA-256 | `dd174065ab9ed03fd1fa29b5c767c0a6acef8fafc526a1306d3ffad6180a79fd` |
| Import script | `scripts/quran/import-structure.mjs` (validates counts, ranges and ordering before writing) |
| Automated checks | 114 surahs, 6236 ayahs, 30 juz, 604 pages, 240 quarter-hizb boundaries, all strictly increasing; known boundaries (juz 2 = 2:142, juz 3 = 2:253, juz 4 = 3:93, juz 30 = 78:1, page 604 = 112:1) are asserted in `tests/Unit/QuranStructureTest.php` |
| Surah names | Kept exactly as published by the source, including diacritics. Not edited, normalised or translated. |
| Licence / terms | **To be confirmed by the product owner** before production. The metadata is understood to derive from the Tanzil project; confirm the terms and the required attribution with alquran.cloud and Tanzil. |
| Reviewer approval / date | Pending (product owner, or a qualified reviewer who spot-checks boundaries against a printed Madinah mushaf) |

The file is immutable reference data: administrators choose ranges from it but cannot edit it. To re-verify, run the import script, confirm the diff is empty or reviewed, and update this table.
