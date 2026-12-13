# Product Requirements Document — Kanmo MPP Redesign

**Version:** 1.1 | **Date:** 11 December 2026 | **Status:** Proposed for implementation  
**Repository:** `hrod24/Profile-Completion-App`  
**Target branch:** `feature/mpp` (review current branch and working tree before editing)  
**Reviewed reference:** `484b4717a9ce474e30c766548392e28d2150b140`  
**Product:** Kanmo — Manpower Planning System (MPP)  
**Audience:** Codex / implementing developer, HROD, HOD

## 1. Executive brief

Redesign the existing MPP module as a corporate, minimal, desktop-first enterprise workforce-planning application. Make MPP visually distinct from Employee Profile Completion, especially its login screen. Improve the clarity of data-heavy workflows and make the interface consistent, accessible, responsive and maintainable. This is a UI/UX modernization of a working module, not a replacement application or a business-process rewrite.

The application shares one Laravel project, users table and web authentication session with Employee Profile Completion. Preserve those boundaries. Do not alter the other application's visual appearance or functionality.

### Goals
- A dedicated MPP login with recognizable product identity.
- A unified MPP design system and reusable UI components.
- Faster, clearer navigation from batch preparation to HOD updates, submission and review.
- A shared, four-stage horizontal workflow stepper visible to every authorized MPP role, including read-only pre-publication progress.
- Readable dense planning tables, clear HO/Store distinction, conspicuous submission/lock states and actionable errors.
- Preserve every implemented workflow, permissions, data integrity and existing route contracts.

### Non-goals
- No Laravel/PHP major upgrade, full framework migration or new auth system as part of redesign.
- No redesign of Employee Profile Completion or shared application portal unless strictly necessary to preserve an existing integration.
- No new C&B or Finance workflow, compensation data, Talenta integration, employee master lookup, reset-password workflow, approval policy or notifications.
- No changes to Excel mappings, database schema, submission rules, baseline snapshot semantics or audit policy merely for visual purposes. The only additional read access approved by this PRD is a minimal MPP workflow-status overview; it does not grant access to batch contents or employee records.
- No fake KPI values, placeholder data presented as real, or decorative charts unsupported by real queries.

## 2. Current technical context (verified in repository)

- `composer.json`: Laravel `^10.10`, PHP `^8.1`, Laravel Breeze `^1.29` (dev), Maatwebsite Excel `^3.1`.
- `package.json`: Tailwind CSS `^4.3.2`, `@tailwindcss/vite`, Alpine.js `^3.15.12`, Flowbite `^4.0.2`, Vite `^5.0.0`.
- `resources/views/mpp/auth/login.blade.php` currently includes `auth.login` with `isMpp = true`, so the two login pages share the same visual design.
- `resources/views/mpp/layouts/app.blade.php` currently uses shared `resources/css/app.css` and `resources/js/app.js` and shared `kanmo-*` styles. The existing palette approximates Kanmo's orange identity; it is not a formal brand guide.
- `routes/mpp.php` is the canonical MPP route map; existing HROD and HOD authorization uses gates and office-network middleware.
- Existing database includes batches, roles, imports, HOD assignments, baseline positions, working positions, change logs, per-user submission summaries and scope submission events. The latest migration must be applied before exercising submission features.

### Architecture decision: recommended stack

Keep Laravel Blade + Tailwind v4 + Alpine and existing Flowbite where useful. Create isolated MPP-specific styling and reusable Blade components. Prefer server-rendered pagination and query-backed filtering. Use Alpine only for appropriate UI interactions (sidebar, selection, dialogs, menus, loading states). Do not rely on JavaScript for permission enforcement. Preserve existing Vite entries; add an MPP entry only if needed, verify asset loading and avoid double initializing Alpine/Flowbite. Do not globally override existing `kanmo-*` components, shared CSS reset, or legacy Profile JS behavior.

Filament is optional, not required. Filament 3 documentation lists PHP 8.1+, Laravel 10+ and Livewire 3.7+; Filament 5 lists PHP 8.2+, Laravel 11.28+ and Tailwind 4.1+. Do not install Filament 5 on this Laravel 10 project. If considering Filament 3 or any library, first verify current maintenance/security support, Composer/NPM lockfile compatibility, Tailwind/Livewire integration, existing guard and gates, Vite bundle isolation, and deployment constraints. Report why the benefit outweighs migration risk; prefer no new dependency if the current stack suffices. Do not run scaffolding commands that overwrite existing files. Do not bypass dependency security checks or introduce an independent admin account system.

