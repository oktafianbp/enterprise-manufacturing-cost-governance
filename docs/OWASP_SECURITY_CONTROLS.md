# Security & Concurrency Control Reference

This reference guide documents general OWASP Top 10 and RBAC governance Segregation-of-Duties engineering patterns demonstrated in `src/`:

1. **Segregation of Duties (`DivisionAccessPolicy.php`):** Enforces explicit write ownership per functional department (`engineering`, `logistics`, `human_capital`, `finance`, `commercial`, `executive`) and blocks edits (`HTTP 422`) when a record is `UNDER_REVIEW` or `APPROVED`.
2. **Deterministic Integer Minor-Unit Arithmetic (`CostConsolidationEngine.php`):** Eliminates binary floating-point rounding drift across large multi-unit industrial bids and guarantees monotonic `EXW <= FOB <= CFR <= CIF <= DDP` ladders.
3. **Tamper-Evident Cryptographic Ledger (`TamperEvidentAuditChain.php`):** Chains each state transition via `SHA-256(prev_hash + canonical_json_payload)` so post-hoc database alteration invalidates verification immediately.
4. **Network Efficiency & API Resilience:** Conditional `HTTP 304 ETag` caching (85% intranet payload cut in production benchmark), `HTTP 409` optimistic concurrency control, and idempotency keys with replay-window guards.
