# Engineering and domain rules

## Change workflow

1. Inspect the current routes, requests, services, models, migrations, views, and tests before editing.
2. Reuse existing functionality and naming. Implement one coherent phase or change at a time.
3. Keep controllers thin; put validation in Form Requests and domain mutations in services.
4. Use transactions for multi-record workflows and preserve audit consistency.
5. Add database constraints for important identity and context rules, in addition to application validation.
6. Verify the requested behavior and report changed files, schema impact, assumptions, and remaining work.

## Data rules

- Scope business records by `school_id` where appropriate. Never accept tenant identity from an untrusted request.
- Use explicit academic-year and class context; do not infer a year from a fixed date or hard-code IDs.
- Use enums/constants for controlled states and validate transitions in services.
- Preserve important academic history. Prefer status transitions or immutable snapshots to destructive deletion.
- Encrypt or redact sensitive identifiers and contacts as the existing domain requires.

## Access and audit

- Use Policies/Gates and the existing permission names; do not create implicit administrator bypasses.
- Reauthorize inside services when they can be called outside the HTTP request path.
- Audit sensitive changes with before/after values while excluding secrets and protected identifiers.
- Keep audit records application-immutable; database administrators remain outside that guarantee.

## Frontend

- Read [`DESIGN.md`](DESIGN.md) before changing UI; update it when establishing a new shared pattern.
- Reuse Blade components, the shared app shell, and Tailwind design conventions.
- Support keyboard use, visible focus, clear field errors, and narrow screens.
- Use small existing JavaScript modules for focused interactions; add frameworks or packages only when the current stack cannot serve the need.

## Tests and tools

- Use the dedicated disposable test database described in README.md.
- Do not point automated tests at local or production school data.
- Match existing test conventions and verify transaction rollback, permissions, cross-school scope, and historical constraints when relevant.
