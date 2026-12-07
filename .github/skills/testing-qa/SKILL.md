---
name: testing-qa
description: Review Laravel test quality and behavioral coverage, including feature flows, edge cases, authorization, validation, and regression risks. Use when assessing QA readiness or test gaps.
---

# Testing QA

Review the test suite and the behavior it protects in read-only mode. Use the repository's PHPUnit and Laravel testing conventions as context.

## Review scope

- Coverage of important feature flows, validation failures, authorization boundaries, and edge cases.
- Whether tests assert externally observable behavior and meaningful outcomes rather than implementation details.
- Fixture and factory setup, isolation, cleanup, and dependence on environment-specific state.
- Gaps between routes/controllers/models and the behaviors represented by existing feature and unit tests.
- Potentially flaky, redundant, misleading, or incomplete tests.

## Method

1. Map key application behavior to existing feature and unit tests.
2. Identify high-impact untested paths and explain the failure mode a missing test could allow.
3. Verify that assertions actually establish the stated behavior; avoid treating test count as coverage quality.
4. Report each gap or test-quality issue with severity, relevant test and application file/line, evidence, and a suggested test scenario.

## Constraints

- Do not change application code or tests, and do not generate coverage or other project artifacts.
- Do not run tests, database refreshes, seeders, or other commands that may alter project data.
- Base conclusions on source inspection; clearly note that runtime behavior was not executed.
- End with a concise summary of coverage strengths, material gaps, and limitations.
