# Architecture

## Runtime stack

- Laravel 13, PHP 8.3+, MySQL 8
- Blade views, Tailwind CSS 4, Vite, and small vanilla JavaScript modules
- PHPUnit for feature and unit tests
- DomPDF plus FPDF/FPDI for PDF work
- Database-backed sessions, cache, and queues by default

## Application shape

The application is a modular monolith. HTTP routes and controllers live in `routes/` and `app/Http/`; Form Requests validate and authorize input; policies and Gates enforce access; `app/Services/` holds transactional workflows; `app/Support/` contains shared domain rules and state helpers; Eloquent models and migrations define persistence. Blade UI is in `resources/views/`; frontend modules are in `resources/js/` and `resources/css/`.

Keep controllers thin. Reuse services for workflows reached through multiple routes or internal callers. Use database transactions when records, audit events, files, or linked records must succeed or fail together.

## Tenant and authorization boundary

`CurrentSchool` and school middleware establish request scope. School-owned models use the `BelongsToSchool` concern where appropriate. Policies/Gates check capabilities; composite foreign keys enforce school/context integrity in the database. Do not trust browser-supplied `school_id`, identity fields, status, or academic context.

Trusted console commands provision accounts and schools. They are not HTTP workflows. Raw SQL, mass updates, and unscoped queries can bypass model protections and should remain limited to reviewed infrastructure code.

## Data and workflow patterns

- Academic year, class, section, subject, exam, enrollment, and assignment context are explicit.
- Unique constraints and foreign keys complement request and service validation.
- Important academic records are retained; activation/deactivation and immutable snapshots preserve history.
- Mutations use services and append audit events transactionally.
- Result publication stores immutable result snapshots; later source changes do not rewrite published history.
- Heavy report PDF work uses database-backed queued jobs and private storage.

## Local verification

See [README.md](../README.md) for setup and the disposable `school_erp_testing` database requirement. Never run tests against application data. Common checks are `php artisan test`, `vendor/bin/pint --test`, and `npm run build`.
