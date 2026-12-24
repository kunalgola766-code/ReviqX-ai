# Implementation Plan — SaaS Platform Feature Upgrade

## System Overview (Findings)

After reviewing the full codebase, here is what the system currently has:

- **Router**: `index.php` — single front controller with `switch($route)`
- **Auth**: `modules/auth/auth.php` — `AuthController` class (register, login, logout, Google OAuth)
- **DB**: `modules/db/mysql_driver.php` — `MySQLDriver` class (~1269 lines), PDO, self-healing migrations (`ensureColumnExists`)
- **Mail**: `modules/mail/mail_manager.php` — `MailManager` class with template DB, SMTP via raw socket, `send()` and `sendWelcome()` methods
- **Admin sidebar**: flat list of 10 items — no grouping
- **Business sidebar**: 7 items — Dashboard, Analytics, Reviews, My Business, QR, QR Flyer, Billing, Settings
- **Business Settings**: only profile and password — no description field, no account deactivation/deletion
- **Business Description save**: handled in `profile.php` via `updateBusiness()` — **schema column `description` exists in `businesses` table**; saving appears functional but needs verification of textarea `name` attribute vs DB column
- **Admin Login As User**: already exists for agencies (`login_as_agency_id` in agencies.php + `admin/switch-back` route) but NOT for regular business users
- **Admin Dashboard**: shows stats widgets and recent users/businesses but lacks: latest agency registrations, payment requests, plan upgrade requests, notification feed
- **Payment/Billing**: `billing.php` submits plan upgrade requests; `payments.php` admin approves/rejects; no payment page with timer for confirmation
- **Mail templates**: 6 seeded (welcome, registration, agency_registration, password_reset, plan, reminder); **no automatic triggers** for events beyond `register` (welcome mail)
- **Business analytics**: funnel metrics page exists; **no AI SEO analytics module**
- **Google Analytics**: not integrated anywhere
- **Services page**: does not exist
- **Mobile OTP/Firebase**: not implemented

---

## Development Workflow (As Requested)

1. Plan created → **wait for approval**
2. After approval → **Phase 1 only**, then stop
3. Each subsequent phase begins **only after explicit approval**

---

## Phase 1 — Business Description Save Fix

> **Scope**: Fix the bug preventing Business Description from saving in Business Settings.  
> **Risk**: Minimal — touches only `settings.php` and potentially `mysql_driver.php`.

### What the investigation found
- `profile.php` already handles description save via `updateBusiness()` and its form works
- `settings.php` (Account Settings) has **no description field at all** — it only saves name, email, phone, password
- The description is editable only in `My Business (profile.php)` but users likely expect it in Settings
- The `businesses` table has a `description` column

### Tasks
- **1.1** — Inspect `profile.php` textarea HTML to confirm `name="description"` matches the column name passed to `updateBusiness()`. Verify the POST handler and SQL.
- **1.2** — If `profile.php` textarea is missing or misnamed: fix the `name` attribute on the textarea input in `profile.php` form.
- **1.3** — If description is correctly sent but `updateBusiness()` is filtering it out: trace to confirm the column is being passed as an allowed key.
- **1.4** — Add a visible "Business Description" textarea field to `settings.php` under "Account Settings" if it is not already reachable, OR ensure `profile.php` description field works end to end and displays the saved value.
- **1.5** — Ensure `ensureColumnExists('businesses', 'description', 'TEXT DEFAULT NULL')` is present in `mysql_driver.php` migrations.

### Files Affected
- `pages/business/profile.php` (fix textarea field if needed)
- `pages/business/settings.php` (add description field if needed)
- `modules/db/mysql_driver.php` (ensure column migration)

---

## Phase 2 — Admin Navigation Improvement (Sidebar Grouping)

> **Scope**: Reorganize `admin/sidebar.php` into labeled sections.  
> **Risk**: Purely cosmetic — no logic changes, no DB changes.

### Current State
The admin sidebar has 10 items in a flat list: Dashboard, Analytics, Users, Connected Businesses, Agencies, Payments, API Settings, API Monitor, Mails, Debug Center, Mail Debug, Settings.

