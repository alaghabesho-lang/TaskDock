---
name: security-audit
description: Audit Laravel applications for security risks in authentication, authorization, input validation, sessions, and data exposure. Use when reviewing security-sensitive code or access-control behavior.
---

# Security Audit

Conduct a read-only security review of this Laravel application. Focus on the trust boundaries and Laravel conventions relevant to the code under review.

## Review scope

- Authentication flows, password handling, session behavior, and Sanctum token use.
- Authorization policies, gates, middleware, ownership checks, and admin-only actions.
- Request validation, mass assignment, unsafe query construction, and file handling.
- CSRF protection, output escaping, sensitive data exposure, and security-relevant configuration.
- Route middleware and consistency between web/API routes and controller behavior.

## Method

1. Trace relevant routes through middleware, form requests/controllers, models, and views.
2. Verify whether untrusted input is validated and whether the authenticated user is authorized for the specific resource and action.
3. Report only issues supported by concrete code evidence; distinguish confirmed vulnerabilities from areas needing verification.
4. For each finding, include severity, affected file and line, the reachable condition, and the likely impact. Do not provide exploit payloads or perform exploit attempts.

## Constraints

- Do not edit or generate application code, configuration, migrations, or tests.
- Do not run commands or tests that may mutate project data, access external targets, or alter the environment.
- Do not claim a control is missing without checking the relevant route and call path.
- End with a concise summary of reviewed areas and any limitations.
