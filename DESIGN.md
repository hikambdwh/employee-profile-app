---
name: Kanmo Group Admin/OD Workspace
description: Isolated, opt-in People Operations interface foundation
colors:
  brand: "#f15a24"
  action: "#b73512"
  action-hover: "#922f16"
  canvas: "#f7f8fa"
  surface: "#ffffff"
  surface-muted: "#f2f4f7"
  text: "#182230"
  text-secondary: "#667085"
  border: "#e4e7ec"
  control-border: "#858e9e"
  success: "#15803d"
  warning: "#b45309"
  danger: "#b91c1c"
  selection: "#fff4ed"
  focus: "#b73512"
  overlay: "rgb(24 34 48 / 40%)"
typography:
  title:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 600
    lineHeight: 1.4
  body:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.5
  control:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 500
    lineHeight: 1.5
  label:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1.5
rounded:
  control: "6px"
  panel: "8px"
spacing:
  "1": "4px"
  "2": "8px"
  "3": "12px"
  "4": "16px"
  "5": "20px"
  "6": "24px"
  "8": "32px"
components:
  button-primary:
    backgroundColor: "{colors.action}"
    textColor: "{colors.surface}"
    typography: "{typography.control}"
    rounded: "{rounded.control}"
    padding: "8px 12px"
  button-primary-hover:
    backgroundColor: "{colors.action-hover}"
    textColor: "{colors.surface}"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    typography: "{typography.control}"
    rounded: "{rounded.control}"
    padding: "8px 12px"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "{colors.text}"
    typography: "{typography.control}"
    rounded: "{rounded.control}"
    padding: "8px 12px"
  button-danger:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.danger}"
    typography: "{typography.control}"
    rounded: "{rounded.control}"
    padding: "8px 12px"
  input:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    rounded: "{rounded.control}"
    padding: "8px 12px"
  panel:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    rounded: "{rounded.panel}"
    padding: "16px"
---

# Design System: Kanmo Group Admin/OD Workspace

## Overview

**Creative North Star: "People Operations Workspace"**

This document describes the implemented Phase 2 Admin/OD foundation: restrained
surfaces, readable data, compact controls, and a consistent outline icon vocabulary.
It governs only the new opt-in admin components. No application page has adopted this
foundation yet; the current evidence is a synthetic Blade component gallery.

Existing employee forms, HR form content, login, attendance previews, shared global
styles, backend behavior, and authorization remain outside this design system.
The foundation is a separate entry and component family, rather than a replacement
rulebook for the application's legacy classes.

**Key Characteristics:**

- Neutral canvas and white surfaces with restrained Kanmo accents.
- Inter typography, compact controls, and tabular data numerals.
- Explicit admin component styling with protected form islands.
- Responsive navigation and locally scrolling tables.

## Colors

The palette keeps navigation and surfaces quiet so identity, responsibility, and
completion information can carry the screen.

### Primary

- **Kanmo orange** (`brand`) preserves the supplied identity reference.
- **Kanmo action ink** (`action`, `action-hover`) gives the primary action a darker,
  readable fill and marks active navigation and filter counts.
- **Warm selection wash** (`selection`) identifies the active navigation destination
  and selected table rows without making whole application surfaces orange.

### Neutral

- **Workspace canvas** and **paper surface** (`canvas`, `surface`) separate the page
  ground from navigation, panels, and controls.
- **Quiet raised surface** (`surface-muted`) marks table headings, hover, and disabled fields.
- **Primary ink** and **secondary ink** (`text`, `text-secondary`) establish content and supporting roles.
- **Hairline** (`border`) divides panels and rows; **control edge** (`control-border`)
  gives editable fields and secondary buttons a stronger boundary.
- **Navigation veil** (`overlay`) dims background content when mobile navigation opens.

Success, warning, and danger are semantic text/icon roles. Status labels remain textual;
color does not replace the label. Alerts use neutral surfaces with a semantic icon.

**The Accent Has a Job Rule.** Use Kanmo action ink for primary actions, active
navigation, selected context, and focus; leave ordinary surfaces neutral.

## Typography

Inter is the single interface family, with the system sans fallback stack recorded
above. The foundation uses regular, medium, and semibold emphasis; it has no display
font, decorative mono voice, or heading eyebrow.

- **Title:** one primary heading in the topbar; on screens below 640px it becomes
  compact (1rem) while retaining its role.
- **Body:** shell context, panels, and alert content; supporting prose is limited
  to a comfortable measure (75ch) where the shell supplies a subtitle.
- **Control:** navigation, buttons, inputs, and table body data.
- **Label:** table headings and compact metadata; metadata may use regular weight.
- **Panel title:** body size with semibold weight, so hierarchy stays compact.

Tables, progress values, and filter counts use tabular numerals. Progress formatting
uses two decimal places with Indonesian separators, as implemented by the Blade component.

**The Explicit Typography Rule.** Apply the admin type vocabulary only to admin
chrome and named admin components; the main content slot receives no typography reset.

## Layout

The desktop shell uses a fixed sidebar (248px) with a compact collapsed state (72px).
A sticky topbar establishes a short navigation band (minimum 56px). Content is fluid,
centered up to 1600px, with an optional full-width mode. Desktop gutters are 24px;
below 1024px they become 16px and the sidebar becomes an overlay drawer.

The mobile drawer width is the smaller of 280px and the viewport minus 48px.
The topbar can wrap below 640px, and controls use a larger minimum height (44px)
instead of the desktop minimum (36px). Spacing follows the supplied 4px scale.

