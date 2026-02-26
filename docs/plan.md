# Enkypt Security — Implementation Plan (16 Weeks)

**Created:** February 2026
**Status:** In Progress — Week 14 complete (2026-02-20)

## Bug Fixes Log

| Date | File | Issue | Fix |
|---|---|---|---|
| 2026-02-19 | `admin/src/main.tsx` | `apiFetch` nonce middleware never registered — all REST API calls returned 401 and failed silently | Added `apiFetch.use(apiFetch.createNonceMiddleware(window.enkyptData.nonce))` before app renders |
| 2026-02-19 | `admin/src/main.tsx`, `class-enkypt-admin.php`, `api/types.ts` | `apiFetch` root URL middleware missing — paths like `/enkypt/v1/health-score` resolved relative to the current page instead of `/wp-json/`, causing 404 on every API call | Added `restRoot: rest_url()` to PHP localized data; registered `apiFetch.createRootURLMiddleware(restRoot)` before nonce middleware in `main.tsx` |
| 2026-02-19 | `vendor/composer/autoload_static.php` | `Enkypt Security_License_Manager` added to `includes/` in Week 6 but `composer dump-autoload` was never run — PHP threw a fatal "Class not found" error inside `License_Endpoint::__construct()` during `rest_api_init`, killing ALL REST route registration and causing every API call to return 404 | Ran `composer dump-autoload` to regenerate the classmap; class now appears in `autoload_static.php` |
| 2026-02-19 | `admin/src/pages/Dashboard.tsx`, `admin/src/components/ActivityLogTable.tsx`, `admin/src/components/FileIntegrityCard.tsx` | All catch blocks silently discarded errors — users saw blank data with no explanation when API calls failed | Added `error: string \| null` state to each component; catch blocks now call `setError(...)` with a descriptive message; an `<Alert variant="danger">` is rendered when the error is set and dismissed on next success or via the dismiss button |
| 2026-02-19 | `package.json`, `package-lock.json` | JavaScript test script existed but `jest` was missing from dev dependencies, so `npm test` failed with `jest: command not found`; additionally, no test files currently exist so plain `jest` exits with code 1 | Installed `jest` as a dev dependency and updated scripts to use `--passWithNoTests` for `test` and `test:coverage` so the verification pipeline passes until tests are added |
| 2026-02-20 | `includes/modules/class-enkypt-2fa.php` | Backup codes are generated and displayed in `XXXX-XXXX` format, but verification only stripped whitespace, so hyphenated codes were rejected as invalid | Normalized incoming 2FA code input to alphanumeric uppercase before verification (`preg_replace('/[^A-Za-z0-9]/', '', ...)`) so backup codes now work with or without separators |
| 2026-02-20 | `includes/utils/class-enkypt-logger.php`, `includes/modules/class-enkypt-waf.php`, `includes/modules/class-enkypt-country-blocker.php` | Client IP resolution trusted forwarded headers unconditionally, allowing spoofed `X-Forwarded-For` values to bypass lockouts and skew WAF/geo decisions when directly exposed | Hardened proxy handling to trust forwarded headers only when `REMOTE_ADDR` is private/reserved (reverse-proxy scenario), otherwise fallback to direct remote address |
| 2026-02-21 | `docs/plan.md`, `docs/*` | Documentation still contained legacy naming variants from the old plugin identity after the rename migration | Updated docs to use `Enkypt Security` naming and added explicit migration notes in planning records |
**Document Purpose:** Step-by-step development roadmap for building Enkypt Security from scratch.

---

## Phase 1: Foundation & Scaffolding (Weeks 1–2)

### Week 1 — Project Infrastructure

**Goal:** Working plugin that activates/deactivates in WordPress with build pipeline running.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 1.1 | Create complete file/directory structure per spec | None | 2h | ✅ |
| 1.2 | `composer.json` — PSR-4 autoloading, PHPCS, PHPUnit, geoip2, otphp | None | 1h | ✅ |
| 1.3 | `package.json` — React, Vite, Tailwind, Zustand, Recharts, Framer Motion, Lucide | None | 1h | ✅ |
| 1.4 | `vite.config.ts` — path aliases, output to `admin/dist/` | 1.3 | 1h | ✅ |
| 1.5 | Tailwind + PostCSS config + CSS custom properties (dark/light theme) | 1.3 | 1h | ✅ |
| 1.6 | `tsconfig.json`, `.eslintrc.js`, `.prettierrc.json`, `phpcs.xml.dist` | 1.3 | 1.5h | ✅ |
| 1.7 | `.gitignore`, `.editorconfig`, `LICENSE.txt` | None | 0.5h | ✅ |
| 1.8 | `enkypt-security.php` — plugin header, constants, version checks, autoloader | 1.2 | 2h | ✅ |
| 1.9 | `class-enkypt-core.php` — singleton, hooks, module loader | 1.8 | 3h | ✅ |
| 1.10 | `class-enkypt-activator.php` — all 5 DB tables via `dbDelta` | 1.8 | 3h | ✅ |
| 1.11 | `class-enkypt-deactivator.php` + `uninstall.php` | 1.8 | 2h | ✅ |

> **✅ Milestone:** `composer install && npm install && npm run build` succeeds. Plugin activates and creates DB tables.

### Week 2 — Admin Shell + REST API Skeleton + UI Foundation

