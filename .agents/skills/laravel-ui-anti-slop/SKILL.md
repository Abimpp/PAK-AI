---
name: laravel-ui-anti-slop
description: >-
  Design-engineering and anti-AI-slop guidelines for the SERBAI Laravel 13 website
  (Blade + Tailwind CSS v4 in backend/). Use alongside impeccable and
  tailwindcss-development when building, redesigning, or polishing Blade layouts,
  reusable components, Tailwind tokens, tables, POS screens, modals, and web
  micro-interactions for SERBAI.
---

# Laravel Blade + Tailwind UI Anti-Slop Guide (SERBAI Web)

Apply disciplined web design engineering to every Blade view and Tailwind CSS v4 style inside `backend/resources/`. Pair this skill with `impeccable` (for visual critique/polish) and `tailwindcss-development` (for Tailwind v4 syntax).

## 1. Lock SERBAI Design Tokens in Tailwind CSS v4 (`@theme`)

Define semantic design tokens once inside `backend/resources/css/app.css` using Tailwind CSS v4 `@theme` instead of scattering arbitrary hex classes (`bg-[#0F766E]`) across every Blade template:

- **Typography:** Replace default `Instrument Sans` with `'Plus Jakarta Sans'` in `--font-sans`. Enforce `tabular-nums` on every Rupiah amount, KPI metric, table numeric column, and POS subtotal so figures align cleanly and never jitter.
- **Color Palette (Light Mode Primary):**
  - Primary (Financial & Growth): Emerald Teal `#0F766E` (hover `#115E59`, soft pill tint `#F0FDFA`)
  - Secondary (Culinary & Promo CTA): Warm Amber `#F59E0B` / Terracotta `#EA580C`
  - AI Accent (Strictly for AI features): Indigo `#6366F1` (subtle `#0F766E` → `#6366F1` gradient with sparkle icon cue)
  - Surfaces & Hairline Borders: Canvas `#F8FAFC`, Pure White cards `#FFFFFF`, Crisp 1px borders `#E2E8F0`
  - Text Neutrals: Primary `#0F172A`, Secondary `#475569`
  - Semantic States: Success `#16A34A`, Danger `#DC2626`, Warning `#D97706`
- **Radii & Elevation:** `rounded-xl` / `rounded-2xl` for cards and drawers, `rounded-lg` for buttons/inputs, `rounded-full` for status pills. Prefer crisp `1px` borders (`border-slate-200`) and subtle elevation (`shadow-xs`) over heavy blurry shadows.

## 2. Reusable Blade Component Architecture (Zero Copy-Paste Shell)

Keep layout chrome and repeated UI patterns modular under `backend/resources/views/components/` so all 11+ pages stay 100% visually consistent:

- **App Shell (`<x-layouts.app>`):** Single fixed left sidebar (`248px–256px` desktop with clear text labels + explicit `Keluar` logout button above the Owner profile card, collapsible drawer only on tablet/mobile) + top header bar (`68px`) with unified `Owner` profile card (**Beni — Ayam Geprek Mas Beni** for sample data) and `+ Buka Kasir` primary CTA (hide `+ Buka Kasir` while already on `/pos`). The full left sidebar MUST be **100% identical across ALL authenticated desktop pages including Kasir (POS)** — never auto-collapse to icon-only on desktop POS. Never duplicate sidebar/header markup inside individual page views.
- **Core Primitives:** Extract shared Blade components early (e.g., `<x-kpi-card>`, `<x-card>`, `<x-status-badge>`, `<x-ai-badge>`, `<x-empty-state>`, `<x-modal>`).
- **Clean Blade Hygiene:** Avoid inline `style="..."` hacks, deeply nested `@if`/`@foreach` markup tangles, or raw unformatted numbers (`Rp {{ number_format($amount, 0, ',', '.') }}` via a dedicated Blade/helper formatter).

## 3. Anti-AI-Slop Rules for Web Surfaces

- **No Card-Inside-Card Nesting:** Do not stack bordered cards inside other bordered cards inside list rows. Separate grouped rows with `divide-y divide-slate-200` and generous whitespace (`p-5`–`p-6`, `gap-6`).
- **Restraint on AI Accent:** Keep 90% of the workspace calm, airy, and readable. Reserve Indigo `#6366F1` and sparkle cues strictly for AI Assistant recommendations, AI Chatbot, and smart insight callouts—never use random purple gradients on POS or Ledger pages.
- **Scannable Tables & Data Density:** Right-align currency and numeric columns (`text-right tabular-nums`), keep action buttons uncluttered, provide crisp hover rows (`hover:bg-slate-50/80`), and wrap wide tables in `overflow-x-auto` so nothing breaks horizontal layout.
- **Domain-Accurate UMKM Copy (100% Bahasa Indonesia):** Every navigation link, button, modal, empty state, validation message, and dummy item must use natural Bahasa Indonesia (`Total Penjualan`, `Kas Masuk`, `Stok Menipis`, `Setujui Promo`, `Rp 22.000`). Never leave English UI strings, generic "Lorem ipsum", or separate cashier role filters.
- **Single Unified Role (`Owner`) & Max 5 AI Approval Slots:** In Cashflow tables show `Sumber` (`Kasir Otomatis` vs `Input Manual`), never a separate cashier staff column. In AI Recommendations clearly display pending quota (`X / 5 Slot Pending`) with unambiguous `Setujui` and `Tolak` buttons.
- **Factual Public Pages:** On public Landing, Login, and Register screens, NEVER place fake user/profit metrics, fake partner logos/testimonials, or the synthetic demo persona (`Ayam Geprek Mas Beni` / `Beni`). Showcase only actual product capabilities and honest comparisons.
- **Simple POS QRIS & OTP Password Rule:** Keep POS checkout payment toggles crisp single-line **`Tunai`** | **`QRIS`** with a concise line **`Jenis QRIS: QRIS Mandiri · Atur`** (or **`QRIS Otomatis`**) — no `EMVCo`/`Midtrans` jargon on POS buttons. On `Login` include **`Lupa kata sandi?`** (Email OTP); on `Settings` remove direct password-change inputs and route password changes through the Login OTP flow.

## 4. Crafted Web Micro-Interactions & Ergonomics

Bring crisp, tactile web craft without heavy SPA frameworks:

- **Snappy Transitions:** Use short, decisive CSS transitions (`duration-150` to `duration-200`, `ease-out`) on interactive controls, hover/active states (`active:scale-[0.98]` on primary/POS menu buttons), drawers, and tabs. Respect `motion-reduce:transition-none`.
- **Keyboard & Focus Craft:** Every clickable button, link, tab, and form input must have clear `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700` rings and proper semantic HTML (`<button type="button">`, `<label for="...">`, native `<dialog>` or accessible modals).
- **Zero Layout Shift:** Reserve explicit heights/aspect ratios for chart containers, product thumbnails, and async badges so content never jumps while loading.
- **Fast POS Interaction:** On desktop `Kasir (POS)`, keep the menu grid scrollable independently from the sticky right-hand order cart summary (`grid-cols-1 lg:grid-cols-12`) so Owner can tap multiple items and hit checkout without scrolling back up.

## 5. Verification Before Completing Web UI Work

1. Run `npm run build` inside `backend/` to verify Tailwind CSS v4 + Vite compiles cleanly with zero errors.
2. Inspect the rendered page across desktop (`1440px`) and smaller viewports, fixing any alignment, contrast, or overflow issues before moving to the next screen.
3. Run `deslop` and `SERBAI-verify` (`pint --test`, `php artisan test`, `npm run build`, privacy check).
