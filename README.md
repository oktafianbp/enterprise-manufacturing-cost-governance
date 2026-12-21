<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/header-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="assets/header-light.svg">
  <img alt="Enterprise Cost Governance & Pricing Automation" src="assets/header-light.svg" width="880">
</picture>

# Enterprise Cost Governance & Pricing Automation

[![Architecture Verification CI](https://github.com/oktafianbp/enterprise-manufacturing-cost-governance/actions/workflows/ci.yml/badge.svg)](https://github.com/oktafianbp/enterprise-manufacturing-cost-governance/actions/workflows/ci.yml)
[![Interactive Case Study](https://img.shields.io/badge/Interactive_Case_Study-oktafianbp.github.io-0B5D4E)](https://oktafianbp.github.io/projects/enterprise-cost-governance/)

**Real Industrial Implementation (Enterprise Cost Governance & Pricing Automation - anonymized sample parameters for NDA compliance)**  
Author: **Oktafian Bayu Prakosa, S.T.** ([Case Study](https://oktafianbp.github.io/projects/enterprise-cost-governance/) · [Interactive SHA-256 Lab 04](https://oktafianbp.github.io/labs/04-cost-governance-var-sha256/) · [API / MCP Console](https://oktafianbp.github.io/api-docs/) · [ADRs](docs/adr/) · [LinkedIn](https://linkedin.com/in/oktafianbp))  
Stack: PHP 8.3 / Laravel 11, MySQL 8.0 (InnoDB), REST API (OpenAPI 3.1, Server-Sent Events), OWASP Top 10:2025, GitLab CI/CD

> **NDA & Confidentiality Scope**  
> Architecture, concurrency controls, and deterministic verification logic reflect a real industrial enterprise cost governance and pricing automation implementation. Public code artifacts, schemas, and test payloads in this repository use **anonymized sample parameters for NDA compliance** with zero proprietary corporate source code, commercial margins, internal pricing sheets, or employee records.

---

## 1. Engineering Problem Statement

Large-scale heavy manufacturing tenders require coordinated cost inputs from six distinct departments: **Engineering**, **Procurement/Logistics**, **Human Capital**, **Finance**, **Commercial/Marketing**, and **Executive Approval**. Running multi-unit industrial bids across detached spreadsheets creates four systemic failures: cross-department overwrites, floating-point currency rounding drift, concurrent edit race conditions mid-review, and unverifiable audit trails.

![Conceptual 6-Module Write Isolation Pipeline (Anonymized Sample)](docs/diagrams/conceptual_cost_flow_anonymized.svg)

---

## 2. State Locking & SHA-256 Hash-Chained Audit Trail

![Approval State Machine & SHA-256 Hash Chain (Anonymized Sample)](docs/diagrams/sha256_audit_lock_anonymized.svg)

* **Interactive Browser Case Study:** [Test Role Write-Isolation, Fixed-Point Incoterms & Live SHA-256 Tamper Detection](https://oktafianbp.github.io/projects/enterprise-cost-governance/)

| Engineering Concern | Failure Mode Prevented | Architectural Solution Implemented |
| :--- | :--- | :--- |
| **Zero-Trust Divisional IAM** | Unauthorized edits or stale permissions after staff rotation | Invite-only onboarding, atomic single-use codes, multi-division RBAC Segregation of Duties, instant active-token revocation |
| **Session & API Defense (OWASP Top 10:2025)** | Token replay, BOLA/IDOR, SSRF, CSV formula injection, Zip/XXE uploads | Database-backed refresh token rotation (`HttpOnly` + replay family revocation), DNS-pinning SSRF guard, magic-byte inspection, CSV sanitization |
| **Concurrency & State Locking** | Parallel overwrites or upstream mutations mid-review | Optimistic Concurrency Control (`HTTP 409`), idempotency keys + `300 s` anti-replay nonces, and `HTTP 422` upstream lock during review |
| **Deterministic Cost Arithmetic** | Floating-point drift across multi-unit scaling | Server-side integer minor-unit arithmetic scaling across monotonic `EXW`, `FOB`, `CFR`, `CIF`, and `DDP` Incoterms 2020 ladders |
| **Tamper-Evident Audit Ledger** | Silent database tampering on historical approvals | Cryptographic SHA-256 hash chain (`chain_hash = SHA256(prev_hash + canonical_payload)`) paired with QR-verifiable seals |
| **Network & Export Scalability** | Intranet spikes on large dossiers | Conditional `HTTP 304 ETag` caching (**85% payload reduction**), `O(1)` memory CSV streaming, async `.xlsx` / `.zip` workers |

---

## 3. Production Verification Scale

In production deployment (Laravel 11, PHP 8.3, MySQL 8.0 InnoDB, Nginx TLS 1.3, Ansible & native GitLab CI/CD), this pricing automation system passed:
* **394 Automated Unit & Feature Tests** (**`> 6,255` assertions, 100% pass rate**) across 14 domain test suites
* **29 Headless Chromium Smoke Checks** and **9 Multi-Role End-to-End Journeys**
* Evaluated initial prototypes in **Python (FastAPI, SQLAlchemy, PostgreSQL, Docker Compose)** and **TypeScript/Node.js (Express, Prisma ORM)** before standardizing the on-premise production release on **Laravel 11 & MySQL 8.0**.

---

## 4. Public Architecture Implementation (`src/` & `docs/`)

* [`src/CostConsolidationEngine.php`](src/CostConsolidationEngine.php): Fixed-point multi-unit BOM consolidation & Incoterms 2020 cost ladder (`EXW` to `DDP`).
* [`src/DivisionAccessPolicy.php`](src/DivisionAccessPolicy.php): Segregation-of-Duties write isolation across departments & `UNDER_REVIEW` / `APPROVED` state lock.
* [`src/TamperEvidentAuditChain.php`](src/TamperEvidentAuditChain.php): Append-only SHA-256 hash-chained audit ledger with cryptographic tamper detection.
* [`docs/openapi_reference_anonymized.yaml`](docs/openapi_reference_anonymized.yaml) & [`docs/OWASP_SECURITY_CONTROLS.md`](docs/OWASP_SECURITY_CONTROLS.md): Anonymized sample API schema & security reference.
* [`tests/verify_reference_architecture.php`](tests/verify_reference_architecture.php): Deterministic assertion suite executed automatically via GitHub Actions.

```bash
php tests/verify_reference_architecture.php
```

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Oktafian Bayu Prakosa, S.T.

---

## Architecture Overview

```mermaid
flowchart LR
  DIV["Six Divisions<br/>Write-Isolated Policies"] --> ENG["Fixed-Point Integer<br/>BOM + Incoterms Engine"]
  ENG --> STATE["Approval State Lock<br/>(HTTP 409 / 422)"]
  STATE --> LEDGER["SHA-256 Chained<br/>Tamper-Evident Ledger"]
```

## Governance, Decisions & Dual-Forge Mirror

* **Architecture Decision Record:** [ADR 0001](docs/adr/0001-architecture.md) · [ADR 0002](docs/adr/0002-pessimistic-innodb-locks-and-sod.md) · [ADR 0003](docs/adr/0003-fixed-point-etag-and-clean-room.md)
* **Security & Changelog:** [SECURITY.md](SECURITY.md) | [CHANGELOG.md](CHANGELOG.md)
* **GitLab Dual-Forge Profile:** [gitlab.com/oktafianbp](https://gitlab.com/oktafianbp) (automated push sync via `.github/workflows/mirror-gitlab.yml`)

## Interactive Google Colab Computational Lab

[![Open In Colab](https://colab.research.google.com/assets/colab-badge.svg)](https://colab.research.google.com/github/oktafianbp/enterprise-manufacturing-cost-governance/blob/main/notebooks/04_big4_cost_risk_montecarlo_and_sha256_audit.ipynb)

* **Notebook:** [`notebooks/04_big4_cost_risk_montecarlo_and_sha256_audit.ipynb`](notebooks/04_big4_cost_risk_montecarlo_and_sha256_audit.ipynb) (anonymized sample BOM parameters for NDA compliance: **100,000-trial** FX/Incoterms 2020 VaR P50/P90/P95, Benford's Law screening, and SHA-256 tamper forensics aligned with multi-division RBAC governance & OWASP Top 10:2025).
* **Exported 300 DPI Vector Plot:** [`docs/colab_04_cost_var_sha256_audit.svg`](docs/colab_04_cost_var_sha256_audit.svg)

<!-- DIATAXIS_V7_START -->
---

## 5. Documentation Map (Diataxis)

### Tutorial (Quickstart)

1. Copy `.env.example` to `.env`, then execute `php tests/verify_reference_architecture.php`.
2. Launch [Colab 04](https://colab.research.google.com/github/oktafianbp/enterprise-manufacturing-cost-governance/blob/main/notebooks/04_big4_cost_risk_montecarlo_and_sha256_audit.ipynb) to inspect the 100,000-trial Monte Carlo FX/Incoterms VaR model.
[![Open In Colab](https://colab.research.google.com/assets/colab-badge.svg)](https://colab.research.google.com/github/oktafianbp/enterprise-manufacturing-cost-governance/blob/main/notebooks/04_big4_cost_risk_montecarlo_and_sha256_audit.ipynb)

### How-To Guides

- Enforce multi-division Segregation of Duties (`Technology`, `Marketing`, `Logistics`, `Human Capital`, `Finance`, `Approval`).
- Detect concurrent edits cleanly via optimistic locking (`HTTP 409 Conflict`).

### Reference

- [C4 Model Architecture Diagram](docs/c4_architecture.svg)
- PHP 8.3 strict sources (`declare(strict_types=1);` in `src/` & `tests/`)
- [Security Policy](SECURITY.md) & [Changelog](CHANGELOG.md)
![C4 Model Architecture](docs/c4_architecture.svg)

### Explanation

Public repository mirrors the production enterprise cost governance and pricing automation controls (Big 4 IT audit controls, SHA-256 tamper-evident hash chaining, and ETag bandwidth reduction) using anonymized sample parameters for NDA compliance.
<!-- DIATAXIS_V7_END -->