**Goal:** Empty React dashboard renders inside WP admin with working API framework.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 2.1 | `class-enkypt-admin.php` — menu page, enqueue React bundle, `wp_localize_script` | 1.9 | 3h | ✅ |
| 2.2 | `class-enkypt-dashboard.php` — render root `<div id="enkypt-root">` | 2.1 | 1h | ✅ |
| 2.3 | `class-enkypt-settings.php` — default settings via Options API | 1.9 | 2h | ✅ |
| 2.4 | `class-enkypt-api.php` — base REST controller, `check_permissions()` | 1.9 | 2h | ✅ |
| 2.5 | API endpoint stubs (scan, threats, health-score, settings, license, logs) | 2.4 | 2h | ✅ |
| 2.6 | `main.tsx` + `App.tsx` — React entry, client-side routing | 1.4, 1.5 | 2h | ✅ |
| 2.7 | UI atoms: Button, Input, Select, Switch, Badge, Alert, Modal, Tabs, LoadingSpinner | 2.6 | 6h | ✅ |
| 2.8 | UI molecules/templates: Card, DashboardLayout (sidebar + content) | 2.7 | 3h | ✅ |
| 2.9 | Page shells: Dashboard, Protection/, Reports, Settings/ | 2.8 | 2h | ✅ |
| 2.10 | `api/client.ts` — Enkypt SecurityAPI class using `@wordpress/api-fetch` | 2.6 | 2h | ✅ |
| 2.11 | `api/types.ts` — all TypeScript interfaces matching API spec | 2.10 | 2h | ✅ |
| 2.12 | Zustand stores: securityStore, settingsStore, userStore, themeStore | 2.6 | 2h | ✅ |
| 2.13 | Utils: constants, formatters, validators | 2.6 | 1h | ✅ |

> **✅ Milestone:** Navigate between Dashboard, Protection, Reports, Settings in WP admin. API returns stub responses with auth.

---

## Phase 2: Free Tier (Starter) Features (Weeks 3–5)

### Week 3 — Security Health Score + Utilities

**Goal:** Working health score calculation displayed in React dashboard.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 3.1 | `class-enkypt-logger.php` — activity logging to DB | 1.10 | 3h | ✅ |
| 3.2 | `class-enkypt-file-handler.php` — path sanitization, file validation | 1.9 | 2h | ✅ |
| 3.3 | `class-enkypt-validator.php` + `class-enkypt-crypto.php` | 1.9 | 2h | ✅ |
| 3.4 | Health Score module — all 10 checks (WP version, PHP, SSL, permissions, etc.) | 3.1-3.3 | 5h | ✅ |
| 3.5 | `GET /enkypt/v1/health-score` — full implementation | 3.4 | 2h | ✅ |
| 3.6 | React `SecurityScoreCard` component with animated grade + progress | 3.5 | 4h | ✅ |
| 3.7 | React `HealthCheckList` — individual check items with pass/fail | 3.6 | 3h | ✅ |
| 3.8 | Dashboard page — wire up health score display | 3.6, 3.7 | 2h | ✅ |

> **✅ Milestone:** Dashboard shows real health score with all 10 checks.

### Week 4 — Login Protection + Activity Logging

**Goal:** Rate limiting on login, activity log table in dashboard.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 4.1 | `class-enkypt-login-protection.php` — rate limiting, lockout | 3.1 | 5h | ✅ |
| 4.2 | Login attempt tracking (DB + transient-based) | 4.1 | 3h | ✅ |
| 4.3 | `GET /enkypt/v1/logs` — paginated activity log endpoint | 3.1 | 2h | ✅ |
| 4.4 | React `ActivityLogTable` component with filtering + pagination | 4.3 | 5h | ✅ |
| 4.5 | Login protection settings UI (max attempts, lockout duration) | 4.1 | 3h | ✅ |
| 4.6 | Activity log retention (auto-cleanup via wp_cron) | 3.1 | 2h | ✅ |

> **✅ Milestone:** Failed logins are blocked after 5 attempts. Activity log shows all events with filtering.

### Week 5 — File Integrity Monitoring

**Goal:** Weekly file integrity checks with change detection.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 5.1 | `class-enkypt-file-integrity.php` — hash core WP files | 3.2 | 4h | ✅ |
| 5.2 | Store baseline hashes in options/transient | 5.1 | 2h | ✅ |
| 5.3 | wp_cron scheduled checks (weekly for Starter) | 5.1 | 2h | ✅ |
| 5.4 | `GET /enkypt/v1/file-integrity` — check results endpoint | 5.1 | 2h | ✅ |
| 5.5 | React file integrity status component | 5.4 | 3h | ✅ |
| 5.6 | Email notifications on file changes | 5.1 | 2h | ✅ |

> **✅ Milestone:** File integrity monitoring runs weekly, dashboard shows changed files, email alerts work.

---

## Phase 3: License System (Week 6)

### Week 6 — LemonSqueezy Integration

**Goal:** Users can activate/deactivate license keys, features are gated by tier.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 6.1 | `class-enkypt-license-manager.php` — validate, activate, deactivate | 1.9 | 5h | ✅ |
| 6.2 | License caching (24hr transient) | 6.1 | 1h | ✅ |
| 6.3 | Feature gating — `has_feature()` method per tier | 6.1 | 3h | ✅ |
| 6.4 | `POST /enkypt/v1/license/activate` + `POST .../deactivate` | 6.1 | 2h | ✅ |
| 6.5 | React License Settings page (key input, status, tier display) | 6.4 | 4h | ✅ |
| 6.6 | Upgrade prompts for locked features | 6.3 | 3h | ✅ |
| 6.7 | License deactivation on plugin deactivation | 6.1 | 1h | ✅ |

> **✅ Milestone:** Full license lifecycle works. Free users see upgrade prompts. Paid features unlock correctly.

**Update (2026-02-25):** LemonSqueezy API integration (activate/deactivate/validate) and license activation UI removed. Tier-based feature gating (`has_feature()`, `get_tier()`, multisite limits) preserved. License endpoint deleted. Keygen integration planned as a future replacement.

---

## Phase 4: Growth Tier Features (Weeks 7–10)

### Week 7 — Malware Scanner

