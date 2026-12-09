# Contributing

ForgeX Masjid is an independent product repository. Keep product decisions, architecture, and release history self-contained here.

## Before changing code

1. Read the relevant requirements and accepted decisions in `docs/`.
2. Check the current repository state and preserve existing work.
3. Implement a small, testable change and add focused tests with it.
4. Update the API contract or product documentation when behavior or an approved decision changes.
5. Run the checks relevant to the changed application and report the exact commands and results.

## Pull requests

- Explain the user-visible behavior and link the requirements being addressed.
- Include tests and screenshots where they help reviewers understand UI changes.
- Call out database, API, authorization, privacy, and migration impact.
- Do not add credentials, `.env` files, production data, or other sensitive material.
- Do not include Qur'anic text or fonts unless the requirements in `docs/09-QURAN-TEXT-AND-FONT.md` are satisfied.
- Do not introduce cross-project runtime dependencies or silently change an accepted architecture decision.

## Current foundation

The API foundation uses PHP 8.3+, Laravel 13, and Composer. Run API tests with `composer test` and formatting checks with `vendor/bin/pint --test` from `apps/api`. The current CI validates OpenAPI and runs API tests. GitHub secret scanning and push protection are enabled for this public repository.