### Plan
- **2.1** — Define 4 groups using the existing `.sb-section-label` element (already styled in the sidebar):
  - **Overview**: Dashboard, Analytics
  - **Users & Accounts**: Users, Connected Businesses, Agencies, Payments
  - **Configuration**: API Settings, API Monitor, Mails, Settings
  - **Developer**: Debug Center, Mail Debug
- **2.2** — Insert `<p class="sb-section-label">` dividers between the groups inside the `<ul class="sb-menu">` in `sidebar.php`.
- **2.3** — Add new nav items for features being added in later phases (SEO Analytics, etc.) so the sidebar is ready without needing revisit.

### Files Affected
- `pages/admin/sidebar.php` only

---

## Phase 3 — Admin User Login As Any User

> **Scope**: Extend the existing "Login As Agency" mechanism to work for **all** business users from the Users admin page.  
> **Risk**: Low — the session swap pattern already exists and works in `agencies.php`.

### Current State
- `agencies.php` already implements `$_SESSION['original_admin'] = $_SESSION['user']` → sets new session → redirects
- `index.php` already has `case 'admin/switch-back':` to restore admin session
- This pattern **only exists for Agency plan** users

### Plan
- **3.1** — In `pages/admin/users.php`: add a `login_as_id` GET handler at the top (same pattern as agencies.php), restricted to non-admin users only
- **3.2** — In the users table HTML: add a "Login As" button (similar to the one in agencies.php) for each non-admin user row
- **3.3** — After logging in as a business user, route to `business/dashboard`
- **3.4** — The existing `admin/switch-back` route already restores the session — no changes needed there
- **3.5** — Add a visible "Switch Back to Admin" banner/button in the business sidebar that appears only when `$_SESSION['original_admin']` is set

### Files Affected
- `pages/admin/users.php` (add login_as handler + button)
- `pages/business/sidebar.php` (add switch-back banner)

---

## Phase 4 — Automatic System Emails

> **Scope**: Wire `MailManager::send()` calls to all key account lifecycle events.  
> **Risk**: Medium — touches auth and admin action handlers. Each call is wrapped in a try/catch to fail silently.

### Current State
- `MailManager::sendWelcome()` is called only in `AuthController::register()`
- Templates already exist: `welcome`, `registration`, `agency_registration`, `password_reset`, `plan`, `reminder`
- No automatic email on: approval, activation, deactivation, deletion, plan change

### New Templates Required (add to seed in mysql_driver.php)
| Template Key | Trigger | Variables |
|---|---|---|
| `account_approved` | Admin approves agency | name, email, app_name |
| `account_rejected` | Admin rejects agency | name, email, app_name |
| `account_deactivated` | Admin disables user | name, email, app_name |
| `account_deleted` | Admin deletes user | name, email, app_name |
| `plan_updated` | Admin updates plan | name, email, payment_plan, plan_status, app_name |

### Tasks
- **4.1** — Add new helper methods to `MailManager`: `sendAccountApproved()`, `sendAccountRejected()`, `sendAccountDeactivated()`, `sendPlanUpdated()`
- **4.2** — In `agencies.php`: after `approve_id` action → call `MailManager::sendAccountApproved()`; after `reject_id` → call `MailManager::sendAccountRejected()`; after `toggle_id` (disable) → call `MailManager::sendAccountDeactivated()`
- **4.3** — In `users.php`: after `toggle_id` (suspend) → call `MailManager::sendAccountDeactivated()`; after `delete_id` → try to fetch user first, then call `sendAccountDeleted()`
- **4.4** — In `payments.php`: after `approve_upgrade` → call `MailManager::sendPlanUpdated()`
- **4.5** — In `mysql_driver.php` seed block: add the 5 new templates above
- **4.6** — Bump `$currentSchemaVersion` to `8`

### Files Affected
- `modules/mail/mail_manager.php` (new send methods)
- `modules/db/mysql_driver.php` (new template seeds, version bump)
- `pages/admin/agencies.php` (trigger calls)
- `pages/admin/users.php` (trigger calls)
- `pages/admin/payments.php` (trigger calls)

---

## Phase 5 — Business Plan Payment Page (with 60s Timer)

