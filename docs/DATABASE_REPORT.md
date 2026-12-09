# TaskDock Database and Eloquent Review

**Review date:** 2026-12-09
**Scope:** Migrations, relationships, constraints, eager loading, indexes, rollback behavior, and data lifecycle. This is a repository-source review; no migration, rollback, seeder, or database write was run.

## Schema and relationship overview

- [User](../app/Models/User.php) defines owned `projects`, membership `teamProjects`, assigned `assignedTasks`, created `createdUsers`, and created `allTasksCreated` relationships.
- [Project](../app/Models/Project.php) defines an owner, members, and tasks.
- [Task](../app/Models/Task.php) belongs to a project and optionally an assignee.
- [projects migration](../database/migrations/2026_08_10_225044_create_projects_table.php) references the owner with a cascading foreign key.
- [tasks migration](../database/migrations/2026_08_10_234420_create_tasks_table.php) cascades project deletion and sets a deleted assignee reference to null.
- [project_user migration](../database/migrations/2026_08_10_231120_create_project_user_table.php) defines foreign keys and a composite primary key `(user_id, project_id)`.
- [users migration](../database/migrations/2014_10_12_000000_create_users_table.php) defines unique email, role values, and a nullable `created_by` reference.

## Query optimization already implemented

### A-05 â€” Task list relationships

**Status: Resolved.** [TaskController](../app/Http/Controllers/TaskController.php) eager-loads `project` and `assignee` for the admin list and `project` for My Tasks. The corresponding view accesses those relationships per row. The recorded SQLite in-memory SELECT counts are 7â†’3 for the admin list and 4â†’2 for My Tasks. [TaskListEagerLoadingTest](../tests/Feature/TaskListEagerLoadingTest.php) checks loaded relations and query counts.

### A-06 â€” Project membership counts

**Status: Resolved.** [AdminCreatedUserController](../app/Http/Controllers/AdminCreatedUserController.php) eager-loads `teamProjects` when fetching created users. The existing synthetic SQLite in-memory comparison recorded SELECT queries 5â†’2 and Total SQL Query Time 0.76â†’0.26 ms. User counts remained 3 with projects and 1 without projects. These are historical local measurements, not live-database benchmarks.

## Findings and validation needs

### A-08 â€” Migration rollback does not reverse the change

- **Severity/status:** Medium â€” **Open / Confirmed**.
- **Evidence:** [2026_08_18_010315_add_created_by_to_tasks_table.php](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php) adds `created_by` and its foreign key in `up()`, but the `down()` schema callback is empty.
- **Impact:** Rolling back this migration would not restore the prior `tasks` schema and may interfere with rollback/re-application.
- **Recommended action:** Implement a reverse operation that removes the foreign key and column in an engine-compatible order, then validate using a disposable test database before deployment. No rollback was attempted for this review.

### A-11 â€” Pivot index may not serve project-first lookups

- **Severity/status:** Low â€” **Needs Validation**.
- **Evidence:** The `project_user` migration declares a composite key beginning with `user_id`, but no explicit index beginning with `project_id`. [config/database.php](../config/database.php) defines multiple supported database drivers.
- **Uncertainty:** The actual runtime database engine, deployed schema, table cardinality, and query plan are unknown. Index behavior and performance are engine-dependent; there is no evidence that the current application is slow.
- **Recommended action:** Identify the intended engine and inspect its actual indexes and query plan in a safe environment. Add an index only if a concrete query and measurements justify it.

### A-13 â€” Cascading data deletion depends on retention policy

- **Severity/status:** Medium â€” **Needs Validation**, not a confirmed defect.
- **Evidence:** Deleting a user through [ProfileController](../app/Http/Controllers/ProfileController.php) deletes that user; the projects migration cascades owner deletion, the tasks migration cascades project deletion, and project membership rows cascade with project/user deletion.
- **Potential impact:** Account deletion can remove owned projects, their tasks, and membership links.
- **Uncertainty:** Repository evidence does not establish whether permanent deletion, transfer, or archival is the intended product policy.
- **Recommended action:** Confirm the data-retention requirement before changing schema or deletion behavior.

## Related integrity notes

- **A-10 â€” Hardening (Low):** [ProjectUserController](../app/Http/Controllers/ProjectUserController.php) validates that submitted user IDs exist, then calls `attach`; the pivot primary key prevents duplicate pairs. Repeated/already-existing assignments may fail at the constraint. This was not exercised dynamically.
- **A-09 â€” Hardening (Low):** admin user create/update stores the submitted role without an explicit validation rule, while the users schema constrains supported roles. The routes are admin-protected; no non-admin escalation is established by this observation.
- **A-04 â€” Needs Validation (High current assessment):** controller validations check global record existence in places where admin-scoped relationships may be expected. Whether this violates requirements depends on the productâ€™s multi-admin isolation policy.

## Limitations

No live schema, `.env`, production database, migration execution, rollback, seed, or EXPLAIN plan was accessed. SQLite in-memory figures are from recorded test measurements and do not establish production-engine behavior.
