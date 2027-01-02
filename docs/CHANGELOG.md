# Changelog

## [Phase 6B: Sales by Product Report + Module KPI Strips + Dashboard Sparklines] - 2027-01-02

### Added

- **`SalesByProductService`** (`app/Services/Reports/SalesByProductService.php`): Aggregates posted invoice lines by product for a date range. `get()` returns ranked rows (by revenue or qty sold), totals, and a top-10 chart dataset. `dailyForProduct()` returns a zero-filled daily revenue series for a single product. Respects `$allowedIds` location access.
- **`SalesByProductExport`** (`app/Exports/Reports/SalesByProductExport.php`): XLSX/CSV export with headings: rank, product, SKU, category, qty_sold, revenue, invoice_count, avg_price, share_pct.
- **`Reports/Products/Index`** (`app/Livewire/Reports/Products/Index.php`): Livewire screen at `/reports/sales-by-product`. Filters: date range, location (scoped to `allowedLocations()`), category, rank-by. Renders table with share % bar, top-10 bar chart, Excel/CSV/PDF export buttons.
- **PDF template** (`resources/views/reports/pdf/sales_by_product.blade.php`): A4 landscape table for DomPDF.
- **Route** `GET /reports/sales-by-product` → `reports.sales_by_product`. `ReportPdfController` updated to handle `sales-by-product` slug.
- **Sidebar**: "Sales by Product" link (tag icon) added under the Reports group.
- **Sparkline component** (`resources/views/components/sparkline.blade.php` + `window.appSparkline` Alpine component in `resources/js/app.js`): Minimal Chart.js line chart with area fill; no axes/grid; listens for `@sparkline-update` events for Livewire-driven updates.
- **`DashboardService` sparkline methods**: `sparklineSales()`, `sparklinePayments()`, `sparklineInvoices()`, `sparklineQuotations()` — each returns a zero-filled `{labels, series}` array for the last N days. Cache-keyed by days + location + `allowedKey()`.
- **`DashboardService` module KPI methods**: `productKpis()`, `customerKpis()`, `quotationModuleKpis()`, `invoiceModuleKpis()`, `paymentModuleKpis()` — per-module summary KPIs shown at the top of each listing page.
- **KPI strips** on module listing pages: `resources/views/livewire/{products,customers,invoicing,payments,quotations,inventory}/partials/kpi-strip.blade.php` — each included at the top of the module's `index.blade.php`; data passed from `render()` via `moduleKpis`.
- **Dashboard sparklines**: `sales-kpis.blade.php` partial now includes `<x-sparkline>` for sales, invoices, and payments KPI cards.
- **Tests** `tests/Feature/Reports/SalesByProductTest.php` (10 tests): authorization, revenue/qty ranking, draft/void exclusion, base-unit counting, location access, category filter, export downloads.
- **Tests** `tests/Feature/Dashboard/SparklineKpiTest.php` (10 tests): `sparklineSales` series length and zero-fill, location filtering, `sparklinePayments`, and all four module KPI methods.

### Changed

- `DashboardService`: added four sparkline methods and five module KPI methods; `sparklineSales/Payments/Invoices/Quotations` all cache with `allowedKey()` suffix.
- `Dashboard/Index.php`: passes `sparkSales`, `sparkPayments`, `sparkInvoices`, `sparkQuotations` to the view.
- All six module `Index.php` components (`Products`, `Customers`, `Invoicing`, `Payments`, `Quotations`, `Inventory`): call the relevant `DashboardService` KPI method in `render()` and pass `moduleKpis` to the view.
- `docs/ROUTING.md`, `docs/MODULES.md`: updated to reflect new route and report count.

## [Phase 3B + 4 + 5: Location Access — Payments, POS, Reports & Dashboard] - 2026-11-26

### Added

- **`payments.location_id` column** (`2026_11_26_000001_add_location_id_to_payments_table.php`): Stores the location against which a payment was recorded; backfilled from the allocated invoice's `location_id`. Used by all payment-related reports, exports, and dashboard KPIs.
- **`LocationAccess` service** (`app/Services/Access/LocationAccess.php`): Central service returning `null` (Admin/all), `[]` (no access), or `int[]` (allowed IDs). `ensure()` throws `AuthorizationException` for forbidden locations. `allowedLocations()` returns an Eloquent collection. Results cached per user, flushed on location-pivot change.
- **`grantLocation(User, Location...)` test helper** (`tests/Pest.php`): Attaches locations via `syncWithoutDetaching` and flushes the cache.
- **Location access — Payments** (`PaymentsAccessTest.php`): `RecordPayment` stores `location_id`; `ReversePayment` enforces location access; list scoped to allowed locations; customer statement payments scoped. 25 access tests.
- **Location access — POS** (`PosAccessTest.php`): `OpenPosSession`, `CompletePosSale`, `HoldSale`, `ResumeSale`, `ClosePosSession` all call `ensure()` for the target location. `close_any_session` limited to allowed locations; user may always close own session even after losing access. POS sessions list and PDF scoped. 15 access tests.
- **Location access — Reports** (`ReportsAccessTest.php`): All 6 report services (`SalesSummaryService`, `VatSummaryService`, `ReceivablesAgingService`, `PaymentsByMethodService`, `InventoryReportService`, `VoidedInvoicesService`) accept `?array $allowedIds`. All 6 exports pass `allowedIds`. All 6 Livewire report components use `allowedLocations()` for dropdown and pass `allowedIds` to service and export. `ReportPdfController` enforces location access and passes `allowedIds` to every report type. 11 access tests.
- **Location access — Dashboard** (`DashboardService`): All KPI, chart, and list methods accept `?array $allowedIds`. Cache keys include `allowedKey()` suffix ensuring per-user isolation. Payment queries use `payments.location_id` instead of `pos_sessions` join. `Dashboard/Index.php` guards URL-forged `locationId`, passes `allowedIds` to every method, and uses `allowedLocations()` for the dropdown.