References (official docs, checked 11 Dec 2026):
- https://filamentphp.com/docs/3.x/panels/installation
- https://filamentphp.com/docs/5.x/introduction/installation

## 3. User roles and invariants (mandatory)

| Role | Existing capabilities |
|---|---|
| HROD | Manage batches, import/review Excel, manage MPP users and roles, assign HODs, publish, compare baseline and working data, monitor submissions, reopen submitted groups with reason |
| HOD | View assigned published batches; add employee/VACANT, replace job holder, delete position, edit monthly plan and submit open assigned groups |
| C&B / Finance | Future roles/stages: shared stepper must be ready for them when their authorized MPP access is implemented; do not create or grant new roles as part of this redesign |
| Profile-only user | Cannot access MPP without an explicit authorized MPP role |

Preserve `auth`, `can:access-mpp`, `can:manage-mpp`, `can:access-mpp-hod`, `office.network` and existing login/active-employee/rate-limit/reCAPTCHA behavior. Never weaken auth to make a screen easier to preview. Preserve shared web session and logout semantics. MPP-only accounts must not gain Profile access. A dual-role user retains existing capabilities and HROD default landing behavior.

**Planning scope rules:** HO assignment uses Division (HO-MPP column I). Store assignment uses Brand (STORE DETAILS-MPP column B), never the HO Brand column. Multiple HODs may be assigned to one scope and one HOD may have several scopes. Keep `position_type` in every relevant scope filter. HODs must not see or write out-of-scope data via UI, direct URL, forged requests, dropdowns or AJAX. Same names in HO and STORE remain separate groups. Do not duplicate positions by joining many HOD memberships.

**Planning rules:** Y = counted monthly headcount, N/blank = not counted; keep N and blank distinct. VACANT remains a position and counts in months marked Y. Replacement preserves identity, UUID, group, baseline and monthly plan. Delete is hard delete of working position only with mandatory reason, confirmation and transactional audit. Add creates a new position with no baseline. Baseline is immutable; changes to working data retain before/after history. Existing revision hash and transaction locks must remain enforced.

**Submission Option A:** any assigned HOD may submit a single group. This locks that group for all members, not their other groups; read access remains. HROD alone may reopen with mandatory reason. Keep actual submit/reopen actor, timestamp, counts and history in `mpp_scope_submission_events`, not inferred from per-user `mpp_submissions` summaries. All groups submitted does not automatically advance the batch to C&B. Deadlines are informational in the current implementation.

## 4. Visual direction and design tokens (proposed, not official brand standards)

Style: restrained corporate, editorial clarity, high information density. Light interface, deep navy navigation and headings, warm orange accent. Avoid neon colors, excessive gradients, oversized rounded cards, heavy shadows, glassmorphism and decorative stock photos. Use existing Kanmo logo from `public/img/kanmo-logo.jpeg` if appropriate, preserve proportions and provide a text fallback. Do not invent a new company logo.

| Token | Proposed value | Usage |
|---|---|---|
| Primary | `#18334D` | Main action buttons, headings |
| Primary hover | `#10263B` | Interaction |
| Navigation | `#14283D` | Sidebar, login identity panel |
| Accent | `#F15A24` | Brand detail, active marker; avoid white text on orange where contrast fails |
| Accent text | `#B73512` | Accessible warm accent text on light surface |
| Canvas | `#F4F6F8` | App background |
| Surface | `#FFFFFF` | Cards, tables, forms |
| Text | `#0F172A` | Primary copy |
| Muted | `#475569` | Secondary labels |
| Border | `#DCE3EA` | Dividers, surfaces |
| Success | `#166534` / `#DCFCE7` | Submitted, success |
| Warning | `#92400E` / `#FEF3C7` | Open/reopened, warnings |
| Danger | `#B91C1C` / `#FEE2E2` | Delete, failed validation |

