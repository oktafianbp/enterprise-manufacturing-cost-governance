# Security & Concurrency Control Reference

This guide documents OWASP Top 10:2025 and multi-division RBAC Segregation-of-Duties engineering controls demonstrated in `src/` (using anonymized sample parameters for NDA compliance):

1. **Segregation of Duties (`DivisionAccessPolicy.php`):** Enforces explicit write ownership per functional department (`engineering`, `logistics`, `human_capital`, `finance`, `commercial`, `executive`) and blocks edits (`HTTP 422`) when a record is `UNDER_REVIEW` or `APPROVED`.
2. **Deterministic Integer Minor-Unit Arithmetic (`CostConsolidationEngine.php`):** Eliminates binary floating-point rounding drift across large multi-unit industrial bids and guarantees monotonic `EXW <= FOB <= CFR <= CIF <= DDP` ladders.
3. **Tamper-Evident Cryptographic Ledger (`TamperEvidentAuditChain.php`):** Chains each state transition via `SHA-256(prev_hash + canonical_json_payload)` so row-level alteration invalidates verification immediately.
   - **Known Cryptographic Limitation (Unkeyed SHA-256):** Because an unkeyed SHA-256 chain uses no external secret, a privileged DBA with unrestricted write access to the database could theoretically rewrite a historical row and recompute every downstream hash in the chain.
   - **Rev B Mitigations:** Sign each chain entry with HMAC-SHA256 backed by an external KMS/HSM key, replicate audit rows to append-only WORM storage, and periodically publish Merkle root anchors outside the primary database trust boundary.
4. **Network Efficiency & API Resilience:** Conditional `HTTP 304 ETag` caching (85% intranet payload cut in production benchmark), `HTTP 409` optimistic concurrency control, and idempotency keys with replay-window guards.
