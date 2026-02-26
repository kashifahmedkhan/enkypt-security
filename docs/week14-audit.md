# Week 14 Audit Report (2026-02-20)

## Scope
- Performance profiling baseline
- Bundle-size optimization and enforcement
- Database query/index optimization
- Security hardening (OWASP-oriented checks)
- Accessibility improvements (WCAG AA-oriented checks)
- Cross-browser compatibility settings

## Implemented Changes

### 1) Performance Baseline
- Added backend performance tests:
  - `tests/phpunit/PerformanceBaselineTest.php`
- Checks included:
  - Malware scan on 100 fixture files completes under 5 seconds.
  - Health score calculation completes under 1 second.

### 2) Bundle Size Gate
- Added script: `scripts/check-bundle-size.mjs`
- Added npm command: `npm run build:check-size`
- Current result:
  - `admin/dist/dashboard.js` gzip: **135.26 KB**
  - Threshold: **200 KB**
  - Status: pass

### 3) Database Optimization
- Updated dynamic query handling:
  - `includes/utils/class-enkypt-logger.php`
  - Fixed filtered/unfiltered log query preparation path.
- Reduced WAF stats query load:
  - `includes/modules/class-enkypt-waf.php`
  - Replaced 3 separate count queries with a single aggregate query.
- Added composite indexes in table schema definitions:
  - `includes/class-enkypt-activator.php`
  - Added additional keys for common filter/order combinations in logs, scan results, waf logs, and vulnerabilities.
- Added regression tests:
  - `tests/phpunit/QueryOptimizationTest.php`

### 4) Security Hardening
- Hardened client IP trust model:
  - `includes/utils/class-enkypt-logger.php`
  - `includes/modules/class-enkypt-waf.php`
  - `includes/modules/class-enkypt-country-blocker.php`
- Forwarded headers are now trusted only when `REMOTE_ADDR` is private/reserved.
- Hardened 2FA pending cookie:
  - `includes/modules/class-enkypt-2fa.php`
  - Enforced secure cookie attributes with `SameSite=Lax`.
- Tightened scan parameter normalization:
  - `includes/api/endpoints/class-scan-endpoint.php`
- Added regression tests:
  - `tests/phpunit/SecurityHardeningTest.php`

### 5) Accessibility Improvements
- Updated shared UI primitives for better keyboard/screen-reader support:
  - `admin/src/components/ui/Tabs.tsx` (arrow/Home/End keyboard navigation, tab focus behavior)
  - `admin/src/components/ui/Modal.tsx` (focus trap, restore focus, labeled dialog)
  - `admin/src/components/ui/Input.tsx` and `admin/src/components/ui/Select.tsx` (`aria-invalid`, `aria-describedby`)
  - `admin/src/components/ui/Button.tsx` (default `type="button"`)
  - `admin/src/components/ui/Alert.tsx` (dismiss button type, `aria-live`)

### 6) Cross-Browser Compatibility
- Added browser targeting:
  - `package.json` `browserslist`
  - `vite.config.ts` build target `es2018`

## Verification Summary
- PHPUnit: `33 tests, 91 assertions` passing.
- Jest: `20 tests` passing.
- Jest coverage (tracked frontend targets):
  - Statements: `96.45%`
  - Branches: `69.89%`
  - Functions: `100%`
  - Lines: `96.38%`
- Quality gates passing:
  - `npm run type-check`
  - `npm run lint`
  - `npm run test`
  - `npm run test:coverage`
  - `npm run build:check-size`
  - `vendor/bin/phpunit --configuration phpunit.xml`
  - `vendor/bin/phpcs --standard=phpcs-rules.xml --warning-severity=0 includes/`

## Notes
- `composer run phpcs` still reports pre-existing warning-level findings in legacy files outside this week’s change scope.

## Manual QA Addendum (2026-02-21)

### Environment Constraints
- This verification pass was executed from terminal-only workspace tooling.
- Direct interactive browser sessions (Chrome/Firefox/Safari/Edge) and assistive-technology walkthroughs are not available in this environment.

### Accessibility Walkthrough Checklist (Week 14.5)

