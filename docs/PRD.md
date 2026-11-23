# Product requirements

## Product

School ERP is a browser-based administration system for managing a school's academic year, people, classes, student placement, assessments, marks, and results. The current application is a single-school deployment with school-scoped data and authorization designed to support multiple schools.

## Users

- School administrators manage school setup, accounts, roles, and academic records.
- Academic staff manage years, classes, sections, subjects, and teacher assignments.
- Student staff manage student records, guardian contacts, enrollment, and progression.
- Teachers and exam staff work within assigned class, section, and subject scopes.
- Reviewers approve marks and results according to permissions and workflow state.

## Delivered capabilities

School details; academic years; role and permission administration; employees and teacher profiles; classes, sections, subjects, and teacher assignments; students, guardians, enrollments, and promotion; exams and assessment plans; marks entry and verification; grading; result calculation, approval, publication, report cards, class results, exports, PDF requests, and audit logs.

The canonical phase requirements and domain rules remain in [plan.md](../plan.md). Delivery notes and manual checks are in [development/](../development/).

## Product constraints

- Keep the system a Laravel modular monolith.
- Preserve school boundaries on business data and every read/write path.
- Keep academic history and use lifecycle status or retained snapshots where removal would break references.
- Do not introduce unrequested modules such as fees, attendance, transport, payroll, timetable, or library.
- Do not add public user registration or implicit role grants.

## Quality goals

Secure by default, auditable changes, clear validation, responsive accessible workflows, reliable historical results, and predictable recovery from failed multi-record operations.
