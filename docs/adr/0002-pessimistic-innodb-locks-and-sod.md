# ADR-0002: Pessimistic InnoDB Row Locks (HTTP 409) & Division Write-Locks (HTTP 422) (Retrospective ADR)

- **Status:** Accepted (Retrospective ADR, updated 2026-12-22)
- **Original Date:** 2026-10-04
- **Live Interactive Proof:** [Lab 04 SHA-256 & Concurrency Study](https://oktafianbp.github.io/labs/04-cost-governance-var-sha256/)

## Context
Multi-department manufacturing tenders require sequential approvals across Engineering, Procurement/Logistics, Human Capital, Finance, Commercial, and Executive approvers. Parallel UI clicks or background API retries risk approving stale revisions or overwriting upstream division inputs mid-review.

## Decision
1. Wrap state-changing transitions inside database transactions using MySQL 8.0 InnoDB `lockForUpdate()` + Optimistic Concurrency version tokens (returning `HTTP 409 Conflict` to losing concurrent writers).
2. Reject edits to sections locked under `UNDER_REVIEW` or `APPROVED` with semantic `HTTP 422 Unprocessable Entity`.
3. Enforce RBAC governance Segregation of Duties across multi-division role boundaries in automated test suites (`394` automated tests, `> 6,255` assertions, 100% pass rate).

## Alternatives Rejected
- Last-write-wins ORM updates without version tokens (silently overwrites financial approvals).

## Consequences
Verified `63/64` concurrent race requests cleanly rejected (`HTTP 409`) without losing audit consistency.
