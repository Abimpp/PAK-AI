---
description: Project-wide architecture, domain rules, design system, and engineering workflow for SERBAI.
---

# SERBAI — Project Guidelines

**SERBAI** (**Sistem Informasi Restoran Berbasis AI**) is an intelligent Point of Sale (POS), cashflow management, and AI business assistant platform built for Indonesian restaurant SMEs (UMKM Restoran) for an IT Software Development competition.

## 1. Repository & Tech Stack Architecture

- **`backend/`** — **Laravel 13** (PHP 8.5, Laravel Pint, PHPUnit, Tailwind CSS v4, Vite 8).
  - Serves **both** the **Website Application** (Laravel Blade + Tailwind CSS v4) and the **REST API** consumed by the mobile app.
  - Follow the generated Laravel Boost guidelines in `backend/AGENTS.md` when editing backend/web code.
- **`frontend/`** — **Flutter 3.50** (Dart 3.14, `flutter_lints`).
  - Serves the **Mobile Application (Android/iOS)** for restaurant owners.
- **`docs/`** — Product planning, database architecture, and UI design prompts (see `docs/erd.md` as the target database schema / Single Source of Truth, and `docs/figma-prompt-website.md`).

## 2. Core Domain & Scope Rules

- **Multi-UMKM Platform:** Designed for broad public SME adoption. All features are uniform across restaurant owners, while menus, categories, recipes, ingredients, transactions, and AI insights are dynamically scoped per restaurant (`restaurant_id`).
- **Single Unified Role (`Owner`):** Owner and Cashier capabilities are merged into a single `Owner` role because small UMKM restaurant owners act as cashiers themselves. Do **not** split separate cashier accounts, cashier filters, or staff operator columns unless explicitly requested later.
- **Two Core Feature Pillars:**
  1. **Digitalisasi Kasir (POS), Arus Kas & Inventori:**
     - Multi-item cashier sales (`sales` + `sale_details`) with totals, discounts, paid/change amounts, and transaction history.
     - Cash-in and cash-out ledger (`cash_transactions`, with `sale_id` **nullable** for manual cash outflows/non-POS entries).
     - Products, categories, recipe BOM (`recipes`), ingredients, stock thresholds, and price history (`ingredient_price_history`) for COGS/HPP and margin tracking.
  2. **Asisten AI:**
     - **Rekomendasi Alternatif Bahan Baku:** Suggests cost-effective substitute ingredients when prices spike or stock runs low.
     - **Rekomendasi Strategi Penjualan:** Helps achieve profit targets, menu bundling ideas, and pricing strategies such as decoy products.
     - **AI Chatbot (`chat_sessions`, `chat_messages`):** Answers owner questions about product performance (e.g., best seller / worst seller this month) using real transaction data.
     - **Auto-Generate Rekomendasi Bundling dengan Approval:** AI can automatically generate promo/bundling proposals capped at a **maximum of 5 pending recommendations** (`ai_recommendations`). Proposals are **never auto-activated**—they require explicit Owner approval before becoming official promos (`promotions` + `promotion_details`).
- **Public Pages Factual Integrity (Landing Page, Login, Register):** Public-facing screens MUST present only factual, actual SERBAI product capabilities and an honest comparison against legacy POS & generic AI chatbots. NEVER invent fake user counts (e.g. "1.200+ restoran aktif"), fake profit gain claims, fake testimonials/partner logos, or display the synthetic demo restaurant name ("Ayam Geprek Mas Beni" / "Beni") on public marketing/auth pages. Keep the synthetic demo persona strictly inside logged-in application screens.

## 3. Privacy & Sample Data Rules (STRICT)

- **Never** include the developer's personal name, email, or OS username in any file, seeder, mock data, screenshot prompt, test, or documentation.
- Always use the approved sample persona:
  - Owner Name: **Beni**
  - Restaurant Name: **Ayam Geprek Mas Beni**
  - Realistic Indonesian restaurant menu items, ingredients, and Indonesian Rupiah (`Rp`) prices.

## 4. Language & Visual Design System

