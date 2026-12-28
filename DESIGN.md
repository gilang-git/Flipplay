---
version: alpha
name: FlipPlay
description: "Pop culture editorial catalog for digital entertainment"
colors:
  primary: "#24211E"
  on-primary: "#FFFCF6"
  secondary: "#625B54"
  on-secondary: "#FFFCF6"
  tertiary: "#B83226"
  tertiary-hover: "#8F261E"
  on-tertiary: "#FFFFFF"
  background: "#F4F0E7"
  on-background: "#24211E"
  surface: "#FFFCF6"
  on-surface: "#24211E"
  surface-raised: "#EEE8DC"
  on-surface-raised: "#24211E"
  surface-skeleton: "#E4DDD1"
  border: "#D8D0C5"
  border-strong: "#9C8F80"
  ring: "#A62820"
  success: "#17613C"
  on-success: "#FFFFFF"
  success-bg: "#E7F1E9"
  success-border: "#A8C9AD"
  error: "#A5281B"
  on-error: "#FFFFFF"
  error-bg: "#F8E9E4"
  error-border: "#D9B8AD"
typography:
  display:
    fontFamily: "Iowan Old Style, Baskerville, Georgia, serif"
    fontSize: 3.5rem
    fontWeight: 700
    lineHeight: 1.02
    letterSpacing: "-0.045em"
  heading:
    fontFamily: "Iowan Old Style, Baskerville, Georgia, serif"
    fontSize: 2rem
    fontWeight: 700
    lineHeight: 1.12
    letterSpacing: "-0.025em"
  body:
    fontFamily: "-apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: 1rem
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "-apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: 0.875rem
    fontWeight: 600
    lineHeight: 1.4
rounded:
  sm: 4px
  md: 8px
  lg: 14px
spacing:
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 40px
  section: 72px
components:
  button-primary:
    backgroundColor: "{colors.tertiary}"
    textColor: "{colors.on-tertiary}"
    rounded: "{rounded.md}"
    padding: 14px
  button-primary-hover:
    backgroundColor: "{colors.tertiary-hover}"
    textColor: "{colors.on-tertiary}"
  input:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.on-surface}"
    rounded: "{rounded.md}"
    padding: 14px
  card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.on-surface}"
    rounded: "{rounded.lg}"
    padding: 24px
  raised-surface:
    backgroundColor: "{colors.surface-raised}"
    textColor: "{colors.on-surface-raised}"
  loading-placeholder:
    backgroundColor: "{colors.surface-skeleton}"
    textColor: "{colors.on-surface}"
  success-message:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.success}"
  error-message:
    backgroundColor: "{colors.error-bg}"
    textColor: "{colors.error}"
---

## Overview

A public catalog for people browsing films and series, with a Creator Studio for maintaining media entries. The direction is pop culture editorial: tactile, clear, and curious. The catalog should feel like a small entertainment magazine rather than a generic SaaS dashboard. ENERGY 2 / RHYTHM 3 / MOTION 1.

## Signature Element

A narrow vermilion index mark and oversized editorial title frame the media catalog, borrowing the visual language of printed culture guides while leaving cover artwork as the main color source.

## Colors

Ivory (#F4F0E7) is the page ground, warm enough to distinguish the catalog from an admin template. Ink (#24211E) carries headings and primary controls. Vermilion (#B83226) marks the single important action and editorial index. White paper (#FFFCF6) separates reading and form surfaces. Muted ink (#625B54) supports secondary copy. Keep the active palette to ink, ivory, paper, and vermilion; semantic green and red are reserved for feedback. Maintain WCAG AA contrast for normal text and 3:1 for large text.

## Typography

Use Iowan Old Style, Baskerville, or Georgia for display and section headings because the editorial serif gives the catalog a recognizable magazine voice. Use the system sans stack for body copy, navigation, controls, and dense creator data so scanning and form entry stay quick. Body copy is at least 16px. Display headings use tight tracking and short line lengths; never use uppercase tracked labels as decoration.

## Layout

Use a 72rem maximum content width and an 8px base spacing rhythm. The hero is an offset editorial lead, followed by a restrained explanatory block and the dense catalog controls. Studio uses a two-column form and list at wide widths and one column on narrow screens. Auth screens keep a readable form column with an editorial heading. At 768px and below, navigation and grids collapse without horizontal scrolling; controls remain at least 44px tall.

## Elevation & Depth

Use borders to define paper surfaces. Reserve one subtle shadow for the sticky header only when needed. Cards do not float; artwork and spacing separate catalog entries. No blur or glow surfaces.

## Shapes

Use 4px, 8px, and 14px radii for nested controls, buttons, and larger paper panels. Avoid pill-shaped controls. Uploaded thumbnails reserve a 16:9 frame to match the Creator Studio preview.

## Components

Buttons, links, fields, and navigation use native semantics with visible focus rings. Primary buttons use vermilion, secondary buttons use paper with ink borders, and destructive actions use semantic red. Inputs have visible labels, clear invalid states, and 44px minimum height. Catalog loading, empty, and error states use the same paper surfaces and text hierarchy as loaded content. Card titles and metadata wrap without overflow. Every disabled action has a distinct disabled treatment. “Catatan redaksi” labels the actual editorial note panel, and the menu glyph appears only as the mobile navigation control.

## Motion & Interaction

ENERGY 2 / RHYTHM 3 / MOTION 1. Motion is limited to short hover, focus, and press feedback that confirms a control's state. No scroll choreography, auto-playing movement, or decorative entrance animations. All non-essential transitions are disabled under prefers-reduced-motion.

## Do's and Don'ts

Do use asymmetry for the editorial lead and a clear, compact grid for peer catalog entries. Let actual cover art provide color variation. Do use the vermilion accent only for the main action, active navigation, and small index marks. Do not add fabricated content, statistics, testimonials, feature claims, or decorative icons. Avoid gradients, capsule badges, uniform card mosaics outside the actual catalog, and repeated eyebrow-title-description stacks. Navigation must point to existing routes.

## Accessibility Constraints & Accepted Debt

Preserve keyboard order, visible focus, native control behavior, text alternatives for artwork, and WCAG AA color contrast. Keep image dimensions stable and support reduced motion. Existing server-rendered catalog data and current API behavior remain authoritative. If the catalog only contains film and series entries, avoid copy promising other formats until backend support exists.

## Research Log

- Existing FlipPlay screens: retained product name and real routes, replaced the generic navy and cyan visual treatment with an approved pop culture editorial direction.
- Local design references: checked palette, font, and UX rows for landing pages; used a warm paper ground, a distinctive but system-backed display stack, stable loading layout, one primary action, and reduced motion.
- External visual references: not used, to keep the direction specific to FlipPlay rather than copying another service.
