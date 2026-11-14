# Full-width lists

All 16 table views (directories and selection pickers) use the available workspace width, including when the sidebar is collapsed. The permissions catalog uses the same full-width layout with responsive cards. Forms and detail pages retain a readable maximum width.

Shared Blade components provide table headings, actual record counts, status badges, consistent row actions and accessible pagination. Filters retain their existing routes and query parameters. Pagination uses the server paginator, including first/last pages and disabled states. No database or permission changes are required.

Tables scroll inside their panels on small screens; action columns remain visible on desktop and scroll with other columns on phones to keep names readable. Filter controls stack and touch targets expand on phones.

Validation:

- Production Vite build and Blade template compilation passed.
- Existing regression suite: 168 tests, 1,131 assertions passed.
- Chromium checked 13 rendered list/picker pages at 320, 390, 768, 1440, 1920 and 2560 pixels: full-width alignment, no document overflow, pagination URLs, status badges and sidebar expansion passed.
- Preview records were created inside a rolled-back transaction in the isolated testing database.

Previews: [desktop](previews/lists-desktop.png), [collapsed sidebar](previews/lists-desktop-collapsed.png), [mobile](previews/lists-mobile.png).


## Subjects and Students overview (2026-11-02)

Subjects and Students now share the Classes/Sections directory styling: four overview cards, a compact full-width table, icon actions, external search, responsive filters and the existing DataTables pagination. Their How it works guides reuse the accessible help-dialog behavior with keyboard focus and a no-JavaScript details fallback through `components/directory-help.blade.php`. No bulk setup action is added.

Subjects counts total, active, inactive and active subjects without class assignments in the active current academic year. The catalog keeps its By class tab and navigation context, including after Ajax search/filter changes. Subject rows expose separate code/type columns and View/Edit/Classes actions according to permissions.

Students counts total, active, inactive and students with an active enrollment in the current year. Rows eagerly load that year's active placement to display class, section and roll number without one query per student. Historical, withdrawn and transferred placements are excluded from these columns. Student status remains separate from enrollment status. The existing class-dependent section filter and Move to next academic year dialog remain intact, including after table updates.

Overview totals remain school-wide while filters apply to the list. Missing academic-year context displays a dash for year-dependent counts. Static `subjects/export` and `students/export` routes share their controller's filtered list query, export every matching page, stream results in batches and escape spreadsheet formulas. Student exports contain admission number, name, class, section, roll number, year and status; Aadhaar, guardian contacts and private profile fields are excluded. Existing module view permissions and school boundaries apply to both exports.

Validation: **82 feature tests / 820 assertions passed**, covering the new overviews/exports and the existing subject catalog, class mapping, student, class/section filter, year-end and shared-list behavior. Chromium verified both pages at 320, 390, 768, 1440 and 1920 pixels: cards, search, filters, dependent section clearing, pagination, export synchronization, modal keyboard controls, year-end launch, read-only/missing-year states, retry and no-JavaScript fallback. The run intercepted 92 GET requests with no writes or JavaScript errors. Vite build, Blade compilation and whitespace checks passed. Preview data was generated in a rolled-back testing database transaction.

Previews: [Subjects desktop](previews/subjects-directory-1440.png), [Subjects phone](previews/subjects-directory-390.png), [Students desktop](previews/students-directory-1440.png), [Students phone](previews/students-directory-390.png).

## Employees overview (2026-11-03)

The Employees directory follows the Students layout and behavior: four overview cards, external search, employee type/status filters, compact full-width rows, icon-only View/Edit actions with record-specific titles, responsive pagination and a How it works modal. Overview totals count all school employees; Teaching staff counts the Teacher employee type, including inactive records. Edit and create controls respect existing permissions.

The list and new `employees/export` route share the same search and filter query. CSV downloads include every matching page and only the displayed employee number, name, type, department, phone and status fields. School scope and employee view permission apply to exports; spreadsheet formulas are escaped. Aadhaar and private profile fields are excluded. No schema changes are needed.

Validation: **69 feature tests / 675 assertions passed**, covering the employee directory, CRUD, identification, shared table behavior and teacher workflows. Vite build, Blade compilation and whitespace checks passed. Chromium checked 320, 390, 768, 1440 and 1920 pixel layouts, overview cards, combined filters, email search, export synchronization/download, pagination/page length, action titles, read-only state, modal focus/Escape, retry and no-JavaScript fallback. The browser run intercepted 52 GET requests with no writes or JavaScript errors. Preview fixtures were rolled back in the testing database.