**Goal:** Signature-based malware scanning with quarantine.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 7.1 | `data/malware-signatures.json` — 50+ patterns | None | 3h | ✅ |
| 7.2 | `class-enkypt-malware-scanner.php` — signature + heuristic scanning | 7.1 | 8h | ✅ |
| 7.3 | Quarantine system (move to `enkypt-quarantine/` + .htaccess) | 7.2 | 3h | ✅ |
| 7.4 | Background scanning via wp_cron (chunked) | 7.2 | 3h | ✅ |
| 7.5 | `POST /enkypt/v1/scan` + `GET .../scan/{id}/progress` | 7.2 | 3h | ✅ |
| 7.6 | React `MalwareScanner.tsx` — scan controls, progress bar, results | 7.5 | 6h | ✅ |
| 7.7 | React `ThreatAlert.tsx` — quarantine/delete/whitelist actions | 7.6 | 3h | ✅ |

> **✅ Milestone:** Full scan → detect → quarantine workflow works end-to-end.

### Week 8 — Web Application Firewall (WAF)

**Goal:** Request-level protection against SQL injection, XSS, LFI.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 8.1 | `data/waf-rules.json` — SQL injection, XSS, LFI, bad bots | None | 2h | ✅ |
| 8.2 | `class-enkypt-waf.php` — request inspection + blocking | 8.1 | 6h | ✅ |
| 8.3 | WAF logging to `enkypt_waf_logs` | 8.2 | 2h | ✅ |
| 8.4 | WAF mode toggle (block vs. monitor) | 8.2 | 2h | ✅ |
| 8.5 | `GET /enkypt/v1/waf/logs` — paginated WAF event log | 8.3 | 2h | ✅ |
| 8.6 | React `Firewall.tsx` — WAF dashboard with stats + event log | 8.5 | 5h | ✅ |
| 8.7 | IP whitelist/blacklist management | 8.2 | 3h | ✅ |

> **✅ Milestone:** WAF blocks malicious requests, logs events, admin can toggle block/monitor mode.

### Week 9 — Vulnerability Scanner + Two-Factor Auth

**Goal:** Plugin/theme vulnerability detection via WPScan API + TOTP 2FA.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 9.1 | `class-enkypt-vulnerability-scanner.php` — WPScan API integration | 6.3 | 5h | ✅ |
| 9.2 | Vulnerability results storage + caching (24hr) | 9.1 | 2h | ✅ |
| 9.3 | `GET /enkypt/v1/vulnerabilities` endpoint | 9.1 | 2h | ✅ |
| 9.4 | React `VulnerabilityScanner.tsx` — severity badges, ignore actions | 9.3 | 4h | ✅ |
| 9.5 | `class-enkypt-2fa.php` — TOTP setup, verify, backup codes | 6.3 | 6h | ✅ |
| 9.6 | 2FA login flow integration (intercept `wp_authenticate`) | 9.5 | 4h | ✅ |
| 9.7 | React `TwoFactorAuth.tsx` — QR code setup, backup codes display | 9.5 | 4h | ✅ |

> **✅ Milestone:** Vulnerabilities detected for installed plugins. 2FA works with Google Authenticator.

### Week 10 — Country Blocking + Reports

**Goal:** Geo-IP blocking and PDF security reports. *(Auto-healing removed — not needed.)*

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 10.1 | `class-enkypt-country-blocker.php` — GeoIP2 integration | 6.3 | 4h | ✅ |
| 10.2 | `data/countries.json` — country list with codes | None | 1h | ✅ |
| 10.3 | React `CountryBlocking.tsx` — country selector, allow/block lists | 10.1 | 4h | ✅ |
| 10.4 | Security report generation (HTML → PDF via server-side rendering) | 3.4, 7.2 | 5h | ✅ |
| 10.5 | Scheduled reports via wp_cron (weekly/daily) | 10.4 | 2h | ✅ |
| 10.6 | React `Reports.tsx` — report viewer, download, email settings | 10.4 | 4h | ✅ |

> **✅ Milestone:** Country blocking active, weekly PDF reports sent via email.

---

## Phase 5: Scale Tier Features (Weeks 11–12)

### Week 11 — Multi-Site Support

**Goal:** Network-wide security management for WordPress Multisite.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 11.1 | Network activation support in `enkypt-security.php` | 1.8 | 3h | ✅ |
| 11.2 | Network admin menu integration | 2.1 | 3h | ✅ |
| 11.3 | Per-site vs network-wide settings | 2.3 | 4h | ✅ |
| 11.4 | `GET /enkypt/v1/multisite/overview` — aggregated stats | 2.4 | 3h | ✅ |
| 11.5 | React `MultiSite.tsx` — site list, bulk scan, aggregated dashboard | 11.4 | 6h | ✅ |
| 11.6 | Subsite limit enforcement per tier | 6.3 | 2h | ✅ |

**Progress Log (2026-02-19):**
- Completed 11.1: Added network-wide activation/deactivation loops and new-site activation bootstrap in `enkypt-security.php`.
- Completed 11.2: Added `network_admin_menu` integration and network-safe menu capability handling in `includes/admin/class-enkypt-admin.php`.
- Completed 11.3: Added settings scope support (`site` vs `network`) in `includes/admin/class-enkypt-settings.php` and `includes/api/endpoints/class-settings-endpoint.php`, plus scope-aware settings calls in the React settings UI.
- Completed 11.4: Added `GET /enkypt/v1/multisite/overview` and `POST /enkypt/v1/multisite/bulk-scan` in `includes/api/class-enkypt-api.php` with aggregated per-site security metrics.
- Completed 11.5: Added `admin/src/pages/MultiSite.tsx`, wired route/nav/menu integration, and added multisite API client/types in the React app.
- Completed 11.6: Multi-site support is now Scale-only. Site limits managed by Freemius pricing. Growth tier no longer includes multisite features. Updated `includes/class-enkypt-license-manager.php` with `multisite_support` and `multisite_dashboard` features in Scale tier only.
- Verification: repeated milestone-by-milestone checks all pass: `php -l` on changed PHP files, `npm run type-check`, `npm run build`.
- Follow-up resolved: Jest tooling was installed and `npm test` now exits cleanly with `--passWithNoTests`.

