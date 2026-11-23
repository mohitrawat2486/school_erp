# Project tasks

## Current status

The 26 numbered implementation phases in `plan.md` are marked delivered in the project README. The current next project-level task is integrated acceptance and cross-cutting indexing, security, and deployment review. The MySQL server upgrade noted in README is separate operator maintenance.

## Review backlog

- [ ] Run the full regression suite against the dedicated disposable test database.
- [ ] Run Pint and resolve any formatting findings.
- [ ] Review migration/index coverage against common school-scoped list and workflow queries.
- [ ] Review authorization and tenant isolation across routes, service entry points, exports, and queued jobs.
- [ ] Review production deployment, backup/restore, queue worker, private file storage, and secret-management procedures.
- [ ] Perform a final responsive browser pass, including PDF/print output.

## Working agreement

Before starting a task, inspect the relevant implementation and existing tests. Keep the task scoped, preserve project conventions, and update this list only when work is actually completed or newly identified.