### Changed

- `PaymentsByMethodService` and `PaymentsByMethodExport`: switched location filter from `whereExists(pos_sessions join)` to `payments.location_id` for correctness.
- `DashboardService::paymentsByMethod` and `salesKpis` payment queries: switched to `payments.location_id`.
- All Livewire report components: replaced `Location::query()->where(...)` dropdown with `LocationAccess::allowedLocations()`.

## [Phase 3A: Passwords, Template Settings & Always-Thermal Receipts] - 2026-11-15

### Added

- **Password options on user create**: Admin can generate a random 16-char password (always emailed) or type a manual password (email optional). `must_change_password` checkbox defaults to ticked. Audit log records `pwd_mode`, `must_change`, `emailed` — never the plaintext.
- **Password reset in edit form**: "Reset this user's password" section (gated by `users.reset_password`) with same generate/manual/must-change/email options. Clears `password_reset_tokens` for the target. Cannot reset own, inactive, or anonymized users.
- **`InvoiceTemplate::nonThermalValues()`**: Static helper returning `['classic', 'modern', 'minimal', 'compact']` for settings validation.
- **Separate invoice and quotation template settings**: New settings keys `invoicing.invoice_template`, `invoicing.invoice_paper`, `invoicing.quotation_template`, `invoicing.quotation_paper` replace the shared `invoicing.default_template` / `invoicing.default_paper`.
- **Migration** `2026_11_14_000001_migrate_invoice_settings_keys.php`: Renames old keys and seeds quotation keys from invoice values. Run after deploying app code.
- **Tests**: `tests/Feature/Users/UserManagementTest.php` (+13 password scenarios), `tests/Feature/Invoicing/DocumentTemplateTest.php` (8 tests), `tests/Feature/Payments/ThermalReceiptTest.php` (6 tests).

### Changed

- **`CreateUser` / `ResetUserPassword` actions**: Accept `passwordMode`, `plainPassword`, `mustChange`, `emailPassword` params.
- **`Users/Index.php`**: Six new form properties; `store()` / `update()` validate and pass password options; `resetPassword()` now opens the edit form instead of resetting inline.
- **Business Settings UI**: Split "Invoice printing defaults" into three sections — Invoice template, Quotation template, POS receipts. Thermal is not selectable as an invoice or quotation template.
- **`InvoicePdfController`**: Reads template/paper from settings; ignores request params. POS invoices (`channel=pos`) always force `InvoiceTemplate::Thermal`.
- **`QuotationPdfController`**: Reads template/paper from `invoicing.quotation_template` / `invoicing.quotation_paper`; ignores request params.
- **`PaymentReceiptController`**: Always renders thermal receipt; A4 branch removed. Width from `pos.receipt_width` setting.
- **Print panel** (`invoicing/partials/print-panel.blade.php`): Template/paper pickers removed.
- **Quotation email panel** (`quotations/partials/email-panel.blade.php`): Template picker removed.

### Removed

- `resources/views/payments/receipt.blade.php` (A4 payment receipt view).
- `$printTemplate`, `$printPaper` from `Livewire/Invoicing/Index.php`.
- `$emailTemplate`, `$printTemplate`, `$printPaper` from `Livewire/Quotations/Index.php`.

## [Phase 7E: Roles & Permissions Management] - 2026-11-13

### Added

- **`config/permissions.php`**: single source of truth listing all 55 permissions grouped across 13 modules (Dashboard, Products, Inventory, Customers, Quotations, Invoices, Payments, POS, Reports, Users, Roles, Settings, Audit). Each permission has `name`, `label`, and `description`. `system_role_defaults` defines the default permission set per system role.
- **New permissions**: `roles.view`, `roles.create`, `roles.update`, `roles.delete` — Admin only by default.
- **Migration** `2026_11_13_000001_add_description_customised_at_to_roles_table.php`: adds nullable `roles.description` (text) and `roles.customised_at` (timestamp) columns.
- **Migration** `2026_11_13_000002_sync_roles_role_permissions.php`: runs `EnsureSystemRoles` to seed the new permissions.
- **Actions** in `app/Livewire/Actions/Roles/`:
  - `SaveRolePermissions`: syncs permissions with escalation guards, sets `customised_at`, clears cache.
  - `CreateRole`: creates a custom role with optional description.
  - `RenameRole`: renames a custom role (blocked for system roles).
  - `DeleteRole`: deletes a custom role with no users (blocked for system roles).
  - `ResetRolePermissions`: restores a system role to catalogue defaults and clears `customised_at`.
- **`app/Livewire/Roles/Index.php`**: split-panel component at `/admin/roles`. Role list, permission matrix, search, modals (create, rename, delete, save-confirm), users panel.
- **Views**: `resources/views/livewire/roles/index.blade.php` + 5 partials (role-list, permission-matrix, create-modal, rename-modal, delete-modal, save-confirm-modal).
- **Route** `GET /admin/roles` → `roles.index`.
- **Sidebar**: "Roles & Permissions" item (icon `shield-check`) added to the Administration group.
- **Tests** `tests/Feature/Roles/RolesModuleTest.php`: 30 tests covering catalogue, EnsureSystemRoles, system role guards, save/reset, custom CRUD, privilege escalation, audit log, access control, screen rendering, and modal dispatches.

