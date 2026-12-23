# ADR-0003: Fixed-Precision Minor-Unit Arithmetic, ETag 304 Caching & NDA Parameter Anonymization (Retrospective ADR)

- **Status:** Accepted (Retrospective ADR, updated 2026-12-22)
- **Original Date:** 2026-10-08
- **Live Interactive Proof:** [Remote MCP Server (/api-docs/)](https://oktafianbp.github.io/api-docs/)

## Context
Scaling 2,000-unit manufacturing BOMs across Incoterms 2020 stages (`EXW -> FOB -> CFR -> CIF -> DDP`) with IEEE-754 floating-point values introduces rounding drift, while shipping public reference code must strictly protect employer NDA secrets.

## Decision
1. Represent monetary quantities in deterministic fixed-precision integer minor units on the server with monotonic Incoterms assertions.
2. Cache immutable approved snapshots using conditional `HTTP 304 ETag` headers (**-85% payload reduction**).
3. Enforce strict NDA data isolation in public artifacts using anonymized sample parameters with zero proprietary class names, customer strings, or internal margins. (This ADR filename is preserved to maintain stable documentation links.)

## Alternatives Rejected
- Float/double JSON summing or publishing internal employer source code or screenshots.

## Consequences
Deterministic bitwise parity across 2,000-line BOM rollups alongside strict NDA compliance.
