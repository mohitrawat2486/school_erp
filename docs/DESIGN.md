# UI design reference

This is the first reference to check before changing application UI. Compare the proposed change with these conventions and the actual shared styles/components. If a new pattern is needed, update this file with the decision as part of the UI change. The live implementation is in `resources/css/app.css`, Blade components in `resources/views/components/`, and focused interactions in `resources/js/`.

## Visual foundations

### Color palette

| Purpose | Color | Use |
| --- | --- | --- |
| Primary maroon | `#8b2f24` | Primary actions, active navigation, key links, required markers |
| Primary hover / deep maroon | `#74271e`, `#692018` | Hover states and emphasis on maroon surfaces |
| Main heading | `#172b38` | Page titles and strong headings |
| Secondary heading | `#23323b` | Card titles and high priority body text |
| Body text | `#334155`, `#475569` | Labels, controls, standard content |
| Secondary text | `#64748b` | Help text, metadata, descriptions |
| Muted text | `#94a3b8` | Disabled/tertiary metadata |
| App background | `#f1f5f9` / slate-100 | Main workspace background |
| Surface | `#ffffff` | Cards, menus, dialogs, inputs |
| Border | `#e2e8f0`, `#dfe6ec`, `#d8e0e7` | Card outlines, dividers, control borders |
| Subtle surface | `#f8fafc` | Table headings, hints, quiet panels |
| Maroon tint | `#faf0eb`, `#fcf4f1`, `#fdf5f2` | Selected states and soft accent backgrounds |
| Error | `#b91c1c`, `#991b1b` | Inline errors and error text |
| Error surface | `#fef2f2`, `#fff7f7` | Validation/error alerts |
| Success | `#166534` / green-800 | Successful save messages and positive states |
| Success surface | `#f0fdf4` / green-50 | Success feedback |
| Warning | `#92400e` / amber-800 | Cautions and pending action notes |
| Warning surface | `#fffbeb` / amber-50 | Warning feedback |

Keep semantic color paired with text or an icon; color alone must not communicate status. Avoid introducing new accent colors where an existing semantic color works.

### Typography

- Use the shared `Instrument Sans` stack from `@theme` in `resources/css/app.css`.
- Page titles are bold, compact, and usually slate-900 / `#172b38`. The shared content rule scales `h1` with `clamp()`.
- Card headings are generally 15–20px and bold. Body copy is usually 13–14px; metadata/help text is usually 12px.
- Eyebrows and table headings use small uppercase text with increased letter spacing.
- Keep explanatory copy short, readable, and near the control or decision it describes.

### Shape, spacing, and depth

- Standard controls and buttons are at least 44px tall (`2.75rem`).
- Use 8–10px corner radii for controls and compact options; 12–16px for cards and dialogs.
- Use slate borders with restrained shadows. Cards are white with a light border; do not use heavy elevation as the default.
- Use consistent spacing increments (roughly 4, 8, 12, 16, 24px). Give card headings and their fields enough separation; avoid a divider that touches labels or makes sections appear cramped.

## Form controls

### Text, email, password, number, date, select, and textarea

- Put a visible label above every control and associate it with the control using `for`/`id`.
- Required fields use an asterisk and must also carry the native `required` attribute when appropriate. Keep the marker visually subtle and accessible (`aria-hidden` when the label already communicates required another way).
- Standard control: white background, slate text, 1px slate border, 44px minimum height, 8–10px radius, comfortable horizontal padding.
- Focus: visible maroon outline/ring and a stronger maroon border. Do not remove keyboard focus indication.
- Disabled/read-only states must remain legible and must not look like active controls. Use fieldsets only for real grouped controls; reset default fieldset border/padding when used as a layout wrapper.
- Textareas can resize vertically. Keep long-form field widths aligned with the related form section.
- Put format hints directly below the control in secondary text. Hints should explain format or consequences, not repeat the label.

### Checkboxes and radio controls

- Use native checkbox/radio controls with the maroon accent, a visible text label, and a generous clickable label/card area.
- For grouped selection cards, show hover, keyboard focus, checked, and disabled states. Selected cards can use a pale maroon surface and border.
- Do not disable a selected value silently when it represents protected historical data; explain why it is retained.

### Shared component references

- `x-school-field`: basic labeled text/email input with old-input recovery and field-level error text. Extend it carefully if a shared change is required.
- `x-student-form-field`: nested-name support, visible required marker, inline hint/error, and invalid state.
- `x-admin-feedback`: page-level success status (`role="status"`) and validation summary (`role="alert"`).
- Other modules have specialized field styles in `.setup-*`, `.student-*`, and module-specific CSS. Prefer the closest established component over inventing a one-off treatment.

## Validation and feedback

### Field errors

- Keep the error next to the relevant control, below the hint position where possible.
- Use red text (`#b91c1c`) at readable size and line height. Set `aria-invalid="true"` and connect the error with `aria-describedby`.
- Use a red border on the invalid control without relying on the border alone to indicate the error.
- Preserve non-sensitive user input after validation. Never repopulate secrets such as passwords.

