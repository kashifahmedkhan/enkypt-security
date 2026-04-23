# Enkypt Security — QA / UAT Testing Guide

> **Version:** 1.0.0
> **Last Updated:** 2026-03-03
> **Audience:** QA testers, developers, product managers

---

## Table of Contents

1. [Test Environment Setup](#1-test-environment-setup)
2. [Plugin Lifecycle](#2-plugin-lifecycle)
3. [Security Health Score](#3-security-health-score)
4. [Login Protection](#4-login-protection)
5. [File Integrity Monitoring](#5-file-integrity-monitoring)
6. [Activity Logging](#6-activity-logging)
7. [Security Hardening](#7-security-hardening)
8. [Malware Scanner (Growth+)](#8-malware-scanner-growth)
9. [Web Application Firewall (Growth+)](#9-web-application-firewall-growth)
10. [Vulnerability Scanner (Growth+)](#10-vulnerability-scanner-growth)
11. [Country Blocking (Growth+)](#11-country-blocking-growth)
12. [Two-Factor Authentication (Growth+)](#12-two-factor-authentication-growth)
13. [Security Reports (Growth+)](#13-security-reports-growth)
14. [Settings Management](#14-settings-management)
15. [Multi-Site (Scale)](#15-multi-site-scale)
16. [Freemius Integration](#16-freemius-integration)
17. [REST API Smoke Tests](#17-rest-api-smoke-tests)
18. [Tier Gating](#18-tier-gating)

---

## 1. Test Environment Setup

### Requirements

| Component        | Minimum       | Recommended      |
|------------------|---------------|------------------|
| WordPress        | 6.0           | 6.7+             |
| PHP              | 7.4           | 8.0+             |
| MySQL / MariaDB  | 5.7 / 10.3    | 8.0 / 10.6       |
| Browser          | Chrome 100+   | Latest Chrome     |

### Preparation

- [ ] Install WordPress on a fresh local environment (e.g. Local by Flywheel, wp-env)
- [ ] Activate a default theme (e.g. Twenty Twenty-Four)
- [ ] Install at least 2 additional plugins (e.g. Akismet, Hello Dolly) for vulnerability scan testing
- [ ] Create a test admin account (username **not** `admin` for positive health-check results)
- [ ] Ensure HTTPS is enabled (or `siteurl` starts with `https://`)
- [ ] Install the Enkypt Security plugin: upload `enkypt-security.zip` via **Plugins > Add New > Upload**
- [ ] For **Growth/Scale** testing: activate a Freemius license or set `enkypt_license_tier` to `growth` or `scale` via WP-CLI: `wp option update enkypt_license_tier growth`
- [ ] For **multisite** testing: set up a WordPress multisite network with at least 2 subsites

### Admin URL Pattern

All Enkypt pages live under `wp-admin/admin.php?page=<slug>`:

| Page         | Slug                            | Notes               |
|--------------|--------------------------------|----------------------|
| Dashboard    | `enkypt-security`              | Health score, overview |
| Protection   | `enkypt-security-protection`   | Tabs for each module |
| Reports      | `enkypt-security-reports`      | Growth+ only         |
| Settings     | `enkypt-security-settings`     | All tiers            |
| Multi-Site   | `enkypt-security-multisite`    | Scale only           |
| Upgrade      | `enkypt-security-upgrade`      | Starter/Growth only  |

Protection page tabs are selected via `?wpc_tab=<tab-id>` or `#<tab-id>`:

| Tab ID              | Label              | Tier         |
|---------------------|--------------------|--------------|
| `hardening`         | Hardening          | All (advanced: Growth+) |
| `file-integrity`    | File Integrity     | All          |
| `malware-scanner`   | Malware Scanner    | Growth+      |
| `firewall`          | Firewall           | Growth+      |
| `vulnerabilities`   | Vulnerabilities    | Growth+      |
| `country-blocking`  | Country Blocking   | Growth+      |
| `two-factor-auth`   | Two-Factor Auth    | Growth+      |

---

## 2. Plugin Lifecycle

### 2.1 Activation

**Source:** `includes/class-enkypt-activator.php`

**Steps:**

- [ ] Go to **Plugins > Installed Plugins**
- [ ] Click **Activate** on Enkypt Security
- [ ] Open phpMyAdmin or use WP-CLI to verify tables

**Database Verification — 5 tables must exist:**

```sql
SHOW TABLES LIKE '%enkypt%';
```

Expected tables (with your `$wpdb->prefix`, e.g. `wp_`):

| Table                        | Purpose                  |
|------------------------------|--------------------------|
| `wp_enkypt_logs`             | Activity log entries     |
| `wp_enkypt_scan_results`     | Malware scan findings    |
| `wp_enkypt_waf_logs`         | WAF event log            |
| `wp_enkypt_2fa`              | 2FA secrets per user     |
| `wp_enkypt_vulnerabilities`  | Vulnerability scan results |

- [ ] Verify all 5 tables exist with correct columns (check against activator source)
- [ ] Verify `enkypt_settings` option exists: `wp option get enkypt_settings --format=json`
- [ ] Confirm default values: `license_tier` = `starter`, `login_attempts_max` = `5`, `login_lockout_duration` = `900`, `waf_mode` = `block`, `activity_log_retention` = `30`
- [ ] Verify `enkypt_first_installed` option is set to a datetime
- [ ] Verify `enkypt_version` option matches the plugin version

**Pass criteria:** All 5 tables created, `enkypt_settings` populated with defaults, meta options set.

### 2.2 Deactivation

**Source:** `includes/class-enkypt-deactivator.php`

**Steps:**

- [ ] Go to **Plugins > Installed Plugins**
- [ ] Click **Deactivate** on Enkypt Security
- [ ] Verify cron hooks are cleared:

```bash
wp cron event list | grep enkypt
```

**Expected:** No results — all of these hooks should be cleared:

- `enkypt_malware_scan`
- `enkypt_malware_scan_chunk`
- `enkypt_multisite_scan_runner`
- `enkypt_scheduled_malware_scan`
- `enkypt_file_integrity_check`
- `enkypt_vulnerability_scan`
- `enkypt_log_cleanup`
- `enkypt_generate_report`
- `enkypt_send_scheduled_report`

- [ ] Verify data is **preserved** — tables still exist, options still exist
- [ ] Re-activate the plugin and verify it resumes without issues

**Pass criteria:** Cron hooks cleared, all data preserved, plugin re-activates cleanly.

### 2.3 Uninstall (Delete)

**Source:** `uninstall.php`

**Steps:**

- [ ] Deactivate Enkypt Security first
- [ ] Click **Delete** on the plugin row
- [ ] Verify cleanup:

```sql
SHOW TABLES LIKE '%enkypt%';
-- Expected: no results
```

```bash
wp option get enkypt_settings
# Expected: not found

wp option get enkypt_version
# Expected: not found

wp option get enkypt_first_installed
# Expected: not found
```

- [ ] Verify `wp-content/enkypt-quarantine/` directory is removed
- [ ] Verify transients cleaned: `SELECT * FROM wp_options WHERE option_name LIKE '%_transient_enkypt_%';` — should return 0 rows

**Options deleted:**

- `enkypt_settings`
- `enkypt_version`
- `enkypt_first_installed`
- `enkypt_license_tier`
- `enkypt_license_key`
- `enkypt_license_instance_id`
- `enkypt_license_status`
- `enkypt_license_expires`
- `enkypt_license_activations`
- `enkypt_license_activation_limit`

**Pass criteria:** All tables dropped, all options deleted, quarantine dir removed, transients purged.

### 2.4 Edge Cases

- [ ] Activate on a site with a non-default table prefix (e.g. `mysite_`) — verify table names use the correct prefix
- [ ] Activate when tables already exist (e.g. re-install) — `dbDelta` should handle this gracefully without data loss
- [ ] Deactivate and re-activate quickly — no errors or duplicate cron entries

---

## 3. Security Health Score

**Source:** `includes/modules/class-enkypt-health-score.php`
**Tier:** All (Starter, Growth, Scale)
**UI:** Go to **Enkypt Security > Dashboard** (`admin.php?page=enkypt-security`)
**API:** `GET /wp-json/enkypt/v1/health-score`

### 10 Checks

| #  | Check               | Max Points | How to Trigger Pass                          | How to Trigger Fail                      |
|----|---------------------|-----------|----------------------------------------------|------------------------------------------|
| 1  | WordPress Version   | 15        | Run latest WP version                        | Have a WP core update pending            |
| 2  | PHP Version         | 10        | PHP 8.0+ (full); 7.4–7.x (5 pts)            | PHP < 7.4                                |
| 3  | SSL Certificate     | 10        | HTTPS enabled / `siteurl` starts with https  | HTTP only                                |
| 4  | File Permissions    | 10        | `wp-config.php` = 0644 or stricter           | Insecure permissions on critical files   |
| 5  | Database Prefix     | 5         | Custom prefix (not `wp_`)                    | Default `wp_` prefix                     |
| 6  | Admin Username      | 5         | No admin account with username `admin`       | Active admin user called `admin`         |
| 7  | Plugin Updates      | 15        | All plugins up to date (15); <=2 pending (10) | 3+ plugin updates available              |
| 8  | Theme Updates       | 10        | All themes up to date (10); 1 pending (5)    | 2+ theme updates available               |
| 9  | Backup Solution     | 10        | A backup plugin is active (UpdraftPlus, etc.)| No backup plugin detected                |
| 10 | Malware Scan        | 10        | Clean last scan OR Starter tier (auto-pass)  | No scan run / scan failed / threats found|

**Total: 100 points**

### Grade Scale

| Score Range | Grade |
|-------------|-------|
| 97-100      | A+    |
| 93-96       | A     |
| 90-92       | A-    |
| 87-89       | B+    |
| 83-86       | B     |
| 80-82       | B-    |
| 77-79       | C+    |
| 73-76       | C     |
| 70-72       | C-    |
| 67-69       | D+    |
| 63-66       | D     |
| 60-62       | D-    |
| 0-59        | F     |

### Test Procedure

- [ ] Navigate to **Enkypt Security > Dashboard**
- [ ] Verify the health score widget displays a numeric score (0-100) and a letter grade
- [ ] Verify all 10 checks are listed with pass/fail/warning status
- [ ] Click an action link on a failing check (e.g. "Update Plugins") — verify it navigates to the correct WP admin page
- [ ] Manually fail checks (e.g. create a user called `admin`, remove a backup plugin) and refresh — score should decrease
- [ ] Fix the issues and refresh — score should increase
- [ ] On **Starter** tier: malware scan check should show "skipped" and award full 10 points

**Pass criteria:** Score reflects actual site state, grade matches the scale, action links work.

---

## 4. Login Protection

**Source:** `includes/modules/class-enkypt-login-protection.php`
**Tier:** All
**UI:** Activity log entries visible at **Enkypt Security > Dashboard** (recent activity) and **Enkypt Security > Protection > Hardening tab** (login settings in Settings page)
**Settings:** `login_attempts_max` (default 5), `login_lockout_duration` (default 900 = 15 min)

### Transient Keys

- Failed attempts: `enkypt_lattempts_{md5(ip)}` — TTL: 1 hour
- Lockout: `enkypt_llockout_{md5(ip)}` — TTL: `login_lockout_duration` setting (default 900s)

### Test Procedure

- [ ] Open a private/incognito browser window
- [ ] Navigate to `wp-login.php`
- [ ] Enter a valid username with an **incorrect** password
- [ ] Repeat 4 more times (5 total) — each attempt should log a `login_failed` event (severity: warning)
- [ ] On the 5th failure, verify the lockout message appears: *"Too many failed login attempts. Your IP has been temporarily blocked for 15 minutes."*
- [ ] Verify a `login_lockout` event (severity: critical) is logged in the activity log
- [ ] Attempt another login (correct or incorrect) — it should still be blocked
- [ ] Wait for the lockout to expire (or delete the transient: `wp transient delete enkypt_llockout_{hash}`)
- [ ] Log in successfully — verify a `login_success` event (severity: info) is logged
- [ ] Verify the failed attempt counter is cleared after successful login

### Database / Transient Verification

```bash
# Check attempt count for your IP (replace hash):
wp transient get enkypt_lattempts_<md5_of_your_ip>

# Check lockout status:
wp transient get enkypt_llockout_<md5_of_your_ip>
```

### Edge Cases

- [ ] Change `login_attempts_max` to 3 in settings — verify lockout triggers after 3 failures
- [ ] Change `login_lockout_duration` to 60 (1 minute) — verify lockout expires after 1 minute
- [ ] Attempt login with an empty username — no lockout logic should trigger
- [ ] Verify lockout is per-IP (a different IP/browser should not be locked out)

**Pass criteria:** Lockout engages at configured threshold, shows correct duration message, logs all events, clears on success.

---

## 5. File Integrity Monitoring

**Source:** `includes/modules/class-enkypt-file-integrity.php`
**Tier:** All
**UI:** **Enkypt Security > Protection > File Integrity tab** (`admin.php?page=enkypt-security-protection&wpc_tab=file-integrity`)
**API:**
- `GET /wp-json/enkypt/v1/file-integrity` — current status
- `POST /wp-json/enkypt/v1/file-integrity/baseline` — set baseline
- `POST /wp-json/enkypt/v1/file-integrity/check` — run check

### Monitored Scope

- **Root files:** `index.php`, `wp-activate.php`, `wp-blog-header.php`, `wp-config.php`, `wp-cron.php`, `wp-links-opml.php`, `wp-load.php`, `wp-login.php`, `wp-mail.php`, `wp-settings.php`, `wp-signup.php`, `wp-trackback.php`, `xmlrpc.php`
- **Directories (recursive, .php only):** `wp-includes/`, `wp-admin/`

### Test Procedure

**Set Baseline:**

- [ ] Navigate to **Protection > File Integrity** tab
- [ ] Click **Set Baseline**
- [ ] Verify success message shows file count and timestamp
- [ ] Verify option `enkypt_fim_baseline` is populated: `wp option get enkypt_fim_baseline --format=json`
- [ ] Confirm `enkypt_fim_last_result` is cleared (deleted)
- [ ] Verify a `file_integrity_baseline` event is logged in the activity log

**Run Check (Clean):**

- [ ] Click **Run Check**
- [ ] Verify status shows "clean" — no changes detected
- [ ] Verify a `file_integrity_clean` event is logged

**Run Check (Modified File):**

- [ ] SSH/terminal: append a comment to `wp-login.php`: `echo '// test' >> wp-login.php`
- [ ] Click **Run Check** again
- [ ] Verify status shows "changed" and `wp-login.php` appears in the changed files list as "modified"
- [ ] Verify a `file_integrity_changed` event (severity: critical) is logged
- [ ] Verify an email alert is sent to the admin (check configured `reports_email` or `admin_email`)
- [ ] Revert the change: `git checkout wp-login.php` (or remove the added line)

**Run Check (New File):**

- [ ] Create a new file: `touch wp-admin/test-file.php`
- [ ] Run check — the file should appear as "added"
- [ ] Delete the file and re-run — now the file should no longer appear (or will be "deleted" from the perspective of the modified-file baseline)

### Email Alert Verification

- [ ] Confirm the alert email subject is: `[Site Name] Enkypt Security: N core file(s) changed`
- [ ] Confirm the email body contains an HTML table listing changed files with type (Modified/Added/Deleted)
- [ ] Confirm the email contains a "Open Enkypt Security Dashboard" button linking to the admin page

### Edge Cases

- [ ] Run check without setting a baseline first — should return `no_baseline` status
- [ ] Set baseline, then update WordPress core — changed files are expected; re-set baseline after update
- [ ] Verify baseline stores WP version and file count

**Pass criteria:** Baseline captures correct file hashes, check detects modifications/additions/deletions, email alerts sent on changes.

---

## 6. Activity Logging

**Source:** `includes/utils/class-enkypt-logger.php`
**Tier:** All
**UI:** **Enkypt Security > Dashboard** (recent activity widget)
**API:**
- `GET /wp-json/enkypt/v1/logs?limit=50&offset=0&event_type=&severity=`
- `DELETE /wp-json/enkypt/v1/logs/clear`
**DB Table:** `wp_enkypt_logs`

### Event Types Logged

| Event Type                   | Trigger                                  | Severity  |
|-----------------------------|------------------------------------------|-----------|
| `login_failed`              | Failed login attempt                     | warning   |
| `login_lockout`             | IP locked out after max attempts         | critical  |
| `login_success`             | Successful login                         | info      |
| `login_unlocked`            | IP manually unlocked                     | info      |
| `file_integrity_baseline`   | Baseline set                             | info      |
| `file_integrity_clean`      | Check passed                             | info      |
| `file_integrity_changed`    | Files changed                            | critical  |
| `hardening_policy_block`    | Hardening blocked a request              | warning   |
| `hardening_policy_override` | Hardening bypassed via exception         | info      |
| `2fa_enabled`               | User enabled 2FA                         | info      |
| `2fa_disabled`              | User disabled 2FA                        | warning   |
| `country_blocked`           | Country blocker rejected a request       | warning   |
| `waf_ip_whitelist`          | IP added to WAF whitelist                | info      |
| `waf_ip_blacklist`          | IP added to WAF blacklist                | info      |
| `waf_ip_removed`            | IP removed from WAF list                 | info      |
| `vuln_scan_complete`        | Vulnerability scan finished              | info/crit |
| `report_generated`          | Security report generated                | info      |
| `report_emailed`            | Report emailed                           | info      |

### Test Procedure

- [ ] Trigger several events (login success, login failure, set baseline, run file check)
- [ ] Navigate to the Dashboard and verify recent activity shows the events
- [ ] Call `GET /wp-json/enkypt/v1/logs?limit=10&offset=0` — verify paginated response
- [ ] Filter by `event_type=login_failed` — only login failures should appear
- [ ] Filter by `severity=critical` — only critical events should appear
- [ ] Verify each log entry contains: `event_type`, `user_id`, `username`, `ip_address`, `description`, `severity`, `created_at`
- [ ] Verify log entries have correct IP addresses

### Retention Cleanup

- [ ] Set `activity_log_retention` to `1` (1 day) in settings
- [ ] Trigger the `enkypt_log_cleanup` cron: `wp cron event run enkypt_log_cleanup`
- [ ] Verify logs older than 1 day are deleted

### Edge Cases

- [ ] Clear all logs via `DELETE /wp-json/enkypt/v1/logs/clear` — table should be empty
- [ ] Verify logs are written even when the UI is not open (server-side only)

**Pass criteria:** All events logged with correct metadata, filtering works, retention cleanup removes old entries.

---

## 7. Security Hardening

**Source:** `includes/modules/class-enkypt-hardening.php`
**Tier:** Baseline (All), Advanced policy controls (Growth+)
**UI:** **Enkypt Security > Protection > Hardening tab** (`admin.php?page=enkypt-security-protection&wpc_tab=hardening`)

### Baseline Controls (All Tiers)

| Control                         | Setting Key                             | Default |
|---------------------------------|-----------------------------------------|---------|
| Enable hardening                | `hardening_enabled`                     | `false` |
| Disable XML-RPC                 | `hardening_disable_xmlrpc`              | `true`  |
| Hide WP version                 | `hardening_hide_wp_version`             | `true`  |
| Block user enumeration          | `hardening_block_user_enumeration`      | `true`  |

### Advanced Policy Controls (Growth+ Only)

| Control                           | Setting Key                                 | Default         |
|-----------------------------------|---------------------------------------------|-----------------|
| XML-RPC policy                    | `hardening_xmlrpc_policy`                   | `disabled`      |
| Block `?author=N` enumeration     | `hardening_enum_block_query_param`          | `true`          |
| Block author archive enumeration  | `hardening_enum_block_author_archive`       | `false`         |
| REST users endpoint policy        | `hardening_enum_rest_users_policy`          | `hide_all`      |
| IP allowlist                      | `hardening_exception_ip_allowlist`          | `[]`            |
| Route allowlist                   | `hardening_exception_route_allowlist`       | `[]`            |
| Plugin allowlist                  | `hardening_exception_plugin_allowlist`      | `[]`            |
| Temporary bypass until            | `hardening_exception_bypass_until`          | `""`            |
| Advanced override (Scale only)    | `hardening_advanced_override`               | `false`         |

### Test Procedure

**Enable One-Click Baseline:**

- [ ] Navigate to **Protection > Hardening** tab
- [ ] Toggle hardening **ON**
- [ ] Verify settings updated: `hardening_enabled` = `true`, profile = `baseline`

**XML-RPC Blocked:**

- [ ] With hardening enabled, send a request to `xmlrpc.php`:
  ```bash
  curl -X POST https://your-site.test/xmlrpc.php \
    -d '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName></methodCall>' -v
  ```
- [ ] Verify response is `403 Forbidden`
- [ ] Verify a `hardening_policy_block` event is logged

**WordPress Version Hidden:**

- [ ] Visit the site frontend and view page source
- [ ] Verify the `<meta name="generator" content="WordPress X.X.X" />` tag is **absent**
- [ ] Verify CSS/JS URLs no longer include `?ver=X.X.X` query strings

**User Enumeration Blocked:**

- [ ] Visit `https://your-site.test/?author=1` — should return 404 (not redirect to author archive)
- [ ] Call `GET /wp-json/wp/v2/users` while logged out — should return 404 or empty
- [ ] Verify `hardening_policy_block` events are logged

**Allowlist Exceptions (Growth+):**

- [ ] Add your IP to `hardening_exception_ip_allowlist`
- [ ] Retry `xmlrpc.php` — should now be allowed (bypass)
- [ ] Verify a `hardening_policy_override` event is logged with reason `ip_allowlist`
- [ ] Set a `hardening_exception_bypass_until` timestamp 5 minutes in the future
- [ ] Retry — should be allowed with reason `temporary_window`
- [ ] Add a route to `hardening_exception_route_allowlist` (e.g. `/xmlrpc.php`)
- [ ] Retry — should be allowed with reason `route_allowlist`

### Edge Cases

- [ ] Disable hardening — all blocking should stop immediately
- [ ] On Starter tier: advanced policy fields should not be editable (or hidden)
- [ ] Logged-in admins should not be affected by user-enumeration blocking
- [ ] Author archive blocking (`hardening_enum_block_author_archive` = true): visit `/author/admin/` while logged out — should 404

**Pass criteria:** XML-RPC blocked, version hidden, enumeration blocked, allowlist exceptions work, events logged.

---

## 8. Malware Scanner (Growth+)

**Source:** `includes/modules/class-enkypt-malware-scanner.php`
**Tier:** Growth, Scale
**UI:** **Enkypt Security > Protection > Malware Scanner tab** (`admin.php?page=enkypt-security-protection&wpc_tab=malware-scanner`)
**API:**
- `POST /wp-json/enkypt/v1/scan` — start scan (body: `{ "scan_type": "quick"|"full"|"deep" }`)
- `GET /wp-json/enkypt/v1/scan/{scanId}/progress` — poll progress
- `GET /wp-json/enkypt/v1/scan/latest` — last scan summary
- `GET /wp-json/enkypt/v1/threats?limit=50&offset=0&status=all` — list threats
- `POST /wp-json/enkypt/v1/quarantine` — quarantine a file
- `POST /wp-json/enkypt/v1/threats/{id}/whitelist` — whitelist a file
- `DELETE /wp-json/enkypt/v1/threats/{id}` — delete a threat record
- `POST /wp-json/enkypt/v1/threats/clear-old` — clear old records

**DB Table:** `wp_enkypt_scan_results`
**Chunk size:** 50 files per cron tick

### Scan Types

| Type  | Scope                                                       |
|-------|-------------------------------------------------------------|
| quick | `wp-content/plugins/` + `wp-content/themes/` (.php, .js)   |
| full  | quick + `wp-includes/` + `wp-admin/` (.php, .js)           |
| deep  | full + `wp-content/uploads/` (.php, .js)                    |

### Test Procedure

**Quick Scan:**

- [ ] Navigate to **Protection > Malware Scanner** tab
- [ ] Select **Quick Scan** and click **Start Scan**
- [ ] Verify a progress indicator appears (percentage, files scanned count)
- [ ] Wait for completion — verify results summary (total files scanned, threats found)
- [ ] If clean: status should show "clean" with 0 threats

**Inject a Test Threat:**

- [ ] Create a file in `wp-content/plugins/` with suspicious content:
  ```php
  <?php eval(base64_decode('dGVzdA==')); // EICAR-style test
  ```
- [ ] Run a **Quick Scan**
- [ ] Verify the file appears in scan results with status `infected`
- [ ] Verify threat details: `threat_type`, `threat_severity`, `pattern_matched`

**Quarantine:**

- [ ] From the threats list, click **Quarantine** on the test threat
- [ ] Verify the file is moved to `wp-content/enkypt-quarantine/`
- [ ] Verify the scan result status changes to `quarantined`
- [ ] Verify the original file is no longer present in its original location

**Whitelist:**

- [ ] From the threats list, click **Whitelist** on a threat
- [ ] Verify the scan result status changes to `whitelisted`
- [ ] Run another scan — the whitelisted file should not be flagged again

**Delete:**

- [ ] Click **Delete** on a threat record
- [ ] Verify the record is removed from the threats list

**Full and Deep Scans:**

- [ ] Run a **Full Scan** — verify it covers `wp-includes/` and `wp-admin/`
- [ ] Run a **Deep Scan** — verify it also covers `wp-content/uploads/`

### Edge Cases

- [ ] Start a scan while another is already running — should reject or queue
- [ ] Large site with 10,000+ files — scan should process in chunks of 50 via cron
- [ ] Verify `enkypt_malware_last_scan` option stores scan metadata (scan_id, scanned_at, status)
- [ ] Starter tier user should see an upgrade prompt instead of scanner controls

**Pass criteria:** All scan types work, threats detected, quarantine/whitelist/delete actions work, progress polling works.

---

## 9. Web Application Firewall (Growth+)

**Source:** `includes/modules/class-enkypt-waf.php`
**Tier:** Growth, Scale
**UI:** **Enkypt Security > Protection > Firewall tab** (`admin.php?page=enkypt-security-protection&wpc_tab=firewall`)
**API:**
- `GET /wp-json/enkypt/v1/waf/stats` — aggregated stats
- `GET /wp-json/enkypt/v1/waf/logs?limit=50&offset=0` — paginated logs
- `POST /wp-json/enkypt/v1/waf/mode` — set mode (`{ "mode": "block"|"monitor" }`)
- `POST /wp-json/enkypt/v1/waf/toggle` — enable/disable (`{ "enabled": true|false }`)
- `GET /wp-json/enkypt/v1/waf/ip-list` — get whitelist and blacklist
- `POST /wp-json/enkypt/v1/waf/ip-list/add` — add IP (`{ "ip": "...", "list": "whitelist"|"blacklist" }`)
- `POST /wp-json/enkypt/v1/waf/ip-list/remove` — remove IP

**DB Table:** `wp_enkypt_waf_logs`
**Rules file:** `data/waf-rules.json`
**Options:** `enkypt_waf_whitelist`, `enkypt_waf_blacklist`

### Operating Modes

| Mode     | Behavior                                    |
|----------|---------------------------------------------|
| `block`  | Matching requests logged AND blocked (403)  |
| `monitor`| Matching requests logged only (no blocking) |

### Test Procedure

**Enable WAF in Block Mode:**

- [ ] Navigate to **Protection > Firewall** tab
- [ ] Ensure WAF is enabled and mode is set to **Block**

**Trigger SQL Injection Detection:**

- [ ] In a **logged-out** browser or via curl:
  ```bash
  curl "https://your-site.test/?q=1%27%20OR%201%3D1--" -v
  ```
- [ ] Verify response is `403 Forbidden`
- [ ] Verify a row is inserted in `wp_enkypt_waf_logs` with `attack_type` = `sqli`

**Trigger XSS Detection:**

- [ ] ```bash
  curl "https://your-site.test/?q=<script>alert(1)</script>" -v
  ```
- [ ] Verify blocked with 403

**Monitor Mode:**

- [ ] Switch WAF to **Monitor** mode
- [ ] Repeat the SQL injection test
- [ ] Verify the request is **not** blocked (page loads normally)
- [ ] Verify a WAF log entry is still created

**IP Whitelist:**

- [ ] Add your IP to the WAF whitelist
- [ ] Retry the SQL injection test — request should **pass** (whitelisted IPs bypass inspection)
- [ ] Remove your IP from the whitelist

**IP Blacklist:**

- [ ] Add a test IP to the WAF blacklist (e.g. `203.0.113.1`)
- [ ] Simulate a request from that IP (or test locally if possible)
- [ ] Verify the request is **always** blocked regardless of WAF mode, with `attack_type` = `blacklist`

**Stats:**

- [ ] Navigate to the Firewall tab and verify stats: total today, total this week, total this month, breakdown by attack type
- [ ] Verify stats match `GET /wp-json/enkypt/v1/waf/stats`

### Excluded POST Keys

The WAF **does not** inspect these POST fields to avoid false positives:
`pwd`, `password`, `pass`, `post_content`, `content`, `excerpt`, `post_excerpt`, `_wpnonce`, `_wp_http_referer`

- [ ] Verify that submitting a post with `<script>` in the post content field does **not** trigger the WAF

### Edge Cases

- [ ] Logged-in admin making AJAX/REST requests should not be blocked (even in block mode)
- [ ] Missing `data/waf-rules.json` — WAF should fail open (no blocking, no errors)
- [ ] Invalid IP in whitelist/blacklist — `add_ip` should return false

**Pass criteria:** Block mode blocks attacks, monitor mode logs only, whitelist/blacklist work, stats accurate, excluded POST keys respected.

---

## 10. Vulnerability Scanner (Growth+)

**Source:** `includes/modules/class-enkypt-vulnerability-scanner.php`
**Tier:** Growth, Scale
**UI:** **Enkypt Security > Protection > Vulnerabilities tab** (`admin.php?page=enkypt-security-protection&wpc_tab=vulnerabilities`)
**API:**
- `POST /wp-json/enkypt/v1/vulnerabilities/scan` — run scan
- `GET /wp-json/enkypt/v1/vulnerabilities?limit=50&offset=0&status=open` — list results
- `GET /wp-json/enkypt/v1/vulnerabilities/status` — scan status
- `POST /wp-json/enkypt/v1/vulnerabilities/{id}/ignore` — mark as ignored

**DB Table:** `wp_enkypt_vulnerabilities`
**External API:** WPScan API v3 (`https://wpscan.com/api/v3`)

### Prerequisites

- [ ] Obtain a free WPScan API key from https://wpscan.com/api
- [ ] Go to **Enkypt Security > Settings** and enter the API key in the `wpscan_api_key` field

### Test Procedure

- [ ] Navigate to **Protection > Vulnerabilities** tab
- [ ] Click **Run Scan**
- [ ] Wait for completion — verify summary shows: components scanned, vulnerabilities found
- [ ] Verify results are stored in `wp_enkypt_vulnerabilities` table
- [ ] If vulnerabilities are found:
  - [ ] Verify each entry shows: plugin slug, version, CVE ID (if available), severity, description, fixed-in version
  - [ ] Click **Ignore** on one — verify status changes to `ignored`
- [ ] Verify `enkypt_vuln_last_scan` option stores `scanned_at`, `total_scanned`, `total_found`
- [ ] Verify a `vuln_scan_complete` event is logged

### Scanned Components

- Active plugins (by slug)
- Active theme (and parent theme if child theme)
- WordPress core (version key = version with dots removed, e.g. `641` for 6.4.1)

### Edge Cases

- [ ] No API key configured — scan should return error: "WPScan API key is not configured"
- [ ] Invalid API key — scan should gracefully fail per-component with error messages
- [ ] Plugin not found in WPScan database — should be skipped without error
- [ ] Re-running scan clears old `open` and `patched` records for the same slug before inserting fresh ones
- [ ] `ignored` records are preserved across re-scans

**Pass criteria:** Scan completes, results stored, ignore action works, graceful handling of missing API key.

---

## 11. Country Blocking (Growth+)

**Source:** `includes/modules/class-enkypt-country-blocker.php`
**Tier:** Growth, Scale
**UI:** **Enkypt Security > Protection > Country Blocking tab** (`admin.php?page=enkypt-security-protection&wpc_tab=country-blocking`)
**API:**
- `GET /wp-json/enkypt/v1/country-blocking` — config + database status
- `POST /wp-json/enkypt/v1/country-blocking` — update config
- `POST /wp-json/enkypt/v1/country-blocking/database` — upload GeoIP database (multipart form)

### GeoIP Database

- **Preferred path:** `wp-content/uploads/enkypt/GeoLite2-Country.mmdb`
- **Legacy fallback:** `wp-content/plugins/enkypt-security/data/geoip/GeoLite2-Country.mmdb`
- **Download:** https://dev.maxmind.com/geoip/geolite2-free-geolocation-data (free registration required)

### Two Modes

| Mode    | Behavior                                           |
|---------|----------------------------------------------------|
| `block` | Block requests from countries in `blocked_countries` list |
| `allow` | Block requests from countries NOT in `allowed_countries` list |

### Test Procedure

**Upload GeoIP Database:**

- [ ] Navigate to **Protection > Country Blocking** tab
- [ ] Upload `GeoLite2-Country.mmdb` via the file upload field
- [ ] Verify the database status shows "Available" with the database path

**Configure Block Mode:**

- [ ] Enable country blocking
- [ ] Set mode to **Block**
- [ ] Add a test country (e.g. `CN` for China) to the blocked list
- [ ] Save settings

**Verify Blocking:**

- [ ] Simulate a request from a blocked country IP (using a VPN, proxy, or by modifying the `HTTP_CF_CONNECTING_IP` header if behind Cloudflare)
- [ ] Verify the response is `403` with message "Access from your country is restricted."
- [ ] Verify a `country_blocked` event is logged with the country code and IP

**Verify Allow Mode:**

- [ ] Switch to **Allow** mode
- [ ] Add only your country (e.g. `US`) to the allowed list
- [ ] Verify requests from your IP pass through
- [ ] Verify requests from other countries would be blocked

**Stats:**

- [ ] Verify `enkypt_country_block_stats` option tracks `total` blocks and `by_country` breakdown

### Edge Cases

- [ ] No GeoIP database uploaded — blocking should fail open (no blocking, no errors)
- [ ] Private/loopback IPs (127.0.0.1, 10.x.x.x) — should be skipped (not looked up)
- [ ] WP-CLI requests should be skipped
- [ ] Logged-in admin making AJAX/REST requests should be skipped
- [ ] Countries list loaded from `data/countries.json`

**Pass criteria:** Database upload works, block/allow modes function, stats recorded, fail-open behavior on missing DB.

---

## 12. Two-Factor Authentication (Growth+)

**Source:** `includes/modules/class-enkypt-2fa.php`
**Tier:** Growth, Scale
**UI:** **Enkypt Security > Protection > Two-Factor Auth tab** (`admin.php?page=enkypt-security-protection&wpc_tab=two-factor-auth`)
**API:**
- `GET /wp-json/enkypt/v1/2fa/status` — get current user's 2FA status
- `POST /wp-json/enkypt/v1/2fa/setup` — begin setup (returns secret + provisioning URI)
- `POST /wp-json/enkypt/v1/2fa/confirm` — confirm with first code (body: `{ "code": "123456" }`)
- `POST /wp-json/enkypt/v1/2fa/disable` — disable 2FA (body: `{ "code": "123456" }`)
- `POST /wp-json/enkypt/v1/2fa/backup-codes` — regenerate backup codes

**DB Table:** `wp_enkypt_2fa`

### TOTP Spec

- Algorithm: SHA-1 (RFC 6238)
- Period: 30 seconds
- Digits: 6
- Secret size: 20 bytes (32-char base32)
- Backup codes: 8, format `XXXX-XXXX`
- Compatible with: Google Authenticator, Authy, 1Password, Microsoft Authenticator

### Test Procedure

**Setup:**

- [ ] Navigate to **Protection > Two-Factor Auth** tab
- [ ] Click **Set Up 2FA**
- [ ] Verify a QR code and secret key are displayed
- [ ] Scan the QR code with an authenticator app (Google Authenticator, Authy, etc.)
- [ ] Enter the 6-digit code from the app and click **Confirm**
- [ ] Verify 8 backup codes are displayed in `XXXX-XXXX` format
- [ ] **Save the backup codes** — you will need one to test recovery
- [ ] Verify `wp_enkypt_2fa` table has a row for your user with `enabled = 1`
- [ ] Verify a `2fa_enabled` event is logged

**Login Flow:**

- [ ] Log out of WordPress
- [ ] Navigate to `wp-login.php`
- [ ] Enter your username and password
- [ ] Verify you are redirected to the 2FA verification page (`?action=enkypt_2fa`)
- [ ] Verify the page shows "Enter the 6-digit code from your authenticator app, or use a backup code."
- [ ] Enter the current 6-digit TOTP code and click **Verify**
- [ ] Verify you are logged in and redirected to the admin dashboard
- [ ] Verify the `last_used` column in `wp_enkypt_2fa` is updated

**Wrong Code:**

- [ ] Log out and attempt login again
- [ ] On the 2FA page, enter an incorrect code (e.g. `000000`)
- [ ] Verify the error message: "Invalid authentication code. Please try again."
- [ ] Verify you remain on the 2FA page (not logged in)

**Backup Code:**

- [ ] Log out and attempt login again
- [ ] On the 2FA page, enter one of the saved backup codes (with or without the dash)
- [ ] Verify successful login
- [ ] Verify the used backup code is consumed (removed from DB, cannot be reused)

**Regenerate Backup Codes:**

- [ ] Navigate to **Protection > Two-Factor Auth** tab
- [ ] Click **Regenerate Backup Codes**
- [ ] Verify 8 new backup codes are displayed
- [ ] Verify old backup codes no longer work

**Disable 2FA:**

- [ ] Navigate to **Protection > Two-Factor Auth** tab
- [ ] Click **Disable 2FA**
- [ ] Enter a valid TOTP code to confirm
- [ ] Verify 2FA is disabled — the row is deleted from `wp_enkypt_2fa`
- [ ] Verify a `2fa_disabled` event is logged
- [ ] Log out and back in — no 2FA prompt should appear

### Transients

| Transient Key                     | TTL      | Purpose                              |
|-----------------------------------|----------|--------------------------------------|
| `enkypt_2fa_setup_{user_id}`      | 10 min   | Temporary secret during setup        |
| `enkypt_2fa_pending_{token}`      | 5 min    | Login token awaiting 2FA verification|

### Edge Cases

- [ ] Setup transient expires after 10 minutes — confirm with code should fail gracefully
- [ ] Pending login token expires after 5 minutes — should redirect back to login
- [ ] Attempt to disable with wrong code — should fail, 2FA remains enabled
- [ ] User with 2FA enabled is deleted from WP — 2FA row should become orphaned (no crash)
- [ ] Cookie `enkypt_2fa_token` attributes: httpOnly, secure (if SSL), SameSite=Lax

**Pass criteria:** Full TOTP flow works, backup codes work and are consumed, disable requires valid code, events logged.

---

## 13. Security Reports (Growth+)

**Source:** `includes/modules/class-enkypt-reports.php`
**Tier:** Growth, Scale
**UI:** **Enkypt Security > Reports** (`admin.php?page=enkypt-security-reports`)
**API:**
- `POST /wp-json/enkypt/v1/reports/generate` — generate report
- `GET /wp-json/enkypt/v1/reports/latest` — get latest report
- `GET /wp-json/enkypt/v1/reports/history` — report history (last 10)
- `POST /wp-json/enkypt/v1/reports/email` — send report via email
- `POST /wp-json/enkypt/v1/reports/test-email` — send test email
- `GET /wp-json/enkypt/v1/reports/download` — download PDF (base64-encoded)

**Options:** `enkypt_latest_report`, `enkypt_report_history`

### Report Contents

Each report includes:
- Health score + grade + all 10 checks
- Malware scan summary (active threats, quarantined count, by severity)
- WAF stats (today/week/month blocks, top attack types)
- Vulnerability summary (open count, critical/high count, recent findings)
- Recent activity log (last 20 entries)

### Test Procedure

**Generate Report:**

- [ ] Navigate to **Enkypt Security > Reports**
- [ ] Click **Generate Report**
- [ ] Verify the report displays: generated timestamp, site info, health score, all sections
- [ ] Verify `enkypt_latest_report` option is populated
- [ ] Verify `enkypt_report_history` option has an entry
- [ ] Verify a `report_generated` event is logged

**Email Report:**

- [ ] Configure a reports email in **Settings** (or leave blank to use admin email)
- [ ] Click **Send Email** (or call `POST /wp-json/enkypt/v1/reports/email`)
- [ ] Verify the email is received with HTML content
- [ ] Verify the email includes: score, grade, threats count, WAF blocks, open vulns
- [ ] Verify a `report_emailed` event is logged

**Test Email:**

- [ ] Call `POST /wp-json/enkypt/v1/reports/test-email` with `{ "to": "your@email.com" }`
- [ ] Verify a test email is received

**Download PDF:**

- [ ] Click **Download PDF** (or call `GET /wp-json/enkypt/v1/reports/download`)
- [ ] Verify a valid PDF file is downloaded
- [ ] Open the PDF and verify it contains: title, generated date, site info, executive summary, health checks, recent activity, report history

**Report History:**

- [ ] Generate 3+ reports
- [ ] Verify history shows up to 10 entries with: generated_at, score, threats, waf_blocks, open_vulns
- [ ] Verify oldest entries are dropped when history exceeds 10

**Scheduled Reports:**

- [ ] Enable scheduled reports in settings: `reports_enabled` = true, `reports_schedule` = `weekly`
- [ ] Verify cron hook `enkypt_send_scheduled_report` is scheduled
- [ ] Force-run: `wp cron event run enkypt_send_scheduled_report`
- [ ] Verify report is generated and emailed

### Edge Cases

- [ ] Generate report with no prior scan data — sections should show 0 values, not errors
- [ ] Invalid email address — `send_email` should return false
- [ ] PDF with very long data — content should be truncated to fit single page

**Pass criteria:** Report generates with all sections, email sent, PDF downloadable and valid, history maintained.

---

## 14. Settings Management

**UI:** **Enkypt Security > Settings** (`admin.php?page=enkypt-security-settings`)
**API:**
- `GET /wp-json/enkypt/v1/settings?scope=site` — get settings
- `POST /wp-json/enkypt/v1/settings?scope=site` — update settings
- `GET /wp-json/enkypt/v1/settings/export?scope=site` — export settings
- `POST /wp-json/enkypt/v1/settings/import?scope=site` — import settings

### Test Procedure

**Save Settings:**

- [ ] Navigate to **Enkypt Security > Settings**
- [ ] Change several settings (e.g. `login_attempts_max` to 3, `activity_log_retention` to 7)
- [ ] Click **Save**
- [ ] Refresh the page — verify settings are persisted
- [ ] Verify `wp option get enkypt_settings --format=json` reflects the changes

**Export Settings:**

- [ ] Click **Export Settings** (or call `GET /wp-json/enkypt/v1/settings/export`)
- [ ] Verify a JSON payload is returned/downloaded containing all settings

**Import Settings:**

- [ ] Modify the exported JSON (e.g. change `login_attempts_max` to 10)
- [ ] Import via **Import Settings** (or call `POST /wp-json/enkypt/v1/settings/import` with the modified payload)
- [ ] Verify settings are updated to match the imported values

**Test Email Delivery:**

- [ ] In Settings, enter an email address in the `reports_email` field
- [ ] Click **Send Test Email** (or call `POST /wp-json/enkypt/v1/reports/test-email`)
- [ ] Verify the email is received

### Network Settings (Multisite)

- [ ] On multisite, use `scope=network` to get/set network-wide settings
- [ ] Verify network settings serve as defaults for subsites

### Edge Cases

- [ ] Import settings with missing keys — should merge, not overwrite entire object
- [ ] Import settings with invalid values — should be sanitized or rejected
- [ ] Reset to defaults — deactivate/reactivate plugin and verify defaults are restored (only if `enkypt_settings` doesn't exist)

**Pass criteria:** Settings save/load correctly, export/import works, test email sends.

---

## 15. Multi-Site (Scale)

**Source:** `includes/class-enkypt-license-manager.php` (multisite limits)
**Tier:** Scale only (multisite_support, multisite_dashboard features)
**UI:** **Enkypt Security > Multi-Site** (`admin.php?page=enkypt-security-multisite`)
**API:**
- `GET /wp-json/enkypt/v1/multisite/overview` — network overview
- `POST /wp-json/enkypt/v1/multisite/bulk-scan` — bulk scan sites

### Prerequisites

- [ ] WordPress multisite network with 2-5 subsites
- [ ] Scale tier license activated
- [ ] Plugin **network activated**

### Multisite Limit

Scale tier supports up to **5 subsites**. If the network exceeds 5 sites, `check_multisite_limit()` returns a `WP_Error`.

### Test Procedure

**Network Overview:**

- [ ] Navigate to **Enkypt Security > Multi-Site** (from network admin or main site admin)
- [ ] Verify the overview shows all subsites with per-site stats (health score, last scan, threats)
- [ ] Verify site count matches actual network sites

**Bulk Scan:**

- [ ] Select 2+ subsites from the overview
- [ ] Click **Bulk Scan** (or call `POST /wp-json/enkypt/v1/multisite/bulk-scan` with site IDs)
- [ ] Verify scans are initiated for all selected sites
- [ ] Verify the multisite scan runner cron (`enkypt_multisite_scan_runner`) is scheduled with 8-second delay between sites

**Per-Site Stats:**

- [ ] Click on a specific subsite in the overview
- [ ] Verify it shows the individual site's health score, scan results, WAF stats

**Network Settings:**

- [ ] Update settings at the network level (`scope=network`)
- [ ] Verify subsites inherit network settings (e.g. hardening baseline)
- [ ] On Scale tier, verify `hardening_advanced_override` allows a subsite to override network defaults

### Edge Cases

- [ ] Growth tier user accessing multisite page — should see upgrade prompt or access denied
- [ ] Network with 6+ subsites on Scale tier — `check_multisite_limit` should return error
- [ ] Bulk scan with invalid site IDs — should be filtered out (only valid positive integers)
- [ ] Bulk scan with empty site IDs array — should throw error "No valid site IDs were provided"

**Pass criteria:** Overview displays all sites, bulk scan works across subsites, network settings inherited, limit enforced.

---

## 16. Freemius Integration

**Source:** `includes/class-enkypt-license-manager.php`, Freemius SDK
**UI:** Various (tier detection affects entire UI)

### Tier Detection Logic

```
Freemius available?
  is_trial()         -> growth
  is_free_plan()     -> starter
  is_plan('scale')   -> scale
  is_plan('growth')  -> growth
    or is_paying()   -> growth
  else               -> starter

Fallback (no Freemius):
  get_option('enkypt_license_tier') -> starter|growth|scale (default: starter)
```

### Test Procedure

**License Activation:**

- [ ] Install the plugin fresh (should be on `starter` tier)
- [ ] Verify `(new Enkypt_License_Manager())->get_tier()` returns `starter`
- [ ] Activate a Growth license via the Freemius account page
- [ ] Verify tier changes to `growth`
- [ ] Verify Growth+ features become accessible

**Tier Detection:**

- [ ] Starter: `has_feature('malware_scanner')` returns `false`
- [ ] Growth: `has_feature('malware_scanner')` returns `true`
- [ ] Growth: `has_feature('multisite_support')` returns `false`
- [ ] Scale: `has_feature('multisite_support')` returns `true`
- [ ] Scale: `get_multisite_limit()` returns `5`

**Trial:**

- [ ] Activate a trial via Freemius — tier should resolve to `growth`
- [ ] Verify `can_use_premium_code()` returns `true`

**Upgrade Flow:**

- [ ] On Starter tier, navigate to any Growth+ feature tab (e.g. Malware Scanner)
- [ ] Verify an upgrade CTA / locked placeholder is displayed
- [ ] Click the upgrade button — verify it opens the Freemius checkout/upgrade page

**Account Page:**

- [ ] If Freemius adds an account page (`admin.php?page=enkypt-security-account`), verify it loads correctly
- [ ] Verify license details are displayed (plan name, expiration, activations)

### Edge Cases

- [ ] Freemius SDK not loaded (e.g. free version without SDK) — fallback to `enkypt_license_tier` option
- [ ] Expired license — verify behavior (should downgrade to starter or show renewal notice)
- [ ] WP-CLI / cron context — Freemius may not be available; fallback option should work

**Pass criteria:** Tier correctly detected from Freemius, features gated accordingly, upgrade flow works.

---

## 17. REST API Smoke Tests

**Base URL:** `/wp-json/enkypt/v1/`
**Auth:** All endpoints require `manage_options` capability. Use an application password or cookie auth.

### How to Authenticate with curl

```bash
# Option 1: Application Password (recommended for testing)
curl -u "admin:XXXX XXXX XXXX XXXX XXXX XXXX" \
  https://your-site.test/wp-json/enkypt/v1/health-score

# Option 2: Nonce-based (from browser console)
fetch('/wp-json/enkypt/v1/health-score', {
  headers: { 'X-WP-Nonce': wpApiSettings.nonce }
})
```

### Endpoint Checklist

**Health & Dashboard:**

- [ ] `GET /health-score` -> `{ success: true, data: { score: N, grade: "X", checks: [...] } }`

**Malware Scanner (Growth+):**

- [ ] `POST /scan` with `{ "scan_type": "quick" }` -> `{ success: true, data: { scan_id: "...", status: "scanning" } }`
- [ ] `GET /scan/{scanId}/progress` -> `{ success: true, data: { status: "...", progress: N } }`
- [ ] `GET /scan/latest` -> last scan summary
- [ ] `GET /threats?limit=10&offset=0` -> paginated threat list
- [ ] `POST /quarantine` with `{ "file_path": "...", "threat_id": N }` -> quarantine result
- [ ] `POST /threats/{id}/whitelist` -> whitelist result
- [ ] `DELETE /threats/{id}` -> delete result
- [ ] `POST /threats/clear-old` -> `{ deleted: N }`

**Settings:**

- [ ] `GET /settings` -> full settings object
- [ ] `POST /settings` with partial update -> updated settings
- [ ] `GET /settings/export` -> export payload
- [ ] `POST /settings/import` with `{ "settings": {...} }` -> imported settings

**Logs:**

- [ ] `GET /logs?limit=10&offset=0` -> `{ logs: [...], total: N }`
- [ ] `GET /logs?event_type=login_failed&severity=warning` -> filtered logs
- [ ] `DELETE /logs/clear` -> `{ cleared: true }`

**File Integrity:**

- [ ] `GET /file-integrity` -> current status
- [ ] `POST /file-integrity/baseline` -> `{ file_count: N, set_at: "..." }`
- [ ] `POST /file-integrity/check` -> check result

**WAF (Growth+):**

- [ ] `GET /waf/stats` -> `{ total_today, total_week, total_month, by_type, mode, enabled }`
- [ ] `GET /waf/logs?limit=10&offset=0` -> paginated WAF logs
- [ ] `POST /waf/mode` with `{ "mode": "monitor" }` -> `{ mode: "monitor" }`
- [ ] `POST /waf/toggle` with `{ "enabled": false }` -> `{ enabled: false }`
- [ ] `GET /waf/ip-list` -> whitelist and blacklist arrays
- [ ] `POST /waf/ip-list/add` with `{ "ip": "1.2.3.4", "list": "blacklist" }` -> added
- [ ] `POST /waf/ip-list/remove` with `{ "ip": "1.2.3.4", "list": "blacklist" }` -> removed

**Vulnerabilities (Growth+):**

- [ ] `GET /vulnerabilities?limit=10&offset=0` -> paginated results
- [ ] `POST /vulnerabilities/scan` -> `{ scanned: N, found: N, error: null }`
- [ ] `GET /vulnerabilities/status` -> `{ last_scan, total_open, total_ignored, has_api_key }`
- [ ] `POST /vulnerabilities/{id}/ignore` -> `{ ignored: true, id: N }`

**2FA (Growth+):**

- [ ] `GET /2fa/status` -> `{ enabled: bool, has_setup_pending: bool }`
- [ ] `POST /2fa/setup` -> `{ secret: "...", provisioning_uri: "otpauth://..." }`
- [ ] `POST /2fa/confirm` with `{ "code": "123456" }` -> `{ success: true, backup_codes: [...] }`
- [ ] `POST /2fa/disable` with `{ "code": "123456" }` -> `{ disabled: true }`
- [ ] `POST /2fa/backup-codes` -> `{ success: true, backup_codes: [...] }`

**Country Blocking (Growth+):**

- [ ] `GET /country-blocking` -> config + database status
- [ ] `POST /country-blocking` with `{ "enabled": true, "mode": "block", "countries": ["CN"] }` -> updated config
- [ ] `POST /country-blocking/database` (multipart file upload) -> upload result

**Reports (Growth+):**

- [ ] `POST /reports/generate` -> full report object
- [ ] `GET /reports/latest` -> latest report or null
- [ ] `GET /reports/history` -> array of summaries
- [ ] `POST /reports/email` -> `{ sent: true }`
- [ ] `POST /reports/test-email` with `{ "to": "test@example.com" }` -> `{ sent: true }`
- [ ] `GET /reports/download` -> `{ filename: "...", pdf_base64: "..." }`

**Multisite (Scale):**

- [ ] `GET /multisite/overview` -> `{ sites: [...], total: N }`
- [ ] `POST /multisite/bulk-scan` with `{ "site_ids": [1, 2], "scan_type": "quick" }` -> bulk result

### Error Cases

- [ ] Unauthenticated request -> `401 Unauthorized`
- [ ] Non-admin user -> `403 Forbidden`
- [ ] Growth+ endpoint on Starter tier -> appropriate error or upgrade message
- [ ] Invalid/missing parameters -> `400 Bad Request` with descriptive error

**Pass criteria:** All endpoints return expected response shapes, auth enforced, errors handled gracefully.

---

## 18. Tier Gating

### Feature Matrix

| Feature                        | Starter | Growth | Scale |
|--------------------------------|---------|--------|-------|
| Health Score                   | Yes     | Yes    | Yes   |
| Login Protection               | Yes     | Yes    | Yes   |
| Activity Log                   | Yes     | Yes    | Yes   |
| File Integrity                 | Yes     | Yes    | Yes   |
| Hardening (baseline)           | Yes     | Yes    | Yes   |
| Hardening (advanced policy)    | No      | Yes    | Yes   |
| Malware Scanner                | No      | Yes    | Yes   |
| WAF                            | No      | Yes    | Yes   |
| Vulnerability Scanner          | No      | Yes    | Yes   |
| Country Blocking               | No      | Yes    | Yes   |
| Two-Factor Authentication      | No      | Yes    | Yes   |
| Security Reports               | No      | Yes    | Yes   |
| Settings Export/Import         | No      | Yes    | Yes   |
| Notifications                  | No      | Yes    | Yes   |
| Scheduler                      | No      | Yes    | Yes   |
| Data Management                | No      | Yes    | Yes   |
| Priority Support               | No      | Yes    | Yes   |
| Multisite Support              | No      | No     | Yes   |
| Multisite Dashboard            | No      | No     | Yes   |

### Test Procedure — Starter Tier

- [ ] Set tier to `starter`: `wp option update enkypt_license_tier starter`
- [ ] Navigate to **Protection > Malware Scanner** tab — should show locked/upgrade CTA
- [ ] Navigate to **Protection > Firewall** tab — should show locked/upgrade CTA
- [ ] Navigate to **Protection > Vulnerabilities** tab — should show locked/upgrade CTA
- [ ] Navigate to **Protection > Country Blocking** tab — should show locked/upgrade CTA
- [ ] Navigate to **Protection > Two-Factor Auth** tab — should show locked/upgrade CTA
- [ ] Navigate to **Reports** page — should show upgrade CTA or empty state
- [ ] Navigate to **Multi-Site** page — should show upgrade CTA or not be visible
- [ ] Navigate to **Protection > Hardening** tab — baseline controls should work, advanced policy fields should be hidden/locked
- [ ] API calls to Growth+ endpoints should return tier error or empty response
- [ ] Verify `Upgrade` page (`admin.php?page=enkypt-security-upgrade`) is accessible and shows pricing/features

### Test Procedure — Growth Tier

- [ ] Set tier to `growth`: `wp option update enkypt_license_tier growth`
- [ ] Verify all Growth features are accessible (malware scanner, WAF, etc.)
- [ ] Navigate to **Multi-Site** page — should show Scale upgrade CTA or be hidden
- [ ] Verify `has_feature('multisite_support')` returns `false`
- [ ] Verify `has_feature('malware_scanner')` returns `true`

### Test Procedure — Scale Tier

- [ ] Set tier to `scale`: `wp option update enkypt_license_tier scale`
- [ ] Verify all features are accessible including multisite
- [ ] Verify `has_feature('multisite_support')` returns `true`
- [ ] Verify `get_multisite_limit()` returns `5`

### UI Verification

- [ ] Locked features show a lock icon with "Growth Tier Required" badge
- [ ] Locked features have a visible **Upgrade** button
- [ ] Clicking the Upgrade button opens the Freemius checkout/upgrade page
- [ ] The **Upgrade** page (`enkypt-security-upgrade`) displays tier comparison

**Pass criteria:** Each tier sees exactly the features it should, locked features show upgrade CTAs, API endpoints respect tier gating.

---

## Appendix: Quick Reference

### WP-CLI Commands

```bash
# Check current tier
wp option get enkypt_license_tier

# Set tier for testing
wp option update enkypt_license_tier growth

# View all settings
wp option get enkypt_settings --format=json

# List plugin cron events
wp cron event list | grep enkypt

# Force-run a cron event
wp cron event run enkypt_log_cleanup

# Check DB tables
wp db query "SHOW TABLES LIKE '%enkypt%';"

# Check transients
wp db query "SELECT option_name FROM $(wp db prefix)options WHERE option_name LIKE '%_transient_enkypt_%';"
```

### Database Tables Quick Reference

| Table                          | Key Columns                                                |
|--------------------------------|------------------------------------------------------------|
| `{prefix}enkypt_logs`          | id, event_type, user_id, ip_address, severity, created_at  |
| `{prefix}enkypt_scan_results`  | id, scan_id, file_path, threat_type, status, scan_date     |
| `{prefix}enkypt_waf_logs`      | id, ip_address, attack_type, blocked_url, severity         |
| `{prefix}enkypt_2fa`           | id, user_id, secret_key, recovery_codes, enabled           |
| `{prefix}enkypt_vulnerabilities` | id, plugin_slug, cve_id, severity, status, detected_at   |

### Key Options

| Option Name                | Description                    |
|----------------------------|--------------------------------|
| `enkypt_settings`          | Main plugin settings           |
| `enkypt_version`           | Current plugin version         |
| `enkypt_first_installed`   | First activation timestamp     |
| `enkypt_license_tier`      | Fallback tier (starter/growth/scale) |
| `enkypt_fim_baseline`      | File integrity baseline hashes |
| `enkypt_fim_last_result`   | Last file integrity check result |
| `enkypt_malware_last_scan` | Last malware scan metadata     |
| `enkypt_vuln_last_scan`    | Last vulnerability scan metadata |
| `enkypt_latest_report`     | Latest generated report        |
| `enkypt_report_history`    | Report history (last 10)       |
| `enkypt_waf_whitelist`     | WAF IP whitelist               |
| `enkypt_waf_blacklist`     | WAF IP blacklist               |
| `enkypt_country_block_stats` | Country blocking statistics  |