Typography: Inter if already locally available, otherwise system sans-serif; no external font dependency required. Use 14px body, 13–14px tables, 24–28px page headings, 18–20px section headings, 12px metadata. Tabular numerals for counts. Use 4/8px spacing grid, 8–12px panel radius, restrained 1px border and subtle shadow only where useful. Icons: consistent outline style, local SVG or compatible existing library, 16–20px, labels for important actions. Light mode first; dark mode optional only if it does not increase scope or reduce consistency. Meet WCAG 2.2 AA contrast and keyboard expectations; do not encode status by color alone.

## 5. Information architecture and shell

Desktop: 232–248px sidebar, topbar 56–64px, fluid content width (planning tables must use available width). Mobile: accessible off-canvas sidebar and stacked controls; no horizontal scrolling of the entire page. Long tables may scroll within their container. Use breadcrumbs, page heading, brief context and primary action; maintain persistent batch context on child screens. Provide visible role and user name, POST logout and Application Portal link. Use semantic active-route styles, including child import/assignment routes under Batch Management. No dead links to future stages.

HROD menu: Dashboard; Batch Management; User Management; HOD Workspace only if the user also has HOD role; Application Portal. Batch-specific navigation: Overview, Import/Working Positions, HOD Assignment, Submission Monitoring, Baseline & Audit Log. Hide or disable unavailable steps with explanation; actual authorization remains on server. HOD menu: HOD Workspace, Application Portal, relevant batch/group navigation. No HROD-only navigation for HOD-only users. Add the shared horizontal workflow stepper to the authenticated MPP overview and all batch-context workspaces. See UI-15 and section 6.1.

### Suggested wireframes (not pixel-perfect requirements)

```text
LOGIN (desktop)
+----------------------------------+----------------------------------+
| KANMO                            | Internal workforce planning      |
|                                  |                                  |
| MANPOWER PLANNING                | Sign in to MPP                   |
| Plan. Align. Deliver.            | Employee ID / NIP [__________]    |
| Annual planning workspace        | Password          [__________]    |
| [subtle grid / abstract lines]   | [          Sign in           ]   |
| Internal use only                | Login issue? Contact HROD         |
|                                  | Back to Application Portal       |
+----------------------------------+----------------------------------+

HOD WORKSPACE (desktop)
+----------------------+--------------------------------------------------+
| Kanmo / MPP          | MPP 2027 > HOD Workspace             User / Role |
| HOD Workspace        | My assigned positions         [+ Add Position]   |
| Application Portal   | [Positions] [Vacant] [Dec HC] [Group progress]   |
|                      | [All / HO / Store] [Assigned group] [Search*]    |
|                      | Group status / actor / time / Review / Submit    |
|                      | Employee | Group | Jan ... Dec | Status | Manage |
|                      | ... server-paginated real data ...               |
+----------------------+--------------------------------------------------+
* Search is a proposed UI enhancement; implement only with scoped, validated server query.
```

## 6. Functional screen requirements

Priorities: P0 = release blocker; P1 = recommended after P0; P2 = optional polish. Preserve existing request names and routes. Inspect actual files before implementation rather than assuming any mockup is a backend contract.

