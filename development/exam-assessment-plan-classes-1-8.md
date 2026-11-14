# Classes 1–8 examination and report-card plan

Status: Development started on 5 November 2026. The first phase—class/year draft setup and review—is implemented. Exam generation, annual calculations and publication remain pending.

The shared Exam Plans screens now also support the separate Classes 9–12 preset and senior exam generation. This does not enable generation or change saved policies for Classes 1–8.

Class scope: Classes 1 through 8, confirmed by the user's instruction to start development with “1-8 first”. The existing Classes 9–12 scope remains in its own planned preset.

Reference: `/home/mohit/Downloads/New Doc 07-10-2026 12.26.pdf`, visually reviewed on 5 November 2026. This one-page scan is byte-for-byte identical to the earlier `/home/mohit/Downloads/anthony.pdf`; both have SHA-256 `75032f67df6645f06fdc69fe903dedd2d7888470c61902035ce6370b18b0c43b`. It shows the same subject catalogue, weighting columns and observation panels. No distinct junior-school format was found in the supplied file.

The [main assessment plan](exam-assessment-plan.md) documents the shared architecture, the formula interpretation and publication safeguards. This document adds the Classes 1–8 preset and its class-specific setup requirements.

## 1. Recommended structure

Use one examination module with two independent presets:

| Preset | Classes | Configuration |
| --- | --- | --- |
| Classes 1–8 assessment | 1, 2, 3, 4, 5, 6, 7, 8 | Subjects and marks/policy settings reviewed for each class |
| Classes 9–12 assessment | 9, 10, 11, 12 | Subjects, applicable stream/optional choices and marks/policy settings reviewed for each class |

Reuse the same application services and screens for both presets. Store a separate versioned assessment plan per school, academic year and class. Editing the Classes 1–8 preset must not alter the Classes 9–12 preset or previously published reports.

Map presets to selected existing class records explicitly. Prefill the approved preset from this mapping when an administrator selects a class. Class names or Roman numerals are display labels, not a reliable way to infer the applicable policy.

## 2. Assessment structure from the supplied reference

| Assessment | Printed reference maximum | Reference theory weight |
| --- | --- | --- |
| Unit Test I | 40 | 10% |
| Half Yearly | Subject-specific | 30% |
| Unit Test II | 40 | 10% |
| Session Ending theory | Subject-specific | 50% |
| Session Ending project/practical | Subject-specific | Added separately after scaling weighted theory |

These values are source-derived draft settings, not a confirmed junior-school policy. Review whether the same four rounds, maxima, theory conversion and practical/project treatment apply to all eight classes. Permit class-specific configuration where the school requires it.

If approved for a class, use the normalized 10/30/10/50 formula from the main plan. Normalize each source mark by its own configured maximum; scale weighted theory to that subject's final theory maximum; add the final project/practical mark once. Keep the raw assessment marks available for printing.

Do not invent a different percentage split or remove practical/project marks simply because a class is in the junior group. An alternative junior calculation needs its own approved configuration and worked examples.

## 3. Subjects and marks configuration

- Load the subjects already allocated to the selected class and academic year. Review the actual Classes 1–8 curriculum with the school.
- Use the scanned 16-subject catalogue only as reference. Do not populate every junior student with Physics, Accountancy, Painting or the other scanned subjects automatically.
- Store assessment maximums, final theory/project split, passing criteria, display order and inclusion in totals for each applicable class subject.
- Review whether the reference 80/20, 70/30 and 30/70 splits apply to any junior subjects. Do not assign a split from a subject's name alone.
- Keep numeric academic assessments separate from co-scholastic grades. If the school uses grade-only academic subjects, confirm their scale and treatment in totals before adding that scoring mode.
- Where all students study the class's common subjects, inherit the class subject set. If a class has optional subjects, record the student's approved selections so non-selected subjects are not reported as missing.
- Distinguish absent, missing, zero, exempt and not-applicable values according to the approved policy. Do not silently redistribute missing assessment weights.

## 4. Additional report information

The identical reference file contains:

- Half Yearly and Session Ending co-scholastic grades for Work Education (500), Health & Physical Education (502) and General Studies (503).
- Discipline at both checkpoints with an explicitly printed A–E scale.
- Attendance and working days at both checkpoints, plus totals.
- Class teacher remarks, overall result and signature spaces.

Confirm the applicability, labels, codes and grade scales for Classes 1–8. The scan specifies A–E for discipline; it does not establish the same scale for every other graded area.

Record attendance period boundaries and whether Session Ending values are cumulative. Add period totals only when the periods are disjoint. Controlled entry/import of attendance counts can use the common report-observation workflow; a full daily attendance system is a separate feature.

## 5. Simple staff workflow

Use the shared Exam Center: **Exam Plan → Enter Marks → Review → Report Cards**.