### Changed

- **`EnsureSystemRoles`**: rewritten to read from `config/permissions.php` instead of hardcoded arrays. Admin always holds all permissions. Uncustomised system roles receive new defaults additively. Customised system roles are left untouched. `Schema::hasColumn('roles', 'customised_at')` guard preserves backwards-compat with pre-7E migrations.
- **`docs/MODULES.md`**: added Module 11 (Roles & Permissions Management); renumbered former modules 11+ to 12+.
- **`docs/ROUTING.md`**: added `/admin/roles` row.
- **`docs/SECURITY.md`**: documented three privilege-escalation rules for `SaveRolePermissions`.
- **`docs/TESTING.md`**: added Section 13 (Roles & Permissions Suite).

## [Phase 7D: Permanent User Deletion with Anonymize] - 2026-11-11

### Added

- **Migration** `2026_11_11_000001_add_anonymized_at_to_users_table.php`: adds nullable `users.anonymized_at` timestamp column.
- **`AnonymizeUser` action** (`app/Livewire/Actions/Users/AnonymizeUser.php`): wipes personal data from a user who has activity history. Sets `name = "Deleted user #id"`, `email = deleted-<id>@deleted.invalid`, random unusable password, `is_active = false`, clears 2FA and passkeys, removes roles, deletes sessions and password-reset tokens, sets `anonymized_at`. Writes `user.anonymized` audit log. Protected against self-anonymize, last-Admin, and open POS session.
- **Delete button** in the users table (permission `users.delete`) next to Deactivate/Reactivate. Hidden for already-anonymized rows.
- **Two-path delete modal**: if the target has no activity, shows a simple hard-delete confirmation. If the target has activity history, shows an anonymize explanation and requires typing the user's email address to confirm.

### Changed

- **`Users/Index.php`**: added `$hasActivity`, `$confirmEmail` properties; `confirmDelete()` now detects activity; new `anonymize()` method; `reactivate()` and `openEdit()` guard against anonymized users; `statusFilter` accepts `'deleted'`; render query excludes anonymized users from all filters except `'deleted'`; `getActivityCounts()` now includes `admin_audit_logs` as-actor count.
- **`DeleteUser` action**: added open POS session check (same guard as `DeactivateUser`).
- **`UpdateUser` action**: refuses to edit anonymized users with a `ValidationException`.
- **`ReactivateUser` action**: refuses to reactivate anonymized users with a `ValidationException`.
- **`User` model**: `anonymized_at` added to `$fillable` and casts.
- **Status filter** (`index.blade.php`): added "Deleted (anonymized)" option.
- **Status badge** in table: shows "Anonymized" (zinc) badge for anonymized rows.
- **`docs/SECURITY.md`** and **`docs/BUSINESS_WORKFLOWS.md`** updated.

### Tests added (`tests/Feature/Users/UserManagementTest.php`)

- Hard delete with open POS session refused.
- Anonymize wipes personal data and sets `anonymized_at`.
- Anonymize keeps invoice FK pointing to the row.
- Anonymize writes audit log with `original_name` / `original_email`.
- Anonymized user cannot log in.
- Anonymized user cannot be reactivated.
- Original email is reusable after anonymize.
- Anonymize refused for self / last Admin / open POS session / non-admin.
- Livewire: anonymize requires correct email confirmation.
- Livewire: anonymize succeeds with correct confirmation.
- Livewire: hard delete works for user with no activity.
- Livewire: anonymized users hidden from active/all filters, visible in deleted filter.

## [Phase 7C: Simplified Onboarding — Email Delivery of Temporary Password] - 2026-11-10

### Added

- **`TemporaryPasswordMail`** (`app/Mail/TemporaryPasswordMail.php`) + views (`resources/views/mail/temporary-password.blade.php`, `temporary-password-text.blade.php`): HTML + plain-text welcome email containing the user's login URL, email address, temporary password, and a first-login note.
- **Migration** `2026_11_10_175339_drop_email_verification_codes_table.php`: permanently drops the `email_verification_codes` table.

### Changed

- **`CreateUser` action**: password parameter removed. The action always generates a 16-character random password (`Str::password(16)`), sends `TemporaryPasswordMail` synchronously inside the DB transaction, and returns `['user' => User]`. Mail failure rolls back user creation.
- **`ResetUserPassword` action**: now sends `TemporaryPasswordMail` to the user inside the transaction. Mail failure rolls back the password change. No longer returns the plain password.
- **`ChangePassword` component**: verification-code branch removed. After a successful password change, `email_verified_at` is set to `now()` if null; always redirects to `/dashboard`.
- **`Users/Index.php`**: `$password`, `$showPasswordReveal`, `$revealedPassword` state removed. `store()` and `resetPassword()` wrap action calls in `try/catch`; mail failures surface as a form error or danger toast respectively.
- **`routes/web.php`**: `email/verify-code` route and `VerifyEmailCode` import removed; `verified:verification.code` middleware replaced with plain `auth` on the main route group.
- **`DeactivateUser` action**: `EmailVerificationService::deletePendingCodes()` call removed.

### Removed