| ID / priority | Screen and route | Acceptance requirements |
|---|---|---|
| UI-01 P0 | MPP login `GET /mpp/login`, `POST mpp.login.store` | Own MPP Blade page and dedicated guest layout; no include of entire `auth.login`. Distinct navy/white design and product copy. Existing NIP + password, show/hide password, validation, spinner, disabled duplicate submit, portal link, status/error messages. Preserve CSRF, reCAPTCHA configuration/token generation and failure behavior, old NIP, never old password, active employee check, throttle and role redirect. Inspect shared login script/data attributes before extracting a scoped helper. Mobile form remains fully visible. |
| UI-02 P0 | Switch account `mpp/auth/switch-account` and main shell | Explain shared session, preserve existing switch-account flow and POST logout. Dedicated MPP styles; role-aware navigation; breadcrumbs, accessible sidebar, success/error flash components. |
| UI-03 P0 | HROD dashboard `/mpp` | Use real batch totals/status and recent batches; clarify next action and provide Create Batch / Batch Management. Optional submission overview uses real distinct group counts only. No dummy statistics. |
| UI-04 P0 | User Management `/mpp/users`, create/grant/remove | Search NIP/name/email, existing accounts and MPP users, role labels, separate create and grant flows, revoke confirmation. Preserve active employee, duplicate NIP/email, strong password, protected HROD/self and assignment checks. Never modify original Profile role/password on grant. No password exposed in tables or logs. |
| UI-05 P0 | Batch list/create/details `/mpp/batches*` | Compact list with name/year/status/deadline/actions, pagination; create form with validation. Detail shows status, existing counts, shared horizontal workflow stepper (UI-15), import/assignment/submission/audit links. Show C&B/Finance as future only. No auto-transition or bypass. |
| UI-06 P0 | Excel import preview and working position review `/mpp/batches/{batch}/imports*`, `/positions` | Clear template requirements, upload in progress, errors/warnings and HO/Store summary. Keep existing .xlsx upload, preview, confirmation, file limits and private storage. Confirm only eligible imports; no loss of row-level validation details. Data tables must remain usable on small screens. |
| UI-07 P0 | HOD assignment `/mpp/batches/{batch}/assignments` | Separate HO Divisions and Store Brands (sections or tabs), preserve all inputs across tab switches. Searchable HOD multi-selection per group, display selected names/count, positions, December HC and Excel HOD reference where relevant. Provide assigned/total coverage. All groups need at least one HOD; missing scope blocks publication. Save and Publish are distinct actions. Confirm publish and baseline creation, clearly mark locked assignments afterwards. Preserve nested `assignments[i][scope_type]`, `[scope_name]`, `[user_ids][]`; unchecked group remains explicit, no accidental form omission. Never submit a filtered subset that erases hidden group assignments. |
| UI-08 P0 | HOD workspace `/mpp/hod` and `/mpp/hod/batches/{batch}` | Show only assigned published batches in the employee/workspace list; separately show safe read-only workflow metadata (UI-15) before publication; display HO/Store groups, current lock state, submit actor/time and open groups. Existing type and assignment filters must persist across pages. Show real Total Positions, Vacant Positions, December HC for current filtered set, clearly label filter scope. Review group positions opens scoped list; submit controls only for explicitly selected open group. |
| UI-09 P0 | Planning table / add / manage positions | Dense desktop grid with sticky header and preferably sticky employee/identity columns, contained horizontal scroll, readable Y/N/blank states, paginated results. Keep NIP, HO/Store metadata, months and actions; show correct Store Brand and HO Division. Add/replace/monthly/delete use existing endpoints. Group/type immutable where required; forms adapt to HO/Store required fields. Preserve nullable planning and all 12 month input keys. Keep `revision` token, show user-friendly 409 stale/locked errors with link to reload. Delete confirmation includes employee, group, impact and required reason. All write actions disabled for locked groups, while other groups remain editable. |
| UI-10 P0 | Submission per group | Show actor and timestamp, open/submitted/reopened state, group identity and clear consequence. Require explicit acknowledgment, use existing `expected_event_id` + CSRF. Do not present submit as a batch-wide or per-user action. A submitted scope remains readable; no second submit. All groups submitted = ready for HROD review, not automatic stage change. |
| UI-11 P0 | Submission monitoring `/mpp/batches/{batch}/submissions` | Distinct group totals, submitted/outstanding counts, progress, list of assigned HODs, current status, latest actor/time and paginated activity log. Reopen available only to HROD for submitted groups in an open HOD_UPDATE batch, requires reason. Show historical SUBMITTED/REOPENED events separately; maintain attribution for repeated submission. |
| UI-12 P0 | Baseline & audit `/mpp/batches/{batch}/changes` | Real baseline/working/variance counts and 12-month comparison table; optional simple line chart using same real aggregates. Position audit filter, actor/time, action, reason and before/after details. Do not merge submission events into position log in a way that misattributes actions. Keep sensitive data limited to authorized HROD. |
| UI-13 P1 | Usability polish | Server-side scoped employee name/NIP search if added; accessible keyboard multi-select, optional All Y/All N action confined to currently edited position with explicit save; helpful empty/loading/error states, consistent form layout; preserve query strings and validation values. No autosave, mass delete or bulk scope mutation. |
| UI-14 P2 | Optional chart enhancements | Add lightweight chart library only if needed; use real aggregate data and accessible tabular fallback. No mandatory new JS library. |
| UI-15 P0 | Shared horizontal workflow stepper | Every authorized MPP role sees the same four-stage sequence and status for the selected batch. Derive progress server-side, including completion/reopen of shared groups; display future stages without enabling them. Provide minimal read-only status before publication without granting employee or HROD workspace access. See section 6.1. |