1. The administrator selects the current academic year and one or more of Classes 1–8. The approved junior preset is preselected.
2. One setup form shows assessment rounds/dates and a compact subject grid. Class-specific differences remain visible while common settings can be applied across selected classes after review.
3. A preview explains how many terms, class exams and subject configurations will be created or mapped. One confirmation creates the setup without duplicates on retries.
4. Teachers open their assigned assessment, class/section and subject directly. Show only the applicable marks fields, configured maxima and completion state. Save draft and submit from the roster.
5. Class teachers enter grades, discipline, attendance and remarks in a checkpoint grid. Show missing required information before review.
6. Reviewers resolve incomplete records, inspect the calculated report, approve and publish a fixed revision. Print/download an individual student or selected class/section.

Sections normally share their class assessment plan; marks-entry context retains the selected section. Keep calculations on the server and show derived totals as read-only.

Use the existing theme and responsive components. Desktop entry uses a compact grid; phone entry uses manageable subject/assessment views. Show instructions in a help popup. Use the dense paper matrix for report preview and printing, rather than as the phone's data-entry form.

## 6. Implementation phases and checks

| Phase | Status | Deliverable and acceptance checks |
| --- | --- | --- |
| 1. Draft setup and review | Implemented | One versioned draft per school/year/class; explicit class level 1–8; actual mapped subjects; four configurable rounds; pending settings visible; permissions, audit and stale-edit protection |
| 2. Confirm policy and generate exams | Pending | Review school rules and worked examples; preview and create/map terms, class exams and subject settings without duplicates on retries |
| 3. Marks entry and observations | Pending | Eligible student rosters, applicable marks fields, checkpoint grades/attendance/remarks; verify teacher permissions, missing/zero/absence handling, subject choices and valid attendance counts |
| 4. Calculate and review results | Pending | Approved junior rules through the shared annual-result infrastructure; independent reference calculations, boundary cases, school/year/class isolation and stale-source checks |
| 5. Report layout and pilot | Pending | Junior subject rows and observation sections, approved publication/exports; readable paper proof, totals matching snapshots and unchanged published reprints |

### Implemented first phase

Open **Examinations → Exam Plans** (`/examinations/assessment-plans`). Select an academic year and class, load its assigned subjects, then explicitly select the class level. Class names and Roman numerals are not used to guess the level.

- The four reference rounds start at 10/30/10/50 theory weights. Staff can edit their names, weights and optional date ranges; weights must total 100% and dates must fit the selected academic year.
- Unit-test maxima start at the reference 40. Other subject maxima and passing marks are copied from the class's existing subject settings where known. Unknown values remain blank and appear as pending on review.
- Staff can save an incomplete draft, review it and edit it later. Changing the active curriculum prompts a review; conflicting edits and duplicate class/year drafts are rejected.
- School-scoped authorization, transactional audit records and version checks protect saves. The selected class/year/level cannot be moved by editing an existing plan.
- The additive migration `2026_11_05_100000_create_assessment_plans.php` has been applied to the local development database. It adds plans, rounds and subject settings without changing existing exams, marks or results.

This phase handles one class/year at a time. It saves draft configuration only; it does not create source exams or calculate, approve or publish annual results. School confirmation of passing, rounding, absence and attendance policies is still required for those later phases.

Verification: 47 targeted feature tests passed with 480 assertions across assessment plans, examinations, exam-term workspace and list tables. The production asset build and Blade compilation passed. Browser checks passed at 320, 390, 768, 1440 and 1920 pixels, including native form submissions, no-JavaScript fallback, curriculum loading, permission-limited review, empty/existing plans and stale-response handling.

Preview: [Desktop setup](previews/assessment-plan-setup-1440.png), [phone setup](previews/assessment-plan-setup-390.png), [desktop review](previews/assessment-plan-review-1440.png), [phone review](previews/assessment-plan-review-390.png).

Pilot a representative lower class and upper class within Classes 1–8 if their configurations differ. Verify both junior and senior workflows before wider rollout. Existing single-exam marks and published historical reports remain intact.

## 7. Outstanding confirmations

1. If a different junior report-card PDF was intended, obtain that file; the two supplied files currently contain exactly the same document.
2. Confirm the actual subject list and applicable marks split for each class, including any grade-only academic subjects or optional choices.
3. Confirm whether the reference four-round structure, unit-test maximum of 40 and 10/30/10/50 theory weighting apply throughout Classes 1–8.
4. Confirm pass/promotion criteria, total/percentage inclusion, rounding, absence/exemption and retest rules. Keep promotion/repeat as an explicit authorized student workflow.
5. Confirm co-scholastic areas/scales, attendance period definitions, remarks and the intended print layout.

The shared, versioned draft configuration is now implemented. Next, add reviewed exam generation. Enable official junior calculations and publication after the class-specific policies and reference examples are confirmed.
