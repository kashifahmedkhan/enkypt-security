# Enkypt Security — Phase 2 Backlog (Post-Week 14)

**Created:** February 20, 2026  
**Scope:** Deferred architecture and agency-platform expansion items split from `docs/plan.md`.

## Deferred Items

### 14(b) Centralized scan orchestrator (network-safe queue/runner)
- **What:** Build a centralized multisite-safe orchestration layer for queued scans, retries, and deterministic execution.
- **Feasibility:** High (incremental extension of current multisite scan flow).
- **Pros:** Better reliability, clearer status, fewer missed subsite scans.
- **Cons:** Adds queue/state complexity and operational testing overhead.

### 14(c) Agency control-plane architecture (tenants, customers, sites)
- **What:** Define multi-tenant data model and service boundaries for agency-level management across many customer sites.
- **Feasibility:** Medium (new domain model and auth boundaries).
- **Pros:** Enables scalable agency operations and future SaaS-style management.
- **Cons:** Significant architecture, security, and lifecycle complexity.

### 14(d) Customer provisioning + per-domain entitlement keys
- **What:** Provision customer/site records and issue per-domain entitlement credentials with revocation/rotation support.
- **Feasibility:** Medium.
- **Pros:** Strong licensing control and cleaner customer isolation.
- **Cons:** Requires entitlement service, key lifecycle handling, and support workflows.

### 14(e) White-label build pipeline + signed distribution packages
- **What:** Automate branded package generation and cryptographic signing for distribution integrity.
- **Feasibility:** Medium.
- **Pros:** Agency-ready branding and stronger package trust.
- **Cons:** CI/CD complexity, signing key management, and release governance overhead.

### 14(f) Optional remote install connector (OAuth/Application Password flow)
- **What:** Optional remote installer channel to connect and deploy plugin updates to customer sites securely.
- **Feasibility:** Medium-Low (security and compatibility heavy).
- **Pros:** Faster onboarding and centralized deployment control.
- **Cons:** Higher security surface area, support burden, and host compatibility variance.

### 14(g) Agency dashboard for fleet health/threat reporting
- **What:** Agency-level dashboard aggregating health scores, incidents, alerts, and compliance posture across sites.
- **Feasibility:** Medium.
- **Pros:** High-value visibility for agencies and managed security workflows.
- **Cons:** Requires robust data ingestion, normalization, and retention policies.

### 14(h) Pricing/plan model (Scale vs Agency) + support/SLA boundaries
- **What:** Formalize packaging and operations model for Scale vs Agency tiers, including support/SLA commitments.
- **Feasibility:** High (product/ops design), implementation effort depends on selected architecture.
- **Pros:** Clear go-to-market and support expectations.
- **Cons:** May require billing, entitlement, and support process refactors.

## Recommendation

Use 14(b) as the first Phase 2 execution step after Week 14(a), because it directly improves multisite scan reliability and creates the technical base needed by 14(g).