### 6.1. Horizontal workflow stepper (P0 — approved UX addition)

**User story:** As any authenticated user with authorized MPP access, I want to see the same four-stage workflow and current progress for the relevant MPP batch so I know which team is responsible now, what has finished, and what comes next, regardless of my own role.

**Visual layout:** Render exactly four numbered circular nodes connected by one straight horizontal line, with stage names and status text aligned beneath each node. This is an enterprise workflow indicator, not a navigation menu, tabs, or a vertical timeline. Use the existing proposed navy/orange design tokens. Place it directly below the batch heading/breadcrumbs and above operational actions or KPIs. Use an ordered list, visible status text, `aria-current="step"` for the current operational stage, and accessible descriptions. Connector segments must reflect actual progress, not hover or selected tabs. Do not use decorative animation. On mobile retain a horizontal stepper within a contained scroll region or compact four-column layout, without page-level horizontal overflow; keep full stage labels available and the current step visible.

```text
                  HROD Preparation complete / HOD work ongoing

        (✓)────────────────(2)────────────────(3)────────────────(4)
      Step 1              Step 2              Step 3              Step 4
   HROD Preparation     HOD Update       C&B Update       Finance Verification
      Completed            In progress       Upcoming             Upcoming
                           18/26 groups
```

The numbers and group progress above are illustrative. Never show sample values as live data. Use these stage labels consistently: **HROD Preparation**, **HOD Update**, **Compensation & Benefit Update** (compact label C&B Update), **Finance Verification**. Use check mark for completed, solid navy circle for active, grey outlined circle for upcoming/locked, and amber status text for awaiting review or reopened work. A completed but reopened group must revert Step 2 to in progress. Color alone must not convey meaning.

**Placement and visibility:**
- HROD dashboard `/mpp`: show a real batch selector and stepper for selected batch; default to latest relevant batch deterministically. Batch detail, assignment, import/review, submission monitoring and audit pages use the same component for their own batch.
- HOD dashboard `/mpp/hod`: add a separate read-only workflow overview with batch selector, including pre-publication workflow status, independently of the assigned/published employee workspace list. HOD batch/position/form pages show the same stepper for that batch.
- Future C&B and Finance workspaces must reuse this component once their roles and access gates are implemented; do not implement those workspaces now.
- Approved additional visibility is limited to workflow metadata (batch identifier, display name/year, four-stage status and status timestamp when supported). All authenticated, authorized MPP users may see this minimal overview, even before assignment/publication; do not disclose employee names, positions, salaries, group names, HOD identities, group counts, import files or audit details to otherwise unauthorized users. HROD may see global group progress; HOD sees scoped progress only, explicitly labeled as assigned groups. The shared stage state itself is global for that batch, not derived from a user's assignments. If no batch exists, show the four stages with a neutral "No planning batch available" state; do not fabricate an active batch.
- Implement this via a minimal server-side read projection/service and, if needed, a dedicated GET endpoint protected by `auth`, `can:access-mpp`, `office.network`. Whitelist response fields. Do not reuse HROD-only detail endpoints or loosen `can:manage-mpp` / `can:access-mpp-hod`. The existing HOD employee list still requires assigned published batches. Profile-only users cannot enter MPP. No additional role grants.

**Stage state mapping and transitions:** Read actual batch status, publication marker and latest group submission events; never drive workflow from URL, role, client state, or hardcoded demo values. Use one server-side resolver for all views. Verify actual constants and schema in current repository. Distinguish *completion of work* from *activation of the next operational stage*.

| Actual batch state / event | Step 1 | Step 2 | Step 3 | Step 4 |
|---|---|---|---|---|
| `DRAFT` or `HROD_PREPARATION`, not published | Active | Upcoming | Upcoming | Upcoming |
| Successful publication: `HOD_UPDATE` + `published_at` | Completed | Active | Upcoming | Upcoming |
| `HOD_UPDATE`, all distinct assigned groups submitted | Completed | Completed (awaiting HROD review) | Next: awaiting C&B (not enabled) | Upcoming |
| `HOD_UPDATE`, HROD reopens any submitted group | Completed | Active / reopened | Upcoming | Upcoming |
| Future implemented `CB_UPDATE` stage | Completed | Completed | Active | Upcoming |
| Future implemented `FINANCE_VERIFICATION` stage | Completed | Completed | Completed | Active |
| Future implemented `COMPLETED` stage | Completed | Completed | Completed | Completed |