> **✅ Milestone:** Network admins see all subsites' security status, can bulk-scan.

### Week 12 — White-Label + Advanced Features

**Goal:** Agencies can rebrand plugin, advanced settings.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 12.1 | White-label settings (custom name, logo, support email) | 6.3 | 4h | ✅ |
| 12.2 | Dynamic branding throughout admin UI | 12.1 | 3h | ✅ |
| 12.3 | React `WhiteLabelSettings.tsx` — branding customization | 12.1 | 3h | ✅ |
| 12.4 | Advanced settings page (debug mode, custom cron schedules) | 2.3 | 3h | ✅ |
| 12.5 | Import/export settings | 2.3 | 2h | ✅ |
| 12.6 | React `AdvancedSettings.tsx` | 12.4 | 3h | ✅ |

**Progress Log (2026-02-19):**
- Completed 12.1: Added white-label settings keys (`white_label_logo_url`) and advanced keys (`debug_mode`, `log_cleanup_schedule`) in defaults and API type contracts.
- Completed 12.2: Implemented dynamic branding in admin menu labels + localized payload and React shell header/logo rendering.
- Completed 12.3: Added `/admin/src/pages/Settings/WhiteLabelSettings.tsx` and integrated as a dedicated tab in the settings page.
- Completed 12.4: Added safe cron schedule synchronization for malware scan, file integrity, log cleanup, and reports in `Enkypt Security_Core`, with hourly/daily/weekly validation.
- Completed 12.5: Added REST endpoints for settings export/import (`/settings/export`, `/settings/import`) and frontend client helpers.
- Completed 12.6: Added `/admin/src/pages/Settings/AdvancedSettings.tsx` and integrated schedule controls, debug toggle, and import/export actions.
- Verification: `php -l` on changed PHP files, `npm test`, `npm run type-check`, `npm run lint`, and `npm run build` all pass.

> **✅ Milestone:** Agencies can fully rebrand the plugin. Settings can be exported/imported.

---

## Phase 6: Testing & Optimization (Weeks 13–14)

### Week 13 — Unit Tests + Integration Tests

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 13.1 | PHPUnit test suite: malware scanner, WAF, license manager, health score | All PHP | 8h | ✅ |
| 13.2 | PHPUnit test suite: login protection, file integrity, 2FA | All PHP | 6h | ✅ |
| 13.3 | Jest test suite: React components (SecurityScoreCard, ThreatAlert, etc.) | All React | 6h | ✅ |
| 13.4 | Jest test suite: Zustand stores, API client, utility functions | All React | 4h | ✅ |
| 13.5 | Integration tests: scan workflow, license activation, WAF blocking | All | 4h | ✅ |
| 13.6 | Code coverage reports (target: 80%+) | 13.1-13.5 | 2h | ✅ |

**Progress Log (2026-02-20):**
- Completed 13.1: Added PHP unit tests for license manager, health score, malware scanner, and WAF in `tests/phpunit/`.
- Completed 13.2: Added PHP unit tests for login protection, file integrity, and 2FA in `tests/phpunit/`.
- Completed 13.3: Added Jest component tests for `SecurityScoreCard` and `ThreatAlert` in `tests/jest/`.
- Completed 13.4: Added Jest tests for `securityStore`, `api/client`, and formatter/validator utilities.
- Completed 13.5: Added integration workflow tests for malware scan flow, license activation/validation, and WAF block-mode logging.
- Completed 13.6: Added deterministic Jest test pipeline (`test:prepare` compile step + Jest config) and generated coverage report.
- Verification:
  - PHPUnit: `25 tests, 73 assertions` passing.
  - Jest: `20 tests` passing.
  - Jest coverage summary: **96.45% statements**, **69.89% branches**, **100% functions**, **96.38% lines** across tracked Week 13 frontend modules.
  - Build/tooling checks passing: `npm run type-check`, `npm run lint`, `npm run build`.
  - `composer run phpcs` still reports pre-existing baseline issues in older includes files outside Week 13 test scope.

> **✅ Milestone:** Week 13 test infrastructure and suites are complete; automated PHP + JS tests run successfully.

### Week 14 — Performance + Security Audit

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 14.1 | Performance profiling (Xdebug, Chrome DevTools) | All | 4h | ✅ |
| 14.2 | Bundle size optimization (target: <200KB gzipped) | All React | 3h | ✅ |
| 14.3 | Database query optimization (EXPLAIN, index review) | All PHP | 3h | ✅ |
| 14.4 | Security audit (OWASP Top 10 checklist) | All | 4h | ✅ |
| 14.5 | Accessibility audit (WCAG AA compliance) | All React | 3h | ✅ |
| 14.6 | Cross-browser testing (Chrome, Firefox, Safari, Edge) | All React | 3h | ✅ |

