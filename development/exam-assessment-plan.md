# Exam assessment and annual report-card plan

Status: Classes 1–8 draft setup and review are implemented. Classes 9–12 Phase 2 assessment-plan setup and exam generation are now implemented at `/examinations/assessment-plans` (5 November 2026). Annual aggregation, subject-choice eligibility, observations and annual publication remain pending. Junior exam generation remains pending; see the [junior implementation status](exam-assessment-plan-classes-1-8.md#6-implementation-phases-and-checks).

Source: `/home/mohit/Downloads/anthony.pdf`, one scanned page, reviewed visually on 5 November 2026. The scan shows an academic results panel and a co-scholastic/attendance panel. It is a report-card specification, not a complete examination policy. Labels and printed values are requirements evidence; ambiguous values and unstated rules require school confirmation.

## Assessment preset registry

Use one examination module with independently configurable presets:

| Preset | Confirmed class coverage | Detailed plan |
| --- | --- | --- |
| Classes 1–8 assessment | Classes 1 through 8; confirmed by the instruction to develop “1-8 first” | [Classes 1–8 plan](exam-assessment-plan-classes-1-8.md) |
| Classes 9–12 assessment | Classes 9, 10, 11 and 12 | The detailed source analysis below |

### Implemented Classes 9–12 Phase 2

Open **Examinations → Exam Plans**. Create a plan for an existing class/year and explicitly choose class level 9, 10, 11 or 12. The server assigns `SENIOR_9_12`; levels 1–8 retain `JUNIOR_1_8`. The grouped level choices are conveniences, not class-name inference. Each class/year keeps its own subjects and saved configuration.

1. Save the draft with its mapped subjects, maxima and four round dates. Subject settings come from the actual class curriculum; the scanned subject catalogue is not inserted automatically.
2. Choose **Set up exams**. Missing dates/maxima or a changed curriculum link back to the draft. Select existing terms/exams explicitly when needed, and enter each subject's pass mark for each source exam. Annual pass marks are not copied or scaled into source exams.
3. **Preview setup** shows new/linked term and exam counts, new subject settings, all maxima/pass marks and scheduling overlaps. No records are created at this step. Values are retained when returning to setup.
4. Confirm the reviewed setup. The transaction creates/maps four existing-model class exams and their subject settings, records their round links, locks the plan and audits the actual source exam IDs. Exams stay in `DRAFT`. Staff open them using the existing exam controls when ready.

Unit tests use the configured reference maximum of 40; Half Yearly uses the subject's theory maximum. Session Ending has separate theory/project components and preserves configured 80/20, 70/30 or 30/70 profiles. An unused project/practical component is stored as `null` in generated exam subjects, matching the existing marks-entry contract, so theory-only exams require one mark field. Annual draft settings still use an explicit 0 where no practical applies.

Existing exams can be linked only when they are unused drafts in the same school/year/class and selected term, with matching dates, active subject set, maxima and pass marks, and no marks/results or prior assessment-plan link. Existing source exams are not renamed or overwritten. A same-named term/exam requires explicit selection rather than automatic matching. Reusing active terms across independent class plans is supported.

Confirmation requires both exam-create and exam-update permissions. Encrypted previews are bound to the user and plan version and expire after 30 minutes. Confirmation rechecks current configuration, mappings, permissions and school/year/class context under the school transaction lock. Repeating the same confirmation reuses the recorded exams. Changed previews return to the GET setup screen for review. Composite foreign keys and unique constraints protect round/source links. Audit failure rolls back all generated records.

Generated plan configuration and linked exam dates/subject settings are fixed, including after returning an exam to draft. Status transitions and the existing authorized marks workflow remain available. The exam details page links back to its plan and explains the fixed settings.

The additive migration `2026_11_05_110000_add_senior_assessment_setup.php` has been applied to the local development database. It extends allowed preset/grade/status combinations and adds generation metadata and `assessment_plan_exams`; it does not modify existing exams, marks or results.

This phase works one class/year at a time. Multi-class batch setup, optional student-subject selection, annual calculation/policy approval and report publication remain later work. Generating exams confirms their source-exam settings; it does not approve an annual formula or school promotion policy.

Verification includes all three subject profiles, retry protection, stale previews, explicit linking, school boundaries, permissions, transaction rollback and theory-only marks submission. The broader examination/marks/results regression suite passed 203 tests (1,510 assertions); the final focused run after error-redirect and historical-marks checks passed 45 tests (461 assertions). Mobile/desktop browser checks cover 320, 390, 768, 1440 and 1920 pixels, required inputs, mapping, preview/confirmation, retained values, incomplete setup, generated links and native submissions without JavaScript. The production build passes.

Previews: [Desktop setup](previews/senior-exam-setup-1440.png), [phone setup](previews/senior-exam-setup-390.png), [desktop confirmation](previews/senior-exam-preview-1440.png), [phone confirmation](previews/senior-exam-preview-390.png).

The additional file `/home/mohit/Downloads/New Doc 07-10-2026 12.26.pdf` is byte-for-byte identical to `anthony.pdf` (verified by file comparison and matching SHA-256 hashes). It establishes no independently different junior formula or subject catalogue. Class coverage comes from the user's instructions; junior-specific curriculum and policy settings require confirmation.

Share the setup, marks-entry, review, calculation and publication infrastructure. Keep each preset's class/year assignments, subject configurations, policy versions and report layout settings independent. The subject profiles below are reference values from the scanned form, not automatic defaults for every subject in Classes 1–8.

## Confirmed scope of the Classes 9–12 preset

The user confirmed on 5 November 2026 that this format is for **Classes 9, 10, 11 and 12**.

- Use one shared assessment/report structure across these four classes, with a separate versioned plan for each class and academic year.
- Offer Classes 9–10 and Classes 11–12 as convenient setup groups. These are UI conveniences; maximum marks, subject inclusion, passing rules and any assessment-policy variations remain configurable per class.
- For Classes 9–10, load the subjects already allocated to each class and review their marks profiles. For Classes 11–12, load the applicable class/stream subjects and each student's permitted subject choices where required.
- The 16-subject list in the scanned form is reference data, not a compulsory subject list for all four classes. Review applicability of the 80/20, 70/30 and 30/70 profiles for each class's actual subjects.
- Link this preset to explicitly selected existing class records for grades 9–12. Preserve the school's class names and section structure; do not infer eligibility solely from a class-name string.
- This preset covers these four classes; the linked Classes 1–8 plan adds the separate junior preset. Class-scope clarification does not confirm the calculation interpretation, passing policy, rounding or attendance definitions listed below.

## 1. What the PDF shows

### Academic assessments

| Assessment round | Printed raw maximum | Contribution to weighted theory |
| --- | --- | --- |
| Unit Test I | 40 | 10% |
| Half Yearly Exam | Subject-specific theory maximum | 30% |
| Unit Test II | 40 | 10% |
| Session Ending Exam — theory | Subject-specific theory maximum | 50% |
| Session Ending Exam — project/practical | Subject-specific project/practical maximum | Added separately in final assessment; not one of the four theory weights |

The four theory contributions add to 100. The form then shows weighted total theory out of 100, final theory converted to the subject's theory maximum, project/practical marks, and a grand total out of 100. It also shows subject result, totals, percentage and rank.

### Subject profiles visible in the scan

These are proposed maxima based on the repeated printed values, subject to the column-label clarification below.

| Final theory / project-practical | Subjects shown |
| --- | --- |
| 80 / 20 | English Core, Hindi Core, Mathematics, History, Economics, Accountancy, Business Studies, Sociology, Political Science |
| 70 / 30 | Physics, Chemistry, Biology, Geography, Computer Science, Physical Education |
| 30 / 70 | Painting |

Half Yearly and Session Ending theory use the corresponding theory maximum. The Unit Test headers both say 40; subject-specific exceptions must be confirmed rather than assumed.

The scan's broad headers say theory 80/70 and practical 20/30, but Painting explicitly uses 30 and 70. A single fixed 80/20 or 70/30 rule would therefore produce incorrect Painting results.

### Additional report information

- Co-scholastic grades at Half Yearly and Session Ending checkpoints: Work Education (500), Health & Physical Education (502), General Studies (503).
- Discipline at both checkpoints, explicitly using an A–E five-point scale.
- Student attendance and working days at each checkpoint, plus overall totals.
- Class teacher remarks and overall result.
- Spaces for class teacher, principal and parent signatures in the academic panel; class teacher and principal signatures in the lower panel.

The subject list is a catalogue of possibilities. Do not automatically require every student to take all 16 subjects. Although the PDF itself does not identify a class, the user has confirmed coverage for Classes 9–12. The board, stream groupings and compulsory/elective subject policy remain to be confirmed.

## 2. Proposed annual calculation — confirm before implementation

Use the normalized theory mark for each source assessment, because raw maxima differ.

Let U1/U1max, H/Hmax, U2/U2max and S/Smax be the four theory scores divided by their configured maxima. Let Tmax be final theory maximum and P be the Session Ending practical/project mark.

```
Weighted theory out of 100 =
    (U1 / U1max) × 10
  + (H  / Hmax)  × 30
  + (U2 / U2max) × 10
  + (S  / Smax)  × 50

Final theory = Weighted theory × Tmax / 100
Final subject total = Final theory + P
```

Use Session Ending theory as the 50% source, not the exam's combined theory-plus-practical total. Add practical/project once, after scaling theory. Preserve each source assessment's raw marks for the report columns.

Worked English example:

| Input / calculation | Value |
| --- | --- |
| Unit Test I | 32 / 40 |
| Half Yearly theory | 64 / 80 |
| Unit Test II | 36 / 40 |
| Session Ending theory | 72 / 80 |
| Session Ending practical/project | 18 / 20 |
| Weighted theory | 8 + 24 + 9 + 45 = 86 / 100 |
| Final theory | 86 × 80 / 100 = 68.80 / 80 |
| Grand total | 68.80 + 18 = 86.80 / 100 |

The same normalized source scores produce 60.20 theory out of 70 for Physics, or 25.80 theory out of 30 for Painting. Their practical marks are then added against their own maxima.

Keep precision through intermediate calculations and apply a documented rounding rule at agreed boundaries. Do not round each contribution differently or silently average raw marks with unlike maxima.

Missing marks, zero, absence and not-applicable components must remain distinguishable. Never silently convert a missing assessment to zero, remove its weight or redistribute its weight. The school must approve any absence, exemption or retest rule.

## 3. What the existing ERP supports and where it needs extension

Reviewed the actual Laravel models/services and report templates, including `ExamTerm`, `Exam`, `ExamSubject`, `StudentMark`, `ClassSubject`, `ResultCalculationService`, `ResultApprovalService`, `ResultSourceFingerprint`, `ResultSnapshotService`, and report-card views.

| Capability | Current position | Proposed change |
| --- | --- | --- |
| Academic year, term, class exam, subject maximums | Exists | Reuse and generate from a reusable class/year assessment plan |
| Theory and practical marks | Exists | Fits this PDF; configure each assessment explicitly rather than inheriting inappropriate practical defaults |
| Teacher assignment permissions and marks verification/locking | Exists | Keep, with a shorter contextual staff workflow |
| Percentage, grading, pass/fail, rank | Exists for one exam | Add an annual aggregation service over explicitly selected source assessments |
| Result approval and immutable publication | Exists, tied to one `exam_id` | Add annual publication batches with their own revision and source references |
| Student subject choices | No dedicated student-subject selection workflow found in the reviewed implementation | Add selection for optional subjects when the participating classes require it |
| Co-scholastic grades, discipline, report-period attendance | No dedicated implementation found | Add structured report-period records, independent of academic totals |
| Printable/PDF report card | Exists for a single exam | Add a versioned annual template matching the scan's content and column groups |

The existing calculator currently expects every active exam subject for every eligible student. If students have different subject combinations, correct subject eligibility in marks entry and result generation before annual rollout. Otherwise optional subjects can appear as missing or failed incorrectly.

`ResultBatch`, approval, fingerprints and snapshots currently depend on a single exam. Do not represent annual results as a fake extra exam or merely change the existing report template. Preserve historical single-exam results while introducing annual publication separately.

## 4. Recommended domain structure

Reuse the existing school/year/class boundaries and source records.

```
Academic year
  → Class assessment plan (versioned)
      → Four assessment rounds mapped to existing exam terms
          → Existing class exams and exam subjects
              → Existing verified/locked student marks
      → Half Yearly and Session Ending report observations
      → Annual result batch and published report snapshots
```

For this preset, the four rounds are Unit Test I, Half Yearly, Unit Test II and Session Ending. Do not introduce an additional mandatory Term 1/Term 2 grouping unless the school actually needs one. Reporting checkpoints for attendance and grades are separate from the four weighted assessment rounds.

Proposed additions, with names finalized during implementation:

- **Assessment plans:** school, academic year, class, version, configuration status and approved policy references. Allow the same preset to be copied to several selected classes, with explicit preview and independent class versions.
- **Plan assessment rounds:** ordered source term mappings, theory weights, dates and explicit source exam mapping. Enforce one selected source exam per class/round; do not guess from exam names when multiple exams exist.
- **Plan subject settings:** selected class-subject allocations, assessment maxima, final theory/practical split and total/percentage inclusion policy. Use a blueprint to create existing `ExamSubject` settings; prevent contradictory editable copies after opening marks entry.
- **Student subject selections, where needed:** scoped to school, year and enrollment, referencing permitted class subjects. Snapshot the selected subject set used for results.
- **Co-scholastic areas and student grades:** stable area codes and ordered display, grade scale reference, student enrollment, reporting checkpoint, editor and review state.
- **Discipline, attendance and remarks records:** checkpoint, enrollment, grade or counts, period boundaries, class-teacher remark, editor, version and review state. These fields have their own meaning and validation; do not put them into marks or free-form JSON without an explicit schema.
- **Annual result batches and snapshots:** plan version, report scope, revision, source fingerprints, student/subject selections, inputs, calculated contributions, totals, grades, pass/fail, ranks, observations, attendance and report branding/template version.

The initial report can use controlled entry/import of attendance totals because a daily attendance module is not currently present. Record whether the source is manual or imported. A separate daily attendance system is not a prerequisite for this report.

Apply school scoping, matching year/class/enrollment constraints, appropriate foreign keys and uniqueness to every addition. Published data is retained. No duplicate plans or exams should be created by retries or repeated setup clicks.

## 5. Staff-facing workflow

### One Exam Center with persistent context

Keep academic year, class and section visible. Start in the current academic year. Teachers see their permitted classes/subjects; administrators can select several of Classes 9, 10, 11 and 12 for setup, with optional 9–10 and 11–12 selection groups.

Use a small number of clear areas: **Exam Plan**, **Enter Marks**, **Review**, **Report Cards**. Keep technical configuration inside plan setup and instructions inside a How it works popup.

### Administrator setup: one guided form

1. Choose year and the participating classes from Classes 9–12, then select the Anthony annual-assessment preset.
2. Review the four rounds and set dates once per round. Review subject profiles in one compact grid, including Painting's 30/70 profile and any optional-subject choices.
3. Preview how many terms, class exams and subject configurations will be created, then create the plan once.

Reuse existing year/term/class relationships. Sections A and B normally share the class assessment setup; section selection belongs in the marks roster. Validate dates inside the academic year and show scheduling conflicts.

Show 10/30/10/50 weights prefilled for this preset. Staff should not repeat those values for every class or subject. Permit authorized changes in draft plans, with a new version and clear effect on dependent records once processing has started.

The ongoing exam-term quick-action UI should fit into this plan. Stabilize and verify that work before using it as the entry point for automatic plan generation.

### Teacher marks entry

Select the round and subject from assigned work, then enter a section's marks in a spreadsheet-style grid. Remember context; provide keyboard navigation, save draft, completion counts and submit for review.

Unit tests show a single score out of 40. Half Yearly shows the configured theory maximum. Session Ending shows theory and practical/project separately. Annual weighted contributions are calculated automatically and are read-only.

Display explicit states such as Missing, Absent and Submitted. Offer roster-level submission and review actions over authorized, eligible records rather than making staff open every student separately. Keep server validation and version checks.

### Class teacher observations

Use one class/section grid for each reporting checkpoint: co-scholastic grades, discipline, attended/working days and remarks. Provide controlled apply-to-selected actions with clear scope; do not prefill blank grades with a passing grade automatically.

Attendance must satisfy attended days ≤ working days. Half Yearly and Session Ending date ranges must have an agreed meaning. Sum them only if they represent disjoint periods; cumulative figures must not be added twice.

### Review and publish

Show readiness by class/section and assessment: pending marks, submitted marks, locked marks, missing observations and policy conflicts. Each problem should link directly to the relevant roster or form.

Preview the full annual report in a large desktop modal and a full-screen mobile view. Keep only the actions relevant to the user's permissions visible. Use separate publishing permission and the existing review discipline.

Staff review → approve → publish a fixed annual revision → print/download individual or class reports. Keep promotion/repeat as an explicit year-end student action; the report can inform it without moving students automatically.

## 6. Annual calculation and publication safeguards

- Add a dedicated annual calculation service. Use server-side decimal/integer arithmetic and reuse existing pure grading/math helpers where appropriate. Blade and JavaScript display results; they do not define authoritative formulas.
- Require the configured source rounds, valid subject maxima and a consistent subject set for each student. All required source marks must be reviewed and locked.
- If a source exam already has a published revision, reference the selected immutable source explicitly. Do not aggregate whichever live rows happen to exist later.
- Track raw marks, maxima, normalized contributions, scaled theory, practical, final subject total and applied policy version so staff can explain any result.
- Define theory/practical/overall pass checks separately if required. Do not infer a 33% rule or any board-specific rule from the scan.
- Compute percentage only over subjects included by the approved policy. Do not assume best five, all subjects, a sixth subject exclusion or a common elective set.
- Rank only within the school's approved comparable cohort and tie policy. Do not mix streams or unequal subject combinations without a stated policy.
- Fingerprint all source marks, subject selections, configuration and observations. A source change before approval/publication invalidates the draft and requires recalculation.
- Capture annual results and report context immutably. Corrections create audited revisions; existing published reports remain reproducible.
- Generate the final approved PDF from its snapshot. Retain the generated artifact/hash when exact historical reprints are required. Queue large class batches with idempotent jobs.

## 7. Report-card design

Preserve the scan's meaning and grouped columns:

1. Raw assessment marks: Unit Test I, Half Yearly maximum/obtained, Unit Test II, Session Ending theory maximum/obtained and practical/project maximum/obtained.
2. Weighted theory contributions: 10, 30, 10 and 50, plus total out of 100.
3. Final assessment: scaled theory, practical/project, total out of 100 and subject result.
4. Applicable totals, percentage, rank and remarks.
5. Co-scholastic grades, discipline, attendance, overall result and signature spaces.

Include the school's branding and student identity from the approved snapshot. Print each student's applicable subjects; provide a school-approved option to preserve unused catalogue rows if the physical form requires them.

The scan places two panels on one A4 PDF page, but it does not establish the intended physical card/folding size. Agree on one A4 landscape academic sheet plus a companion observations sheet, or an approved front/back layout, after a print proof. Do not promise a readable reproduction of every column on a narrow A4 portrait page without checking the actual print size.

The web UI should use readable grouped sections, tabs and a controlled table scroll. Reserve the dense paper-style matrix for report preview and print; staff should not enter marks into a full annual print layout on a phone.

## 8. Development phases and acceptance criteria

| Phase | Deliverable | Acceptance evidence |
| --- | --- | --- |
| 1. Confirm policy and define preset | Approved interpretation for the confirmed Classes 9–12 scope, per-class subject profiles, report wireframes and versioned configuration design | School checks the English, Physics and Painting calculation examples and class-specific applicability; all unresolved rules are recorded |
| 2. Assessment-plan setup — implemented | Additive schema and guided setup for one class/year that creates/maps existing terms, exams and subjects | Verified 40-mark unit tests; 80/20, 70/30 and 30/70 profiles; repeated submit creates no duplicates; school/year/class boundaries hold. Multi-class batch convenience remains pending. |
| 3. Marks and subject eligibility | Round-aware marks entry, optional-subject selection where required, completion dashboard and contextual bulk review | Teachers can edit only assigned work; non-selected subjects do not become missing marks; absence/zero/missing are distinct; existing exam workflows pass regression checks |
| 4. Report observations | Co-scholastic grades, discipline, attendance and remarks by checkpoint | Valid grade scales and day counts; authorized class-teacher workflow; no overlapping/cumulative attendance double count |
| 5. Annual results and approval | Annual calculator, readiness checks, revisions, independent review/approval/publication and immutable snapshots | Formula, maxima, rounding, boundaries, stale-source checks and published-history tests pass across all three profiles |
| 6. Report output and pilot | School-approved web/PDF layout, individual/class export and a pilot class/section | Printed columns match the approved form; grades/attendance/remarks match snapshots; totals agree with an independently checked spreadsheet; phone/desktop workflows work |

Migration is additive. Existing exams, marks and published single-exam results remain valid. Existing records can be mapped to a plan through explicit review; never rename or recalculate history automatically. Pilot with a representative class/section from Classes 9–10 and another from Classes 11–12, then roll out across all four confirmed classes. Include Painting in verification wherever it is offered.

## 9. Questions the PDF cannot settle

These decisions are needed before calculation rules or final publishing are enabled:

1. Class scope is confirmed as 9, 10, 11 and 12. Which subject/stream groupings apply within these classes, and are there class-specific variations to the shared assessment rules?
2. Are the repeated 80/70/30 and 20/30/70 values definitely maximum marks? In the scan they appear under M.O. columns although the groups have M.M./M.O. headings.
3. Does the proposed normalized 10/30/10/50 theory formula and final practical addition match the school's actual calculation? Confirm Painting and any unit-test maximum exceptions.
4. What are theory, practical and overall passing requirements? Are grades, moderation or grace rules involved?
5. Which subjects count toward each student's percentage and promotion, and what is the rank cohort/tie policy?
6. How should absent, exempt, late-joining, transferred and retest students be treated? How are replacement attempts approved?
7. Which co-scholastic grade scale applies? The PDF explicitly specifies A–E only for discipline.
8. Is Session Ending attendance for the second reporting period or cumulative for the full year? What are the period dates?
9. How should intermediate/final values be rounded, and should a separate Half Yearly report combine Unit Test I with Half Yearly or simply report that assessment's marks?
10. What is the intended paper size/front-back arrangement, and should unused subject rows remain printed?

The versioned preset and reviewed class setup are implemented for Classes 9–12. Annual result publication follows only after the approved formula, subject inclusion and passing rules are implemented and tested.
