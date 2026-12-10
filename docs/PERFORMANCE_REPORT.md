# TaskDock Performance Audit Report

**Review period:** Initial audit dated 2026-12-07; fixes and recorded measurements dated 2026-12-08.
**Scope:** Eloquent query counts, relationship access in lists/views, collection sizing, and request-path work. No load testing or production profiling was performed.

## Summary

The two recorded eager-loading changes address the N+1 patterns A-05 and A-06. Both have regression tests: A-05 checks its established list query counts, while A-06 checks that SELECT count does not grow when the created-user list expands from one to four users. A-07 remains a data-scale-dependent hardening concern.

## A-05 — Task list N+1 queries

- **Status:** **Resolved** — Medium.
- **Evidence:** [TaskController@index](../app/Http/Controllers/TaskController.php) eager-loads `project` and `assignee` for the admin task list. `myTasks` eager-loads `project`. The views access `project.title` and, on the admin list, `assignee.name` inside loops in [tasks/index.blade.php](../resources/views/tasks/index.blade.php) and [tasks/mytasks.blade.php](../resources/views/tasks/mytasks.blade.php).
- **Change:** Eloquent `with()` loads the relationships in batches rather than resolving them once for every task.
- **Recorded measurement:** `DB::listen` counted `SELECT` statements while requesting each list using SQLite `:memory:` and synthetic test records (three tasks, a project, and an assignee). These are query counts, not response-time measurements.

| List | Before | After |
|---|---:|---:|
| Admin task list — SELECT queries | 7 | 3 |
| My Tasks list — SELECT queries | 4 | 2 |

- **Regression test:** [TaskListEagerLoadingTest](../tests/Feature/TaskListEagerLoadingTest.php) contains two tests and 13 assertions. It checks relation-loaded state and fixed counts of 3 and 2 SELECTs, respectively.
- **Commit:** `6587f1b` — *Optimize task list eager loading*.

## A-06 — Admin-created user list N+1

- **Status:** **Resolved** — Medium.
- **Evidence:** [AdminCreatedUserController@index](../app/Http/Controllers/AdminCreatedUserController.php) calls `createdUsers()->with('teamProjects')->get()` before counting project membership in a loop; [User::teamProjects](../app/Models/User.php) is a many-to-many relation.
- **Change:** Eager-load `teamProjects` before iterating through the users.
- **Recorded measurement:** SQLite in-memory with synthetic records; query counts and SQL execution times were compared. The existing audit says the functional counts matched. The first controller elapsed-time reading was excluded because Laravels cold startup skewed it; these values are not page response times.

| Metric | Before | After |
|---|---:|---:|
| SELECT queries | 5 | 2 |
| Total SQL Query Time | 0.76 ms | 0.26 ms |
| Users with projects | 3 | 3 |
| Users without projects | 1 | 1 |

The recorded reduction is 60% in SELECT count and approximately 65.8% in total SQL query time. These measurements were not reproduced for this report. No production engine or production data was used.

- **Regression test:** [AdminCreatedUserEagerLoadingTest](../tests/Feature/AdminCreatedUserEagerLoadingTest.php) compares SELECT counts across requests with one and four created users, checks relation-loaded state, and verifies representative project statistics. It asserts no query-count growth rather than a fixed count. The test does not reproduce or assert the historical 5-to-2 measurement.
- **Commit:** `aa60999` — *Optimize admin created users query with eager loading*.

## A-07 — Unbounded collections and in-memory calculations

- **Status:** **Hardening** — Medium; the operational impact depends on dataset size.
- **Evidence:** [TaskController](../app/Http/Controllers/TaskController.php) calls `get()` for both task lists and computes overdue/upcoming counts on the resulting collection. [DashboardController](../app/Http/Controllers/DashboardController.php) loads user, project, and task relationships as collections and then calls `take()` for displayed subsets. [ProjectController](../app/Http/Controllers/ProjectController.php) and [AdminCreatedUserController](../app/Http/Controllers/AdminCreatedUserController.php) also return full relationship collections.
- **Potential impact:** Memory, query result size, and rendering work increase with the number of records. No dataset cardinality or production profiling data was available, so no response-time impact is claimed.
- **Recommended direction:** Consider database-side aggregates and pagination for full lists; use bounded queries for dashboard previews. Validate behavior and measure with representative non-production data before changing UX.

## Measurement and validation limits

- A-05 uses SQLite in-memory, synthetic fixtures, and SELECT counts; it does not measure latency.
- A-06s recorded SQL timing is aggregate query time on SQLite in-memory synthetic data, not request/controller elapsed time.
- No benchmark, load test, production trace, execution plan, or live database was used for this report.
- Full-suite runs: the earlier documented run took 25.49 seconds and the later post-fix re-audit took 6.56 seconds; both reported 35 tests, 97 assertions, and 0 failures. The latest submission-readiness run took 19.03 seconds and reported 37 tests, 112 assertions, and 0 failures. Execution time varies by environment and run conditions, so differences alone are not evidence of a performance improvement.
- The latest run and the A-06 regression test use the project's local SQLite in-memory test configuration; neither establishes production query performance or latency.
