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
  - `includes/utils/class-cipherwiz-logger.php`
  - Fixed filtered/unfiltered log query preparation path.
- Reduced WAF stats query load:
  - `includes/modules/class-cipherwiz-waf.php`
  - Replaced 3 separate count queries with a single aggregate query.
- Added composite indexes in table schema definitions:
  - `includes/class-cipherwiz-activator.php`
  - Added additional keys for common filter/order combinations in logs, scan results, waf logs, and vulnerabilities.
- Added regression tests:
  - `tests/phpunit/QueryOptimizationTest.php`

### 4) Security Hardening
- Hardened client IP trust model:
  - `includes/utils/class-cipherwiz-logger.php`
  - `includes/modules/class-cipherwiz-waf.php`
  - `includes/modules/class-cipherwiz-country-blocker.php`
- Forwarded headers are now trusted only when `REMOTE_ADDR` is private/reserved.
- Hardened 2FA pending cookie:
  - `includes/modules/class-cipherwiz-2fa.php`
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
