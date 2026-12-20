---
name: flutter-ui-anti-slop
description: >-
  Design-engineering and anti-AI-slop guidelines for the PAK-AI Flutter mobile app
  (frontend/). Use when building, redesigning, or polishing Flutter screens, widgets,
  themes, typography, and micro-interactions so the app feels crafted, ergonomic for
  Indonesian UMKM restaurant owners, and visually aligned with PAK-AI's design system.
---

# Flutter UI Anti-Slop Guide (PAK-AI Mobile)

Apply high-craft mobile design engineering to every screen in `frontend/`. Reject generic Material boilerplate and repetitive AI UI tropes.

## 1. Lock the PAK-AI Visual Identity in `ThemeData`

Centralize all colors, text styles, radii, and spacing in a dedicated theme module (never scatter raw hex values across widgets):

- **Mode:** Crisp Light Mode primary (`scaffoldBackgroundColor: Color(0xFFF8FAFC)`).
- **Colors:**
  - Primary (Financial & Action): Emerald Teal `Color(0xFF0F766E)` (pressed `Color(0xFF115E59)`, soft tint `Color(0xFFF0FDFA)`)
  - Secondary (Culinary & Promo CTA): Warm Amber `Color(0xFFF59E0B)` / Terracotta `Color(0xFFEA580C)`
  - AI Accent (Reserved strictly for AI features): Indigo `Color(0xFF6366F1)` with subtle Emerald-to-Indigo highlight and sparkle icon cue
  - Surfaces & Borders: Pure White `Color(0xFFFFFFFF)` cards, subtle 1px border `Color(0xFFE2E8F0)`, avoid heavy muddy drop shadows
  - Typography Neutrals: Primary `Color(0xFF0F172A)`, Secondary `Color(0xFF475569)`
  - Semantics: Success `Color(0xFF16A34A)`, Danger `Color(0xFFDC2626)`, Warning `Color(0xFFD97706)`
- **Typography:** `Plus Jakarta Sans` throughout. Always apply `fontFeatures: [FontFeature.tabularFigures()]` on every Rupiah figure, KPI metric, cart subtotal, and quantity counter so numbers never jitter when updated.
- **Corner Radii:** `12`–`16` for cards and sheets, `10`–`12` for buttons and inputs, full pill for status badges.

## 2. Anti-AI-Slop Rules for Flutter Layouts

- **No Card-Inside-Card Nesting:** Do not wrap every list row in an elevated card inside another card. Use clean whitespace, subtle `1px` `#E2E8F0` dividers, and surface contrast (`#F8FAFC` canvas vs `#FFFFFF` grouped containers).
- **No Gratuitous Purple/Rainbow Gradients:** Keep 90% of the UI calm, legible, and high-contrast. Use the Indigo AI accent exclusively for AI recommendations, AI chatbot entries, and smart insight badges.
- **No Generic Material Defaults:** Replace stock `Colors.deepPurple` seed themes, harsh default `AppBar` elevation, and raw `AlertDialog` walls of text with tailored bottom sheets (`showModalBottomSheet` with drag handle & rounded top corners) and focused hierarchy.
- **Real UMKM Content Only:** Every label, empty state, error message, and sample item must be natural **Bahasa Indonesia** (`Rp 22.000`, `Ayam Geprek Original`, `Stok Menipis`, `Setujui Promo`) using persona **Beni — Ayam Geprek Mas Beni** for any mock/preview state. Never ship English UI text or placeholder lorem ipsum.

## 3. Solo Owner-Cashier Mobile Ergonomics

The Owner runs the cashier directly on mobile during busy restaurant hours:
- **Thumb-Zone Priority:** Place primary actions (checkout CTA, `+ Tambah`, cart summary bar, main bottom navigation) in the lower third of the screen.
- **Generous Touch Targets:** Enforce minimum `48x48` logical pixel tap targets on menu cards, quantity `+/-` steppers, and approval toggles.
- **Fast POS Feedback:** Adding an item to the cart should feel instantaneous—update sticky cart bar badge/total immediately with subtle haptic feedback (`HapticFeedback.lightImpact()`) and smooth count transition.
- **Approval Clarity (Max 5 AI Slots):** Show pending AI recommendation quota clearly (e.g., `4 / 5 Slot Pending`) with unmistakable primary `Setujui` and secondary `Tolak` actions.

## 4. Crafted Motion & Micro-Interactions

- **Snappy & Interruptible:** Keep UI transitions between `150ms` and `250ms` using `Curves.easeOutCubic` (or `Curves.easeInOutCubic` for layout shifts). Avoid sluggish `500ms+` bounces on utility screens.
- **Zero Layout Shift:** Reserve explicit space for asynchronous values, KPI cards, and badges. Use lightweight skeleton placeholders matching the exact final layout geometry instead of centered `CircularProgressIndicator` jumps.
- **Meaningful State Transitions:** Use `AnimatedSwitcher` for numeric counters/tab views and `AnimatedSize` for expandable recipe or recommendation details.

## 5. Layout Robustness Checklist

Before considering a Flutter screen complete:
- Wrap root content properly with `SafeArea` and keyboard-aware scroll views (`SingleChildScrollView` / `CustomScrollView`) so bottom sheets and forms never overflow when the keyboard opens.
- Guard all text inside `Row`s with `Expanded` or `Flexible` + `TextOverflow.ellipsis` to prevent `RenderFlex overflowed` errors on narrow (`360dp`) screens and larger text scale factors.
- Run `flutter analyze` and `flutter test` via `pak-ai-verify`.