Tables have a readable minimum width (640px), an identity column treatment (minimum
160px), nonwrapping ID metadata and status labels, and local horizontal overflow.
Do not squeeze identity into narrow word fragments or hide columns to fit mobile.
Actual pilot tables may require a wider explicit table treatment according to their data.

**The Local Overflow Rule.** A narrow viewport scrolls the data region; the page
shell itself must remain within the viewport.

## Elevation & Depth

Surfaces are flat at rest. Borders and neutral surface steps separate navigation,
toolbar, header, row, and panel. There are no decorative gradients, glass layers,
colored shadows, or hover lifts in the implemented foundation.

The only shadow token is a soft neutral drawer shadow (`0 8px 24px rgb(24 34 48 / 10%)`),
applied to the open mobile sidebar. The background veil is separate from that shadow.

**The Flat Workspace Rule.** Keep ordinary panels and controls flat; elevation
indicates the open navigation layer, rather than decorating every container.

## Shapes

Controls use gently rounded corners; panels are slightly softer. The normative
radius tokens appear in the frontmatter. Borders are one pixel. Outline icons share
a 24-unit viewBox, visible dimensions of 20px, and a consistent rounded stroke (1.75).
Keep the Kanmo logo as the supplied image, rather than recreating it as a glyph.

## Components

### Shell and navigation

`x-admin.layout` accepts `title`, optional `subtitle`, and `fullWidth`, plus `actions`
and `topbarActions` slots. It loads the separate admin assets through the shared
layout's admin-only stack. The shared layout only emits that stack on intended
admin route names. Legacy `x-layout` and `x-app-shell` callers stay on their existing path.

`x-admin.shell` supplies one page heading, a skip link, responsive sidebar, and the
content slot. Existing `data-sidebar-*` contracts and the original sidebar handlers
are retained. The optional admin JS enhances expanded/hidden state, offscreen inert
navigation, mobile focus containment, background inert state, and focus return.

### Buttons and filters

`x-admin.button` accepts `variant` (`primary`, `secondary`, `ghost`, `danger`), `href`,
`type`, `disabled`, and `loading`. Attributes are forwarded so existing behavior hooks
can remain on the real interactive element. Loading disables interaction and provides
a spinner with `aria-busy`; disabled links have no href and expose disabled semantics.

Primary buttons use white text on action ink. Secondary buttons use a neutral surface
and a control edge. Ghost buttons remove that resting border/surface. Danger buttons
use semantic ink and border. All share padding and shape; focus is a visible outline
(2px) with an offset (2px). Color/background/border feedback uses 150ms ease-out.

`x-admin.filter` composes the secondary button, a label, optional selected count, and
chevron. Its `target` supplies the Flowbite dropdown ID contract. It does not replace
the dropdown's content, filtering behavior, or initialization.

### Panels and fields

`x-admin.panel` accepts `title`, `description`, `padded`, and an optional `actions`
slot. Header and body padding share the panel spacing. Use `padded=false` for a table
that already supplies cell padding. Do not wrap protected form contents in an admin
panel, because panel typography intentionally inherits through that component.

Fields opt in through `admin-label`, `admin-input`, `admin-select`, and related
classes. They support visible focus, disabled treatment, placeholder contrast roles,
and `aria-invalid` error borders. Labels and error associations remain the caller's
semantic responsibility; the foundation never restyles a generic input selector.

### Tables and status

`x-admin.table` requires `label`, supplies a keyboard-focusable scroll region and
caption, and accepts a `pagination` slot. The caller preserves column headings,
`scope`, row content, live values, and existing DOM hooks. Cells use compact balanced
padding; numeric columns opt into right alignment. Hover, selected row, header,
and keyboard focus have distinct treatments.

`admin-status` gives short semantic labels a restrained text treatment. Identity
metadata remains visually secondary and unbroken.

### Alerts, progress, and empty states

`x-admin.alert` accepts `tone` (`info`, `success`, `warning`, `danger`) and optional
`title`. Danger uses `role=alert`; the other tones use `role=status`. Dynamic
announcements still require appropriate insertion/update behavior in the consuming page.

`x-admin.progress` requires `label` and `value`, clamps display to 0–100, and provides
a named progressbar with current/minimum/maximum values. It does not redefine the
backend calculation or invent a trend. The fill is a plain semantic bar without a
width animation. Empty-state classes provide concise title and recovery context.

The loading spinner is functional motion (900ms linear rotation). Reduced-motion
rules remove its animation and turn off button/navigation transitions within the
admin scope. Existing global motion rules are not replaced by this foundation.

## Do's and Don'ts

### Do:

- **Do** opt in through the admin layout and explicit admin component classes.
- **Do** preserve source values, labels, DOM contracts, and existing interaction behavior.
- **Do** keep identity, IDs, and status readable while scrolling tables locally on narrow screens.
- **Do** retain visible keyboard focus and textual state labels.
- **Do** keep HR form content and the employee form in their existing styling island.

### Don't:

- **Don't** apply this document to employee forms, login, attendance previews, or legacy global classes.
- **Don't** introduce global resets or generic descendant input/section styling under the admin scope.
- **Don't** add decorative gradients, glass effects, colored shadows, emoji icons, or marketing imagery.
- **Don't** invent completion data, trends, or application claims from the synthetic gallery.
- **Don't** treat the foundation preview as a completed Dashboard pilot or a verified live regression suite.
