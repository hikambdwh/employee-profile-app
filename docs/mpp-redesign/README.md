# MPP redesign verification

The HROD dashboard and HOD workspace share a batch selector. Its initial selection is the newest batch by ID. Batch-specific pages use their route-bound batch. The selected batch carries back to the dashboard during the session.

## Implementation

- `app/Services/Mpp/WorkflowProgressService.php` resolves the publication marker, immutable baseline and latest event for each distinct assigned type and normalized name. An aggregate query returns global progress without loading employees, group names or actors into the component.
- `app/View/Components/Mpp/WorkflowStepper.php` and `resources/views/components/mpp/workflow-stepper.blade.php` render the same four non-interactive stages for each MPP role. Selection uses the existing protected overview routes.
- `resources/views/mpp/layouts/` and `resources/css/mpp.css` provide the guest layout, role navigation, mobile drawer, responsive tables and workflow styling. The dedicated MPP login retains the shared authentication controller contract, password toggle and reCAPTCHA flow.
- `resources/views/components/mpp/hod-picker.blade.php` filters each assignment group's checkboxes by name or NIP. Selected checkboxes remain successful form controls even when the search hides them.
- The existing Laravel, Blade, Alpine and Vite dependencies support the redesign. Future stage names have presentation mappings only. The current handoff leaves the batch in HOD_UPDATE.

## Verification

| Check | Result |
| --- | --- |
| MPP feature suite before redesign | 30 tests passed |
| MPP feature suite after redesign | 35 tests passed, 278 assertions |
| Workbook parser | 1 test passed, 14 assertions |
| Existing reCAPTCHA suite | 15 tests passed, 53 assertions |
| Existing Profile login rendering smoke test | 1 test passed |
| Vite production build and Blade view compilation | Passed |
| MPP route inventory | 32 routes |
| Synthetic browser checks | 360, 768, 1024 and 1440 px passed |

Browser checks used Laravel-rendered HTML, local built assets and synthetic records. They checked page overflow, horizontal node geometry, password visibility, keyboard menu open/Escape/focus return, preservation of hidden checkbox values, and browser script errors. HTTP tests exercised the guarded routes, publication, submission, reopening and resubmission. Live Google verification and production deployment were outside these checks.

From the project root, run `npm run build` and `php artisan view:cache`. Before running database tests, verify that `.env.testing` resolves to a dedicated disposable database. Run `php artisan test tests/Feature/Mpp` and `php artisan test tests/Unit/Mpp`. The local test run used a separate MySQL schema. The existing assignment-scope and submission-event migrations were already applied in the development database.

## Synthetic captures

| Screen | Desktop | Mobile |
| --- | --- | --- |
| Previous MPP login | [1440 px](before-1440.png) | [360 px](before-360.png) |
| Dedicated MPP login | [1440 px](login-1440.png) | [360 px](login-360.png) |
| Preparation overview | [1440 px](workspace-1440.png) | [360 px](workspace-360.png) |
| All groups submitted | [1440 px](review-1440.png) | [360 px](review-360.png) |
| HOD assignments | [1440 px](assignments-1440.png) | [360 px](assignments-360.png) |

Optional employee search, bulk monthly input shortcuts and charts remain deferred.