- **`EmailVerificationService`** (`app/Services/Auth/EmailVerificationService.php`) — no longer needed.
- **`EmailVerificationCode` model** (`app/Models/EmailVerificationCode.php`).
- **`VerifyEmailCode` Livewire component** (`app/Livewire/Auth/VerifyEmailCode.php`) + blade view.
- **`VerificationCodeMail`** + views (`verification-code.blade.php`, `verification-code-text.blade.php`).
- **`password-reveal` modal partial** (`resources/views/livewire/users/partials/password-reveal.blade.php`) — passwords are no longer shown on screen.
- **Password field** removed from the new-user form (`partials/form.blade.php`).
- **`tests/Feature/Auth/EmailVerificationCodeTest.php`** — entire test file removed; superseded by updated `ChangePasswordTest` and `UserManagementTest`.

## [Phase 7B: Email Verification Code Flow] - 2026-11-08

### Added

- **Migration** `2026_11_08_000001_create_email_verification_codes_table.php`: `email_verification_codes (id, user_id FK cascade, code_hash varchar 64, expires_at, attempts smallint, used_at nullable, created_at)` with index on `user_id`.
- **`EmailVerificationCode` model** (`app/Models/EmailVerificationCode.php`): `$timestamps = false`; casts for `expires_at`, `used_at`, `created_at`; `user()` relation.
- **`EmailVerificationService`** (`app/Services/Auth/EmailVerificationService.php`): `sendCode()` (generates 6-digit code, hashes HMAC-SHA256, invalidates old codes, sends mail synchronously), `verifyCode()` (atomic verify inside transaction), `activeCode()`, `canResend()`, `resendAvailableIn()`, `recordResend()`, `deletePendingCodes()`.
- **`VerificationCodeMail`** (`app/Mail/VerificationCodeMail.php`) + views (`resources/views/mail/verification-code.blade.php`, `verification-code-text.blade.php`): HTML + plain-text email showing the 6-digit code with expiry notice.
- **`VerifyEmailCode` Livewire component** (`app/Livewire/Auth/VerifyEmailCode.php`) at route `/email/verify-code` (`verification.notice`): `verify()`, `resend()`, `logout()` with per-user+IP rate-limit on submission.
- **Blade view** `resources/views/livewire/auth/verify-email-code.blade.php`: masked email hint, digit input, resend cooldown countdown, logout link.

### Changed

- **`ChangePassword`**: after a successful password change, if `email_verified_at = null` a fresh code is sent and the user is redirected to `verification.notice`; otherwise redirects to dashboard.
- **`routes/web.php`**: `password.change` and `email/verify-code` moved to an `auth`-only group (removed from `auth,verified`) to prevent redirect loops for admin-created users.
- **`ResetUserPassword` action**: calls `EmailVerificationService::deletePendingCodes()` after resetting — email stays verified, stale pending codes are cleared.
- **`DeactivateUser` action**: calls `EmailVerificationService::deletePendingCodes()` on deactivation.
- **Users table** (`resources/views/livewire/users/partials/table.blade.php`): status column now shows four distinct badges — Inactive (red), Pending password change (yellow), Pending email verification (orange), Active (green).
- **`docs/ROUTING.md`**, **`docs/SECURITY.md`**, **`docs/TESTING.md`** updated.

## [Phase 7A: User Management] - 2026-11-06

### Added

- **Migration** `2026_11_06_000002_add_active_login_columns_to_users_table.php`: adds `users.is_active` (bool default true), `users.last_login_at` (nullable timestamp), `users.must_change_password` (bool default false).
- **Migration** `2026_11_06_000003_create_admin_audit_logs_table.php`: `admin_audit_logs (id, actor_id FK nullable, action, subject_type, subject_id, changes jsonb, ip_address, created_at)` with indexes on `(subject_type, subject_id)` and `(actor_id, created_at)`.
- **User Actions** (`app/Livewire/Actions/Users/`): `CreateUser`, `UpdateUser`, `DeactivateUser`, `ReactivateUser`, `ResetUserPassword`, `ResetTwoFactor`, `DeleteUser` — all with last-Admin protection, self-protection, privilege-escalation checks, session invalidation, and audit logging.
- **`AdminAuditLog` model** (`app/Models/AdminAuditLog.php`): static `record()` method; never logs passwords.
- **`AdminAccountProtection`** updated to count only `is_active = true` admins in `isLastAdmin`, `lockAdmins`, and `adminCount`.
- **`UserPolicy`** expanded with `viewAny`, `create`, `update`, `deactivateAdmin`, `resetPassword`, `deleteAdmin` methods.
- **`User` model** updated: fillable, casts, `deleteSessions()` method, docblock for new columns.
- **`UserFactory`** updated: defaults for new columns; `inactive()` and `mustChangePassword()` state methods.
- **Middleware** `EnforceActiveUser`: logs out inactive authenticated users on each request (web group).
- **Middleware** `EnforceMustChangePassword`: redirects `must_change_password` users to `/password/change` (exempt: profile, security, logout, Livewire).
- **`RecordLastLogin` listener**: updates `last_login_at` on `Illuminate\Auth\Events\Login`.
- **`ChangePassword` Livewire component** (`app/Livewire/Auth/ChangePassword.php`) + blade view.
- **Registration disabled**: `Features::registration()` removed from `config/fortify.php`; `Fortify::registerView()` removed from `FortifyServiceProvider`; `Fortify::authenticateUsing()` added with inactive-user check.
- **`RegistrationTest`** replaced with 2 tests asserting `/register` → 404.
- **Livewire screen** `app/Livewire/Users/Index.php` at route `/admin/users` (`users.index`): search, role/status filters, table, create modal, edit modal, details panel, action buttons, password-reveal modal.
- **Blade views** (`resources/views/livewire/users/`): `index.blade.php` + 5 partials (`table`, `form`, `details`, `delete-confirmation`, `password-reveal`).
- **Routes**: `/admin/users` (`users.index`) and `/password/change` (`password.change`) added to `routes/web.php`.
- **Sidebar**: "Administration" group now shows "Users" (requires `users.view`) and "Business settings" (requires `settings.view`).
- **Permissions**: `users.view`, `users.create`, `users.update`, `users.deactivate`, `users.reset_password`, `users.delete`, `audit.view` added to `EnsureSystemRoles`. Admin gets all; other roles get none.
- **Tests** (`tests/Feature/Users/UserManagementTest.php`): 20 tests — registration 404, create with role and audit log, privilege escalation, inactive login, session deletion on deactivate, last-Admin protection, self-protection, password reset, 2FA reset, delete with/without activity, reactivate, `last_login_at`, route auth (Admin 200 / others 403), audit log cleanliness.
- **Docs**: `MODULES.md` §11 added; `ROUTING.md`, `SECURITY.md`, `TESTING.md` updated; `CHANGELOG.md` entry added.

