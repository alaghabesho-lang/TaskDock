# TaskDock Architecture and Code Review

**Review date:** 2026-12-09
**Scope:** Laravel route/controller/model boundaries, responsibility placement, duplication, maintainability, and history of the implemented fixes. This report does not propose a rewrite and does not change application code.

## Architecture overview

The application follows a small Laravel MVC structure: web routes dispatch to controllers, Eloquent models express the user/project/task relationships, and Blade templates render pages. Authentication and admin checks are applied through route middleware. The project is small enough that the absence of extra layers is not, by itself, a design defect.

The previous repository inventory recorded zero repository classes, actions, services, DTOs, strategies, or events. **That inventory is descriptive, not a finding:** introducing those patterns without a demonstrated complexity or reuse need would add indirection rather than resolve a proven problem.

## Verified implementation changes

The following changes are supported by the current source, tests, and Git history:

| Finding | Current change | Evidence | Commit |
|---|---|---|---|
| A-01 â€” registration privilege escalation | Registration explicitly assigns `user`; migration default is `user`; feature test asserts persisted role. | [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php), [users migration](../database/migrations/2014_10_12_000000_create_users_table.php), [RegistrationTest.php](../tests/Feature/Auth/RegistrationTest.php) | `0473f20` â€” Fix public registration privilege escalation |
| A-02 â€” project edit authorization | Routes require authentication/admin middleware; controller checks owner for edit and update and does not update `user_id`; feature tests cover boundaries. | [web.php](../routes/web.php), [ProjectController.php](../app/Http/Controllers/ProjectController.php), [ProjectAuthorizationTest.php](../tests/Feature/ProjectAuthorizationTest.php) | `f3f5927` â€” Fix project editing authorization and ownership |
| A-03 â€” duplicate dashboard route | One authenticated route remains; tests cover guest redirect, authenticated access, and one definition. | [web.php](../routes/web.php), [DashboardAuthorizationTest.php](../tests/Feature/DashboardAuthorizationTest.php) | `0ad261b` â€” Fix dashboard route authorization |
| A-05 â€” task list N+1 | Required relationships are eager-loaded; query-count tests added. | [TaskController.php](../app/Http/Controllers/TaskController.php), [TaskListEagerLoadingTest.php](../tests/Feature/TaskListEagerLoadingTest.php) | `6587f1b` â€” Optimize task list eager loading |
| A-06 â€” created-user list N+1 | `teamProjects` is eager-loaded before per-user counts. | [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php) | `aa60999` â€” Optimize admin created users query with eager loading |

The history shows all five fix commits on 2026-12-08. These references describe committed changes; the worktree also contains a pre-existing README change that was not part of this reviewâ€™s documentation updates.

## Remaining maintainability and correctness considerations

### A-04 â€” Admin resource ownership scope

**High â€” Needs Validation.** Several admin-only actions bind resources directly and do not consistently scope them to the acting admin. Whether this is incorrect depends on product policy. Confirm whether admins are global operators or isolated owners before defining a code change. See [TaskController.php](../app/Http/Controllers/TaskController.php), [ProjectUserController.php](../app/Http/Controllers/ProjectUserController.php), and [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php).

### A-07 â€” Full collections and in-memory calculations

**Medium â€” Hardening.** Task and dashboard paths load complete relationship collections; dashboard previews then select a few items in memory. My Tasks calculates overdue/upcoming counts from the loaded collection. The cost scales with stored records; no production dataset or latency measurement is available. See [TaskController.php](../app/Http/Controllers/TaskController.php) and [DashboardController.php](../app/Http/Controllers/DashboardController.php).

### A-09 â€” Role input validation

**Low â€” Hardening.** Admin user creation/update use request role input without explicit server-side role validation. Routes are admin-protected and the database constrains enum values, so the demonstrated concern is robust validation/error handling, not a confirmed privilege escalation. See [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php).

### A-10 â€” Membership attach behavior

**Low â€” Hardening.** `ProjectUserController::store` calls `attach` after checking user existence but without validating duplicate IDs or existing membership. The composite primary key can reject repeated pairs. The UI hiding assigned members is not a server-side guarantee. See [ProjectUserController.php](../app/Http/Controllers/ProjectUserController.php) and [project_user migration](../database/migrations/2026_08_10_231120_create_project_user_table.php).

### A-12 â€” Incomplete feature coverage

**Low â€” Partially Resolved.** Registration role, dashboard authorization, project edit authorization, and task-list eager loading have tests. Important CRUD, task ownership, project membership, and admin user scope paths remain without equivalent feature coverage. See [tests/Feature](../tests/Feature).

## Review limitations

The source and recorded audit history were reviewed; no code was changed and no tests were run for this report. There is no evidence requiring repositories/services/actions/DTOs solely to satisfy a pattern checklist. Resolve policy questions and add tests for remaining behavior before undertaking broader refactoring.
