# ADR-0001: Integer Minor-Unit Cost Arithmetic and Append-Only SHA-256 Audit Chain (Retrospective ADR)

- **Status:** Accepted with Rev B Cryptographic Roadmap (Retrospective ADR, updated 2026-12-22)
- **Owner:** Oktafian Bayu Prakosa, S.T.

## Context & Decision

Compute all multi-unit BOM and Incoterms 2020 cost cascades using deterministic integer minor-unit arithmetic and link every sign-off transition via SHA-256 chained digests (`TamperEvidentAuditChain.php`).

## Known Limitation & Rev B Mitigation

An unkeyed SHA-256 hash chain detects casual or partial row tampering, but a privileged DBA with direct write access can rewrite historical rows and recompute all subsequent hashes. **Rev B** hardens non-repudiation via external KMS-backed HMAC signing, WORM log shipping, and external periodic Merkle root anchoring.

## Consequences

Eliminates floating-point currency rounding drift and makes unauthorized application-layer mutation immediately detectable, with transparent threat-model boundaries for privileged DBA adversaries.