## [Phase 6A: Reports] - 2026-11-06

### Added

- **Report Services** (`app/Services/Reports/`): 7 services — `SalesSummaryService`, `VatSummaryService`, `ReceivablesAgingService`, `PaymentsByMethodService`, `PosSessionsService`, `InventoryReportService`, `VoidedInvoicesService`. All aggregate in SQL; no large PHP collections.
- **Livewire Report Screens** (`app/Livewire/Reports/<Area>/Index.php`): One `Index.php` per report under `Sales`, `Vat`, `Receivables`, `Payments`, `PosSessions`, `Inventory`, `VoidedInvoices`. Default date range = current month in Africa/Dar_es_Salaam timezone.
- **Blade Views** (`resources/views/livewire/reports/`): One `index.blade.php` per report with filter controls, summary table, and totals row.
- **Excel/CSV Exports** (`app/Exports/Reports/`): 7 export classes using `FromCollection`, `WithHeadings`, `WithMapping`. All text columns sanitized against formula injection.
- **PDF Export Controller** (`app/Http/Controllers/Reports/ReportPdfController.php`): Single invokable controller serving all 7 reports as A4 landscape PDFs with company header; route `GET /reports/{report}/pdf` (`reports.pdf`).
- **PDF Blade Templates** (`resources/views/reports/pdf/`): Per-report templates sharing `partials/header.blade.php` and `partials/footer.blade.php`.
- **Routes**: 7 Livewire routes + 1 PDF route added to the `Reports` section in `routes/web.php`.
- **Sidebar**: "Reports" group visible to `reports.view` with links to all 7 screens.
- **Permissions**: `reports.view` and `reports.export` added to `EnsureSystemRoles`. Admin gets both; Storekeeper and Viewer get `reports.view`; Cashier gets neither.
- **Tests** (`tests/Feature/Reports/ReportsModuleTest.php`): 15 tests covering auth checks (cashier blocked, viewer access, export permission), sales totals, exclusion of drafts/voids, date range filter, location filter, aging bucket boundaries, boundary edge case (due today = current), aging excludes paid invoices, voided invoices range, inventory stock value, PDF endpoint (200 + %PDF, 403 for cashier, 404 for unknown slug).
- **Docs**: `MODULES.md` §10 added.

### Changed

- `EnsureSystemRoles`: Added `reports.view` to Admin, Storekeeper, Viewer; added `reports.export` to Admin. Admin count 42 → 44; Storekeeper count 19 → 20; Viewer count 8 → 9.
- `InventoryCrudTest`: Role-seeder assertion counts updated to reflect new permission totals.

## [Inventory screens] - 2026-11-05

### Added

- **`ReceiveStock` Action** (`app/Livewire/Actions/Inventory/ReceiveStock.php`): Authorizes `inventory.receive`. Locks product row, resolves or creates batch for batch-tracked products (unique-per-product validation), delegates to `StockService::receive()` with unit conversion. All in one DB transaction.
- **`AdjustStock` Action** (`app/Livewire/Actions/Inventory/AdjustStock.php`): Authorizes `inventory.adjust`. Delegates signed quantity + reason to `StockService::adjust()`.
- **`TransferStock` Action** (`app/Livewire/Actions/Inventory/TransferStock.php`): Authorizes `inventory.transfer`. Delegates to `StockService::transfer()`.
- **Stock on Hand screen** (`app/Livewire/Inventory/Index.php`, route `GET /inventory` → `inventory.index`): Paginated flat rows from `stock_levels`; filters by location, category, out-of-stock, low-stock, expiring-within-N-days; ILIKE search by name/SKU/barcode. Alert badges computed from product totals across all locations. Receive/Adjust/Transfer flyout modals.
- **Stock Ledger screen** (`app/Livewire/Inventory/Ledger/Index.php`, route `GET /inventory/ledger` → `inventory.ledger`): Read-only stock movement history; filters by date range, product, location, movement type, user; paginates at 50.
- **Blade views**: `resources/views/livewire/inventory/index.blade.php` and partials (table, receive-form, adjust-form, transfer-form); `resources/views/livewire/inventory/ledger/index.blade.php` and partials (table).
- **Sidebar**: "Stock on Hand" and "Stock Ledger" links added under the Inventory group, guarded by `inventory.view`.
- **`Product` scopes**: `outOfStock()` and `lowStock()` added with PostgreSQL subqueries (safe in WHERE). `lowStock()` now correctly excludes zero-qty products and products with `reorder_level = 0`.
- **Permissions**: `inventory.view`, `inventory.receive`, `inventory.adjust`, `inventory.transfer` added to `EnsureSystemRoles`. Admin and Storekeeper get all four; Cashier and Viewer get `inventory.view` only.
- **`InventoryScreenTest`** (`tests/Feature/Inventory/InventoryScreenTest.php`): 20 tests covering authorization, receive (non-batch, new batch, existing batch, missing batch, unit conversion), adjust (positive, negative, missing reason, insufficient stock), transfer (success, same-location, insufficient stock), filters (location, category, out-of-stock), stock alert scopes, ledger (order, type filter, date filter), and ledger invariant.

