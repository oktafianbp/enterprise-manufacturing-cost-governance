<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/header-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="assets/header-light.svg">
  <img alt="Enterprise Cost Governance and Pricing Automation" src="assets/header-light.svg" width="880">
</picture>

# Enterprise Cost Governance & Pricing Automation

[![Architecture Verification CI](https://github.com/oktafianbp/enterprise-manufacturing-cost-governance/actions/workflows/ci.yml/badge.svg)](https://github.com/oktafianbp/enterprise-manufacturing-cost-governance/actions/workflows/ci.yml)
[![Interactive Case Study](https://img.shields.io/badge/Interactive_Case_Study-oktafianbp.github.io-0B5D4E)](https://oktafianbp.github.io/projects/enterprise-cost-governance/)

**Industrial Enterprise Cost Governance & Pricing Automation Reference (Anonymized Sample Parameters for NDA Compliance)**
Author: **Oktafian Bayu Prakosa, S.T.** ([Case Study (/projects/enterprise-cost-governance/)](https://oktafianbp.github.io/projects/enterprise-cost-governance/) · [Lab 04 SHA-256 & VaR](https://oktafianbp.github.io/labs/04-cost-governance-var-sha256/) · [API / MCP Console](https://oktafianbp.github.io/api-docs/) · [Retrospective ADRs](docs/adr/) · [LinkedIn](https://linkedin.com/in/oktafianbp))
Stack: PHP 8.3 / Laravel 11, MySQL 8.0 (InnoDB), REST API (OpenAPI 3.1, SSE), OWASP Top 10:2025, GitLab CI/CD

> **NDA & Confidentiality Notice**
> The architecture, concurrency controls, and deterministic verification patterns mirror a real industrial enterprise cost governance and pricing automation system built during industrial internship work at PT Industri Kereta Api (Persero). All public PHP modules, schemas, and test fixtures in this repository use **anonymized sample parameters for NDA compliance**, with zero proprietary corporate source code, commercial margins, internal pricing sheets, or employee records.

---

## 1. Executive Overview

Multi-unit heavy manufacturing bids require synchronized cost inputs from six departments (**Engineering**, **Procurement/Logistics**, **Human Capital**, **Finance**, **Commercial/Marketing**, and **Executive Approval**). Spreadsheet-based tender workflows fail under cross-department overwrites, floating-point rounding drift, mid-review race conditions, and weak auditability.

This reference repository demonstrates the core PHP 8.3 strict-typed governance primitives: integer minor-unit Incoterms 2020 arithmetic (`EXW -> DDP`), multi-division RBAC Segregation of Duties with state locking (`HTTP 409 / 422`), and an append-only SHA-256 chained audit ledger.

---

## 2. Evidence-Tier Verification Matrix

| Engineering Metric / Control | Evidence Tier | Verified Value & Scope |
| :--- | :---: | :--- |
| **Production Private Test Suite** | **Bench / Private CI** | **`394` automated unit & feature tests (`> 6,255` assertions, 100% pass)** across 14 domain suites + **`29` headless Chromium smoke checks** and `9` multi-role E2E journeys |
| **Intranet Bandwidth Optimization** | **Bench** | Conditional `HTTP 304 ETag` caching yielding **`-85%` payload reduction** on approved bid reads |
| **Public Reference Module Verification** | **Automated CI** | `php -l` and `php tests/verify_reference_architecture.php` validate fixed-point arithmetic, SoD isolation, and SHA-256 tamper detection on every commit |
| **FX / Incoterms VaR Monte Carlo (Lab 04)** | **Simulation** | `100,000`-trial synthetic Monte Carlo P50/P90/P95 and Benford screening using anonymized sample BOM parameters |

---

## 3. Arc42 / C4 Architecture & Security Controls

```mermaid
flowchart LR
  DIV["Six Divisions<br/>Write-Isolated SoD Policies"] --> ENG["Fixed-Point Integer<br/>BOM + Incoterms Engine"]
  ENG --> STATE["Approval State Lock<br/>(HTTP 409 / 422)"]
  STATE --> LEDGER["SHA-256 Chained<br/>Tamper-Evident Ledger"]
```

![C4 Model Architecture](docs/c4_architecture.svg)

![Conceptual 6-Module Write Isolation Pipeline (Anonymized Sample)](docs/diagrams/conceptual_cost_flow_anonymized.svg)

![Approval State Machine and SHA-256 Hash Chain (Anonymized Sample)](docs/diagrams/sha256_audit_lock_anonymized.svg)

| Engineering Concern | Failure Mode Prevented | Implemented Control |
| :--- | :--- | :--- |
| **Multi-Division RBAC Access Control** | Cross-department overwrites or stale permissions | Invite-only onboarding, multi-division RBAC Segregation of Duties (`DivisionAccessPolicy.php`), instant active-token revocation |
| **OWASP Top 10:2025 API Defense** | Token replay, BOLA/IDOR, SSRF, CSV formula injection, Zip/XXE | Refresh token rotation (`HttpOnly`), DNS-pinning SSRF guard, magic-byte inspection, CSV formula sanitization |
| **Concurrency & State Locking** | Parallel overwrites or upstream mutations mid-review | InnoDB `lockForUpdate()` + Optimistic Concurrency (`HTTP 409`), idempotency keys + `300 s` nonces, `HTTP 422` lock during review |
| **Deterministic Cost Arithmetic** | Floating-point currency drift across multi-unit scaling | Server-side integer minor-unit arithmetic (`CostConsolidationEngine.php`) guaranteeing monotonic `EXW <= FOB <= CFR <= CIF <= DDP` |
| **Tamper-Evident Audit Ledger** | Silent row alteration on historical approvals | `SHA-256(prev_hash + canonical_json)` chain (`TamperEvidentAuditChain.php`); see Section 5 for DBA threat-model boundary |

---

## 4. Retrospective Architecture Decision Records (MADR v4.0)

* [ADR-0001 (Retrospective)](docs/adr/0001-architecture.md): Integer minor-unit arithmetic and SHA-256 audit chain with explicit unkeyed-hash DBA caveat.
* [ADR-0002 (Retrospective)](docs/adr/0002-pessimistic-innodb-locks-and-sod.md): Pessimistic InnoDB row locks (`HTTP 409`) and division write locks (`HTTP 422`).
* [ADR-0003 (Retrospective)](docs/adr/): Fixed-precision minor-unit math, `HTTP 304 ETag` caching, and NDA parameter anonymization.

---

## 5. Known Limitations & Rev B Security Roadmap

1. **Unkeyed SHA-256 Privileged-DBA Limitation:** Because `TamperEvidentAuditChain.php` computes an unkeyed `SHA-256` chain inside the primary database, it reliably catches casual row edits or application-layer tampering, **but a privileged DBA with direct write access could alter a historical record and recompute every downstream hash**.
2. **Rev B Cryptographic Hardening Mitigations:**
   * Sign every audit link using **HMAC-SHA256** backed by an external **KMS / HSM** key inaccessible to database administrators.
   * Replicate append-only audit logs continuously to immutable **WORM** storage outside the primary MySQL host.
   * Publish periodic **external Merkle root anchors** so any historical chain rewrite is cryptographically provable.

---

## 6. Documentation Map (Diataxis) & Local Verification

### Tutorial (Quickstart)

1. Copy `.env.example` to `.env` (anonymized sample parameters only) and run the deterministic PHP 8.3 assertion suite:
   ```bash
   php -l src/CostConsolidationEngine.php
   php -l src/DivisionAccessPolicy.php
   php -l src/TamperEvidentAuditChain.php
   php tests/verify_reference_architecture.php
   ```
2. Launch [Colab Lab 04](https://colab.research.google.com/github/oktafianbp/enterprise-manufacturing-cost-governance/blob/main/notebooks/04_big4_cost_risk_montecarlo_and_sha256_audit.ipynb) to explore the `100,000`-trial FX/Incoterms VaR **Simulation**.

### How-To Guides

* Inspect [`src/DivisionAccessPolicy.php`](src/DivisionAccessPolicy.php) to trace six-division Segregation of Duties and `UNDER_REVIEW`/`APPROVED` write guards.
* Inspect [`docs/OWASP_SECURITY_CONTROLS.md`](docs/OWASP_SECURITY_CONTROLS.md) for the OWASP Top 10:2025 control map and Rev B cryptographic anchoring design.

### Reference

* [`src/CostConsolidationEngine.php`](src/CostConsolidationEngine.php) · [`src/DivisionAccessPolicy.php`](src/DivisionAccessPolicy.php) · [`src/TamperEvidentAuditChain.php`](src/TamperEvidentAuditChain.php)
* [`docs/openapi_reference_anonymized.yaml`](docs/openapi_reference_anonymized.yaml) · [`docs/seeder_anonymized_cost_governance.json`](docs/seeder_anonymized_cost_governance.json) · [`docs/colab_04_cost_var_sha256_audit.svg`](docs/colab_04_cost_var_sha256_audit.svg)
* [SECURITY.md](SECURITY.md) · [CHANGELOG.md](CHANGELOG.md) · [GitLab Mirror](https://gitlab.com/oktafianbp)

### Explanation

Using integer minor-unit arithmetic, explicit state locks, and strict NDA anonymization allows reviewers to verify enterprise backend concurrency and security controls directly without exposing employer IP.

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Oktafian Bayu Prakosa, S.T.