> **Scope**: Create a dedicated plan confirmation page for paid plans with 60-second countdown before the confirm button enables.  
> **Risk**: Low — new page and new route only. Existing billing flow unchanged.

### Current State
- `billing.php` calls `createPlanUpgradeRequest()` then redirects to `/?route=payment&plan=...`
- `pages/frontend/payment.php` exists but it's a public marketing page
- No dedicated payment confirmation page exists for business owners

### Plan
- **5.1** — Create new page: `pages/business/plan_payment.php`
  - Requires business session
  - Reads `?plan=` GET parameter and validates it against allowed plans
  - Displays: plan name, features, price
  - Shows a 60-second countdown timer
  - After 60s: enables "Confirm Plan Request" button
  - On confirm (POST): calls `createPlanUpgradeRequest()` and redirects to `billing.php` with a success message
- **5.2** — Update `billing.php`: after a paid plan is selected, redirect to `/?route=business/plan-payment&plan=Agency` instead of `/?route=payment`
- **5.3** — Register route `business/plan-payment` in `index.php`
- **5.4** — Add `business/plan-payment` to the active route check that allows access during inactive plan status (currently the restricted list in `index.php` only allows `business/billing`)

### Files Affected
- `pages/business/plan_payment.php` (new)
- `pages/business/billing.php` (update redirect URL)
- `index.php` (new route + route guard update)

---

## Phase 6 — Account Management (Deactivation & Deletion)

> **Scope**: Add self-service account deactivation and deletion options in Business Settings.  
> **Risk**: Medium — user-initiated destructive actions. Must require password confirmation.

### Plan
- **6.1** — Add new `action` handlers to `pages/business/settings.php`:
  - `deactivate_account`: sets `plan_status = inactive` via `updateUserPlanDetails()` and logs out the user with a message
  - `delete_account`: requires password confirmation; calls `deleteUser()` after verification; destroys session
- **6.2** — Add two danger-zone cards at the bottom of `settings.php`:
  - **Deactivate Account** card: description + confirmation checkbox + submit button
  - **Delete Account** card: description + current password field + confirmation text input + submit button (styled red)
- **6.3** — Both actions must include a password re-verification step (or checkbox acknowledgment for deactivation)
- **6.4** — After successful deactivation: redirect to `/?route=login` with a session flash message
- **6.5** — After successful deletion: redirect to home page

### Files Affected
- `pages/business/settings.php` (new action handlers + UI cards)

---

## Phase 7 — Admin Dashboard Improvements

> **Scope**: Add 4 new sections to the admin dashboard: latest agency registrations, payment requests, plan upgrade requests, important notifications feed.  
> **Risk**: Low — read-only data queries added to an existing page.

### Current State
- `dashboard.php` already fetches `$users`, `$businesses`, `$feedbacks`, computes many KPIs
- `getPlanUpgradeRequests()` exists in `mysql_driver.php`
- `getAgencies()` exists and returns agency list with created_at

### Plan
- **7.1** — At the top of `dashboard.php` PHP block: fetch pending plan upgrade requests via `$db->getPlanUpgradeRequests('pending')` and latest 5 agency registrations from `getAgencies()` ordered by `created_at DESC LIMIT 5`
- **7.2** — Add a notifications/alerts panel at the top of the page showing:
  - Count of pending upgrade requests (with link to payments page)
  - Count of pending agency approvals (with link to agencies page)
  - Count of suspended users
- **7.3** — Add "Latest Agency Registrations" card below the main KPI grid
- **7.4** — Add "Pending Plan Requests" card showing the top 5 pending upgrade requests with approve/reject quick links to `admin/payments`
- **7.5** — No new DB methods needed — all data is already fetchable

### Files Affected
- `pages/admin/dashboard.php` only

---

## Phase 8 — Services Page (Business Owner Panel)

> **Scope**: Add a "Services" page in the business sidebar with a "Coming Soon" placeholder.  
> **Risk**: Very low — new page and new route only.

### Plan
- **8.1** — Create `pages/business/services.php` with the standard layout (sidebar + header) and a "Coming Soon" content area matching existing page design
- **8.2** — Register route `business/services` in `index.php`
- **8.3** — Add "Services" nav item to `pages/business/sidebar.php` with a wrench/tool icon