For Step 2, use the latest `mpp_scope_submission_events` action per distinct `(batch_id, scope_type, normalized scope_name)` defined by assignments. Count a group as submitted only if its latest event is `SUBMITTED`. No event or `REOPENED` = open. Require at least one valid group for all-submitted state. Keep HO and Store names separate and never count multiple HOD memberships as multiple groups. A group with zero remaining positions still needs a submission if assigned. Reuse `ScopeSubmissionService` where appropriate. The per-user `mpp_submissions` summary is not the authority for stage completion. Show stale/unknown/inconsistent state conservatively with a clear unavailable message, not false completion. An explicitly closed batch must not appear actionable. Use actual recorded event timestamps/actors only in authorized contexts; do not infer a publisher or final submitter from account summary rows.

**Transition boundary:** Step 1 activates Step 2 only after successful existing publish transaction and baseline creation. Step 2 is visually complete once every group has been submitted; because the existing system deliberately remains `HOD_UPDATE`, Step 3 is labeled "Awaiting C&B — not available yet" rather than operationally active. Do not mutate batch status, auto-close a batch or add approval endpoints to make the stepper look complete. A future C&B handoff must require an explicitly implemented, authorized transition after HROD review, and Finance activation must follow completion of C&B. Future status names in the table are proposed placeholders, not current schema values. This PRD does not implement C&B/Finance business workflows. Reopening a group immediately reverses the derived Step 2 completion; subsequent valid re-submission restores it.

**Interactions:** Default to non-clickable nodes. Optionally provide separate existing-route links only when the current user is authorized to view those pages. Clicking a node must never change status, unlock a stage, grant permissions or trigger submission. The current workflow stage is batch-specific, not the logged-in user's role. Refresh server-derived state after publish, submit or reopen; no real-time polling is required. Preserve current selected batch across internal navigation when appropriate; switching batch must recompute its progress independently.

**Implementation suggestion:** `resources/views/components/mpp/workflow-stepper.blade.php` and `app/Services/Mpp/WorkflowProgressService.php` (adapt to repository conventions). Pass sanitized stage descriptors from controller/service, not raw employee data. Use local SVG/check icons or existing icon library. No new JS library or database migration required. Use bounded aggregate queries; no per-position or per-group N+1. Add unit/feature tests for resolver and metadata permissions.

## 7. Component and implementation guidelines

Suggested locations (adapt to repo conventions):

```text
resources/views/mpp/layouts/app.blade.php
resources/views/mpp/layouts/guest.blade.php
resources/views/mpp/auth/login.blade.php
resources/views/components/mpp/{page-header,button,input,select,alert,status,stat,table,empty-state,dialog,sidebar,workflow-stepper}.blade.php
resources/css/mpp.css
resources/js/mpp.js
```

Use `mpp-*` classes or isolated CSS custom properties under MPP root; consider a dedicated Vite entry if it improves isolation. Reuse existing Blade partials for identity and monthly fields. Keep CSS scanning compatible with Tailwind v4. Do not load Alpine twice. If reusing the shared login JS, retain the selectors needed for password toggle, captcha token generation and button state; inspect the existing complete implementation first. Do not copy secret config values into JS. Preserve Laravel form `@csrf`, `@method`, validation errors, `old()` and accessibility labels. Do not change route names simply to fit a component. Prefer semantic HTML with progressive enhancement for core forms. Use safe Blade escaping for employee names, reasons and audit values. Avoid storing employee data in localStorage, remote analytics, public assets or third-party services.

Tables: keep server pagination; never download all positions to browser for filters. Scope any search/aggregates before pagination; use bounded/eager-loaded queries and verify count consistency. Preserve page/filter context; avoid per-row N+1 queries. Build dialogs with focus trap, ESC, focus return, accessible labels and safe submit state; a dedicated existing form page is acceptable and safer than adding complex modal logic. Use non-color indicators, visible focus, status live regions, 44px touch targets for major controls and reduced-motion support. Test 360, 768, 1024, 1440px widths and keyboard-only navigation. No body-level overflow at 360px.

## 8. Implementation sequence (Codex execution plan)

