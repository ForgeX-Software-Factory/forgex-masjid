# API implementation guidance

- Read the root product documents, especially architecture, database, authentication/security, API contract, and execution phases.
- Use Laravel 13 with PHP 8.3 or newer. Keep business behavior in module/application services, not controllers.
- Supabase Auth is the only identity provider. Do not add password login, Sanctum, or a parallel account system.
- Verify Supabase tokens against the configured HTTPS JWKS, issuer, audience, and actual signing algorithms. Never trust JWT metadata for authorization or expose service-role credentials.
- Laravel migrations own application tables. Do not modify Supabase-managed `auth` tables.
- Keep authorization mosque-scoped and test cross-mosque denial, role-specific permissions, and revoked memberships.
- Run `php artisan test`, `vendor/bin/pint --test`, and `composer audit` from this directory.
- Keep `.env` and all credential files out of version control.