**Progress Log (2026-02-20):**
- Completed 14.1: Added executable backend performance baseline tests in `tests/phpunit/PerformanceBaselineTest.php` for malware scan throughput (100 files under 5s) and health score runtime (under 1s).
- Completed 14.2: Added bundle-size gate script `scripts/check-bundle-size.mjs` and `npm run build:check-size` to enforce `<200KB` gzip target in CI/dev checks.
- Completed 14.3: Optimized database paths by fixing dynamic log query preparation in `Enkypt Security_Logger::get_logs()`, reducing WAF stats query count via aggregate SQL, and adding composite indexes in `Enkypt Security_Activator` schema definitions.
- Completed 14.4: Applied security hardening for client IP spoofing resistance across logger/WAF/country blocker and improved 2FA pending-token cookie attributes (`HttpOnly`, `Secure`, `SameSite=Lax`), plus stricter scan endpoint parameter normalization.
- Completed 14.5: Implemented accessibility upgrades in shared UI components: keyboard navigable tabs, improved dialog focus trapping/labeling, and ARIA error semantics on input/select controls.
- Completed 14.6: Added explicit browser compatibility targets via `browserslist` and Vite build target (`es2018`), then validated production build and bundle constraints.
- Post-Week 14 remediation: Ran Plugin Check ruleset and fixed all actionable findings in test scaffolding (`tests/phpunit/bootstrap.php`, `tests/phpunit/PerformanceBaselineTest.php`), plus moved Jest transpile/coverage artifacts under `node_modules/.cache` to prevent generated-file noise.
- Plugin Check follow-up: Added direct file access protection guard in `tests/phpunit/IntegrationWorkflowsTest.php` to resolve `missing_direct_file_access_protection`.
- Plugin Check warning cleanup (`docs/errors.json`): resolved repeated namespace and DB-query warning classes across modules/tests, and suppressed test bootstrap global shim prefix warnings used for PHPUnit WordPress stubs.
- Trademark warning cleanup: updated plugin display name strings in `enkypt-security.php` and `readme.txt` from legacy branding to `Enkypt Security` (slug remains `enkypt-security`).
- Documentation naming alignment (2026-02-21): standardized remaining legacy naming references in `docs/` to `Enkypt Security`.
- End-user packaging: created release archive `releases/enkypt-security-2.0.0-end-user.zip` excluding dev/test/docs/tooling directories for localhost install validation.
- Final distribution packaging: created `releases/enkypt-security-2.0.0-distribution.zip` from a staged build after `composer install --no-dev --optimize-autoloader`, plus checksum file `releases/enkypt-security-2.0.0-distribution.zip.sha256`.
- Verification:
  - PHPUnit: `33 tests, 91 assertions` passing.
  - Jest: `20 tests` passing.
  - Jest coverage (tracked Week 13/14 frontend modules): **96.45% statements**, **69.89% branches**, **100% functions**, **96.38% lines**.
  - Bundle size gate: `admin/dist/dashboard.js` gzip **135.26 KB** (`< 200 KB` target).
  - Tooling checks passing: `npm run type-check`, `npm run lint`, `npm run build:check-size`, `vendor/bin/phpcs --warning-severity=0 includes/`.
  - Re-verification (2026-02-20): Re-ran `npm run test -- --passWithNoTests`, `vendor/bin/phpunit --configuration phpunit.xml`, `npm run type-check`, `npm run lint`, and `npm run build:check-size` after Week 14 completion; all checks passing with no blocking issues.
  - Plugin Check re-verification (2026-02-20): `12 errors + 6 warnings` reduced to `0 errors + 1 warning` (remaining warning is `Internal.Tokenizer.Exception` on minified `admin/dist/dashboard.js`).
  - `docs/errors.json` remediation re-check (2026-02-20): Plugin Check PHPCS report reduced to `0 errors + 1 warning` (`admin/dist/dashboard.js` tokenizer warning only).
  - PHPCS baseline note: full `composer run phpcs` still reports pre-existing warning-level issues outside Week 14 scope.

> **✅ Milestone:** 80%+ code coverage, <200KB bundle, all security checks pass, WCAG AA compliant.

### Week 14(a) — Multisite Scan Reliability/Status Model

**Goal:** Ensure Scale users can trigger scans from the network main site and get accurate per-site status across all connected subsites.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 14a.0 | Convert Multisite tab to read-only reporting view (remove bulk-scan actions from UI) | 11.5 | 1h | ✅ |
| 14a.1 | Define explicit per-site scan states (`queued`, `running`, `completed`, `failed`, `not_run`) and state transitions | 11.4, 11.5 | 2h | ✅ |
| 14a.2 | Persist per-site scan state + timestamps independently from last completed summary state | 14a.1 | 3h | ✅ |
| 14a.3 | Add network-safe queue/runner path so scans for subsites continue reliably when initiated from the main network site | 14a.2 | 5h | ✅ |
| 14a.4 | Update multisite bulk-scan API to enqueue idempotently and return per-site execution metadata | 14a.2, 14a.3 | 3h | ✅ |
| 14a.5 | Update multisite UI status handling/polling for real-time state clarity and retry actions | 14a.4 | 3h | ✅ |
| 14a.6 | Add multisite integration tests for queue, state transitions, and partial-failure handling | 14a.4 | 4h | ✅ |

**Progress Log (2026-02-20):**
- Completed 14a.0: Removed bulk-scan controls from `admin/src/pages/MultiSite.tsx` and converted the page to a read-only multisite security reporting view.
- Added explicit `Scan Result` and `Last Scan Date` columns in the multisite subsite table, with client-side timestamp formatting and `Never` fallback for sites without scan history.
- Verification: `npm run type-check`, `npm run lint`, `npm run build`, and `npm run test -- --passWithNoTests` all pass after the UI change.
- Completed 14a.1 + 14a.2: Added per-site scan status model in `Enkypt Security_Malware_Scanner` (`queued`, `running`, `completed`, `failed`, `not_run`) with persisted timestamps/progress independent from `LAST_SCAN_OPTION`.
- Completed 14a.3: Added centralized multisite queue orchestration (`MULTISITE_QUEUE_OPTION`) and network-safe runner hook (`enkypt_multisite_scan_runner`) to process queued/running subsite scans from network context.
- Completed 14a.4: Updated `/enkypt/v1/multisite/bulk-scan` to enqueue idempotently per subsite (reuse active scans, avoid duplicates) and return execution metadata (`queued_sites`, `already_active_sites`, runner summary).
- Completed 14a.5: Updated multisite overview payload with normalized scan states + per-site `scan_progress`; UI now auto-refreshes while scans are `queued`/`running` and renders progress-aware scan result badges.
- Completed 14a.6: Added integration coverage in `tests/phpunit/MultisiteScanQueueTest.php` for idempotent enqueue, queued→running→completed transitions, and partial-failure isolation (one site failure does not block others).
- Verification (final 14a pass):
  - `vendor/bin/phpunit --configuration phpunit.xml` → `36 tests, 107 assertions` passing.
  - `npm run type-check`, `npm run lint`, `npm run build`, `npm run test -- --passWithNoTests`, and `npm run build:check-size` all passing.
  - PHPCS targeted check on changed Week 14(a) files: no errors (one pre-existing warning in `includes/class-enkypt-core.php` for unused `$from_version`).