Previews: [Employees desktop](previews/employees-directory-1440.png), [Employees phone](previews/employees-directory-390.png).

### Employee details popup (2026-11-03)

The Employees View icon now fetches an authorized detail fragment into a native dialog, preserving the current search, filters, page and scroll position. The modal shares the profile's detail fields/photo and Aadhaar masking, offers the full profile and permission-controlled Edit link, and supports Escape, backdrop/Close buttons, keyboard focus trapping/return, loading and retry. Responses are private/no-store; closing cancels pending requests and clears the loaded details. View links retain their full-profile destination for modified clicks and browsers without JavaScript. Delegated handling also covers rows replaced by pagination or filtering. External search no longer refreshes again on blur, which previously could remove a row during a View click.

Validation: **45 feature tests / 513 assertions passed**, plus production build, Blade compilation and whitespace checks. Chromium verified the modal and directory at 320/390/768/1440/1920px, including access-controlled actions, masked identification, photo display, filtered/paginated rows, focus/Escape/backdrop behavior, failed loads/retry, an unexpected sign-in response, closing during loading, reopening and the no-JavaScript profile fallback. Preview data was rolled back in the isolated testing database.

Modal previews: [desktop](previews/employee-details-modal-1440.png), [phone](previews/employee-details-modal-390.png).

### Complete profile inside the popup (2026-11-03)

The popup now presents the full employee profile in Personal information, Contact details and Employment information cards, with a compact photo/identity header. Teacher profile details (qualification, specialization, experience and status) and View/Create teacher profile links follow existing teacher permissions. The shared status panel offers the existing activation/deactivation confirmation form. Confirming a status change follows the existing POST/redirect profile workflow. The standalone profile shares these detail and management partials.

The permission-controlled Edit link remains in the fixed modal footer while details scroll. The Open full profile link has been removed from both the footer and the error state. Footer actions clear on loading, failure and close. The mobile identity layout keeps names readable; the dialog retains focus trapping, Escape/backdrop closing, cancellation, retry and list context. Aadhaar remains masked.

Validation: **55 feature tests / 565 assertions passed** across employee directory/CRUD, identification and teacher profile behavior. Chromium verified the complete popup at 320/390/768/1440/1920px, including teacher links/details, confirmation form targets and CSRF field, pinned actions, restricted users, filtering/pagination, keyboard controls, error handling and no-JavaScript fallback. Build, Blade compilation, JavaScript syntax and whitespace checks passed. Updated [desktop](previews/employee-details-modal-1440.png) and [phone](previews/employee-details-modal-390.png) previews use rolled-back testing fixtures.

## Teacher profile popup (2026-11-03)

View profile on `/teachers` now opens the full teacher profile in the same responsive native dialog as Employees. The shared `components/profile-preview-dialog.blade.php` and `resources/js/profile-preview.js` provide on-demand loading, fixed footer actions, retry, Escape/backdrop closing, focus trapping/return, request cancellation and cleanup. Delegation covers rows replaced by search, filters and pagination; the underlying list retains its context. Modified clicks and browsers without JavaScript retain the existing standalone profile destination. No Open full profile button is included.

Teacher details include the protected photo or initials, qualification, specialization, experience, profile/employee statuses and teaching eligibility. Edit and Assignments links stay in the footer according to permissions. The linked employee record requires employee view permission. Existing activation/deactivation forms and their directory/list context are shared with the standalone profile; their standard POST/redirect behavior remains. Preview responses authorize teacher view within the current school, validate bounded navigation state and use private/no-store headers. Teacher access does not expose private employee contact or identification fields.

Validation: **64 feature tests / 683 assertions passed**, covering teacher preview/profile/workspace/photos, employee preview/CRUD and shared lists. Chromium verified both popups at 320/390/768/1440/1920px: complete details, permissions, photo display, footer spacing, status forms, preserved search/pagination, keyboard controls, loading failure/retry, stale responses and no-JavaScript fallback. Each popup run intercepted 25 preview GETs with no application writes or browser errors. Build, Blade compilation, JavaScript syntax and whitespace checks passed. Previews use fixtures rolled back in the testing database.

Previews: [Teacher desktop](previews/teacher-profile-modal-1440.png), [Teacher phone](previews/teacher-profile-modal-390.png).
