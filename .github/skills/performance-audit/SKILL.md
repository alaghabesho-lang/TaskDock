---
name: performance-audit
description: Audit Laravel code for avoidable latency and resource use, including repeated database queries, N+1 relationships, excessive work, and inefficient caching. Use when investigating application performance.
---

# Performance Audit

Perform a read-only review of Laravel request and background-job paths to identify evidence-backed performance risks.

## Review scope

- Repeated queries and N+1 access across Eloquent relationships, loops, views, and serializers.
- Query shape, selected columns, pagination, filtering, and potentially unbounded result sets.
- Repeated expensive computation, network or filesystem calls, and synchronous work in request paths.
- Cache use, cache invalidation risks, queue suitability, and resource-heavy job behavior.
- Relevant indexes only as performance dependencies; leave schema design recommendations to a database-focused review.

## Method

1. Trace the relevant entry point through controllers, services, models, views, and jobs.
2. Identify the conditions and expected frequency or data scale that make each concern material.
3. Separate confirmed inefficiencies from risks that require profiling or production metrics.
4. For each finding, provide severity, file and line, likely impact, and a concise recommendation. Do not invent benchmark numbers.

## Constraints

- Do not edit code or configuration, change cache settings, or generate profiling artifacts in the project.
- Do not run benchmarks, load tests, or commands that may mutate project data or affect shared services.
- Prefer static evidence; state when runtime profiling would be needed to confirm impact.
- End with a concise summary and any measurement limitations.
