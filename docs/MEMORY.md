# Project memory

## Stable project facts

- This repository is the School ERP Laravel application, not the original HTML prototype in `design/`.
- `plan.md` is the detailed domain and phase specification. `README.md` is the user-facing setup and implementation overview. `development/step-*.md` files hold phase-specific implementation notes.
- The implementation is a Laravel modular monolith with PHP 8.3+, MySQL, Blade, Tailwind 4, Vite, and small JavaScript modules.
- School context and authorization are central invariants. Check `CurrentSchool`, middleware, policies/Gates, services, and database constraints together.
- The local timezone is `Asia/Kolkata`; current academic year must be read from school state, never assumed from the calendar.
- Test configuration must use the dedicated disposable database `school_erp_testing`; protect local application data.
- Sessions, cache, and queues default to database drivers. Result PDF jobs use the `result-pdfs` queue and private local storage.

## Change habits

- Inspect current code before changing it; prior documentation can lag implementation.
- Avoid duplicate logic and direct controller/database writes for domain workflows.
- Keep important records and history; prefer validated status transitions and snapshots.
- Validate at both HTTP and service boundaries where a service can be called internally.
- Rebuild Vite assets after frontend changes when the app uses the built manifest.
- Report what changed and what was actually verified. Do not claim tests passed unless they were run.

## Open project-level follow-up

Integrated acceptance and cross-cutting indexing, security, and deployment review remain the next planned project review; see [TASKS.md](TASKS.md).
