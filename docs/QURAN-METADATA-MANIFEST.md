# Qur'an Reference Data — Provenance

Ayah-range khatmah schedules (ADR-013) use two immutable, checksummed reference files:
1. **Structure metadata**: surah numbers, Arabic surah names, ayah counts and revelation type (Meccan or Medinan), and the first ayah of each juz, mushaf page and quarter-hizb.
2. **Ayah text**: the Tanzil Uthmani edition, used only to show the opening and closing ayah of a schedule row. Serving it is off by default (`QURAN_TEXT_ENABLED=false`), and it stays off for any release until the gate in [09-QURAN-TEXT-AND-FONT.md](09-QURAN-TEXT-AND-FONT.md) §7 is passed with the approved font.

No Qur'anic text is ever typed, generated, edited or normalised.

## 1. Structure metadata

| Field | Value |
|---|---|
| Source | Al Quran Cloud API, `GET https://api.alquran.cloud/v1/meta` (documentation: https://alquran.cloud/api) |
| Content used | `surahs` (number, `name`, `numberOfAyahs`, `revelationType`), `juzs`, `pages`, `hizbQuarters` boundary references |
| Riwayah / pagination | Hafs 'an 'Asim; Madinah mushaf pagination (604 pages) |
| Retrieved | 2026-12-10 |
| Source response SHA-256 | `9444749ea0b261054d4f744d4aec38286e666b25f1cf8aa78ce0a24f789caa5c` |
| Committed file | `apps/api/resources/quran/structure.json` |
| Committed file SHA-256 | `165ba1382e22f620c2204ce085e0fa29b71a15cd7423df202fd506a05d377334` |
| Import script | `scripts/quran/import-structure.mjs` (validates counts, ranges and ordering before writing) |
| Automated checks | 114 surahs (86 Meccan, 28 Medinan), 6236 ayahs, 30 juz, 604 pages, 240 quarter-hizb boundaries, all strictly increasing; known boundaries (juz 2 = 2:142, juz 3 = 2:253, juz 4 = 3:93, juz 30 = 78:1, page 604 = 112:1) are asserted in `tests/Unit/QuranStructureTest.php` |
| Surah names | Kept exactly as published by the source, including diacritics. Not edited, normalised or translated. |
| Licence / terms | **To be confirmed by the product owner** before production. The metadata is understood to derive from the Tanzil project; confirm the terms and the required attribution with alquran.cloud and Tanzil. |
| Reviewer approval / date | Pending (product owner, or a qualified reviewer who spot-checks boundaries against a printed Madinah mushaf) |

The file is immutable reference data: administrators choose ranges from it but cannot edit it. To re-verify, run the import script, confirm the diff is empty or reviewed, and update this table.

## 2. Ayah text (Tanzil Uthmani)

| Field | Value |
|---|---|
| Source | Tanzil Project, https://tanzil.net/download/ (official download service) |
| Download | `https://tanzil.net/pub/download/index.php?marks=true&sajdah=true&rub=false&tatweel=true&quranType=uthmani&outType=xml&agree=true` (pause marks, sajdah signs and superscript alef kept; no rub el hizb signs) |
| Edition | Tanzil Quran Text, Uthmani, version 1.1 (Hafs 'an 'Asim) |
| Format | XML. Each `aya` has a `text` attribute; the surah-opening basmala is a separate `bismillah` attribute, so ayah 1 of each surah is served without it. (The plain-text edition prefixes the basmala to ayah 1 and is therefore not used.) |
| Retrieved | 2026-12-10 |
| Committed file | `apps/api/resources/quran/tanzil/quran-uthmani.xml`, byte for byte as downloaded (`.gitattributes` disables line-ending conversion) |
| SHA-256 | `c5052534d63d3856ce25413ff464d0b609f90169a202a1615aa8707efec81244` (also pinned in `apps/api/config/quran.php`; the server refuses a file that does not match) |
| Licence | Creative Commons Attribution 3.0. Verbatim copies only: **changing the text is not allowed**. The source (Tanzil Project) must be clearly indicated with a link to tanzil.net, and the copyright block inside the file must be kept. |
| Attribution shown | Mobile details sheet and admin preview, whenever ayah text is shown: «نص الآيات من مشروع تنزيل برخصة المشاع الإبداعي CC BY 3.0، دون أي تعديل.», with a tappable link to https://tanzil.net (external browser on mobile, new tab in admin) |
| Automated checks | 114 surahs in order, ayah counts equal to the structure metadata, 6236 non-empty ayahs; every ayah served is compared with the file (`tests/Unit/QuranTextTest.php`). Tests never contain Qur'anic text. |
| Font | **Pending.** The approved font is KFGQPC Uthmanic Script Hafs. It is not published on the official portal (https://qurancomplex.gov.sa/fonts, checked 2026-12-10), so no font is bundled. The product owner must supply the official file and its terms. Until then the text renders in the platform Arabic font and must not be released. |
| Reviewer approval / date | Pending: doc 09 §7 comparison set with the approved font |