### Changed

- `EnsureSystemRoles`: Admin permission count 38 → 42; Storekeeper count 15 → 19; Viewer count 7 → 8.
- `InventoryCrudTest`: Role-seeder assertion counts updated to reflect new permission totals.

## [Phase 5] - 2026-11-04

### Added

- **Migration** `add_selling_price_to_products_table`: `selling_price decimal(14,2) NOT NULL DEFAULT 0` with `CHECK >= 0`.
- **Migration** `create_pos_sessions_table`: `user_id`, `location_id`, `opened_at`, `opening_cash`, `closed_at`, `closing_cash_counted`, `expected_cash`, `difference`, `closed_by`, `notes`, `status` (CHECK `open|closed`). Partial unique index `WHERE status = 'open'` per user.
- **Migration** `add_pos_session_id_to_invoices_table`: nullable FK `pos_sessions`.
- **Migration** `add_pos_columns_to_payments_table`: `amount_tendered`, `change_given` (nullable decimal), `pos_session_id` (nullable FK).
- **Migration** `create_pos_held_sales_table`: `user_id`, `location_id`, `pos_session_id`, `customer_id`, `label`, `cart` (JSON).
- **Models**: `PosSession` (fillable, casts, `isOpen()`, `user`/`location`/`closer`/`invoices`/`payments`/`heldSales` relationships); `PosHeldSale` (fillable, `cart` JSON cast, relationships). `Product` gains `selling_price` fillable + `decimal:2` cast. `Invoice` gains `pos_session_id` fillable + `posSession()` BelongsTo. `Payment` gains `amount_tendered`, `change_given`, `pos_session_id` fillable/casts + `posSession()` BelongsTo.
- **`IssueInvoice` change**: Uses `receipt` sequence (RCT-…) for `channel = 'pos'`; `invoice` sequence (INV-…) for all other channels.
- **`RecordPayment` change**: Passes `amount_tendered`, `change_given`, `pos_session_id` from `$data` to the payment row (nullable — back-office payments unaffected).
- **`EnsureSystemRoles` change**: Replaces `pos.access` with `pos.use`, `pos.open_session`, `pos.close_session`, `pos.close_any_session`, `pos.discount`, `pos.credit_sale`. Cashier gains all POS permissions except `pos.close_any_session`.
- **Actions** in `app/Livewire/Actions/Sales/`: `OpenPosSession`, `ClosePosSession`, `CompletePosSale`, `HoldSale`, `ResumeSale`.
- **Products form/list/details**: `selling_price` field added; used as default `unit_price` when adding a product to an invoice.
- **POS Livewire screen** (`app/Livewire/Sales/Pos/Index.php`): full-screen layout (no sidebar), product search/barcode, cart with qty/price/discount, customer picker, payment panel (multiple tenders, change display), held sales panel, session open/close panel, receipt panel.
- **Layout** `resources/views/layouts/pos.blade.php`: minimal full-screen shell without sidebar.
- **Route**: `GET /pos` → `pos.index` added to the authenticated group.
- **Sidebar**: "Point of Sale" link added under the Sales group, guarded by `pos.use`.
- **`PosModuleTest`** (`tests/Feature/Pos/PosModuleTest.php`): 17 tests covering session open/close/duplicate/force-close, sale completion with RCT number and selling_price, change_given, multiple tenders, credit sale permissions, credit limit, insufficient stock, walk-in credit sale block, hold/resume/void held sale, and route authorization.

### Changed

- `Products/Index.php`: Added `sellingPrice` property, `openForm` loads it, `resetForm` clears it, `validatedData` validates and maps it, `selling_price` passed to `CreateProduct`/`UpdateProduct`.
- `Invoicing/Index.php`: `addLineItem` now seeds `unit_price` from `$product->selling_price` instead of `'0.00'`.

## [Phase 4] - 2026-11-04

### Added

