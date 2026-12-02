# Phase 2 — Isolated Admin Foundation

Status: implemented, opt-in, not activated on application pages. Date: 2 December 2026.
The user's instruction to continue Phase 2 supersedes the earlier pause for baseline;
the outstanding full authenticated/sanitized baseline remains explicitly unresolved.

## Files and activation

- `resources/css/admin.css`: separate Vite entry importing admin tokens, shell, components.
- `resources/js/admin.js`: optional admin-only accessibility enhancer.
- `resources/views/components/admin/`: layout, shell, sidebar, icon, button, filter,
  panel, table, alert, and progress components.
- `components/layout.blade.php`: one guarded `admin-styles` stack, **after** existing Vite
  assets. The original styles stack and asset order remain.
- `vite.config.js`: two additional entry points; existing entries/dependencies remain.

Only `x-admin.layout` pushes the admin asset stack; the shared layout renders that
stack only for intended admin route names. Existing pages continue using their existing
`x-layout`/`x-app-shell`; nothing opts in implicitly by role or URL.
Route middleware remains the authorization boundary; CSS selection does not replace it.

For the separately authorized Dashboard pilot, activation replaces its outer layout/shell:

```blade
<x-admin.layout :title="$title" subtitle="Review employee profile completion">
    <x-slot:actions>
        <x-admin.button variant="primary">Existing primary action</x-admin.button>
    </x-slot:actions>
    {{-- Existing content, then scoped pilot component changes --}}
</x-admin.layout>
```

Do not wrap the old app shell inside the new shell. Page-specific markup remains
Phase 3/4 work, not a side effect of this foundation. Preserve named slots, all values,
DOM IDs/datasets, Flowbite targets, forms/CSRF and existing URL behavior.

## Component APIs

| Component | Props / slots | Contract |
| --- | --- | --- |
| `admin.layout` | title, subtitle?, fullWidth=false; actions/topbarActions slots | Loads opt-in assets, composes admin shell |
| `admin.shell` | Same layout props/slots | data-app-shell hooks and collapsed/mobile classes preserved |
| `admin.sidebar` | No caller props | Same five destination routes and active route groups, real logo, POST logout + CSRF |
| `admin.icon` | name; SVG attributes | Authored 20px outline vocabulary, 1.75 stroke, aria-hidden |
| `admin.button` | variant=secondary, href?, type=button, disabled=false, loading=false | primary/secondary/ghost/danger; native button or link; forwards attrs |
| `admin.filter` | target, count=0; label slot | Neutral button; Flowbite data-dropdown-toggle + matching aria-controls; caller owns dropdown ID/content |
| `admin.panel` | title?, description?, padded=true; actions/default slots | Header without duplicate page heading; never wraps protected form content |
| `admin.table` | label; default/pagination slots | Caller supplies thead/tbody/th scope and all original columns; local focusable scroll region |
| `admin.alert` | tone=info, title? | success/warning/danger/info; danger role=alert, others role=status |
| `admin.progress` | label, value | Presentation clamp 0–100 and 2-decimal display; never recalculates backend completion |

Input/select/label/error styles are explicit `admin-input`, `admin-select`, `admin-label`,
`admin-field-error` classes. Use native labels and `aria-describedby` on real forms;
existing employee/HR fields must keep their original classes and DOM.

The table's default minimum width is 640px; `admin-table__identity` reserves 160px and
secondary IDs/status stay on one line. Real nine-column Dashboard sizing is Phase 3.
Do not hide columns on small screens; use the local scroll region.

## CSS and behavioral isolation

Every admin selector starts with `.admin-workspace`. Tokens use `--admin-*` locally.
No new `:root`, body/html rule, global reset, `.kanmo-*` override, or employee-form
selector is introduced. The shell's content slot has no font/color/reset rule;
typography is applied only to `admin-chrome` and explicit admin components.

Do not place protected forms inside `admin-chrome`/`admin-panel`, or add admin input
classes to them. For HR edit, only the surrounding shell is eligible for later opt-in.
Its form controls, tabs, progress, sticky save area and inline scripts remain untouched.

Existing sidebar JS still controls state/localStorage and body scroll locking.
The optional new module only enhances `[data-admin-workspace]`: accurate expanded state,
inert mobile-closed navigation/background, keyboard focus containment and return.
It does not modify the old sidebar source, employee logic, Flowbite or Alpine lifecycle.

## Reproducible fixture checks

```powershell
npm run build
php docs/admin-redesign/render-foundation.php
node docs/admin-redesign/check-foundation.cjs
python docs/admin-redesign/discover.py --verify-protected
```

The browser script uses Puppeteer/PostCSS already available in this environment and
the installed current Chrome/Edge. They are not added as application dependencies.
It starts a temporary static server on `127.0.0.1:8766`, only serving synthetic fixture
HTML and public build/image assets, and closes browser/server after checking.
It permits GETs for original font/FilePond assets only outside localhost; no real app
route or mutation endpoint is served. No application DB credentials are loaded from
the project's .env: the renderer uses `fixtures/foundation.env`, disables database
connections and uses in-memory array session/cache.

The gallery is a real Blade component render with clearly labeled synthetic content;
it is not registered in application routes. Generated HTML is in ignored local storage.
Screenshots and report in `phase2/` describe this fixture, not the actual Dashboard.

## Verification result and limits

- Vite build passed; PHP render and JS/PHP syntax checks passed.
- Admin-only selector checks, four protected route asset guards, and legacy layout opt-in
  guard passed.
- Four desktop/laptop/tablet/mobile viewport checks passed: no page overflow, sidebar
  collapse/mobile open/keyboard trap/Escape/focus return, Flowbite dropdown, Inter loaded,
  no JavaScript page errors.
- Compared 436 elements of the real employee form Blade in its initial synthetic state
  at each viewport, old committed CSS versus rebuilt CSS. Resolved standard properties
  match within the configured 1/32px geometry tolerance. In the final run all viewports
  matched without needing that tolerance. Unused custom properties are excluded.
- Existing declaration values of retained global CSS selectors are unchanged. Vite
  regenerated app CSS from current source candidates; removed old utilities are listed
  in `phase2/checks.json`. Source global CSS/JS is unchanged. This check does not certify
  all protected pages/states or claim all generated utility sets are identical.
- 56 protected source hashes match the Phase 1 snapshot.

No full PHPUnit run, authenticated live workflow, save/upload/import/export/PIC mutation,
or HR edit regression was performed. The full baseline and Phase 3 pilot remain separate.
The browser checks use initial form state and synthetic values; do not cite them as
evidence that every step, validation case, document state or submission is unchanged.

## Skill review and screenshot provenance

Impeccable supplied the primary Operate design/craft review; Unslop supplied spacing,
color/type/icon restraint. The latter's material came from Unslop by Damir Sokolovsky
(@heydamir), CC BY 4.0; no skill source is republished in implementation assets.

The fresh finish review requested readable mobile table widths. That fix was applied
and the same screenshot paths were recaptured; the review scored it resolved with no
visible regression. The verdict applies only to the foundation fixture and scored fix.

Screenshots are locally captured browser renders, not generated artwork. Their source
is `fixtures/foundation.blade.php` / protected employee Blade with synthetic values;
viewport, browser version, DB-disabled status, and limitations are in `phase2/checks.json`.
No real employee identity or document is present in these screenshots.