1. Inspect branch, working tree, `AGENTS.md` if present, routes, composer/package lockfiles, auth scripts, views and existing tests. Record baseline UI and test results using synthetic data; never overwrite uncommitted work. Do not change `main` or auto-push. Flag existing failures separately from redesign regressions.
2. Build isolated design tokens, guest layout and authenticated MPP shell; verify Profile login is unchanged. Redesign switch-account, login and role navigation first.
3. Create shared MPP components, workflow progress resolver and horizontal stepper (UI-15); implement the minimal role-safe status overview and verify pre-publication visibility and read-only permissions. Redesign HROD dashboard, users, batch screens, import/review and assignment. Verify form payload and route parity after each stage.
4. Redesign HOD workspace, scoped position table, add/manage forms and group submission. Preserve revision and event version tokens and locking. Avoid changing domain services; if minimal read-query enhancement is needed, justify and test it.
5. Redesign HROD submission monitoring, audit and baseline comparison. Ensure scope-based aggregation. Keep charts optional.
6. Run builds, regression tests and responsive browser checks. Document screenshots (synthetic data), changes, limitations, commands and dependency decisions. Deliver reviewable diffs/commits on approved feature branch only. Do not deploy or push unless requested.

## 9. Regression and acceptance test matrix

| ID | Scenario | Expected result |
|---|---|---|
| QA-01 | MPP and Profile login side by side, desktop/mobile | Clearly distinct MPP identity; Profile existing look and behavior unchanged |
| QA-02 | Correct/incorrect NIP/password, reCAPTCHA enabled/disabled, rate limit, inactive employee | Existing security checks unchanged, usable errors, no token/password leak |
| QA-03 | HROD, HOD, dual-role, Profile-only and MPP-only accounts | Correct role routing and navigation; unauthorized accesses rejected server-side |
| QA-04 | Existing logged-in session, switch-account, logout | Shared guard behavior remains correct |
| QA-05 | Existing account search, create/grant/revoke | Validation and authorization remain unchanged; no unexpected Profile role changes |
| QA-06 | Excel upload, invalid workbook, preview, confirm | Existing imported counts/warnings and protection remain correct |
| QA-07 | Multiple HODs per HO/Store scope; tabs/search then save | All selections preserved, unique memberships, no HO-only brand leakage, no hidden group erasure |
| QA-08 | Incomplete assignments and publish | Block incomplete, one immutable baseline per working position on valid publish |
| QA-09 | HO/Store filters, forged assignment/position IDs and cross-batch access | No unauthorized rows or writes; paginated counts accurate |
| QA-10 | Add filled/VACANT, replace/fill vacancy, delete with reason, all monthly values including blank | Existing semantics and audit preserved, baseline unchanged |
| QA-11 | Two HODs edit same row; stale revision | First saved change retained, stale form rejected with usable recovery |
| QA-12 | HOD A submits shared COACH; HOD B attempts direct mutation and submit | COACH locked for both, read access retained, other assigned groups editable, one event attributed to A |
| QA-13 | HROD reopen with reason; HOD B resubmit | Correct lock and actor history; unauthorized reopen denied; old events retained |
| QA-14 | Submission monitoring, baseline/working/variance and activity log | Match DB-derived data, distinct scope totals, no duplicates from HOD memberships |
| QA-15 | 360/768/1024/1440 viewport, keyboard, dialog focus, errors, pagination | No page overflow, clear focus, readable tables/forms, controls usable |
| QA-16 | Production build, view compilation and legacy smoke tests | No broken assets, JS errors or regressions in Profile Completion |

Run existing MPP tests (including FoundationTest, PreparationTest, UserManagementTest, HodUpdateTest and WorkbookParserTest where present). Add targeted Blade/HTTP regression coverage for MPP guest login isolation, role navigation, scoped filters and form contracts. Use a dedicated disposable test database in `.env.testing` and verify connection before running any suite using RefreshDatabase. Never run test migrations against existing development/production DB. Never use `migrate:fresh`, `db:wipe`, destructive seeders or real employee data for screenshots. Use synthetic fixtures. If dependency installation, browser testing or database testing is unavailable, report exact blocker; never claim unexecuted tests passed.

Suggested commands (adjust based on actual environment):