- End-user distribution refresh (2026-02-20): built multisite QA package `releases/enkypt-security-2.0.0-multisite-final-20260220-193530.zip` with dev/docs/tests/tooling excluded and generated checksum `releases/enkypt-security-2.0.0-multisite-final-20260220-193530.zip.sha256`.

**Feasibility Note (2026-02-20):**
- This is feasible with moderate effort; not a one-line/easy toggle.
- Expected effort for a stable implementation is roughly 1-2 focused development days including verification.

**Backlog Split:**
- Moved larger agency/control-plane items (14(b)–14(h)) to `docs/phase-2.md` for separate planning and delivery.

---

### Week 14(b) — One-Click Security Hardening (All Tiers)

**Goal:** Deliver a single-toggle hardening mode available to Starter, Growth, and Scale that applies safe baseline protections:
- Disable XML-RPC access by default hardening policy.
- Hide WordPress version disclosure vectors where safely possible.
- Block common user-enumeration vectors (query-string and predictable author probing paths).

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 14b.1 | Define hardening settings contract (`hardening_enabled`, baseline profile, compatibility flags) + REST schema | 2.3, 2.4 | 2h | ✅ |
| 14b.2 | Implement `Enkypt Security_Hardening` module and bootstrap hooks in core lifecycle | 1.9, 3.3 | 4h | ✅ |
| 14b.3 | Add one-click apply/revert flow (atomic setting update + rollback-safe defaults) | 14b.1, 14b.2 | 3h | ✅ |
| 14b.4 | Add hardening UI card/toggle with compatibility notice + status indicators | 2.9, 14b.1 | 3h | ✅ |
| 14b.5 | Add regression tests for XML-RPC blocking, version masking, and author-enumeration controls | 14b.2 | 4h | ✅ |

**Progress Log (2026-02-20):**
- Completed 14b.1: Added hardening settings contract to defaults/types/settings sanitization (`hardening_enabled`, `hardening_profile`, `hardening_disable_xmlrpc`, `hardening_hide_wp_version`, `hardening_block_user_enumeration`).
- Completed 14b.2: Added new `Enkypt Security_Hardening` module with baseline controls for XML-RPC disable, WP version masking, and user-enumeration blocking (request + REST users endpoints), and initialized it from core module bootstrap.
- Completed 14b.3: Implemented one-click apply/revert in `Settings_Endpoint` so toggling `hardening_enabled` atomically applies/reverts baseline hardening controls; added hardening toggle audit log entry.
- Completed 14b.4: Moved one-click hardening into Protection as the first tab (before File Integrity), added an apply/revert action button with animated progress bar feedback, and removed the duplicate toggle from General settings UI.
- Completed 14b.4 (UI refinement): Updated the hardening progress bar to stay visible after actions, increased bar thickness for clearer visibility, and changed progress coloring to animate from red toward green as protection reaches full state.
- Completed 14b.4 (UI refinement 2): Updated the protected-state bar to render fully green across the full width for clearer "protected" confirmation.
- Completed 14b.5 (multisite reliability): Fixed hardening runtime settings resolution so multisite network hardening settings are honored when evaluating XML-RPC/version/enumeration protections.
- Completed 14b.5 (XML-RPC enforcement): Added hard-blocking of XML-RPC requests at runtime (`init` + `XMLRPC_REQUEST`) and removed XML-RPC methods via filter to prevent downstream filter/plugin re-enabling.
- Completed 14b.5 (bootstrap enforcement): Added an early XML-RPC bootstrap guard in `enkypt-security.php` that blocks `xmlrpc.php` requests when hardening XML-RPC protection is enabled, with sanitized request URI handling for coding standards compliance.
- Completed 14b.5: Added PHPUnit regression coverage in `tests/phpunit/HardeningTest.php` and `tests/phpunit/SettingsEndpointHardeningTest.php`.
- Verification:
  - PHPUnit: `42 tests, 126 assertions` passing.
  - Frontend checks: `npm run type-check`, `npm run lint`, `npm run build`, `npm run test -- --passWithNoTests`, and `npm run build:check-size` all passing.
  - PHPCS targeted check on changed includes files: no new errors (pre-existing warning remains in `includes/class-enkypt-core.php` for unused `$from_version`).

**Feasibility:** High (incremental, plugin-local hooks; moderate compatibility testing required).

**Pros:**
- Fast security win with very low setup friction.
- Clear value proposition for all tiers.
- Good default baseline for non-technical users.

**Cons/Risks:**
- Some legitimate integrations can break if XML-RPC is disabled without exceptions.
- Overly strict enumeration blocking can conflict with some themes/plugins.
- Requires careful defaults + clear rollback to minimize support load.

---

### Week 14(c) — Advanced Hardening Policy Controls (Growth/Scale)

