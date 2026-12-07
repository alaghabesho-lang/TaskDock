---
name: database-optimization
description: Review Laravel database design and access patterns, including Eloquent relationships, schema constraints, indexes, and migrations. Use when assessing database correctness or query efficiency.
---

# Database Optimization

Review the application's database design and Laravel data access in read-only mode. Consider both integrity and query efficiency without changing the schema.

## Review scope

- Migrations: column types, nullability, defaults, foreign keys, unique constraints, and rollback consistency.
- Eloquent models: relationship definitions, key conventions, casts, and mass-assignment boundaries.
- Indexes and constraints aligned with observed filters, joins, ordering, and uniqueness requirements.
- Query patterns that may cause N+1 access, full-table scans, excessive row retrieval, or inconsistent writes.
- Data lifecycle, soft deletes, cascading behavior, and consistency between migrations and model usage.

## Method

1. Follow data paths from schema and model definitions to queries and their callers.
2. Tie each proposed index or constraint to a concrete query or integrity requirement; avoid speculative indexes.
3. Note database-engine-dependent assumptions and risks that cannot be confirmed from source alone.
4. Report findings with severity, affected file and line, evidence, impact, and a recommendation. Keep optimization suggestions distinct from correctness defects.

## Constraints

- Never run migrations, rollbacks, seeders, database writes, or commands that might alter project data.
- Do not modify migrations, models, schema, or database configuration.
- Do not infer the live schema or database engine unless repository evidence establishes it.
- End with a concise summary of the reviewed schema and any runtime-verification gaps.