### Page-level errors and success

- Use `role="alert"` for validation summaries and important errors. The common pattern is a pale red surface, red text, rounded corners, and a concise instruction followed by a list of messages.
- Use `role="status"` for successful save feedback, with a pale green surface and green text.
- Warnings use a pale amber surface and explain what action is needed or what data is protected.
- Avoid duplicate feedback: keep the summary and the field-level message useful without repeating long blocks of copy.

## Buttons and actions

- Primary action: maroon fill, white bold text, minimum 44px height, rounded corners, visible hover/focus states.
- Secondary/cancel: white background, slate border and text. It should look lower priority than the primary action.
- Destructive actions require an explicit label and confirmation appropriate to the consequence; use danger styling only for destructive actions.
- Keep related actions together. On forms, preserve a clear Cancel then Save/Create order; align the action group consistently and provide spacing from the preceding card.
- Icon-only actions need an accessible name and a comfortable target size.

## Layout patterns

- The shared shell is in `resources/views/components/app-layout.blade.php`: permission-filtered sidebar, sticky top bar, school identity, current academic year, and responsive workspace.
- Standard form pages use a clear breadcrumb/back link, page title, short description, then task-grouped cards and a clear action area.
- Directories use a title/description, filters, shared data panel, readable table headings, labeled row actions, and pagination.
- Setup workflows use `.setup-card` with a distinct heading/body, explanatory copy, and explicit save/cancel actions.
- Use a single column on small screens. Use two columns only when fields are short and related. Preserve sensible maximum widths for forms; lists can use the full workspace width.
- Keep dialogs bounded to the viewport, with a clear title, scrollable content, explicit close/cancel action, and keyboard focus handling.

### Consolidated marks sheet

- Arrange a selected exam's section roster in rows and authorized subjects in grouped columns. Keep component maxima in the column labels and the student identity column visible while scrolling horizontally.
- Use the existing exam/subject/student mark records and server-side authorization, version checks, audit trail, and draft/submit workflow. Save applies to the visible roster page.
- Show totals as a convenience preview only; server validation remains authoritative. Preserve explicit absence and read-only workflow states.
- Keep assessment rounds as separate exams until cross-round calculations, teacher access, and submission/review behavior are explicitly defined.

### Dashboard

- Use a full-width, quiet welcome hero with the school’s maroon identity, current academic year, and short operational summary.
- Follow with permission-filtered metric tiles, a concise needs-attention list, then quick actions. Keep custom roles useful by composing only the modules they can access.
- Metric cards and action links need clear focus states and must retain server-side permission checks. Pair status color with a label or icon.
- Keep the dashboard responsive: four metric columns on wide screens, two on mobile, and stack attention/actions panels below tablet widths.

## Responsive behavior

### Marks entry workspace

- Use dependent academic year, class, section, and assessment selectors, then show authorized subjects as scrollable tabs. Keep one subject and its roster visible at a time.
- Use a student-first register with component maximums in column labels, keyboard navigation down the roster, immediate client feedback, and a persistent bulk save action.
- Save through the existing marks service so authorization, version checks, server-side total calculation, audit, and submission rules remain authoritative.
- The current marks schema represents written/theory and practical as fixed fields. Do not imply arbitrary components or non-numeric evaluation states until their storage and result calculation behavior are defined.
- Attendance stays outside this workspace.

### Dashboard

- Use a full-width, quiet welcome hero with the school’s maroon identity, current academic year, and short operational summary.
- Follow with permission-filtered metric tiles, a concise needs-attention list, then quick actions. Keep custom roles useful by composing only the modules they can access.
- Metric cards and action links need clear focus states and must retain server-side permission checks. Pair status color with a label or icon.
- Keep the dashboard responsive: four metric columns on wide screens, two on mobile, and stack attention/actions panels below tablet widths.

- Primary breakpoints are Tailwind `sm` (640px) and `lg` (1024px); shared app-shell behavior changes at those widths.
- At narrow widths, stack form fields, action buttons, and card content. Avoid horizontal page overflow; tables may use their established horizontal scrolling container.
- Keep controls full width where practical on mobile and keep tap targets at least 44px high.
- Check layouts at phone width, tablet width, and desktop width. Ensure sticky action bars do not cover the final fields or feedback.

## Accessibility and motion

- Use semantic landmarks and heading order, explicit labels, meaningful link/button text, and live regions for async feedback.
- Preserve keyboard access and visible focus. Ensure modal/drawer interactions support Escape and restore focus when closed.
- Pair icons with accessible labels when the icon is the only visible content.
- Respect `prefers-reduced-motion`; transitions should be short and never required to understand state.

## Before changing UI

1. Read this reference and inspect the relevant shared component and CSS rule.
2. Reuse the current color, spacing, control, error, and action patterns unless the requested change needs a documented exception.
3. Inspect the page at narrow and wide widths after the change; check focus, invalid, disabled, and selected states that apply.
4. Update this reference when establishing a new shared UI pattern. Keep `design/` as historical prototype material, not the source of current UI truth.
