# MPP redesign progress

## Approved design direction

Option B, Planning register. Full-width monthly tables, pinned employee identity, quarter headers, compact navigation and the four-stage horizontal workflow. Navy, orange and neutral palette.

## Completed tasks

- Implemented the MPP login, role navigation, workflow strip, HROD dashboard and HOD workspace.
- Implemented the position register, group sign-off, employee and vacancy forms, assignment editor, submission monitor and baseline change history.
- Corrected aggregate month counts for the dashboard, baseline comparison and newly recorded submission events.
- Finished the mobile review. Vacancies retain their position identifier during horizontal scrolling. Group names and HOD pickers remain visible together during assignment.
- Captured eight screens at desktop, tablet and mobile sizes using synthetic data. The desktop planning table starts at 436 px, previously 1,476 px. On mobile it starts at 661 px, previously 1,870 px. [Baseline gallery](mpp-redesign/iteration-2/before/README.md) · [Desktop result](mpp-redesign/iteration-2/after/planning-1440.png) · [Tablet result](mpp-redesign/iteration-2/after/planning-768.png) · [Mobile result](mpp-redesign/iteration-2/after/planning-390.png)

## Remaining tasks

No outstanding implementation tasks for the approved redesign.

## Modified files

- Shell, login and styling under `resources/views/mpp/layouts/`, `resources/views/mpp/auth/`, `resources/views/components/mpp/` and `resources/css/mpp.css`.
- Planning views under `resources/views/mpp/hod/`, `resources/views/mpp/assignments/`, `resources/views/mpp/batches/`, `resources/views/mpp/imports/`, `resources/views/mpp/partials/register.blade.php` and `resources/views/mpp/dashboard.blade.php`.
- `app/Http/Controllers/Mpp/{HodDashboardController,HodPositionController,ChangeLogController}.php`, `app/Services/Mpp/ScopeSubmissionService.php` and `tests/Feature/Mpp/HodUpdateTest.php`.
- Generated assets and manifest under `public/build/`. Visual evidence under `docs/mpp-redesign/iteration-2/`. No new libraries.

## Test results

- Production build passed. The previous PHPUnit run passed all 37 MPP feature and unit tests, including the multi-position headcount regression.
- Final Chrome interaction checks passed. Enter opened the mobile drawer, Escape closed it and restored trigger focus. A zero-match HOD search preserved both selected members in the form payload. Editing a membership disabled publication. No page script errors occurred.
- Final mobile checks passed at 390 px. Opening the HOD picker kept the group name and picker within the table viewport. The vacant position identifier moved zero pixels during horizontal scrolling, and its Manage link identified the position. The two affected screens also passed page-width checks at 768 and 1440 px. Their six captures were refreshed.
- Repository-wide result: 72 of 93 passed. Nineteen failures and two errors occurred outside MPP, in authentication, account, profile and example tests.

## Known issues

Historical submission counts may reflect the previous boolean conversion. Historical events were preserved. Physical-device and assistive-technology testing remain unverified.

## Exact next task

None for the approved Planning register iteration.
