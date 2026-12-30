---
name: "KasKelas Fintech Messenger"
description: "A minimalist, mobile-first Indonesian fintech and group messaging design system pairing soft neutral surfaces with emerald financial indicators."
---

## Overview

KasKelas bridges everyday group messaging (inspired by WhatsApp and Telegram) with transparent class financial management for Indonesian high school students (SMA/SMK) and student treasurers (Bendahara). The visual language is calm, trustworthy, and practical: layered charcoal surfaces (`#111827` canvas, `#1F2937` cards, `#273449` elevated surfaces, `#182334` inputs) with subtle `#374151` borders, emerald green accents (`#10B981` / `#34D399`) reserved for positive financial indicators and primary actions, and clear typographic hierarchy with tabular numerals for Indonesian Rupiah (`Rp`) amounts.

### Do's and Don'ts
- **Do** keep group chat visually distinct from financial ledgers, with clean message bubbles, date separators, and unobtrusive timestamps.
- **Do** use `tabular-nums` on all currency values (`Rp`), timestamps, and payment counts.
- **Do** pair every privacy-restricted item with a clear lock icon and label (`Hanya Admin` or `Pribadi`).
- **Don't** use pure black (`#000000`) backgrounds, excessive gradients, glowing effects, glassmorphism blurs, oversized display headings, or neon multi-color palettes.
- **Don't** crowd a single screen with too many cards or dense navigation; keep mobile bottom navigation to 3–4 items.

## Colors

The default dark-mode palette anchors on a deep slate-charcoal background (`#111827`), secondary surface (`#151F2E`), card surface (`#1F2937`), elevated surface (`#273449`), and input surface (`#182334`) with `#374151` hairline borders, paired with emerald (`#10B981` primary, `#059669` hover, `#34D399` income indicator) and muted crimson (`#F87171`) for expenses and alerts.

```yaml
colors:
  success: "#10B981"
  on-success: "#042F22"
  warning: "#FBBF24"
  on-warning: "#422006"
  light:
    primary: "#006948"
    on-primary: "#FFFFFF"
    primary-container: "#00855D"
    on-primary-container: "#F5FFF7"
    secondary: "#3E6753"
    on-secondary: "#FFFFFF"
    secondary-container: "#C0EDD3"
    on-secondary-container: "#446D58"
    tertiary: "#9B3E3B"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#BA5551"
    on-tertiary-container: "#FFFBFF"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F8F9FF"
    on-background: "#0B1C30"
    surface: "#F8F9FF"
    surface-dim: "#CBDBF5"
    surface-bright: "#F8F9FF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#EFF4FF"
    surface-container: "#E5EEFF"
    surface-container-high: "#DCE9FF"
    surface-container-highest: "#D3E4FE"
    on-surface: "#0B1C30"
    surface-variant: "#D8E6DC"
    on-surface-variant: "#3D4A42"
    outline: "#6D7A72"
    outline-variant: "#BCCAC0"
    inverse-surface: "#213145"
    inverse-on-surface: "#EAF1FF"
    inverse-primary: "#68DBA9"
  dark:
    primary: "#10B981"
    on-primary: "#042F22"
    primary-container: "#059669"
    on-primary-container: "#1B1C1C"
    secondary: "#34D399"
    on-secondary: "#042F22"
    secondary-container: "#064E3B"
    on-secondary-container: "#6EE7B7"
    tertiary: "#60A5FA"
    on-tertiary: "#0F172A"
    tertiary-container: "#1E3A5F"
    on-tertiary-container: "#DBEAFE"
    error: "#F87171"
    on-error: "#450A0A"
    error-container: "#3B181E"
    on-error-container: "#FCA5A5"
    background: "#111827"
    on-background: "#F3F4F6"
    surface: "#111827"
    surface-dim: "#151F2E"
    surface-bright: "#273449"
    surface-container-lowest: "#1F2937"
    surface-container-low: "#182334"
    surface-container: "#273449"
    surface-container-high: "#273449"
    surface-container-highest: "#334155"
    on-surface: "#F3F4F6"
    surface-variant: "#151F2E"
    on-surface-variant: "#9CA3AF"
    outline: "#6B7280"
    outline-variant: "#374151"
    inverse-surface: "#F3F4F6"
    inverse-on-surface: "#111827"
    inverse-primary: "#059669"
```

## Typography

**Red Hat Display** leads headings and prominent balance figures with clean geometric structure. **Radio Canada Big** handles chat messages, form labels, and transaction lists for high legibility on mobile viewports. **Spline Sans Mono** is used for OTP digits, group invitation codes, and reference IDs.

```yaml
typography:
  display-lg:
    fontFamily: "Red Hat Display"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 42px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Red Hat Display"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.4px
  headline-lg:
    fontFamily: "Red Hat Display"
    fontSize: 26px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.3px
  headline-md:
    fontFamily: "Red Hat Display"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.2px
  title-lg:
    fontFamily: "Red Hat Display"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Radio Canada Big"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  title-sm:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Radio Canada Big"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Radio Canada Big"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 14px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "Spline Sans Mono"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0.5px
```

## Layout & Spacing

Mobile-first single-column fluid layout (`390px` base viewport) with `16px` horizontal page padding and a strict `4px`/`8px` spacing scale. On desktop (`1024px+`), the navigation shell transitions from a fixed bottom tab bar to a clean left sidebar while preserving the same card and list proportions.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 12px
  gutter-lg: 16px
  gutter-xl: 24px
  section: 32px
  page-margin: 16px
```

## Elevation & Depth

Hierarchy relies on tonal surface contrast (`surface` `#F8F9FF` vs `surface-container-lowest` `#FFFFFF`) paired with crisp `1px` hairline borders (`outline-variant` at subtle opacity) and very soft ambient shadows (`0 1px 2px rgba(11, 28, 48, 0.04)`). Heavy drop shadows and glassmorphism blurs are avoided.

## Shapes

Modern rounded cards (`16px`), tactile inputs and buttons (`12px`), and pill-shaped filter chips and status badges (`9999px`). Chat bubbles use `16px` corners with a tighter `4px` corner on the sender's trailing edge.

```yaml
rounded:
  sm: 8px
  DEFAULT: 12px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

State transitions are fast and crisp (`120ms` ease-out for button taps, tab switches, and filter chips; `220ms` cubic-bezier decelerate for sheets and drawers). Nothing loops or animates purely for decoration.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Friendly, clear, and trustworthy Indonesian (`Bahasa Indonesia`) suited to SMA/SMK students—neither overly bureaucratic nor slangy.
- **Capitalisation:** Sentence case for headings, labels, and chat prompts; clear verb-first labels on primary buttons (`Lanjutkan`, `Buat Grup`, `Catat Transaksi`, `Bayar Iuran`).
- **Terminology:** Use `Grup` (not `Kelas` alone), `Kas` / `Saldo Grup`, `Iuran` (contributions), `Bendahara` / `Admin`, `Anggota` (members).
- **Numbers & dates:** Indonesian Rupiah formatted with dots (`Rp 1.450.000`, `Rp 10.000`), 24-hour timestamps (`14.30`), and short Indonesian dates (`16 Des 2026`, `Hari ini`, `Kemarin`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Tabs** → `@components/tabs.html` — `tabs-horizontal`, `tabs-with-icon`
