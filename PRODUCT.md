# Kanmo Group — Employee Profile Completion

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users and purpose

Admin and OD users review employee profile readiness, identify missing employee and HR
information, assign PIC responsibility, import employee data, and follow up through
source/group reports. Employee users complete their own profile through a separate form.

## Stack

Laravel 10, Blade components, Tailwind CSS 4, Flowbite 4, Alpine.js, vanilla JavaScript,
and Vite. These are established project constraints, not choices to revisit.

## Workflows and product truth

- Dashboard: organization filters, employee search, completion metrics, employee detail,
  pagination, and filtered Excel export.
- Reports: source/group drilldown and lists of incomplete employees.
- Administration: bulk PIC assignment, Excel import, employee account synchronization,
  HR profile listing/editing.
- Employee self-service: required information, step navigation, document uploads,
  saved steps, and final submission.
- Fully completed employees and percentage of required fields filled are distinct metrics.
- Organization filters affect statistics; employee name/ID search affects the table.

## Binding boundaries

The redesign applies only to Admin/OD presentation. Preserve backend, routes, auth,
authorization, office network restrictions, actual data, completion formulas, DOM
contracts, and existing behavior. HR edit may receive a new surrounding shell; its
form contents and interactions remain unchanged.

Employee form, shared personal fields, login, and attendance previews are protected.
Keep their current appearance and behavior. Admin styles/assets must be isolated and
opt-in. Kanmo branding and Inter remain established commitments.

## Delivery status

Phase 1 discovery documents exist. On 2 December 2026 the user requested continuation
to Phase 2 despite the outstanding sanitized visual baseline. Phase 2 supplies the
isolated foundation and synthetic component preview; no application page has opted in.
The Dashboard pilot belongs to Phase 3 and must be approved before rollout.

## Open evidence

No sanitized authenticated application environment is available. Fixture previews can
validate component rendering and isolation, but cannot certify live route workflows,
all form states, or production data correctness.