- **Migrations**: `create_payments_table` (method/status/amount CHECK constraints, unique idempotency_key) and `create_payment_allocations_table` (unique payment_id+invoice_id, amount > 0 CHECK).
- **Models**: `Payment` (fillable, decimal:2 cast, BelongsTo customer/receiver/reverser, HasMany allocations, `unallocatedCredit()`, `isActive()`); `PaymentAllocation` (fillable, decimal:2 cast, BelongsTo payment/invoice). `Customer` gains `payments()` HasMany; `Invoice` gains `paymentAllocations()` HasMany.
- **`PaymentPolicy`** (`app/Policies/PaymentPolicy.php`): `viewAny`/`view` → `payments.view`; `create` → `payments.create`; `reverse` → `payments.reverse`. Registered in `AppServiceProvider`.
- **Permissions**: `payments.view`, `payments.create`, `payments.reverse` added to `EnsureSystemRoles`. Admin gets all three; Cashier gets view+create; Viewer gets view. Viewer permission count: 6 → 7.
- **`RecordPayment` action**: Idempotent (returns existing payment on key replay), customer + invoice row locking in ascending id order, allocation validation, `DocumentNumberingService::next('payment')`, invoice status transitions.
- **`AllocateCredit` action**: Applies unallocated credit from an active payment to open invoices with the same locking pattern.
- **`ReversePayment` action**: Requires `payments.reverse` + non-empty reason; restores `amount_paid`/status on each allocated invoice; marks payment reversed with audit fields.
- **`VoidInvoice` guard**: Blocks void when active payment allocations exist — "Reverse the payments first".
- **`CustomerBalance::outstanding()`**: Now subtracts unallocated credit from active payments (net outstanding = open invoice balances − unallocated credit).
- **`GetCustomerStatement`**: Removed temporary `Schema::hasTable` guards; uses live `Payment` relationship.
- **`DeleteCustomer`**: Removed temporary `Schema::hasTable` guards; blocks deletion when customer has invoices **or** payments.
- **Payments screen** (`app/Livewire/Payments/Index.php`, `resources/views/livewire/payments/`): list with search/filters/totals/sorting/pagination; "Receive payment" form with customer picker, open invoices, auto-allocate; details modal with allocation list, reversal info, inline reverse confirmation.
- **`PaymentReceiptController`** and two Blade templates (`resources/views/payments/receipt.blade.php`, `resources/views/payments/receipt-thermal.blade.php`): A4 and 80mm thermal receipt PDFs via DomPDF.
- **Routes**: `GET /payments` (`payments.index`) and `GET /payments/{payment}/receipt` (`payments.receipt`) added to the authenticated group.
- **Sidebar**: Payments link (banknotes icon) added to the Sales group between Invoices and Customers.
- **`PaymentModuleTest`** (`tests/Feature/Payments/PaymentModuleTest.php`): 22 tests covering full/partial/multi-invoice payments, overpayment credit, `AllocateCredit`, idempotency, reversal (with/without reason, twice), `VoidInvoice` block, customer balance, credit limit, auth (Cashier/Viewer), Livewire screen, receipt PDF, and validation edge cases.

### Changed

- `CustomerModuleTest`: replaced temporary `TEMPORARY` create block with real `Payment` + `PaymentAllocation` `forceCreate` calls.
- `InventoryCrudTest`: Viewer permission count assertion updated from 6 → 7.

## [Phase 3B] - 2026-11-04

### Added

