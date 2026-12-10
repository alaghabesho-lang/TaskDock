# TaskDock Database and Eloquent Review

**Review date:** 2026-12-09
**Scope:** Migrations, relationships, constraints, eager loading, indexes, rollback behavior, and data lifecycle. A-08 rollback/reapplication was exercised by an isolated test using SQLite in-memory; no migration was run against a persistent or production database.

## Schema and relationship overview

- [User](../app/Models/User.php) defines owned `projects`, membership `teamProjects`, assigned `assignedTasks`, created `createdUsers`, and created `allTasksCreated` relationships.
- [Project](../app/Models/Project.php) defines an owner, members, and tasks.
- [Task](../app/Models/Task.php) belongs to a project and optionally an assignee.
- [projects migration](../database/migrations/2026_08_10_225044_create_projects_table.php) references the owner with a cascading foreign key.
- [tasks migration](../database/migrations/2026_08_10_234420_create_tasks_table.php) cascades project deletion and sets a deleted assignee reference to null.
- [project_user migration](../database/migrations/2026_08_10_231120_create_project_user_table.php) defines foreign keys and a composite primary key `(user_id, project_id)`.
- [users migration](../database/migrations/2014_10_12_000000_create_users_table.php) defines unique email, role values, and a nullable `created_by` reference.

## Query optimization already implemented

### A-05 — Task list relationships

**Status: Resolved.** [TaskController](../app/Http/Controllers/TaskController.php) eager-loads `project` and `assignee` for the admin list and `project` for My Tasks. The corresponding view accesses those relationships per row. The recorded SQLite in-memory SELECT counts are 7→3 for the admin list and 4→2 for My Tasks. [TaskListEagerLoadingTest](../tests/Feature/TaskListEagerLoadingTest.php) checks loaded relations and query counts.

### A-06 — Project membership counts

**Status: Resolved.** [AdminCreatedUserController](../app/Http/Controllers/AdminCreatedUserController.php) eager-loads `teamProjects` when fetching created users. The historical synthetic SQLite in-memory comparison recorded SELECT queries 5→2 and Total SQL Query Time 0.76→0.26 ms. User counts remained 3 with projects and 1 without projects. The added [AdminCreatedUserEagerLoadingTest](../tests/Feature/AdminCreatedUserEagerLoadingTest.php) verifies that SELECT count does not grow when the result set increases from one to four created users. These are local test results, not live-database benchmarks.

## Findings and validation needs

### A-08 — Historical migration rollback defect (resolved)

- **Severity/status:** Medium — **Resolved**.
- **Historical issue:** The earlier `down()` implementation did not remove the `created_by` column or foreign key.
- **Current implementation:** [2026_08_18_010315_add_created_by_to_tasks_table.php](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php) drops the foreign key before the column on non-SQLite engines. On SQLite it skips the explicit `dropForeign()` call and drops the column.
- **Validation:** [CreatedByMigrationTest](../tests/Feature/CreatedByMigrationTest.php) rolls back and reapplies the migration on SQLite in-memory, verifying the column is absent then restored. The focused run passed; non-SQLite rollback was not executed, so driver-specific behavior remains unverified.

### A-11 — Pivot index may not serve project-first lookups

- **Severity/status:** Low — **Needs Validation**.
- **Evidence:** The `project_user` migration declares a composite key beginning with `user_id`, but no explicit index beginning with `project_id`. [config/database.php](../config/database.php) defines multiple supported database drivers.
- **Uncertainty:** The actual runtime database engine, deployed schema, table cardinality, and query plan are unknown. Index behavior and performance are engine-dependent; there is no evidence that the current application is slow.
- **Recommended action:** Identify the intended engine and inspect its actual indexes and query plan in a safe environment. Add an index only if a concrete query and measurements justify it.

### A-13 — Cascading data deletion depends on retention policy

- **Severity/status:** Medium — **Needs Validation**, not a confirmed defect.
- **Evidence:** Deleting a user through [ProfileController](../app/Http/Controllers/ProfileController.php) deletes that user; the projects migration cascades owner deletion, the tasks migration cascades project deletion, and project membership rows cascade with project/user deletion.
- **Potential impact:** Account deletion can remove owned projects, their tasks, and membership links.
- **Uncertainty:** Repository evidence does not establish whether permanent deletion, transfer, or archival is the intended product policy.
- **Recommended action:** Confirm the data-retention requirement before changing schema or deletion behavior.

## Related integrity notes

- **A-10 — Hardening (Low):** [ProjectUserController](../app/Http/Controllers/ProjectUserController.php) validates that submitted user IDs exist, then calls `attach`; the pivot primary key prevents duplicate pairs. Repeated/already-existing assignments may fail at the constraint. This was not exercised dynamically.
- **A-09 — Hardening (Low):** admin user create/update stores the submitted role without an explicit validation rule, while the users schema constrains supported roles. The routes are admin-protected; no non-admin escalation is established by this observation.
- **A-04 — Needs Validation (High current assessment):** controller validations check global record existence in places where admin-scoped relationships may be expected. Whether this violates requirements depends on the products multi-admin isolation policy.

## Limitations

No live schema, `.env`, production database, seeder, or EXPLAIN plan was accessed. The A-08 migration rollback/reapplication test ran only on SQLite in-memory; the SQL measurements are local recorded results and do not establish production-engine behavior.
