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

### Tier 2 — Core Architecture Expansions (High User Value)
5. **Custom Categories (Breaking the 4-Category Limit)**
   - **Why**: Right now adding "Health", "Education", "Shopping", or "Debt" requires schema + controller + Blade changes across 7+ files.
   - **How**: Introduce a `categories` table (`id`, `user_id`, `name`, `slug`, `color`, `icon`, `budget_percentage`), replace `expenses.category` ENUM with `category_id` FK, and seed the 4 default categories for new users. Pass the user's category list dynamically into `ReceiptParserService`'s AI prompt so receipt auto-categorization adapts automatically.
6. **Real Income Tracking & Multi-Wallet / Account Balances**
   - **Why**: `users.income` is currently a single static monthly number—side income, bonuses, and actual account balances aren't tracked.
   - **How**: Add `wallets` (Cash, BCA, GoPay, OVO, Credit Card) and `transactions` (or an `incomes` table) with `type: income | expense | transfer`, unlocking true net cashflow and per-wallet balances.
7. **Recurring Bills & Subscriptions**
   - **Why**: Rent, WiFi, electricity, and streaming subscriptions repeat every month.
   - **How**: Add a `recurring_expenses` table (`frequency`, `next_due_date`, `auto_log`) and a daily scheduled command in [`routes/console.php`](../routes/console.php) to auto-create expenses or show "Upcoming Bills" on the Dashboard.
8. **Savings Goals / Sinking Funds**
   - **Why**: Right now savings is only a passive `savings_percentage` calculation.
   - **How**: Add a `savings_goals` table (`name`, `target_amount`, `current_amount`, `target_date`) so users can allocate their monthly savings toward concrete goals (Emergency Fund, Travel, Gadget) with progress rings.

### Tier 3 — AI & Platform Upgrades
9. **Richer AI Receipt Extraction + AI Financial Coach**
   - Upgrade [`ReceiptParserService`](../app/Services/ReceiptParserService.php) to extract **purchase date**, **line items** (saved into `details`), and **merchant** simultaneously using an up-to-date vision model.
   - Add an on-demand **"Analyze My Month"** AI insight card on the Dashboard (reusing your existing Groq/LLM integration) that summarizes top spending drivers, month-over-month spikes, and actionable savings tips in EN or ID.
10. **Standard Laravel Auth + API Readiness**
    - Moving from `CheckSession` to Laravel's native `Auth` enables **Forgot Password / Email Verification**, **Remember Me**, **Laravel Policies**, and an easy path to **Laravel Sanctum** if you later add a dedicated mobile client.
