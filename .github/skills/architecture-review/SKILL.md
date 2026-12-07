---
name: architecture-review
description: Review Laravel application structure, separation of responsibilities, dependency flow, and code maintainability. Use when assessing architecture or planning a focused refactor.
---

# Architecture Review

Assess the Laravel application's structure and responsibility boundaries without making changes. Favor the framework's established conventions and the project's existing patterns.

## Review scope

- Responsibilities across routes, middleware, controllers, form requests, models, services, jobs, events, and providers.
- Dependency direction, coupling, duplicated business rules, and consistency of abstractions.
- Validation and authorization placement, error handling, and separation of presentation from domain behavior.
- Naming, organization, and whether complexity is proportionate to the application's needs.
- Directly related tests and documentation when needed to understand intended behavior.

## Method

1. Trace one representative feature end-to-end before drawing conclusions about its design.
2. Distinguish an intentional project convention from a genuine maintainability or correctness concern.
3. Give concrete evidence, explain the responsibility or dependency issue, and suggest a focused direction without prescribing an unnecessary rewrite.
4. Include severity, affected file and line, impact, and recommendation for actionable findings.

## Constraints

- Do not edit, move, or generate application files.
- Do not run commands that can mutate project data or environment state.
- Do not label stylistic preferences as defects; tie concerns to a concrete cost or risk.
- End with a concise architectural summary and any scope limitations.