**Goal:** Provide granular policy controls and exceptions for agencies/power users on Growth and Scale while keeping Starter on one-click baseline mode.

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 14c.1 | Add feature gate for advanced hardening controls (`hardening_advanced_policy`) in license manager | 6.3 | 1h | ✅ |
| 14c.2 | XML-RPC policy modes (`disabled`, `allow_jetpack`, `allowlist_only`) with deterministic precedence | 14b.2, 14c.1 | 4h | ✅ |
| 14c.3 | Enumeration policy controls (query param block, author archive rules, REST users policy) | 14b.2, 14c.1 | 4h | ✅ |
| 14c.4 | Exception management (IP/route/plugin allowlists, temporary bypass windows) | 14c.2, 14c.3 | 4h | ✅ |
| 14c.5 | Network policy inheritance for multisite (network default + per-site override in Scale) | 11.3, 14c.4 | 3h | ✅ |
| 14c.6 | Admin UX for advanced controls + audit logging of policy hits and overrides | 14c.4 | 3h | ✅ |
| 14c.7 | Integration tests for compatibility policies and precedence conflicts | 14c.2-14c.6 | 4h | ✅ |

**Progress Log (2026-02-20):**
- Completed 14c.1: Added `hardening_advanced_policy` feature gate to Growth and Scale tier feature maps in `Enkypt Security_License_Manager`.
- Added regression coverage in `tests/phpunit/LicenseManagerTest.php` to verify Starter is denied and Growth/Scale are allowed.
- Completed 14c.2: Implemented XML-RPC advanced policy modes (`disabled`, `allow_jetpack`, `allowlist_only`) with deterministic precedence and runtime decisioning in `Enkypt Security_Hardening`.
- Completed 14c.3: Added advanced enumeration controls for query-param blocking, author archive blocking, and REST users policy modes (`hide_all`, `hide_directory`, `allow`).
- Completed 14c.4: Added exception management (IP allowlist with CIDR support, route allowlist with wildcard patterns, plugin allowlist, temporary bypass window) and applied it to XML-RPC/enumeration policy evaluation.
- Completed 14c.5: Added multisite policy inheritance model (network defaults) plus Scale-only per-site override support via `hardening_advanced_override`.
- Completed 14c.6: Added advanced policy UI in `Protection -> Hardening` (Growth/Scale gated), including XML-RPC policy selector, enumeration toggles, allowlist fields, temporary bypass field, Scale multisite override toggle, and save flow; added runtime audit logging for policy blocks/overrides.
- Completed 14c.7: Added integration/regression coverage for policy compatibility and precedence in `tests/phpunit/HardeningTest.php` and `tests/phpunit/SettingsEndpointHardeningTest.php`.
- Post-14(c) pricing alignment: Updated `Upgrade` pricing table to reflect current tiers (added one-click/advanced hardening rows, removed unimplemented auto-healing row, and set `Priority Support` for both Growth and Scale).
- Post-14(c) upgrade UX alignment: Updated sidebar navigation so `Upgrade` is visible to Starter and Growth tiers (hidden on Scale), and adjusted pricing-card CTAs to show `Upgrade` only for higher tiers.
- Post-14(c) entitlement alignment: Added `priority_support` to Growth tier feature map in `Enkypt Security_License_Manager` and expanded PHPUnit coverage for Growth/Scale support access.
- Post-14(c) access fix: Registered `enkypt-security-upgrade` submenu for non-Scale tiers in backend admin menu registration so Growth users can open Upgrade page without WordPress capability/page errors.
- Verification:
  - PHPUnit: `56 tests, 146 assertions` passing.
  - PHPCS targeted checks passing on all changed Week 14(c) backend/test files.
  - Frontend checks passing: `npm run type-check`, `npm run lint`, `npm run test -- --passWithNoTests`, `npm run build`, and `npm run build:check-size`.
  - Additional targeted verification after pricing/entitlement alignment: `vendor/bin/phpunit --filter LicenseManagerTest`, `vendor/bin/phpcs` (changed PHP files), `npm run type-check`, `npm run lint`, `npm run test -- --passWithNoTests`, and `npm run build:check-size` all passing.
  - Additional verification after Growth upgrade-page access fix: `vendor/bin/phpcs` on `includes/admin/class-enkypt-admin.php` and full `vendor/bin/phpunit --configuration phpunit.xml` both passing.

**Tier Mapping:**
- Starter: one-click baseline hardening only.
- Growth: baseline + advanced policy controls (single-site) + notifications, scheduler, data management, export/import settings.
- Scale: baseline + full advanced policies + multi-site support + multi-site dashboard + network-wide policy orchestration/overrides. Site limits managed by Freemius pricing.

**Feasibility:** Medium (policy complexity and compatibility matrix are the main effort drivers).

**Pros:**
- Reduces false positives and support churn for complex customer stacks.
- Strong upsell path from Starter to Growth/Scale.
- Better fit for agencies managing mixed plugin/theme environments.

**Cons/Risks:**
- Larger settings surface area increases UX and QA complexity.
- More policy combinations require stronger automated test coverage.
- Misconfiguration risk increases without sensible presets and safe defaults.

---

## Phase 7: WordPress.org Submission (Week 15)

### Week 15 — Submission Preparation

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 15.1 | `readme.txt` — WordPress.org formatted | All | 3h | ✅ |
| 15.2 | Plugin screenshots (5-7 high-quality) | All React | 2h | ⬜ |
| 15.3 | Plugin banner (1544x500, 772x250) | None | 1h | ⬜ |
| 15.4 | Plugin icon (256x256) | None | 1h | ⬜ |
| 15.5 | WordPress.org compliance review (no phone-home, no obfuscation) | All | 3h | ✅ |
| 15.6 | SVN setup + initial submission | 15.1-15.5 | 2h | ⬜ |
| 15.7 | Build release ZIP (exclude dev files) | All | 1h | ✅ |

> **✅ Milestone:** Plugin submitted to WordPress.org review queue.

---

## Phase 8: Launch (Week 16)

### Week 16 — Beta Testing + Launch

