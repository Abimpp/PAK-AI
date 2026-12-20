---
name: pak-ai-verify
description: >-
  Run automated verification checks for the PAK-AI repository (Laravel 13 backend/web
  and Flutter mobile app) including formatting, static analysis, unit/feature tests,
  web asset builds, and privacy checks. Use before claiming any code change in PAK-AI
  is complete.
---

# PAK-AI Verification Workflow

Always verify real execution outputs before stating that a task is done. Run only the sections relevant to the directories modified in the current task (or run all sections for cross-stack changes).

> **Shell Note (Windows PowerShell 5.1):** Do not use `&&` command chaining. Use `;` and check `$LASTEXITCODE`.

## 1. Backend & Website Verification (`backend/`)

Run when any file inside `backend/` changes:

1. **Code formatting check (Laravel Pint):**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; .\vendor\bin\pint --test; Pop-Location
   ```
   If formatting fails, run `.\vendor\bin\pint` and re-check.

2. **Automated PHP / Laravel tests:**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; php artisan test; Pop-Location
   ```

3. **Frontend web asset build (when Blade, Tailwind CSS, or JS in `backend/resources/` changes):**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; npm run build; Pop-Location
   ```

## 2. Mobile App Verification (`frontend/`)

Run when any file inside `frontend/` changes:

1. **Dart / Flutter static analysis:**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\frontend; flutter analyze; Pop-Location
   ```

2. **Flutter widget & unit tests:**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\frontend; flutter test; Pop-Location
   ```

## 3. Domain Invariant Spot-Checks

When touching core domain logic, explicitly verify via tests or code inspection:
- **Single Unified Role:** No separate cashier role/account split was introduced.
- **Cashflow Integrity:** `cash_transactions.sale_id` remains nullable for manual outflows/non-POS cash entries; POS multi-item totals match sum of `sale_details` minus discount.
- **AI Recommendation Approval Guard:** Auto-generated AI recommendations never exceed **5 pending slots** per restaurant and never auto-activate without explicit Owner approval.
- **Indonesian UI Copy:** All user-facing strings in Blade views and Flutter widgets use natural Bahasa Indonesia and `Rp` formatting.

## 4. Privacy Guardrail Check

Before finishing changes that add seeders, sample data, UI screens, or documentation, verify that no personal developer identity or OS username leaked into tracked workspace files (use persona **Beni** / **Ayam Geprek Mas Beni** instead).

## 5. Evidence Standard

Report exact command results (pass/fail counts and any warnings) in your summary. Never claim tests or builds pass without running them after your final edit.
