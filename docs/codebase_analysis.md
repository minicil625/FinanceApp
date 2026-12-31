# FinanceApp (FillUp) — Full Codebase Analysis & Expansion Roadmap

## 1. Architecture Snapshot

FinanceApp is a compact **Laravel 12** (PHP 8.2+) monolith using Blade views, Tailwind CSS, Eloquent ORM, custom session middleware, bilingual EN/ID localization, and a multi-fallback AI/OCR receipt parser.

```mermaid
flowchart LR
    U["Browser / Mobile"] --> MW["LocaleMiddleware + CheckSession"]
    MW --> AC["AuthController"]
    MW --> HC["HomeController"]
    MW --> EC["ExpenseController"]
    MW --> PC["ProfileController"]
    EC --> RPS["ReceiptParserService"]
    RPS --> AI["Groq / Together / Tesseract"]
    HC --> DB[("users & expenses")]
    EC --> DB
    PC --> DB
```

**What works well today:**
- Clean separation of concerns across controllers, models (`scopeForMonth`, `scopeByCategory`), and [`ReceiptParserService`](../app/Services/ReceiptParserService.php).
- Practical Indonesian context out of the box (IDR `Rp` formatting, EN/ID switching, Indonesian merchant/keyword tuning in receipt parsing).
- Good baseline ownership checks (`$expense->user_id != session('user_id')`) on edit, update, and delete.

---

## 2. Critical Bugs & Security Findings

> [!CAUTION]
> Fix the top 3 items before deploying FinanceApp publicly on the internet.