- **`InvoiceTemplate` enum** (`app/Enums/InvoiceTemplate.php`): five values (`classic`, `modern`, `minimal`, `compact`, `thermal`) with `label()`, `supportedPapers()`, `defaultPaper()`, `isThermal()`, and `default()`.
- **Five Blade templates** (`resources/views/invoices/templates/`): classic, modern, minimal, compact (A5), thermal (receipt). All use DejaVu Sans, tables-only CSS for dompdf, watermark `position:fixed` rotated div, and conditional fiscal block.
- **`InvoiceDocumentData` service** (`app/Services/Invoicing/InvoiceDocumentData.php`): builds the complete view-model (company, header, customer snapshot, lines, totals, fiscal, watermark, notes, terms). Logo embedded as base64 data-URI from a local file path. `amountInWords()` converts TZS (and other currencies) to English words.
- **`RenderInvoiceDocument` action** (`app/Livewire/Actions/Invoicing/RenderInvoiceDocument.php`): authorizes via `invoices.print`; wraps render + `InvoiceDocument` creation in a locked transaction for posted invoices; draft/void invoices render only without DB record; `save` action stores to `invoices/{year}/{slug}.pdf`.
- **`InvoiceDocument` model and migration** (`database/migrations/2026_11_04_000001_create_invoice_documents_table.php`): tracks template, paper, action, is_duplicate, path, size_bytes, sha256, generated_by per render.
- **Fiscal extension point**: `FiscalProvider` interface and `NullFiscalProvider` (reads nullable fiscal columns); bound in `AppServiceProvider`; fiscal columns added to `invoices` via `database/migrations/2026_11_04_000002_add_fiscal_columns_to_invoices_table.php`.
- **`InvoicePdfController`** (`app/Http/Controllers/InvoicePdfController.php`): `render` streams PDF inline or as attachment; `download` streams a saved file from the private disk.
- **Routes**: `GET /invoices/{invoice}/pdf` (`invoices.pdf`) and `GET /invoices/{invoice}/documents/{document}` (`invoices.document.download`) added to the authenticated group in `routes/web.php`.
- **Print panel UI**: template picker, paper picker (filtered to template's `supportedPapers()`), preview iframe, Print/Download/Save buttons, and a saved-documents table with original/duplicate badges in the invoice details flyout.
- **Settings additions**: `invoicing.default_template`, `invoicing.default_paper`, `pos.receipt_width`, `business.bank_details`, `business.footer_terms` — added to `Settings\Index`, `UpdateBusinessSettings`, and the settings view.
- **`InvoiceDocumentTest` suite** (`tests/Feature/Invoicing/InvoiceDocumentTest.php`): 27 tests covering template/paper rendering, customer snapshot immutability, original/duplicate logic, draft/void watermarks, save-to-disk, auth, input validation, logo embedding, remote-access config, amount-in-words, and fiscal data.

## [Phase 3A Part 2] - 2026-11-03

### Added

- **Invoicing Screen** (`app/Livewire/Invoicing/Index.php`, `resources/views/livewire/invoicing/`):
  - Invoice list with ILIKE search, status/date/customer/location/overdue filters, sortable columns, pagination, overdue badges, and balance column.
  - Create/edit draft flyout: searchable customer picker (excludes walk-in/inactive), location picker, issue/due dates with auto-fill from `payment_terms_days`, product search by name/SKU/barcode, line items with unit/qty/price/discount, live totals via `InvoiceCalculator`, per-line non-expired stock hints via LEFT JOIN on `stock_levels`+`batches`.
  - Details flyout: live customer data for drafts, immutable snapshots for issued/voided, batch allocation rows per line item, balance, void reason, and full audit trail (creator/issuer/voider with timestamps).
  - Issue confirmation modal: `$idempotencyKey` generated server-side (`#[Locked]`), catches `InsufficientStockException` and `ValidationException`, displays `IssueInvoiceResult->creditWarning` with acknowledge-and-close option.
  - Void confirmation modal: required reason, shows `ValidationException` messages.
  - Delete confirmation modal: drafts only.
- **Route**: `GET /invoices` → `invoices.index` (`App\Livewire\Invoicing\Index`).
- **Sidebar**: Sales group now visible when user has `invoices.view` OR `customers.view`; Invoices link shown with `invoices.view`.
- **`Invoice::voider()` relationship**: `BelongsTo<User>` via `voided_by` column, used for details panel eager loading.
- **Invoicing Screen Test Suite** (`tests/Feature/Invoicing/InvoiceScreenTest.php`): 19 tests covering list/filters, draft CRUD, walk-in guards, issue/void/delete flows, idempotency, credit warning, and role-based authorization.
- **Customer VRN field**: Added optional `vrn` field (max 50) to the customer form, details panel, CSV/Excel import and export, and `UpdateCustomer`/`CreateCustomer` validation.

### Changed

- `DeleteInvoiceDraft` and `UpdateInvoiceDraft` now throw `ValidationException::withMessages` instead of `InvalidArgumentException` for non-draft invoices (user-facing error, not a programmer error).

## [Phase 3A] - 2026-11-01

### Added
- **Invoicing Actions** (`app/Livewire/Actions/Invoicing`):
  - `CreateInvoiceDraft`: Creates draft invoice with per-line tax/discount calculation, unit conversions, and validation.
  - `UpdateInvoiceDraft`: Replaces items and recalculates totals for drafts; enforces immutability for issued invoices.
  - `DeleteInvoiceDraft`: Deletes draft invoices with cascading item deletion.
  - `IssueInvoice`: Atomically validates, checks credit exposure, assigns document numbers from `DocumentNumberingService`, deducts stock via FEFO using `IssueStock`, persists batch allocations in `invoice_item_allocations`, writes customer snapshots, and marks invoice as issued with audit fields and idempotency key.
  - `VoidInvoice`: Voids issued invoices without payment history, returning exact quantities to original batches via `ReturnStock` and recording void audit fields.
  - `ValidateAndPrepareInvoiceData`: Encapsulates input validation, unit checking, product active checks, and calculator preparation.
- **Invoice Authorization**:
  - `InvoicePolicy`: Enforces permissions `invoices.view`, `invoices.create`, `invoices.update`, `invoices.issue`, `invoices.void`, `invoices.print`, with draft-only constraints on update and delete.
  - Registered `InvoicePolicy` in `AppServiceProvider`.
- **System Roles & Permissions**:
  - Updated `EnsureSystemRoles` to assign `invoices.view`, `invoices.create`, `invoices.update`, `invoices.issue`, and `invoices.print` to Cashier (excluding `invoices.void`).
  - Assigned `invoices.view` and `invoices.print` to Storekeeper.
  - Assigned `invoices.view` to Viewer.
- **Invoicing Test Suite** (`tests/Feature/Invoicing/InvoiceModuleTest.php`):
  - 28 new tests covering draft creation, updates, deletes, validations, FEFO stock deduction, batch allocation sums, insufficient stock rollback, expired batch protection, inclusive/exclusive VAT, credit limit modes, idempotency, numbering rollbacks, void stock restoration, ledger invariants, role authorization, and customer statement/deletion integration.

### Changed
- **Customer Module Cleanup**:
  - Added `invoices()` `HasMany` relationship on `Customer` model.
  - Cleaned up `GetCustomerStatement`: removed `Schema::hasTable('invoices')` and column guards, querying the relationship directly for posted statuses (`issued`, `partially_paid`, `paid`) to compute outstanding balance and total spent. Retained payments guard for Phase 4.
  - Cleaned up `DeleteCustomer`: replaced invoice schema guards with direct `$locked->invoices()->exists()` check, preventing deletion of customers with sales history. Retained payments guard for Phase 4.
  - Updated `tests/Feature/InventoryCrudTest.php` permission count assertions to reflect the new invoice permissions on Storekeeper and Viewer.
  - Fixed outdated customer statement tests in `tests/Feature/Customers/CustomerModuleTest.php` that assumed invoices table did not exist.