- **UI Language:** **100% natural Bahasa Indonesia** for all user-facing labels, buttons, empty states, validation messages, and sample data (with Rupiah formatting like `Rp 22.000`). Keep source code identifiers, git commits, and brief technical comments in English.
- **Visual Identity (Consistent across Web Blade+Tailwind & Mobile Flutter):**
  - Aesthetic: Clean, airy Light Mode modern SaaS with a warm Indonesian culinary touch.
  - Primary (Financial & Growth): Emerald Teal `#0F766E` (hover `#115E59`, soft tint `#F0FDFA`)
  - Secondary (Culinary & Promo CTA): Warm Amber `#F59E0B` / Terracotta `#EA580C`
  - AI Accent (Strictly for AI features): Indigo `#6366F1` (subtle gradient `#0F766E` to `#6366F1` with sparkle cue)
  - Surfaces & Neutrals: Canvas `#F8FAFC`, Card `#FFFFFF`, Border `#E2E8F0`, Primary Text `#0F172A`, Secondary Text `#475569`
  - Semantic: Success `#16A34A`, Danger `#DC2626`, Warning `#D97706`
  - Typography: `Plus Jakarta Sans` with **tabular numerals** for all currency figures and KPI numbers.
- **Consistent Full Desktop Navigation (STRICT):** On desktop viewports (≥1280px), ALL authenticated app screens—including Kasir (POS)—MUST share the exact same full left sidebar (248px–256px) with clear text labels AND an explicit `Keluar` (Logout) button above the Owner profile card. NEVER auto-collapse the sidebar to icon-only specifically on the POS screen, and hide the redundant "+ Buka Kasir" header CTA while already on /pos.
- **Simple QRIS Labels in POS (Progressive Disclosure):** On Kasir (POS), payment buttons MUST stay crisp single-line **`Tunai`** and **`QRIS`** (never put `EMVCo`/`Midtrans` protocol jargon on checkout buttons). Right underneath when QRIS is active/configured, show a single concise status line: **`Jenis QRIS: QRIS Mandiri · Atur`** or **`Jenis QRIS: QRIS Otomatis · Atur`** (pair: **`QRIS Mandiri`** ↔ **`QRIS Otomatis`**).
- **Password Change via OTP Email Flow:** `Login` includes a **`Lupa kata sandi?`** link leading to Email OTP reset. In `Pengaturan`, **remove the direct password-change form** and direct Owner to **`Keluar & Reset via Lupa Kata Sandi`** through the Login screen OTP flow.

## 5. Quality, UI & Verification Skills

Use the project skills in `.agents/skills/` proactively with strict two-zone boundaries so skills complement each other without conflicts:
- **Before implementing major features:** Use `/grill-me` to clarify edge cases and domain rules.
- **Zone 1 — Operational Web UI (`backend/` Blade + Tailwind: Dashboard, POS, Transactions, Cashflow, Products, Ingredients, Promotions, AI Assistant, Chatbot, Settings, Auth):** Use `impeccable` (`Operate` mode), `laravel-ui-anti-slop`, `tailwindcss-development`, and `ui-ux-pro-max` (`--stack laravel` / `--stack html-tailwind` for UX patterns, tables, forms, Chart.js, and WCAG checks), paired with `emil-design-eng`, `choreograph`, and `improve-animations` (snappy, purposeful micro-interactions, easing physics, and frequency-gated motion — never slowing down POS/cashier actions).
- **Zone 2 — Public Landing Page (`/`):** Use `motionsites-web-builder`, `cinematic-scroll-websites`, `walk-in`, and `3d-website-builder` (strictly scoped to public landing/marketing pages — never apply heavy scroll/3D marketing patterns to internal POS/ledger screens), paired with `gsap-core`, `gsap-timeline`, `gsap-scrolltrigger`, and `gsap-performance` (Vanilla JS + Vite 60fps scroll/timeline engine with `gsap.matchMedia()` for `prefers-reduced-motion`).
- **Live UI Audit & Visual QA (Cross-Zone):** Use `designlang` CLI (`npx designlang slop <url>`, `score`, `check`), `break-ui` (worst-case Indonesian text, Rupiah, and empty-state stress testing), `chrome-devtools` MCP, `stitch_StitchMCP`, Figma plugin (optional handoff/export), and Mobbin (when connected with an eligible plan).
- **Mobile UI (Flutter in `frontend/`):** Use the `flutter-ui-anti-slop` skill alongside built-in Flutter skills (`flutter-apply-architecture-best-practices`, `flutter-build-responsive-layout`).
- **After implementing changes:** Run the `deslop` skill to remove unnecessary comments/wrappers/boilerplate, and run `serbai-verify` to prove everything passes before reporting completion.
- **Periodic architecture health:** Use `improve-codebase-architecture` and `thermo-nuclear-code-quality-review` as modules grow.
