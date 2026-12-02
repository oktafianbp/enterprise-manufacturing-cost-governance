# Enterprise Multi-Division Manufacturing Cost & Approval Governance

**Reference Architecture & Deterministic Pattern Showcase**  
Author: **Oktafian Bayu Prakosa, S.T.** ([Portfolio](https://bit.ly/oktafianbp-portfolio) · [LinkedIn](https://linkedin.com/in/oktafianbp))  
Stack: PHP 8.3 / Laravel 11 Architecture Patterns, MySQL 8.0 (InnoDB), REST API (OpenAPI 3.1, Server-Sent Events), GitLab CI/CD

> **Intellectual Property & Confidentiality Notice**  
> This repository presents a **vendor-neutral, clean-room reference implementation** of architectural patterns for multi-department industrial bid estimation and executive sign-off governance. All domain models, formulas, unit costs, and role structures in this repository use **generic, illustrative manufacturing dummy data**. Zero proprietary corporate source code, internal pricing sheets, commercial margins, employee records, or internal policy documents are included.

---

## 1. Engineering Problem Statement

Large-scale heavy manufacturing tenders (such as multi-car rail vehicles, power substations, or industrial skids) require coordinated cost inputs from six distinct departments: **Engineering**, **Procurement/Logistics**, **Human Capital**, **Finance**, **Commercial/Marketing**, and **Executive Approval**.

When organizations run this workflow across detached spreadsheets, four systemic failures emerge:
1. **Cross-Department Overwrites:** Procurement or commercial edits accidentally alter engineering Bill of Materials (BOM) quantities or work-center labor hours.
2. **Floating-Point & Multi-Currency Drift:** Repeated client-side conversions across foreign currencies and Incoterms 2020 delivery stages introduce rounding discrepancies on high-value bids.
3. **Concurrent Edit Race Conditions:** Upstream cost tables change silently while an executive committee is reviewing a submitted quote.
4. **Unverifiable Audit History:** Spreadsheet cell edits leave no cryptographic trail showing who changed a cost driver before final sign-off.

---

## 2. Six-Domain Architectural Isolation

Rather than sharing mutable spreadsheets, the platform enforces strict write boundaries across six functional modules, backed by **Segregation of Duties (ISO 37001)** and **Zero-Trust RBAC**:

```text
+-------------------+    +-------------------+    +-------------------+
|  1. Engineering   |    |   2. Logistics    |    | 3. Human Capital  |
|  Multi-Unit BOM   |    |  Multi-FX Rates & |    | Shop-Floor Labor  |
| & Local Content % |    |  Incoterms 2020   |    | & Machine Tariffs |
+---------+---------+    +---------+---------+    +---------+---------+
          |                        |                        |
          +------------------------+------------------------+
                                   |
                                   v
          +------------------------+------------------------+
          |             4. Finance & Risk Policy            |
          |    Financing Rates, Bank Guarantees, Cashflow   |
          +------------------------+------------------------+
                                   |
                                   v
          +------------------------+------------------------+
          |      5. Commercial Consolidation Engine         |
          |  Fixed-Point Aggregation + Pre-Flight 5-Gate QA |
          +------------------------+------------------------+
                                   |
                                   v
          +------------------------+------------------------+
          |      6. Tiered Executive Approval Workflow      |
          |  Revision Hard-Lock + SHA-256 Hash-Chained Log  |
          +-------------------------------------------------+
```

---

## 3. Core Production Engineering Patterns

| Engineering Concern | Failure Mode Prevented | Architectural Solution Implemented |
| :--- | :--- | :--- |
| **Zero-Trust Divisional IAM** | Unauthorized registration or stale permissions after staff rotation | Invite-only onboarding with atomic single-use codes, intra/inter-division role transfer, and instant active-token revocation |
| **Session & API Defense (OWASP Top 10)** | Token replay, BOLA/IDOR, SSRF, CSV formula injection, and Zip/XXE uploads | Database-backed refresh token rotation (`HttpOnly` cookie + replay family revocation), DNS-pinning SSRF guard, magic-byte file inspection, and leading-character CSV sanitization |
| **Concurrency & State Locking** | Parallel overwrites or upstream mutations during active executive review | Optimistic Concurrency Control (`HTTP 409` on timestamp mismatch), short-window idempotency keys + 300 s anti-replay nonces, and `HTTP 422` upstream lock while under review |
| **Deterministic Cost Arithmetic** | Floating-point drift across multi-unit scaling and Incoterms cascades | Server-side integer minor-unit arithmetic scaling cleanly up to 2,000 units across `EXW`, `FOB`, `CFR`, `CIF`, and `DDP` delivery ladders |
| **Tamper-Evident Audit Ledger** | Silent database tampering on historical bid approvals | Cryptographic SHA-256 hash chain (`chain_hash = SHA256(prev_hash + canonical_payload)`) paired with QR-verifiable approval seals |
| **Network & Export Scalability** | Intranet bandwidth spikes and browser timeouts on large tender dossiers | Conditional `HTTP 304 ETag` caching (**85% payload reduction**), `O(1)` memory chunked CSV streaming, and asynchronous OpenXML `.xlsx` / `.zip` manifest workers with stale-job recovery |

---

## 4. Production Verification Scale

In production deployment (Laravel 11, PHP 8.3, MySQL 8.0 InnoDB, Nginx TLS 1.3, Ansible & GitLab CI/CD native pipeline), this architecture was validated through:

* **394 Automated Unit & Feature Tests** (**>6,255 assertions, 100% pass rate**) across 14 domain test suites covering arithmetic invariants, RBAC/BOLA boundaries, token rotation, concurrency locks, and export integrity.
* **29 Headless Chromium Smoke Checks** and **9 Multi-Role End-to-End Journeys** verifying zero console/runtime errors across all six departmental workspaces.
* **Multi-Stack Architectural Prototyping:** Evaluated initial prototypes across containerized **Python (FastAPI, SQLAlchemy, PostgreSQL, Docker Compose)** and **TypeScript/Node.js (Express, Prisma ORM)** before standardizing the production release on **Laravel 11 & MySQL 8.0** to align with strict on-premise enterprise infrastructure governance.

---

## 5. Standalone Clean-Room Reference Code (Included)

This repository includes a self-contained, zero-dependency PHP 8.2+ reference implementation demonstrating the three core invariants using generic manufacturing dummy data:

* [`src/CostConsolidationEngine.php`](src/CostConsolidationEngine.php): Fixed-point multi-unit BOM consolidation and monotonic Incoterms 2020 cost ladder (`EXW` to `DDP`).
* [`src/DivisionAccessPolicy.php`](src/DivisionAccessPolicy.php): Segregation-of-Duties write isolation across departments and `UNDER_REVIEW` / `APPROVED` state-lock enforcement.
* [`src/TamperEvidentAuditChain.php`](src/TamperEvidentAuditChain.php): Append-only SHA-256 hash-chained audit log with cryptographic tamper detection.
* [`tests/verify_reference_architecture.php`](tests/verify_reference_architecture.php): Deterministic assertion suite executed automatically on every push via GitHub Actions.

### Run Locally

```bash
php tests/verify_reference_architecture.php
```

---

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Oktafian Bayu Prakosa, S.T.