| Severity | Issue | Location | Recommended Fix |
| :--- | :--- | :--- | :--- |
| **Critical** | **Path traversal & arbitrary file move via `temp_receipt_path`**: User-controlled `temp_receipt_path` is concatenated directly into `storage_path('app/public/' . $tempPath)` and passed to `rename()`, allowing `../` traversal to expose internal files under `public/storage/receipts/` or hijack other users' uploads. | [`ExpenseController.php`](../app/Http/Controllers/ExpenseController.php#L136-L153) | Store the generated temp path in the user's session (not a hidden form field), or strictly enforce `str_starts_with($tempPath, 'temp_receipts/')` with `basename()` validation. |
| **High** | **Unrestricted file uploads & public receipt exposure**: `store()` and `update()` validate `receipt` as `'nullable|file|max:10240'` with no `mimes` check (allowing `.html`/`.svg` XSS files). Receipts are also stored on the `public` disk without auth, and old/temp receipt files are never deleted on update/delete. | [`ExpenseController.php`](../app/Http/Controllers/ExpenseController.php#L128), [`L187`](../app/Http/Controllers/ExpenseController.php#L187), [`L207`](../app/Http/Controllers/ExpenseController.php#L207) | Enforce `mimes:jpg,jpeg,png,pdf`, move receipts to the `local` (private) disk served via an authorized controller route, and delete old files via `Storage::delete()` on update/destroy + scheduled cleanup for `temp_receipts/`. |
| **High** | **Custom session auth gaps**: Login/register never calls `$request->session()->regenerate()` (session fixation risk), logout doesn't call `invalidate()`/`regenerateToken()`, and there is no rate limiting (`throttle`) on `POST /login` or `POST /expenses/parse-receipt`. | [`AuthController.php`](../app/Http/Controllers/AuthController.php#L51-L89), [`routes/web.php`](../routes/web.php#L24-L52) | Migrate to Laravel's built-in `Auth::attempt()` / `auth` middleware and add `throttle` middleware to login and receipt parsing routes. |
| **Medium** | **Outdated AI model IDs & unused OCR config**: `llama-3.2-90b-vision-preview` and `llama-3.1-70b-versatile` on Groq have been deprecated. Meanwhile `OCRSPACE_API_KEY` (documented in [`README.md`](../README.md#L80) and [`config/services.php`](../config/services.php#L28)) is never called, and `tesseract` via `shell_exec` fails on PDFs. | [`ReceiptParserService.php`](../app/Services/ReceiptParserService.php#L68), [`L202`](../app/Services/ReceiptParserService.php#L202), [`L246`](../app/Services/ReceiptParserService.php#L246) | Move model names into `config/services.php` / `.env` using current active vision/text models, wire up OCR.space if kept (or drop it from docs), and handle PDF receipts explicitly. |
| **Medium** | **Missing translation key & null-user crash**: Password update flashes `messages.password_updated_success`, which doesn't exist in `en/messages.php` or `id/messages.php`. `ExpenseController::index` skips the `if (!$user)` guard and crashes with a 500 if the user record is missing. | [`ProfileController.php`](../app/Http/Controllers/ProfileController.php#L145), [`ExpenseController.php`](../app/Http/Controllers/ExpenseController.php#L23-L40) | Add `password_updated_success` to both locale files, add the null check in `ExpenseController::index`, and remove the unused `LocaleController` import in [`routes/web.php`](../routes/web.php#L3). |
| **Low** | **Keyword false positives & duplicate keywords in category fallback**: `strpos($text, $word)` matches substrings (`'air'` matches `"chair"`, `'tol'` matches `"total"`), and `'briket','kerosin','kayu bakar','biosolar','solar'` are duplicated in both `home_utilities` and `entertainment`. | [`ReceiptParserService.php`](../app/Services/ReceiptParserService.php#L667-L725) | Use word-boundary regex (`\b...\b`) and deduplicate category keyword lists. |

---

## 3. Performance, Data Model & Maintainability

1. **~30 SQL queries per Dashboard load**: [`HomeController::index`](../app/Http/Controllers/HomeController.php#L28-L50) runs 5 separate `SUM` queries, and [`getChartData()`](../app/Http/Controllers/HomeController.php#L95-L105) loops 6 months × 4 categories = **24 extra queries**. Replacing this with 2 `GROUP BY` aggregate queries cuts query count by ~90%.
2. **Missing database indexes & 32-bit `integer` limits**:
   - [`expenses`](../database/migrations/2025_11_25_174003_create_expenses_table.php#L18) and [`users.income`](../database/migrations/2025_12_17_033234_add_income_and_savings_to_users_table.php#L15) use signed 32-bit `integer` (max ~Rp 2.14B). Switching to `unsignedBigInteger` avoids IDR overflow.
   - Add a composite index on `expenses(user_id, expense_date)` and `expenses(user_id, category, expense_date)` to speed up dashboard and monthly filters.
3. **No pagination on expenses**: [`ExpenseController::index`](../app/Http/Controllers/ExpenseController.php#L31-L35) calls `->get()`, loading all expenses in the month at once.
4. **Hardcoded 4-category schema**: `transportation`, `food`, `home_utilities`, `entertainment` are hardcoded as a DB `enum` ([`migration`](../database/migrations/2025_12_17_033242_add_details_category_date_to_expenses_table.php#L16)), 4 columns on `users` ([`migration`](../database/migrations/2026_01_09_034436_add_budget_categories_to_users_table.php#L15-L18)), validation rules, models, and every Blade template.
5. **Unused Vite/Tailwind build pipeline**: [`package.json`](../package.json) and [`resources/css/app.css`](../resources/css/app.css) configure Tailwind v4 + Vite, but [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php#L15) loads Tailwind v3 via CDN instead of `@vite`.
6. **Zero real test coverage**: Only the default [`ExampleTest.php`](../tests/Feature/ExampleTest.php) exists—no tests for auth, authorization (`403`), budget math, or receipt parsing.
7. **Hardcoded English strings & minor i18n cleanup**: Flash messages in [`AuthController.php`](../app/Http/Controllers/AuthController.php#L55-L88) bypass `__('messages.*')`, `'monthly_overview'` is defined twice in both locale files, and `budget_tip_*` keys are translated but unused.

---

## 4. Highlighted: Feature Expansion & Product Roadmap

> [!IMPORTANT]
> The items below are ordered by **impact vs. effort** based on what already exists in your codebase.

### Tier 1 — Quick Wins (Leverage What's Already Half-Built)
1. **Smart Budget Alert Banner on Dashboard**
   - Translation keys (`budget_tip_overspent`, `budget_tip_almost_limit`, `budget_tip_good`) are **already written** in [`en/messages.php`](../resources/lang/en/messages.php#L25-L28) and [`id/messages.php`](../resources/lang/id/messages.php#L25-L28)—just wire them into [`home.blade.php`](../resources/views/home.blade.php) when spending crosses 80% or 100% (overall or per category).
2. **Search, Sort & Pagination on My Expenses**
   - Add a keyword search box (matches `title` & `details`), sort selector (newest, highest amount, lowest amount), and pagination (`paginate(12)`) in [`ExpenseController::index`](../app/Http/Controllers/ExpenseController.php#L21).
3. **Monthly Report Export (CSV / Printable PDF)**
   - Add a one-click export button on the filtered Expenses page so users can download monthly statements or tax records (a capability already advertised on your Welcome page).
4. **Installable Mobile PWA**
   - Pair the new mobile bottom quick-nav bar with a `manifest.json`, icons, and a minimal Service Worker so you can "Add to Home Screen" on Android/iOS and open FillUp like a native app.
5. **Guided Zero-Income Onboarding & IDR Input Formatting**
   - Show an onboarding banner on the Dashboard when `income == 0` linking straight to Financial Settings, and add live `Rp 1.500.000` formatting (or quick amount chips) on amount inputs to prevent zero-count typos on mobile.
6. **In-App Receipt Lightbox & Period Comparison**
   - Preview receipts in a modal lightbox instead of opening raw file tabs, and show a month-over-month delta badge (e.g., `-12% vs last month`) on the Dashboard.

### Tier 2 — Core Architecture Expansions (High User Value)
7. **Custom Categories (Breaking the 4-Category Limit)**
   - **Why**: Right now adding "Health", "Education", "Shopping", or "Debt" requires schema + controller + Blade changes across 7+ files.
   - **How**: Introduce a `categories` table (`id`, `user_id`, `name`, `slug`, `color`, `icon`, `budget_percentage`), replace `expenses.category` ENUM with `category_id` FK, and seed the 4 default categories for new users. Pass the user's category list dynamically into `ReceiptParserService`'s AI prompt so receipt auto-categorization adapts automatically.
8. **Real Income Tracking & Multi-Wallet / Account Balances**
   - **Why**: `users.income` is currently a single static monthly number—side income, bonuses, and actual account balances aren't tracked.
   - **How**: Add `wallets` (Cash, BCA, GoPay, OVO, Credit Card) and `transactions` (or an `incomes` table) with `type: income | expense | transfer`, unlocking true net cashflow and per-wallet balances.
9. **Recurring Bills & Subscriptions**
   - **Why**: Rent, WiFi, electricity, and streaming subscriptions repeat every month.
   - **How**: Add a `recurring_expenses` table (`frequency`, `next_due_date`, `auto_log`) and a daily scheduled command in [`routes/console.php`](../routes/console.php) to auto-create expenses or show "Upcoming Bills" on the Dashboard.
10. **Savings Goals / Sinking Funds**
    - **Why**: Right now savings is only a passive `savings_percentage` calculation.
    - **How**: Add a `savings_goals` table (`name`, `target_amount`, `current_amount`, `target_date`) so users can allocate their monthly savings toward concrete goals (Emergency Fund, Travel, Gadget) with progress rings.

### Tier 3 — AI & Platform Upgrades
11. **Richer AI Receipt Extraction + AI Financial Coach**
    - Upgrade [`ReceiptParserService`](../app/Services/ReceiptParserService.php) to extract **purchase date**, **line items** (saved into `details`), and **merchant** simultaneously using an up-to-date vision model.
    - Add an on-demand **"Analyze My Month"** AI insight card on the Dashboard (reusing your existing Groq/LLM integration) that summarizes top spending drivers, month-over-month spikes, and actionable savings tips in EN or ID.
12. **Standard Laravel Auth + API Readiness**
    - Moving from `CheckSession` to Laravel's native `Auth` enables **Forgot Password / Email Verification**, **Remember Me**, **Laravel Policies**, and an easy path to **Laravel Sanctum** if you later add a dedicated mobile client.

---

## 5. UI/UX & Accessibility Audit (Current `development` Branch)

After auditing all 9 updated Blade templates and both locale files, the following UI/UX issues still persist and were not covered above:

### A. Visual Consistency, Contrast & Theme Polish
| Priority | Finding | Location | Recommended Fix |
| :--- | :--- | :--- | :--- |
| **High** | **Manual dark mode breaks Tailwind `dark:` classes**: Success flash alerts use `text-emerald-600 dark:text-emerald-400`, which follows OS `prefers-color-scheme` rather than the manual `<meta name="color-scheme">` navbar toggle. | [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php#L336) | Replace `dark:*` utility overrides with `light-dark(...)` CSS variables (e.g., `--success-text`, `--danger-text`, `--accent-text`) so manual theme toggling works identically across every element. |
| **High** | **Small colored text contrast in dark mode**: `text-blue-500`, `text-purple-500`, and `text-red-500` on `#111827` dark surfaces sit near/below WCAG AA for `12px–14px` text. | [`home.blade.php`](../resources/views/home.blade.php#L79-L108), [`expenses/index.blade.php`](../resources/views/expenses/index.blade.php#L229) | Define light/dark semantic accent tokens (e.g., `#2563eb` / `#60a5fa` for blue, `#dc2626` / `#f87171` for red) so contrast stays ≥ 4.5:1 in both themes. |
| **Medium** | **Brand & currency mismatch on Welcome page**: Landing page displays USD (`$2M+`, `$450`, `$1,250`), non-existent categories (`Shopping`, `Housing`), and `BudgetApp` branding (`© 2024`), while the real app is `FillUp` in IDR (`Rp`) with 4 specific categories. | [`welcome.blade.php`](../resources/views/welcome.blade.php#L63-L143), [`en/messages.php`](../resources/lang/en/messages.php#L76-L97) | Align Welcome hero card with IDR (`Rp`) and the actual 4 categories, standardize brand name to `FillUp`, and render dynamic `{{ date('Y') }}` in the footer copyright. |
| **Low** | **Sub-12px labels on mobile nav & SVG chart**: Mobile bottom nav uses `text-[11px]` with long Indonesian strings (`Pengeluaran Saya`, `Tambah Pengeluaran`) that wrap awkwardly on 360px screens, and SVG chart axes use `font-size="11"` (which shrinks further inside `viewBox="0 0 680 260"`). | [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php#L389-L426), [`home.blade.php`](../resources/views/home.blade.php#L306-L331) | Add short nav translation keys (`Home`, `Expenses`, `Add`, `Profile` / `Beranda`, `Catatan`, `Tambah`, `Profil`) at `text-xs` (`12px`), and bump SVG axis font size to `12–13px`. |

### B. Interaction, Flows & Form Usability
| Priority | Finding | Location | Recommended Fix |
| :--- | :--- | :--- | :--- |
| **High** | **Zero-income onboarding dead-end**: Registering without Monthly Income drops users onto a Dashboard full of `Rp 0` budgets and `0%` bars with no guidance on what to do next. | [`home.blade.php`](../resources/views/home.blade.php#L20-L120), [`auth/register.blade.php`](../resources/views/auth/register.blade.php#L114-L128) | Display a dismissible onboarding CTA banner on the Dashboard whenever `$user->income == 0` linking straight to Financial Settings. |
| **High** | **Raw IDR number inputs invite typos**: Typing `1500000` vs `150000` into plain `<input type="number">` fields gives no visual thousands separator (`1.500.000`). | [`expenses/create.blade.php`](../resources/views/expenses/create.blade.php#L170-L185), [`expenses/edit.blade.php`](../resources/views/expenses/edit.blade.php#L118-L130), [`profile/edit.blade.php`](../resources/views/profile/edit.blade.php#L195-L202) | Add a live formatted Rupiah hint (`Rp 1.500.000`) below/inside amount fields or a masked numeric input that submits clean integer digits. |
| **Medium** | **Mixed EN/ID localization across forms**: Even when `ID` is active, hardcoded English strings remain in Login/Register subtitles & links, Create Expense AI scan states/spinner (`"Saving..."`), and Profile category allocation helper/error copy. | [`auth/login.blade.php`](../resources/views/auth/login.blade.php#L25-L118), [`auth/register.blade.php`](../resources/views/auth/register.blade.php#L25-L166), [`expenses/create.blade.php`](../resources/views/expenses/create.blade.php#L67-L356), [`profile/edit.blade.php`](../resources/views/profile/edit.blade.php#L269-L288) | Extract all remaining hardcoded strings into [`en/messages.php`](../resources/lang/en/messages.php) and [`id/messages.php`](../resources/lang/id/messages.php). |
| **Medium** | **Dead legal links & missing password UX**: "Terms of Service" and "Privacy Policy" link to `href="#"`; password fields have no show/hide toggle on mobile, and there is no "Forgot password?" link. | [`auth/login.blade.php`](../resources/views/auth/login.blade.php#L62-L120), [`auth/register.blade.php`](../resources/views/auth/register.blade.php#L84-L168) | Add accessible show/hide password toggles, replace `#` links with real static pages/modals (or remove until live), and add password reset once Laravel Auth is adopted. |
| **Medium** | **Edit Expense lacks receipt delete & AI re-scan**: Users can replace a receipt on Edit, but cannot remove a mistakenly uploaded receipt or run AI extraction on a newly uploaded one. | [`expenses/edit.blade.php`](../resources/views/expenses/edit.blade.php#L148-L205) | Add a "Remove receipt" checkbox/action and optionally share the AI scan component with `create.blade.php`. |
| **Low** | **Stale Profile category Rp preview before saving**: `const totalBudget` in [`profile/edit.blade.php`](../resources/views/profile/edit.blade.php#L440) is fixed on page load—editing income/savings without saving first leaves the Category Budgets Rp previews showing old amounts. | [`profile/edit.blade.php`](../resources/views/profile/edit.blade.php#L439-L448) | Sync the category Rp preview calculations with live `income-input` and `savings-input` changes. |
| **Low** | **Filter friction & mobile dashboard redundancy**: Expenses filters require manually tapping "Apply Filters" on every dropdown change (with no "Reset" button), and on mobile the Dashboard's "Quick Actions" card duplicates links already pinned in the bottom quick-nav bar, pushing Recent Expenses further down. | [`expenses/index.blade.php`](../resources/views/expenses/index.blade.php#L152-L194), [`home.blade.php`](../resources/views/home.blade.php#L142-L185) | Auto-submit filter `<select>` changes (or add a Reset pill) and consider hiding/condensing Quick Actions on `< md` where the bottom nav already provides instant access. |

### C. Accessibility (WCAG 2.1/2.2) Gaps
- **Keyboard-inaccessible trend chart**: Month tap targets in [`home.blade.php`](../resources/views/home.blade.php#L332-L343) are bare SVG `<rect>` elements with `click` listeners only. Adding clickable `<button>` month pills above or below the chart lets keyboard and screen-reader users switch months cleanly.
- **Unlinked validation errors**: Form validation messages (`@error(...)`) aren't tied to their inputs with `aria-invalid="true"` and `aria-describedby`, so screen readers don't announce field errors on focus.
- **Missing `:focus-visible` outlines & `prefers-reduced-motion`**: Interactive buttons and nav links should define a high-contrast `:focus-visible` ring, and [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php#L120-L150) should disable `fade-in`, `mobile-menu-enter`, `alert-dismissing`, and smooth scrolling under `@media (prefers-reduced-motion: reduce)`.

---

## 6. Complete Execution Roadmap (100% Coverage)

This phased checklist maps **every finding from Sections 2–5** into an execution order that eliminates security risks first, polishes the current experience next, lays the right architectural foundation, and finally ships high-value new features without rework.

```mermaid
flowchart LR
    P1["Phase 1: Security & Bugs"] --> P2["Phase 2: UI/UX, A11y & Perf"]
    P2 --> P3["Phase 3: Core Architecture & Tests"]
    P3 --> P4["Phase 4: Feature Expansions"]
```

### Phase 1 — Security Hardening & Immediate Bug Fixes
*Goal: Make the existing app safe to run and deploy with zero broken flows.*

- [x] **Fix `temp_receipt_path` path traversal**: Bind temp upload paths to the user's session (or strictly validate `temp_receipts/` prefix + `basename()`) in [`ExpenseController.php`](../app/Http/Controllers/ExpenseController.php#L136-L153).
- [x] **Restrict receipt uploads & secure file storage**: Add `mimes:jpg,jpeg,png,pdf` validation to `store()` and `update()`, store receipts on the private `local` disk served through an ownership-checked controller route, delete replaced/deleted files via `Storage::delete()`, and schedule cleanup for stale `temp_receipts/`.
- [x] **Harden session auth & rate limiting**: Regenerate session IDs on login/register, call `invalidate()` + `regenerateToken()` on logout in [`AuthController.php`](../app/Http/Controllers/AuthController.php), and apply `throttle` middleware to `POST /login` and `POST /expenses/parse-receipt` in [`routes/web.php`](../routes/web.php).
- [x] **Fix immediate runtime/i18n bugs**: Add the missing `password_updated_success` key to [`en/messages.php`](../resources/lang/en/messages.php) and [`id/messages.php`](../resources/lang/id/messages.php), add a null `$user` guard in [`ExpenseController::index`](../app/Http/Controllers/ExpenseController.php#L23), and remove the unused `LocaleController` import in [`routes/web.php`](../routes/web.php#L3).

### Phase 2 — UI/UX Polish, Accessibility, Localization & DB Performance
*Goal: Deliver a fast, WCAG-accessible, fully bilingual mobile/desktop experience on top of the current schema.*

- [x] **Fix dark-mode contrast & theme tokens**: Replace `dark:text-emerald-400` in [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php#L336) and low-contrast colored text with `light-dark(...)` semantic accent/status variables (`--success-text`, `--danger-text`, `--accent-text`) meeting WCAG AA in both themes.
- [x] **Fix Welcome & legal polish**: Align [`welcome.blade.php`](../resources/views/welcome.blade.php) currency to IDR (`Rp`), match the 4 real categories, standardize branding to `FillUp` with dynamic `{{ date('Y') }}`, and replace or remove dead `href="#"` Terms/Privacy links on Login & Register.
- [x] **Complete EN/ID localization**: Extract remaining hardcoded English copy in [`auth/login.blade.php`](../resources/views/auth/login.blade.php), [`auth/register.blade.php`](../resources/views/auth/register.blade.php), [`expenses/create.blade.php`](../resources/views/expenses/create.blade.php), [`profile/edit.blade.php`](../resources/views/profile/edit.blade.php), [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php), and [`AuthController.php`](../app/Http/Controllers/AuthController.php), and remove the duplicate `'monthly_overview'` key.
- [x] **Improve mobile ergonomics & forms**:
  - Shorten mobile bottom-nav labels (`Home/Expenses/Add/Profile` & `Beranda/Catatan/Tambah/Profil`) at `12px` (`text-xs`).
  - Add live formatted `Rp 1.500.000` input hints on amount/income fields, password show/hide toggles on Login/Register/Profile, receipt removal + AI re-scan on [`expenses/edit.blade.php`](../resources/views/expenses/edit.blade.php), live `totalBudget` sync on [`profile/edit.blade.php`](../resources/views/profile/edit.blade.php), filter auto-submit + Reset on [`expenses/index.blade.php`](../resources/views/expenses/index.blade.php), and condensed mobile Quick Actions on [`home.blade.php`](../resources/views/home.blade.php).
- [x] **Wire Dashboard onboarding & budget tips**: Show a zero-income onboarding banner when `$user->income == 0`, and wire the existing `budget_tip_overspent` / `budget_tip_almost_limit` / `budget_tip_good` alerts into [`home.blade.php`](../resources/views/home.blade.php).
- [x] **Close WCAG accessibility gaps**: Add keyboard-focusable `<button>` month selectors + ≥12px SVG axis labels on the trend chart, link `@error` messages via `aria-invalid="true"` + `aria-describedby`, add `:focus-visible` outlines, and honor `@media (prefers-reduced-motion: reduce)`.
- [x] **Optimize Dashboard queries & DB schema**: Collapse the ~30 queries in [`HomeController.php`](../app/Http/Controllers/HomeController.php) and 4 extra queries in [`ExpenseController.php`](../app/Http/Controllers/ExpenseController.php) into `GROUP BY` aggregates, add composite indexes on `expenses(user_id, expense_date)` and `expenses(user_id, category, expense_date)`, and migrate `expenses.amount` and `users.income` from 32-bit `integer` to `unsignedBigInteger`.

### Phase 3 — Core Architecture, AI Modernization & Engineering Quality
*Goal: Remove structural bottlenecks before building major features.*

- [x] **Custom Categories architecture**: Replace `expenses.category` ENUM and `users.budget_*` columns with a normalized `categories` table (`user_id`, `name`, `slug`, `color`, `icon`, `budget_percentage`), seed the 4 default categories per user, and pass user categories dynamically into AI receipt classification.
- [x] **Migrate to standard Laravel Auth**: Replace custom `CheckSession` with Laravel's `Auth::attempt` / `auth` middleware, enabling Remember Me, Password Reset ("Forgot Password"), Email Verification, and Eloquent Policies (`ExpensePolicy`, `CategoryPolicy`).
- [x] **Modernize [`ReceiptParserService.php`](../app/Services/ReceiptParserService.php)**: Move AI model IDs into `config/services.php`/`.env` using active vision/text models, handle PDF receipts explicitly, reconcile or remove unused `OCRSPACE_API_KEY`/`HUGGINGFACE_API_KEY` config & docs, deduplicate fallback keywords, and switch `strpos()` to word-boundary regex (`\b`).
- [x] **Switch frontend from CDN to Vite + Tailwind v4**: Replace `cdn.tailwindcss.com` in [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php) with `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- [x] **Add automated Pest test suite**: Write feature/unit tests covering auth, `403` ownership checks, upload validation/path traversal, budget math, dashboard aggregation, and mocked receipt parsing.

### Phase 4 — Product & AI Feature Expansions
*Goal: Grow FillUp from a 4-category expense tracker into a full personal finance app.*

- [ ] **Expenses productivity & UX**: Add keyword search (`title`/`details`), sorting (date/amount), pagination (`paginate(12)`), in-app receipt lightbox modal, and CSV/printable PDF monthly report export.
- [ ] **Dashboard comparisons & Mobile PWA**: Add month-over-month spending delta pills (e.g., `-12% vs last month`), plus `manifest.json`, icons, and a minimal Service Worker so FillUp is installable on Android/iOS home screens.
- [ ] **Real Income Tracking & Multi-Wallet balances**: Add `wallets` (Cash, Bank, e-Wallets) and `transactions`/`incomes` supporting `income | expense | transfer` for true net cashflow.
- [ ] **Recurring bills & subscriptions**: Add `recurring_expenses` with a daily scheduler in [`routes/console.php`](../routes/console.php) to auto-log bills and display "Upcoming Bills" on the Dashboard.
- [ ] **Savings goals (sinking funds)**: Add `savings_goals` (`name`, `target_amount`, `current_amount`, `target_date`) with progress tracking tied to monthly savings.
- [ ] **Next-gen AI features & API readiness**: Extract purchase date + itemized details from receipts, add an on-demand bilingual **"Analyze My Month"** AI insight card on the Dashboard, and optionally expose **Laravel Sanctum** API endpoints for future mobile clients.


