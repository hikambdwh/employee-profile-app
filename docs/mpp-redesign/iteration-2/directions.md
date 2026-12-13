# Kanmo MPP design directions

These desktop previews use synthetic records. Each shows an HOD working in the 2027 Annual workforce plan. The register uses a different illustrative roster. Open each image at full size. The previews are static and carry no approval to change the application.

| A · Scope navigator | B · Planning register | C · Position review |
| --- | --- | --- |
| [![Group index next to the selected roster](scope.png)](scope.png) | [![Wide employee and month register](register.png)](register.png) | [![Position roster beside the monthly editor](record.png)](record.png) |
| Group ownership leads | Twelve-month comparison leads | One position and one save action lead |

**Product.** HROD prepares annual plans and monitors submissions. HODs plan positions within assigned HO divisions and Store brands.

## A · Scope navigator

**Character.** Calm, precise, shared.  
**World.** A staffing responsibility directory.  
**Moments.** The selected group's name, its open or submitted state, and its roster share one visual axis. Submit confirmation names the group and explains the lock for all assigned HODs.  
**Signature.** The same HO division or Store brand identifier follows the user from navigation into the roster and confirmation.  
**Trade-off.** The group list makes ownership and switching visible but takes width from the month grid. On tablet it collapses into a group selector. On phones keep identity visible and contain scrolling within the month grid.

**Recommended for this application.** The submission unit and the authorization unit are both a group. This layout lets users see what their next action affects. A compact HROD index can use the same structure for assignment coverage and outstanding submissions.

## B · Planning register

**Character.** Exact, compact, analytical.  
**World.** The annual position register HROD reconciles with Excel.  
**Moments.** Employee identity and job code hold their place beside twelve months. A quarter boundary and textual Y, N or blank make entries comparable. The group sign-off sits outside the editable work.  
**Signature.** Quarter rules align the working register, monthly edit view, and HROD baseline comparison.  
**Trade-off.** Most suitable for comparing many employees across months. Other groups' progress is less visible until the user switches the group filter. On phones, pin a compact identifier in a locally scrollable grid. Preserve server-side pagination at scale.

## C · Position review

**Character.** Deliberate, focused, personal.  
**World.** An individual personnel record with a stable position identifier.  
**Moments.** The employee roster stays beside the selected position. Job holder and monthly planning each get a distinct editing context and save action.  
**Signature.** The position code stays visible when the job holder changes or becomes vacant.  
**Trade-off.** Strongest for repeated record corrections. Comparing December across many positions takes more steps. On tablet, narrow the roster. On mobile, show the record as its own page and return to the previous group, filters and position.

## Applying each direction across MPP

| Surface | A · Scope navigator | B · Planning register | C · Position review |
| --- | --- | --- | --- |
| Login | Compact Kanmo masthead and focused credential form, matching the workspace | Align the credential labels to the register grid | One quiet identity block above the form, matching the record header |
| Shell and HROD dashboard | Select a batch and see outstanding groups in its index | Recent batches form the main table, with counts in its header | Select a batch to inspect its readiness and last recorded activity |
| Multi-HOD assignment | Select one group and search a single HOD list; keep selected members visible | One row per group with a searchable member editor | Group detail opens a dedicated membership form |
| HOD workspace | Open the selected scope alongside its positions | Start with a wide, paginated month grid | Select a position and review one form at a time |
| Submission monitoring | Open and submitted groups remain adjacent in the index | Group-status table leads; explicit reopen confirmation follows selection | Selected group's submission history and reopen form share a detail view |
| Baseline and history | Batch-wide comparison has an explicit scope label; a separate region holds change details | Align baseline, working and signed variance by month | Event list opens actor, reason, stable position ID and before/after values |
| Mobile | Group selector above roster | Pinned identity and horizontally scrollable months | Roster and record become linked pages |

## Shared contract for the approved direction

- Keep the existing role gates, accessible batch context, account actions and portal link. Preserve the four-stage horizontal workflow for every authorized role on the overview and batch-context screens.
- Derive the stages from the existing publication and group-event rules. Expose current, completed and upcoming states in text, including accessible full names on narrow screens. Future C&B and Finance stages remain informational.
- Multi-HOD selection must preserve checked users while searching. Distinguish saved membership from pending edits before publishing. Keep server validation and transaction boundaries.
- Show vacant positions and distinguish blank, N and Y. Keep headcount inclusive of vacant positions marked Y. Preserve immutable snapshots, Option A locks, submit/reopen history, revision conflicts and role-specific access.
- Use existing Blade, Tailwind, Alpine and Flowbite. Use the navy and orange palette, tabular figures, flat rows and one dominant task per page. A keyboard user must be able to determine the current group, selected position, focus and lock state independently.
- The design previews represent proposed interactions. Regression execution, full accessibility testing and before/after implementation comparisons belong to Phase 4.
