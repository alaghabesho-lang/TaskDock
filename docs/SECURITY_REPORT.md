# TaskDock Security Audit Report

**Review period:** Initial audit dated 2026-12-07; post-fix review dated 2026-12-08; repository evidence rechecked for this submission on 2026-12-09.
**Scope:** Read-only review of authentication, authorization, registration, CSRF, output encoding, query construction, mass assignment, and CORS. This report reflects the source and audit history available in this repository; it is not a production penetration test.

## Methodology and limitations

The review traced routes through middleware and controllers to models, migrations, Blade views, and feature tests. Findings are labeled as resolved, open/conditional, or hardening based on the recorded audit and current source. No exploit attempts, production requests, database writes, or external services were used. The existing [audit history](docs/audit-report.md) distinguishes initial findings from later remediation.

## Findings

### A-01 â€” Public registration could assign administrator privileges

- **Severity:** Critical (historical)
- **Current status:** **Resolved**
- **Evidence:** Registration is public under the `guest` group in [routes/auth.php](../routes/auth.php). The current [RegisteredUserController](../app/Http/Controllers/Auth/RegisteredUserController.php) explicitly creates the account with `role => user`; the [users migration](../database/migrations/2014_10_12_000000_create_users_table.php) also defaults the role to `user`. [RegistrationTest](../tests/Feature/Auth/RegistrationTest.php) asserts the persisted role.
- **Historical cause and impact:** Before the fix, registration omitted the role while the migration default was `admin`; [AdminMiddleware](../app/Http/Middleware/AdminMiddleware.php) grants access to accounts whose role is `admin`. A public registration could therefore gain administrative access under that earlier schema.
- **Remediation:** Explicitly assign the least-privileged public role and keep the schema default non-administrative.
- **Commit:** `0473f20` â€” *Fix public registration privilege escalation*.

### A-02 â€” Project edit/update lacked authentication and owner authorization

- **Severity:** High (historical)
- **Current status:** **Resolved**
- **Evidence:** Current [project routes](../routes/web.php) require `auth` and `admin`; [ProjectController](../app/Http/Controllers/ProjectController.php) aborts with 403 unless the authenticated user owns the project and updates only title, description, and status. [ProjectAuthorizationTest](../tests/Feature/ProjectAuthorizationTest.php) covers guests, non-admins, owner access, cross-owner denial, and preservation of ownership.
- **Historical cause and impact:** The original routes were unprotected, controller methods did not enforce ownership, and update could assign the current user as owner. This allowed unauthorized viewing/modification and ownership transfer in the earlier implementation.
- **Remediation:** Add route middleware, enforce per-project ownership in both actions, and do not accept ownership changes as part of ordinary edits.
- **Commit:** `f3f5927` â€” *Fix project editing authorization and ownership*.

### A-03 â€” Duplicate dashboard route could remove authentication

- **Severity:** Medium (historical)
- **Current status:** **Resolved**
- **Evidence:** [routes/web.php](../routes/web.php) now defines `/dashboard` once with `auth`; [DashboardAuthorizationTest](../tests/Feature/DashboardAuthorizationTest.php) checks guest redirection, authenticated access, and a single source definition. A route listing recorded in the audit showed one `GET|HEAD dashboard` route with `web` and `Authenticate` middleware. The `User` model does not implement `MustVerifyEmail`, so `verified` is not required by the current model contract.
- **Historical impact:** The duplicate definition had allowed the effective route to be registered without authentication.
- **Commit:** `0ad261b` â€” *Fix dashboard route authorization*.

### A-04 â€” Admin operations may cross resource-owner boundaries

- **Severity:** High (current assessment)
- **Current status:** **Needs Validation**; the missing scoping is visible, but intended multi-admin isolation is not established by repository evidence.
- **Evidence:** [TaskController](../app/Http/Controllers/TaskController.php) validates project and assignee IDs by existence rather than by their relationship to the current admin. [ProjectUserController](../app/Http/Controllers/ProjectUserController.php) accepts a bound project and existing user IDs without checking the project owner or user creator. [AdminCreatedUserController](../app/Http/Controllers/AdminCreatedUserController.php) edit/update/delete methods use a bound user without checking `created_by`. These administrative routes require `auth` and `admin` in [routes/web.php](../routes/web.php).
- **Potential impact:** If admins are intended to manage only their own data, an authenticated admin could modify, remove, assign, or edit resources outside their scope. No cross-admin mutation was attempted.
- **Recommended action:** Confirm the productâ€™s admin-scope policy. If isolation is required, apply policies or owner-scoped queries and validate project/user relationships within that scope; add cross-admin feature tests.
- **Severity history:** The initial report rated this Medium; the 2026-12-08 re-audit rated it High because of potential impact. The status remains conditional.

### A-09 â€” Admin-managed user role is not validated server-side

- **Severity:** Low
- **Current status:** **Hardening**
- **Evidence:** [AdminCreatedUserController](../app/Http/Controllers/AdminCreatedUserController.php) validates name, email, and password, but stores `$request->role` during both creation and update without a role validation rule. The routes are admin-protected, and the [users migration](../database/migrations/2014_10_12_000000_create_users_table.php) constrains role values to `admin` or `user`.
- **Impact:** Invalid or missing role input may produce a database error instead of a clear validation response. This does not establish a non-admin privilege-escalation path.
- **Recommended action:** Validate the role against the supported values and use only validated input.

## Control review and non-findings

| Area | Evidence and assessment |
|---|---|
| Authentication and passwords | [LoginRequest](../app/Http/Requests/Auth/LoginRequest.php) rate-limits failed login attempts. Password reset uses Laravelâ€™s password broker in [NewPasswordController](../app/Http/Controllers/Auth/NewPasswordController.php). `User` uses the `hashed` password cast in [User.php](../app/Models/User.php). Feature tests cover login, logout, reset, update, and password confirmation. |
| CSRF | [VerifyCsrfToken](../app/Http/Middleware/VerifyCsrfToken.php) has no excluded URIs. The reviewed state-changing Blade forms include `@csrf`, including registration and project/task forms. |
| XSS | The reviewed data-bearing Blade templates render values with escaped `{{ ... }}` expressions. The raw attribute output in [text-input.blade.php](resources/views/components/text-input.blade.php) is Laravelâ€™s merged component attribute bag, not evidence by itself of unescaped user content. **No XSS finding was confirmed in the reviewed templates.** |
| SQL injection | The reviewed controllers use Eloquent relationships and validated/explicit fields; no raw SQL construction (`whereRaw`, `selectRaw`, or equivalent) was identified in the reviewed application paths. This is a source review, not dynamic injection testing. |
| Mass assignment | `User` and `Project` have explicit fillable attributes. Registration assigns the role explicitly, and project/task controllers map specific fields into create/update calls rather than passing the entire request. The admin role-validation hardening item is described in A-09. |
| CORS | [cors.php](../config/cors.php) permits `*` origins but sets `supports_credentials` to `false`; the only API route found in [routes/api.php](../routes/api.php) requires `auth:sanctum`. **The wildcard alone is a False Positive as a confirmed vulnerability in this reviewed context.** Reassess if credentialed cross-origin behavior or sensitive unprotected API routes are introduced. |

## Limitations

The live `.env`, deployed database engine, production cookie/TLS settings, and external infrastructure were not inspected. No production database, network-dependent audit, or exploit test was used. A-04 needs a product-policy decision; A-09 is hardening rather than a demonstrated privilege bypass. Do not interpret these findings as proof that all vulnerabilities are fixed.
