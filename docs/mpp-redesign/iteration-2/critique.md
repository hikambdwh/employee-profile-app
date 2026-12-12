# Kanmo MPP design critique

Independent visual and technical assessments, synthesized against the Phase 1 browser evidence. The [baseline gallery](before/README.md) contains three viewport sizes per screen. The [design comparison](compare.html) opens locally.

**Design health: 24/40, provisional.** The group and position are the two objects users work on. Generic summary cards and the repeated workflow panel take the space both objects need. The palette already separates navigation, actions and status well.

| Heuristic | Score / 4 | Evidence |
| --- | ---: | --- |
| Visibility of system status | 3 | Explicit stage and group labels make current and locked states legible. The numeric summaries need independent verification. |
| Match with real-world language | 2 | Division and brand match the assignment model. Some headings assume familiarity with HO, HC and NIP. |
| User control | 3 | Return links and keyboard dismissal work. Saving a position loses the previous filtered list context. |
| Consistency | 3 | Shell and stage order are stable. The table, form and monitoring pages repeat a hierarchy built for an overview. |
| Error prevention | 2 | Submission requires acknowledgement. Pending membership edits and publication operate in separate forms without an unsaved-selection cue. |
| Recognition | 3 | Selected counts and visible position identity help. A searched list can hide everyone selected. |
| Efficiency | 2 | Six groups push the planning grid below the first viewport. The row action follows eight identity fields and twelve months. |
| Visual hierarchy | 2 | Workflow, counters and task content occupy similarly framed panels despite very different frequencies of use. |
| Error recovery | 2 | Provisional. Routine renders and form behavior were reviewed. Full validation, stale revision and conflict journeys remain untested here. |
| Help | 2 | Lock consequences and monthly semantics are explained. Instructions for setting a vacancy ask the user to remember which fields to clear. |

## Findings

| ID | Priority | Surface and evidence | Consequence and redesign decision |
| --- | --- | --- | --- |
| F1 | P1 | December shows 1 baseline, 1 working, variance 0. The isolated database has 108 baseline Y and 107 working Y. The HOD summary also shows 1. | HROD can miss a real change. Aggregate aliases match boolean-cast position fields. Treat summed values as counts and test totals above one and a nonzero variance. Keep stored Y/N/blank semantics. Track this as a separate correctness fix. |
| F2 | P1 | With six assigned groups, the planning table begins at y=1,476 on desktop and y=1,870 on mobile. Manage follows 20 data columns. | A HOD checking one position must traverse other groups, then may scroll away from the employee identity to edit. Make scope selection compact, pin identity, and keep the row action reachable. |
| F3 | P1 | Each assignment row repeats the HOD picker. A search with zero matches shows only the selected count. Browser form inspection confirmed publication submits separately from the edited memberships. | HROD can acknowledge publication while unsaved selection changes are still visible. Show saved and pending membership explicitly. Require resolving pending changes before the existing publish confirmation. Preserve server checks. |
| F4 | P1 | Manage position offers separate holder, monthly and delete forms. Successful saves return to the unfiltered batch roster. | Editing across forms risks losing unsaved input and the user's place. Give each task a clear scope and restore list context. Explain what vacant status does to employee fields. |
| F5 | P2 | The four-stage panel takes about 214 px above the desktop work. On the mobile HROD dashboard it takes about 309 px. The recent-batches table starts at y=1,020. | The sequence helps users orient themselves, but the same emphasis repeats on every detail screen. Keep the horizontal sequence, text states and accessible full names in a compact batch header. |
| F6 | P2 | On the tablet assignment screen the first search field starts around y=832. Repeated uppercase headings wrap. Desktop submission monitoring puts a reopen textarea inside a row; on mobile the group table starts at y=1,056. | People must scan past summary cards before seeing an owner or action. Put counts beside the relevant list, use sentence-case headers, and reveal the reason field when reopening a selected group. |
| F7 | P2 | Login devotes almost half the desktop to a logo, a large title, two small labels and an orange rule. In the HOD shell a 240 px sidebar serves only two destinations. | The strongest visual emphasis goes to branding and empty navigation space. Keep the real Kanmo mark and credential form; give navigation width back to the plan. |
| F8 | P2 | The audit event reveals long before/after field lists. Tracking an individual change requires matching field names across lists. | Lead with changed fields, actor, time and reason. Retain complete raw values on demand. Keep submit/reopen events distinct from position edits. |

**Retain.** The four explicit workflow states, HOD name/NIP search, selected count, group-lock explanation, semantic month values, current job holder and account switch path. Keyboard tests confirmed the mobile drawer opens with Enter, closes with Escape, and returns focus. Password visibility toggled. Two checked members remained in the assignment payload while hidden by the search.

**Users most affected.** A HOD reconciling monthly headcount repeatedly crosses the group list and loses context after a save. HROD preparing a shared division has to reconcile the local picker with separately saved membership. A mobile reviewer reaches the batch list only after the full workflow and stacked counts.

**Scope.** Inspected the local Laravel application with synthetic data and reviewed the responsible Blade/CSS/controller sources. This is design discovery. Browser smoke checks cover the interactions above. No formal accessibility certification, full regression rerun, production-scale benchmark or implementation comparison is claimed.

**Event history risk.** Source review also found the same boolean alias in `ScopeSubmissionService::record()`, which writes the December count into new submit/reopen events. The numeric comparison above was reproduced in the browser. The event-writer risk was identified in code. Historical correction would require contemporaneous evidence and a separate decision.

**Technical scan.** Impeccable reported 38 MPP CSS advisories (29 color, six size and three radius) against the existing Admin/OD design tokens. Both view and component scans returned zero findings. Those advisories indicate token differences; they do not establish 38 usability defects. Browser and source inspection identified the substantive issues. Baseline and monitoring scroll areas lack the labelled, focusable region already present on the HOD planning table. Keep visible focus, the skip link and native dialog behavior. The assignment picker renders every eligible HOD once per group; runtime performance at production scale was not measured.

Source contrast checks measured the input outline at 2.44:1 against white. The focus ring measures 5.25:1 against white and 2.85:1 against the navy sidebar. Use separate light- and dark-surface focus treatments. Screen-reader and touch-device testing remain pending.
