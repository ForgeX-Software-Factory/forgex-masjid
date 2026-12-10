# 09 — Qur'anic Text, Script and Font Requirements (Critical)

## 1. Required rendering standard
The product owner requested Qur'anic surah text to appear in the approved Mushaf script/font. This specification interprets that as the **Madinah Mushaf Uthmani script, Hafs 'an 'Asim**, using official assets from **King Fahd Glorious Qur'an Printing Complex (KFGQPC)**.

Official source:
- KFGQPC computer fonts portal: https://qurancomplex.gov.sa/fonts
- KFGQPC technical guide: https://qurancomplex.gov.sa/wp-content/uploads/isdarat/booklets/complextechguide.pdf
- Official Madinah Mushaf computer publishing: https://nashr.qurancomplex.gov.sa/

The KFGQPC portal lists multiple font families, including screen/device fonts and Naskh families. The implementation agent must select the suitable official Unicode Uthmani Hafs font for Flutter/mobile and web rendering, verify the exact version and licence/usage conditions, and record the exact filename and SHA-256 checksum in `assets/quran/ASSET-MANIFEST.md`.

**Clarification gate:** If “خط مصحف المعتمد” means a different font product literally named “المعتمد”, do not guess. Ask the product owner for the exact font file or official URL before implementing Quran text rendering.

## 2. Text source requirements
- Use a trusted, verified Qur'anic text edition matching the selected font's script and encoding.
- Prefer official KFGQPC digital Mushaf data or another reputable source whose provenance and licence are documented and compatible with the project.
- Do not scrape random websites or copy text from search snippets.
- Record source, riwayah, edition/version, retrieval date and checksum.
- Text must be stored/imported as immutable reference data. Application users and mosque admins cannot edit Qur'anic ayah text.
- Do not strip tashkeel, tatweel, stop signs, sajdah signs or Uthmani characters.
- Do not normalize/replace characters unless the source's official technical specification requires it and the transformation is tested and documented.
- Never generate Qur'anic text using an LLM.

## 3. Font/text pairing
A font is not the Qur'anic text. A correct visual result requires matching:
1. script/riwayah,
2. text edition/encoding,
3. font family/version,
4. shaping/rendering engine,
5. line-breaking and directionality.

Do not pair page-glyph fonts with ordinary Unicode text. If a glyph/page-based KFGQPC font is selected, use its matching page layout and glyph mapping data exactly. For ordinary verse text, choose a Unicode-mapped font/text pair.

## 4. Flutter implementation
- Bundle the approved font asset locally in the app for deterministic offline rendering.
- Declare font family in `pubspec.yaml`.
- Use `Directionality(textDirection: TextDirection.rtl)` and right-aligned verse containers.
- Test Arabic shaping, ligatures, diacritics, verse-end markers, long ayat, small screens, large accessibility text and Android/iOS differences.
- Do not allow automatic truncation of ayah text.
- Use a dedicated `QuranText` widget with a fixed, tested font family and appropriate line height.
- Keep ordinary UI Arabic font separate from the Qur'anic font.

## 5. React implementation
- Bundle the same approved font asset locally; do not rely on a third-party CDN at runtime.
- Define a dedicated CSS font-face and `font-family` for Quran text only.
- Apply RTL and correct line-height/word spacing.
- Test Chrome, Safari and Firefox if the Quran text is ever rendered in admin preview.
- Avoid browser-generated fallback fonts for Qur'anic content.

## 6. Data model and display
Schedules may display juz references and ayah ranges given as surah name and ayah numbers (ADR-013), using the verified structure metadata recorded in [QURAN-METADATA-MANIFEST.md](QURAN-METADATA-MANIFEST.md).

**Current state (2026-12-10).** The text source is chosen: Tanzil Uthmani 1.1, vendored verbatim and checksummed (manifest §2). The server can send the opening and closing ayah of a schedule row behind `QURAN_TEXT_ENABLED`. The flag is off by default, and both clients show the text in a dedicated, untruncated RTL text component. The font is **not** chosen: KFGQPC Uthmanic Script Hafs is not listed on the official fonts portal, so none is bundled. Until the product owner supplies the official file and its terms, the text renders in the platform font, and the flag must stay off for any release.

If ayah/surah text is shown:
- Include surah number/name and ayah number from verified source.
- Preserve Uthmani text exactly.
- Store source identifiers and checksum/version.
- Do not store user-entered copies of ayah text.
- If the product later supports page-perfect Madinah Mushaf display, treat it as a separate feature requiring matching page fonts/layout data, not a CSS imitation.

## 7. QA and release gate
Before release, the product owner or designated qualified Qur'an reviewer must approve a comparison set:
- Al-Fatihah.
- Al-Baqarah opening verses.
- Ayat al-Kursi.
- A surah containing hamza/diacritics and distinctive Uthmani marks.
- A long ayah that wraps across lines.
- Surah ending and verse-end markers.

Compare rendered output against the selected official Mushaf edition. Confirm no missing/duplicated characters, misplaced marks, broken shaping or altered words. Capture screenshots on at least one Android and one iOS device.

Any mismatch blocks release of the Quran-text feature. Do not claim “Mushaf-accurate” until this review is complete.

## 8. Attribution and asset handling
Include the attribution required by the selected official asset and preserve its licence/notice in the repository. Do not repackage or redistribute assets until the asset-specific terms have been checked. Keep original font files unchanged and record checksums. Never include a font downloaded from an unofficial mirror as if it were an official release.