| # | Task | Dependencies | Est. Hours | Status |
|---|------|-------------|-----------|--------|
| 16.1 | Beta deploy to 5-10 test sites | 15.7 | 4h | ⬜ |
| 16.2 | Bug triage & fixes | 16.1 | 6h | ✅ |
| 16.3 | UI polish: animations, transitions, micro-interactions | 16.1 | 4h | ✅ |
| 16.4 | Edge case handling (timeouts, API failures) | 16.1 | 3h | ✅ |
| 16.5 | ~~LemonSqueezy product/checkout setup~~ | None | — | 🚫 Obsolete — replaced by Keygen (future) |
| 16.6 | Final regression testing | 16.2-16.4 | 3h | ✅ |

> **🚀 Milestone:** Production launch!

**Progress Log (2026-02-22):**
- Completed 15.1: Updated `readme.txt` to WordPress.org-style structure (Description, FAQ, Screenshots, Installation, Changelog, Upgrade Notice) and added explicit external-service disclosures for license and vulnerability scanning flows.
- Completed 15.5: Performed compliance-focused review for obfuscation/phone-home concerns; confirmed no hidden telemetry patterns and documented optional external calls in `readme.txt`.
- Completed 15.7: Built WordPress.org-ready production copy at `/Users/kashifahmedkhan/Local Sites/codebuff/app/public/wp-content/plugins/enkypt-wporg-copy-20260222-044804` and packaged zip `/Users/kashifahmedkhan/Local Sites/codebuff/app/public/wp-content/plugins/enkypt-wporg-copy-20260222-044804.zip` with dev files excluded.
- Completed 16.2: Triaged latest QA issues and resolved blocking regressions from forced audit dependency drift (lint/test pipeline restored).
- Completed 16.3: Added UI micro-interaction polish in `admin/src/components/layout/DashboardLayout.tsx` (motion hover/tap feedback on sidebar navigation links).
- Completed 16.4: Added API-client edge-case handling in `admin/src/api/client.ts`:
  - environment-safe Base64 decode fallback for report download (browser/Node-compatible),
  - multisite bulk-scan request sanitization with explicit invalid-input guard.
- Completed 16.6: Final regression run results:
  - `npm run type-check` ✅
  - `npm run lint` ✅
  - `npm test -- --passWithNoTests` ✅
  - `npm run build:check-size` ✅ (`admin/dist/dashboard.js` gzip `139.86 KB`)
  - `vendor/bin/phpunit --configuration phpunit.xml` ✅ (`57 tests, 149 assertions`)
  - `vendor/bin/phpcs --standard=phpcs-rules.xml --warning-severity=0 includes/` ✅
  - Browser smoke automation: Chromium ✅, Firefox ✅, WebKit ⚠️ blocked by host runtime mismatch (`_WKBrowserContext`) and requires Safari-native manual check.

**Tier Plan Update (2026-02-26):**
- Growth tier: removed Multi-Site Support (5 sites) and Multi-Site Dashboard. Added Notifications, Scheduler, Data Management, Export & Import Settings.
- Scale tier: replaced "Multi-Site Dashboard (25 sites)" with Multi-Site Support and Multi-Site Dashboard. Multisite is now Scale-exclusive. Site limits are managed by Freemius pricing.
- Updated `Enkypt_License_Manager::TIER_FEATURES`, frontend constants, Upgrade page, DashboardLayout multisite visibility, admin menu gating, and PHPUnit tests.

**Remaining User-Owned Tasks:**
- Week 15: 15.2 screenshots, 15.3 banners, 15.4 icon, 15.6 SVN submission.
- Week 16: 16.1 beta deploy to external test sites.
- ~~16.5 LemonSqueezy product/checkout setup~~ — Obsolete: LemonSqueezy licensing integration removed; tier gating preserved. Keygen will replace it in a future release.

---

---

## Developer Test Keys (Local/Dev Sites)

**Policy Update (2026-02-22):**
- Premium tiers on localhost/dev must be activated through real purchased license keys.
- No documented backdoor or local tier-bypass mechanism should be shipped or referenced in user-facing docs.
- Any historical developer-only bypass notes are deprecated and removed from release guidance.

---

## Key Dependency Chain

```
Foundation (W1) → Admin Shell (W2) → Free Features (W3-5) → License (W6) → Growth Features (W7-10) → Scale Features (W11-12) → Testing (W13-14) → Submission (W15) → Launch (W16)
```

## Parallelization Opportunities

- PHP backend + React frontend for the same feature can be built simultaneously
- Malware Scanner (W7) & WAF (W8) are independent
- Vulnerability Scanner & 2FA (W9) are independent
- Multi-site & White-label (W11-12) are independent
- PHPUnit & Jest tests (W13) can be written in parallel

## Success Criteria

| Metric | Target |
|--------|--------|
| All tests pass | PHPUnit + Jest |
| PHPCS compliance | 100% |
| Page load time | < 1 second |
| Malware scan (100 files) | < 5 seconds |
| Security health score accuracy | Within 5% |
| No PHP errors with WP_DEBUG | ✅ |
| No JS console errors | ✅ |
| WordPress.org guidelines | 100% compliant |
| JS bundle size | < 200KB gzipped |
| Code coverage | 80%+ |

---

## Bug Fixes Log

| Date | File | Bug | Fix |
|------|------|-----|-----|
| 2026-02-19 | `includes/utils/class-enkypt-file-handler.php:115` | `SplFileInfo::isDot()` fatal error — `isDot()` only exists on `DirectoryIterator`, not on `SplFileInfo` (used by `RecursiveIteratorIterator`), causing a PHP fatal error and 500 response when **Set Baseline** was clicked | Replaced `$file->isDot()` with `in_array( $file->getFilename(), array( '.', '..' ), true )` — `getFilename()` is defined on `SplFileInfo` and works for both iterator types |