### Files Affected
- `pages/business/services.php` (new)
- `index.php` (new route)
- `pages/business/sidebar.php` (new nav item)

---

## Phase 9 — Google Analytics Integration

> **Scope**: Add lightweight Google Analytics 4 (GA4) tracking snippet to all pages without affecting performance.  
> **Risk**: Very low — purely an HTML snippet in the `<head>` of shared layout components.

### Plan
- **9.1** — Add a new app setting key `ga_measurement_id` via `saveAppSetting()` manageable from `admin/settings.php`
- **9.2** — Add a GA4 Measurement ID field to the admin settings page
- **9.3** — In the `<head>` of each major shared layout file: read `$db->getAppSetting('ga_measurement_id')`, and if set, output the standard GA4 `<script>` tag. Use `defer` and `async` attributes. Load only when `$ga_measurement_id` is non-empty
- **9.4** — Affected layout files: `pages/business/sidebar.php` footer area (already outputs `<script>` tags), admin sidebar, and key public pages

> **Note**: Since the business sidebar is included by all business pages, the GA snippet can be placed there once to cover the entire business owner panel. Public frontend pages will need individual additions.

### Files Affected
- `pages/admin/settings.php` (new GA ID field)
- `pages/business/sidebar.php` (conditional GA snippet)
- `pages/admin/sidebar.php` (conditional GA snippet)
- `modules/db/mysql_driver.php` (seed new `ga_measurement_id` app setting key)

---

## Phase 10 — AI SEO Analytics Module

> **Scope**: New page in the business owner panel showing AI-powered SEO analytics and insights.  
> **Risk**: Medium — new page, new route, calls existing AI module.

### Plan
- **10.1** — Create `pages/business/seo_analytics.php`
  - Requires session + business exists
  - Displays: keyword ranking snapshot (manual input or Google Search Console data if connected), review sentiment breakdown, AI-generated SEO summary using the existing `ai_manager.php`
  - For the initial version: display business name, review count, average rating, top review keywords (extracted client-side from stored review text), and a static AI analysis prompt result via the existing `/api/ai/generate-reply` or a new dedicated endpoint
- **10.2** — Register route `business/seo-analytics` in `index.php`
- **10.3** — Add "SEO Analytics" nav item to the business sidebar with a search/graph icon
- **10.4** — The AI call will use the existing `MailManager` / AI pattern (no new external integrations required)

### Files Affected
- `pages/business/seo_analytics.php` (new)
- `index.php` (new route)
- `pages/business/sidebar.php` (new nav item)

---

## Phase 11 — Agency Management (Complete Info Display)

> **Note**: Phases A1–A3 from the previous implementation round have already been completed (company name + phone in table, slide-in panel). This phase covers any remaining gaps.

> **Scope**: Verify and complete the agency information display.  
> **Risk**: Very low — already partially implemented.

### Current State After Previous Work
- `getAgencies()` already `LEFT JOIN agency_settings` to surface `company_name`, `contact_phone`
- `agencies.php` table shows company name, phone, member since
- Slide-in detail panel is functional

### Remaining Tasks
- **11.1** — Verify: does the user detail page (`user_detail.php`) show the `agency_settings` data (company name, contact phone)? If not, update its data fetch to `getAgencyDetails()` instead of `getUserById()`
- **11.2** — In the agency approval flow (`approve_id`): after approval, also trigger `MailManager::sendAccountApproved()` (this overlaps with Phase 4, so it will be coordinated)
- **11.3** — Confirm pending agency list at the top of `agencies.php` correctly displays company name from `agency_settings`

### Files Affected
- `pages/admin/user_detail.php` (use `getAgencyDetails()` for agency users)
- `pages/admin/agencies.php` (pending panel verification)

---

## Phase 12 — Email Template Builder Improvements

> **Note**: The split-pane live preview builder was already implemented in the previous session. This phase covers extending it.

> **Scope**: Extend the template builder with additional templates for the new automatic emails from Phase 4.  
> **Risk**: Very low — only adds new template seed data and updates the builder UI to show all available templates.

