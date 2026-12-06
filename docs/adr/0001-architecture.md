# ADR 0001: Integer Minor-Unit Cost Arithmetic and Append-Only SHA-256 Audit Chain

* **Status:** Accepted (2026-12-06)
* **Owner:** Oktafian Bayu Prakosa, S.T.

## Context & Decision

Compute all multi-unit BOM and Incoterms 2020 cost cascades using deterministic integer minor-unit arithmetic and link every sign-off transition via SHA-256 chained digests.

## Consequences

Eliminates floating-point currency rounding drift and makes post-approval tampering mathematically detectable.