| Check | Evidence | Result |
|---|---|---|
| Keyboard tab navigation supports Arrow/Home/End and active-tab focus semantics | `admin/src/components/ui/Tabs.tsx` (`role="tablist"`, `role="tab"`, `aria-selected`, Arrow/Home/End handlers) | ✅ Pass |
| Modal dialog traps focus, supports Escape close, restores previous focus | `admin/src/components/ui/Modal.tsx` (focusable query loop, Escape handler, focus restore, `role="dialog"`, `aria-modal`) | ✅ Pass |
| Input/Select controls expose validation semantics | `admin/src/components/ui/Input.tsx`, `admin/src/components/ui/Select.tsx` (`aria-invalid`, `aria-describedby`) | ✅ Pass |
| Alert component announces updates appropriately | `admin/src/components/ui/Alert.tsx` (`role="alert"`, `aria-live` assertive/polite by variant) | ✅ Pass |
| Dismiss/utility buttons avoid accidental form submission | `admin/src/components/ui/Button.tsx`, `admin/src/components/ui/Alert.tsx`, `admin/src/components/ui/Modal.tsx` (`type="button"`) | ✅ Pass |
| Visual contrast audit in rendered UI | Requires GUI browser + contrast tooling (Axe/Lighthouse/DevTools) | ⏸ Pending manual browser sign-off |
| Screen reader narration flow (VoiceOver/NVDA) | Requires OS screen reader session | ⏸ Pending manual AT sign-off |

### Cross-Browser Walkthrough Checklist (Week 14.6)

| Check | Evidence | Result |
|---|---|---|
| Browser compatibility targets configured | `package.json` `browserslist`, `vite.config.ts` build target `es2018` | ✅ Pass |
| Production bundle builds without syntax target regressions | `npm run build:check-size` passed in this QA cycle | ✅ Pass |
| Functional UI smoke in Chrome | Requires interactive browser run on local WP admin | ⏸ Pending manual browser sign-off |
| Functional UI smoke in Firefox | Requires interactive browser run on local WP admin | ⏸ Pending manual browser sign-off |
| Functional UI smoke in Safari | Requires interactive browser run on macOS Safari | ⏸ Pending manual browser sign-off |
| Functional UI smoke in Edge | Requires interactive browser run on local WP admin | ⏸ Pending manual browser sign-off |

### Final QA Snapshot (2026-02-21)
- Automated Week 13/14 gates re-run and passing:
  - `vendor/bin/phpunit --configuration phpunit.xml` → `57 tests, 149 assertions`
  - `npm run test:coverage` → `5 suites, 20 tests`
  - `npm run type-check` → pass
  - `npm run lint` → pass
  - `npm run build:check-size` → pass (`139.86 KB` gzip)
  - `vendor/bin/phpcs --standard=phpcs-rules.xml --warning-severity=0 includes/` → pass

### Browser Smoke Automation (2026-02-21)
- Executed Playwright-based smoke checks against localhost admin:
  - Base URL: `http://localhost:10019/wp-admin/`
  - Routes: `enkypt-security`, `enkypt-security-protection`, `enkypt-security-reports`, `enkypt-security-settings`, `enkypt-security-upgrade`
- Chromium (headless): ✅ pass
  - All routes returned HTTP 200
  - `#enkypt-root` present on all routes
  - No console/page runtime errors captured
- Firefox (headless): ✅ pass
  - All routes returned HTTP 200
  - `#enkypt-root` present on all routes
  - No console/page runtime errors captured
- WebKit (headless): ⚠️ blocked on host runtime compatibility
  - Playwright WebKit launch failed with dynamic linker symbol mismatch (`_WKBrowserContext`) against system WebKit framework.
  - Action: perform Safari-native manual smoke on this machine (or run Playwright WebKit on a compatible macOS/runtime image).

### Dependency Regression Resolution (2026-02-21)
- `npm audit fix --force` had changed core JS tooling to incompatible majors (`eslint` 10 + `@typescript-eslint` 6), which broke linting.
- Resolved by restoring a compatible toolchain baseline while keeping Playwright/axe additions:
  - `eslint` `8.57.1`
  - `@typescript-eslint/eslint-plugin` `8.56.0`
  - `@typescript-eslint/parser` `8.56.0`
  - `jest` `30.2.0`
  - `vite` `5.4.21`
- Post-resolution verification:
  - `npm run type-check` ✅ pass
  - `npm run lint` ✅ pass
  - `npm test -- --passWithNoTests` ✅ pass
  - `npm run build:check-size` ✅ pass
  - `vendor/bin/phpunit --configuration phpunit.xml` ✅ pass
  - `vendor/bin/phpcs --standard=phpcs-rules.xml --warning-severity=0 includes/` ✅ pass
- `npm audit --omit=dev` result: `0` vulnerabilities in production dependencies.
- `npm audit` (including dev tooling) still reports advisories in development-only packages (ESLint/Jest ecosystem); remediation requires major-version jumps that currently conflict with this project's stable lint/test setup.