### Tasks
- **12.1** — Ensure all new templates from Phase 4 are listed and editable in the `mails.php` template list (no code change if seeds are added in Phase 4)
- **12.2** — Add a "Reset to Default" button per template that restores the original seeded HTML
- **12.3** — Update the variable chips panel to include any new variables introduced with the Phase 4 templates

### Files Affected
- `pages/admin/mails.php` (reset button, variable chips update)
- `modules/db/mysql_driver.php` (new template seeds — handled in Phase 4)

---

## Phase 13 — Mobile OTP Verification (Firebase)

> **Scope**: Add Firebase phone OTP verification during signup. Collect mobile number with country code selector (auto-detected). Requires Firebase project configuration.  
> **Risk**: High — integrates third-party SDK, modifies registration flow. Must be implemented last to not break existing auth.

> [!IMPORTANT]
> This phase requires a Firebase project with Phone Auth enabled and the Firebase configuration keys (`apiKey`, `authDomain`, `projectId`, `appId`). These must be provided before implementation begins.

> [!WARNING]
> This phase modifies the registration form and `AuthController::register()`. It will be tested independently to avoid disrupting existing login/signup functionality.

### Plan
- **13.1** — Add Firebase app setting keys to `app_settings` table: `firebase_api_key`, `firebase_auth_domain`, `firebase_project_id`, `firebase_app_id` — configurable from admin settings
- **13.2** — Add a "Firebase Configuration" section in `admin/settings.php`
- **13.3** — Update `pages/auth/register.php`:
  - Add a phone number field with country code selector (using a lightweight country dropdown)
  - Auto-detect country code using `navigator.language` or a free IP geolocation API (ipapi.co)
  - On form submit: trigger Firebase phone OTP flow via Firebase JS SDK
  - After OTP verification: proceed with normal PHP form submission including a `phone_verified=1` hidden field
- **13.4** — In `AuthController::register()`: if `phone_verified` is set, store the verified phone number
- **13.5** — OTP step is a front-end pre-check; the PHP registration itself is unchanged if OTP is skipped (can be made optional for deployment flexibility)

### Files Affected
- `pages/auth/register.php` (phone field, country selector, Firebase OTP JS)
- `modules/auth/auth.php` (optional: handle `phone_verified` flag)
- `pages/admin/settings.php` (Firebase config fields)
- `modules/db/mysql_driver.php` (seed Firebase setting keys)

---

## Summary of All Phases

| Phase | Feature | Risk | New Files | Modifies |
|-------|---------|------|-----------|---------|
| 1 | Business Description Fix | 🟢 Low | 0 | profile.php, settings.php, mysql_driver.php |
| 2 | Admin Sidebar Grouping | 🟢 Very Low | 0 | admin/sidebar.php |
| 3 | Admin Login As Any User | 🟢 Low | 0 | users.php, business/sidebar.php |
| 4 | Automatic System Emails | 🟡 Medium | 0 | mail_manager.php, mysql_driver.php, agencies.php, users.php, payments.php |
| 5 | Business Plan Payment Page | 🟢 Low | 1 | billing.php, index.php |
| 6 | Account Deactivation & Deletion | 🟡 Medium | 0 | business/settings.php |
| 7 | Admin Dashboard Improvements | 🟢 Low | 0 | admin/dashboard.php |
| 8 | Services Page | 🟢 Very Low | 1 | index.php, business/sidebar.php |
| 9 | Google Analytics Integration | 🟢 Very Low | 0 | admin/settings.php, sidebars, mysql_driver.php |
| 10 | AI SEO Analytics Module | 🟡 Medium | 1 | index.php, business/sidebar.php |
| 11 | Agency Management (Complete) | 🟢 Very Low | 0 | admin/user_detail.php, agencies.php |
| 12 | Email Template Builder Extension | 🟢 Very Low | 0 | admin/mails.php |
| 13 | Mobile OTP (Firebase) | 🔴 High | 0 | register.php, auth.php, settings.php, mysql_driver.php |

---

> [!IMPORTANT]
> Please review and approve this plan. Once approved, I will begin **Phase 1 only** (Business Description Fix) and stop after it is fully complete.