```bash
git status
# Check existing branch and lockfiles; preserve user changes.
composer install
npm ci
npm run build
php artisan view:cache
php artisan route:list --path=mpp
# Only after confirming .env.testing points to a disposable database:
php artisan test tests/Feature/Mpp
php artisan test tests/Unit/Mpp
php artisan optimize:clear
```

If existing migration for scope submission events is pending, document it separately as a prerequisite; do not add a schema migration just for redesign. Any existing failing tests must be reported with evidence and not silently removed or weakened.

### Additional workflow-stepper acceptance tests (mandatory)

| ID | Scenario | Expected result |
|---|---|---|
| QA-17 | HROD/HOD/dual-role view same batch before publication | Four horizontal nodes; Step 1 active; identical global stage state; HOD workflow metadata visible but unpublished employee details and HROD endpoints still forbidden/not found |
| QA-18 | Profile-only, unauthenticated or outside-office request to workflow overview | Existing auth/gates/network restrictions enforced; no metadata leak |
| QA-19 | Failed publish, then successful publish | Failed transaction leaves Step 1 active; successful publication marks Step 1 complete and Step 2 active |
| QA-20 | Shared group submitted once by one of several HODs; other groups remain open | Count once, Step 2 remains active; lock and actual submit actor preserved; HOD progress counts only authorized groups |
| QA-21 | All distinct assigned groups submitted, including zero-position assigned group | Step 2 complete, Step 3 awaiting C&B and unavailable; actual batch status remains HOD_UPDATE; no automatic transition |
| QA-22 | HROD reopens a submitted group and HOD resubmits | Step 2 returns to active/reopened and then complete when all groups are locked again; event history intact |
| QA-23 | Switch between batches at different stages; no batch/unknown status | Correct independent state; neutral empty/unavailable state; no fake completion |
| QA-24 | Stepper at 360/768/1024/1440px and keyboard/screen reader | Four nodes remain in horizontal order on straight connector, no page overflow, meaningful status labels, no inaccessible or unauthorized actions |
| QA-25 | Future-stage resolver fixtures | Proposed future mapping is explicitly tested only as presentation logic when supported; no new C&B/Finance routes, role grants or status writes are introduced |

## 10. Definition of done and delivery

- All P0 screens above redesigned consistently with distinct MPP login and scoped styles.
- Shared four-step horizontal workflow indicator visible to every authorized MPP role; global stage state, limited metadata visibility, submission/reopen progress and future-stage gating verified.
- Existing routes, form payloads, gates, validations, workflow and audit invariants preserved.
- Existing Employee Profile Completion pages and login remain unchanged in appearance/behavior; smoke test demonstrated.
- Responsive planning tables, actionable validation and conflict/lock states, keyboard operation verified.
- Build, route, view and regression results reported honestly, including failures and limitations.
- No database resets, dependency-major upgrades, new schema, production deployment, sensitive data exposure or unrelated diffs.
- Delivery report: changed file paths, architecture/dependency decisions, tests executed/results, synthetic before/after screenshots at desktop/mobile if available, run/build steps, known limitations and remaining P1/P2 items.

## 11. Decisions and open items

Proposed, not yet approved brand details: navy/orange palette, typography, sidebar width, English UI copy, light mode default. Keep existing English labels where useful and Indonesian help text only consistently; confirm branding if formal guidelines become available. Optional search and chart enhancements are P1/P2, not permission to expand scope. Laravel 10 lifecycle/security upgrade should be evaluated separately, not bundled into the redesign. C&B and Finance operational workflows remain out of scope. The proposed future status names require confirmation when those stages are implemented. The approved read-only workflow metadata exception is limited to MPP-authorized users and is not authorization to view underlying batch data. If implementation requires a change to schema, auth, core planning rules, or shared Profile UI, stop that specific change and report it for review; continue safe UI work.

## 12. Codex execution instruction

Read this PRD and repository instructions. Implement P0 in reviewable stages, including UI-15 and section 6.1 (shared four-stage horizontal workflow stepper), using the existing Blade/Tailwind/Alpine stack by default. Verify current repo state rather than assuming the reviewed commit is still HEAD. Prioritize visual quality, working real data, authorization and zero regression. Preserve all existing user modifications. Do not return mockups alone: modify the actual MPP Blade views and necessary scoped assets, run checks that are safe in the environment, and provide a concise implementation report. Do not commit/push/deploy without explicit authorization. If any test cannot be run, explain why.
