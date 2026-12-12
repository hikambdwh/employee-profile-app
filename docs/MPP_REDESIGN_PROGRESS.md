# MPP redesign progress

**Status — 12 December 2026.** Implemented locally and uncommitted. The MPP suite passed. Physical-device and screen-reader checks remain open.

## Design decisions

The approved Soft Enterprise [wireframe](design/MPP_Soft_Workspace_Wireframe.html) and [preview](design/MPP_Soft_Workspace_Preview.png) guide the layout. The PRD governs business rules. The interface retains navy and orange accents on light neutral surfaces. All columns start visible. The browser saves sidebar state and column choices per register.

## Completed tasks

- Added shared MPP tokens, icons, light collapsible sidebar, responsive navigation and compact four-stage workflow.
- Reworked the HOD workspace and HROD dashboard using live batch data.
- Added separate Head Office and Store registers. Each attribute has its own column. Both registers support database search, sorting, filters, pagination, saved column visibility, sticky headers and frozen Name and NIP.
- Added a keyboard-accessible side drawer that loads existing position forms in a same-origin iframe for creation, holder replacement, monthly planning and deletion.
- Separated group submission from submission and reopen history. HOD history follows current batch memberships.
- Applied shared components to HROD planning pages. Preserved existing assignment, import and baseline flows.
- Captured the position register on synthetic development data.

| Width | Before | Soft Enterprise |
| --- | --- | --- |
| Desktop, 1440 px | [Before](mpp-redesign/iteration-2/after/planning-1440.png) | [After](mpp-redesign/soft-workspace/positions-1440.png) |
| Tablet, 768 px | [Before](mpp-redesign/iteration-2/after/planning-768.png) | [After](mpp-redesign/soft-workspace/positions-768.png) |
| Mobile, 390 px | [Before](mpp-redesign/iteration-2/after/planning-390.png) | [After](mpp-redesign/soft-workspace/positions-390.png) |

## Technical constraints

- Use the existing Laravel, Blade, Tailwind, Alpine.js and Flowbite stack. Keep Employee Profile Completion, authentication and authorization intact.
- Preserve records, schema, Excel mapping, multi-HOD access by HO division or Store brand, monthly calculations and immutable baselines.
- Retain Submission Option A, transaction locks and append-only submission and reopen history. C&B and Finance remain display-only stages.
- Database resets, Laravel upgrades, pushes and deployments require explicit approval.

## Modified files

- Controllers under `app/Http/Controllers/Mpp/` — `HodDashboardController.php`, `ImportController.php`, `ScopeSubmissionController.php`.
- Register query and columns in `app/Services/Mpp/PositionRegister.php`.
- Views under `resources/views/mpp/` — `layouts/{app,navigation,symbols,drawer}`, `dashboard`, `hod/{positions,create,edit,submission,position-drawer}`, `partials/{register,submission-history}`, `imports/positions`, `batches/submissions` (Blade).
- `resources/css/mpp.css`, `public/build/assets/mpp-CEfsRUdE.css` and `public/build/manifest.json`.
- `tests/Feature/Mpp/{HodUpdateTest,PreparationTest}.php`, this checkpoint and the three after screenshots. No libraries added.

## Last recorded test results

- Production asset build passed.
- MPP PHPUnit suite passed all 38 tests and 308 assertions on a new isolated database.
- The full suite passed 73 of 94 tests. Its 19 failures and two errors occurred in the pre-existing authentication, profile and example suites.
- Chrome verified the active stage, page width and frozen columns at all three widths. Interaction checks covered both drawers, Escape, saved preferences, sorting, empty search results and history navigation.

## Local visual refinement, 12 December 2026

- The separate HO and Store registers now use pale blue headers, lightly banded rows and mint planned-month indicators. Frozen cells follow the row tint.
- Group Submission shows each assigned group, its status and its review link on a compact card. Last activity expands in place.
- The submit action opens a native confirmation dialog naming the group. It retains the required acknowledgement, CSRF token and expected event ID. Closing the dialog clears the acknowledgement.
- The production build passed. The current MPP asset is `public/build/assets/mpp-wyQJxp09.css`.

## Known issues

- Historical submission counts recorded before the previous iteration's aggregation fix may reflect the old calculation.

## Exact next task

Validate the position drawer, workflow announcements and wide-table navigation with a screen reader on a physical device.
