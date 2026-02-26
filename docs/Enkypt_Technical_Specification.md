# Enkypt Security - Technical Requirements Document (TRD)
## WordPress Security Platform - Version 2.0

**Document Type:** Technical Specification  
**Audience:** Development Team, Claude Code  
**Last Updated:** February 15, 2026  
**Status:** Final - Ready for Implementation

---

## Document Purpose

This TRD is optimized for **Claude Code** (command-line coding agent) to build Enkypt Security from scratch. Every section includes exact specifications, code examples, and implementation details.

---

## Quick Reference Card

| Attribute | Value |
|-----------|-------|
| **Plugin Name** | Enkypt Security |
| **Slug** | `enkypt-security` |
| **Text Domain** | `enkypt-security` |
| **Namespace** | `Enkypt Security\` |
| **Function Prefix** | `enkypt_` |
| **Database Prefix** | `enkypt_` |
| **Min PHP Version** | 7.4 |
| **Min WordPress Version** | 6.0 |
| **License** | GPL v2 or later |

---

##

 Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Product Overview](#2-product-overview)
3. [Pricing & Tiers](#3-pricing--tiers)
4. [Technical Stack](#4-technical-stack)
5. [License Management](#5-license-management)
6. [Database Schema](#6-database-schema)
7. [File Structure](#7-file-structure)
8. [Core Features](#8-core-features)
9. [Frontend (React)](#9-frontend-react)
10. [REST API](#10-rest-api)
11. [Security Requirements](#11-security-requirements)
12. [Build System](#12-build-system)
13. [Testing](#13-testing)
14. [Deployment](#14-deployment)

---

## 1. Executive Summary

### 1.1 Project Overview

**Enkypt Security** is a modern WordPress security platform targeting small-to-medium businesses and agencies. Built with React + TypeScript frontend and WordPress PHP backend.

**Timeline:** 16 weeks (4 months) to production launch

**Target Market:**
- Small businesses (1-10 employees)
- Medium businesses (10-50 employees)
- Web agencies managing client sites

**Unique Selling Proposition:**
- Modern UI (Apple-inspired dark theme)
- Vulnerability scanner (detects plugin/theme vulns)
- 17-50% cheaper than competitors
- No 50-page manual required

### 1.2 Success Criteria

**Month 12 Targets:**
- 10,000 free installations (WordPress.org)
- 700 paid customers (7% conversion)
- $69,300 ARR (Annual Recurring Revenue)
- 4.5+ star rating (WordPress.org)
- <5% monthly churn

---

## 2. Product Overview

### 2.1 Problem Statement

**Current market issues:**
1. **Complex Solutions:** Wordfence/Sucuri require technical expertise
2. **Expensive:** $119-$199/year for basic protection
3. **Dated UI:** Most plugins use WordPress admin styling
4. **Limited Transparency:** Users don't understand what's protected

**Enkypt Security Solution:**
- Visual security health score (A-F grade)
- One-click scans
- Modern dashboard
- Affordable ($99/year)

### 2.2 Competitive Analysis

| Competitor | Price/Year | Pros | Cons |
|------------|-----------|------|------|
| **Wordfence** | $119 | Strong WAF, live traffic | Complex UI, heavy |
| **Sucuri** | $199 | CDN + WAF combo | Expensive, overkill for SMBs |
| **Solid Security** | $99 | User-friendly | Limited features |
| **All-In-One (Free)** | $0 | Completely free | Dated, no support |
| **Enkypt Security** | **$99** | **Modern UI, affordable, vulnerability scanner** | **New to market** |

### 2.3 Target User Personas

**Persona 1: Small Business Owner (Sarah)**
- Age: 35-50
- Role: Business owner, non-technical
- Pain: Site was hacked, lost $5,000 in revenue
- Goal: "Never get hacked again"
- Budget: $50-150/year

**Persona 2: Freelance Web Developer (Mike)**
- Age: 28-40
- Role: Manages 8 client websites
- Pain: Manually updating plugins across sites
- Goal: Centralized security management
- Budget: $300-600/year for multi-site

**Persona 3: Marketing Agency (Tech Lead)**
- Age: 30-45
- Role: Manages 25+ client sites
- Pain: No visibility into client site security
- Goal: Dashboard showing all sites' status
- Budget: Unlimited (bills clients)

---

## 3. Pricing & Tiers

### 3.1 Tier Structure

| Tier Name | Price (Annual) | Price (Monthly) | Sites | Target Market |
|-----------|----------------|-----------------|-------|---------------|
| **Starter** | $0 | $0 | 1 site | Individuals, testing, lead generation |
| **Growth** | $204/year ($17/mo) | $20/month | 1 site + multisite (5 subsites max) | Small-medium businesses |
| **Scale** | $510/year ($42.50/mo) | $50/month | Unlimited sites | Agencies, freelancers |

**Discount Structure:**
- Annual billing: 15% discount (vs monthly)
- Growth: Save $36/year (annual vs monthly)
- Scale: Save $90/year (annual vs monthly)

### 3.2 Feature Comparison

| Feature | Starter (Free) | Growth ($204/year) | Scale ($510/year) |
|---------|----------------|-------------------|-------------------|
| Security Health Score | ✅ | ✅ | ✅ |
| Login Protection | ✅ Basic (rate limiting) | ✅ Advanced (2FA, anomaly detection) | ✅ Advanced |
| Activity Logging | ✅ Last 100 events | ✅ Unlimited | ✅ Unlimited |
| File Integrity Check | ✅ Weekly | ✅ Daily | ✅ Hourly |
| **Malware Scanner** | ❌ | ✅ Scheduled + on-demand | ✅ Real-time monitoring |
| **Web Application Firewall** | ❌ | ✅ | ✅ |
| **Vulnerability Scanner** | ❌ | ✅ Plugin/theme vulnerability detection | ✅ Auto-alerts |
| **Country Blocking** | ❌ | ✅ Geo-IP blocking | ✅ |
| **Two-Factor Auth (2FA)** | ❌ | ✅ TOTP (Google Authenticator) | ✅ |
| **Auto-Healing** | ❌ | ✅ Core files only | ✅ Core + plugins + themes |
| **Security Reports** | ❌ | ✅ Weekly PDF | ✅ Daily PDF |
| **White-Label Branding** | ❌ | ❌ | ✅ |
| **Multi-Site Support** | ❌ | ✅ 5 subsites (if multisite network) | ✅ Up to 25 subsites |
| **Multi-Site Dashboard** | ❌ | ✅ Basic (first 5 sites) | ✅ Advanced (up to 25 sites, bulk actions) |
| **Priority Support** | ❌ Community | ✅ Email (48hr response) | ✅ Email (24hr response) |

---

## 4. Technical Stack

### 4.1 Backend (PHP)

```
PHP Version: 7.4+ (8.0+ recommended)
WordPress Version: 6.0+
Architecture: Object-Oriented (OOP), Namespaced
Standards: WordPress Coding Standards
Autoloading: PSR-4 via Composer
```

**Core Libraries:**
```json
{
  "require": {
    "php": ">=7.4",
    "composer/installers": "^2.0",
    "geoip2/geoip2": "^2.13",
    "spomky-labs/otphp": "^11.2"
  },
  "require-dev": {
    "phpunit/phpunit": "^9.0",
    "squizlabs/php_codesniffer": "^3.7",
    "wp-coding-standards/wpcs": "^3.0"
  }
}
```

### 4.2 Frontend (JavaScript)

```
Framework: React 18.x
Language: TypeScript 5.x
Styling: Tailwind CSS 3.x
State Management: Zustand
Build Tool: Vite
```

**NPM Dependencies:**
```json
{
  "dependencies": {
    "react": "^18.2.0",
    "react-dom": "^18.2.0",
    "zustand": "^4.5.0",
    "recharts": "^2.10.0",
    "framer-motion": "^11.0.0",
    "lucide-react": "^0.330.0",
    "clsx": "^2.1.0",
    "@wordpress/api-fetch": "^6.51.0"
  },
  "devDependencies": {
    "vite": "^5.0.0",
    "typescript": "^5.3.0",
    "@types/react": "^18.2.0",
    "@types/react-dom": "^18.2.0",
    "tailwindcss": "^3.4.0",
    "autoprefixer": "^10.4.16",
    "postcss": "^8.4.32",
    "@vitejs/plugin-react": "^4.2.0",
    "eslint": "^8.56.0",
    "prettier": "^3.1.1"
  }
}
```

### 4.3 Development Tools

```bash
# Code Quality
PHP CodeSniffer (PHPCS) - WordPress Coding Standards
ESLint - JavaScript/TypeScript linting
Prettier - Code formatting
TypeScript Compiler - Type checking

# Testing
PHPUnit - PHP unit tests
Jest - JavaScript unit tests
React Testing Library - Component tests

# Build
Vite - Frontend bundling
Composer - PHP dependencies
npm/pnpm - JavaScript dependencies
```

---

## 5. License Management

### 5.1 Architecture Overview

**Approach:** LemonSqueezy API Integration (Option A)

```
User's WordPress Site (Plugin)
    ↓
    Validates license key
    ↓
LemonSqueezy API (https://api.lemonsqueezy.com/v1/licenses/validate)
    ↓
    Returns: { valid: true, activated: true, tier: "growth" }
    ↓
Plugin unlocks features
```

**Why LemonSqueezy API:**
- Zero infrastructure costs (no mothership site needed)
- LemonSqueezy handles license generation
- Built-in activation/deactivation API
- Automatic subscription renewals
- Customer portal (users self-manage licenses)

### 5.2 License Validation Flow

```php
/**
 * Validate license with LemonSqueezy API
 *
 * @param string $license_key User's license key.
 * @return array|WP_Error License data or error.
 */
public function validate_license( $license_key ) {
    // Check cache first (24-hour TTL)
    $cached = get_transient( 'enkypt_license_' . md5( $license_key ) );
    if ( false !== $cached ) {
        return $cached;
    }
    
    // Call LemonSqueezy API
    $response = wp_remote_post(
        'https://api.lemonsqueezy.com/v1/licenses/validate',
        array(
            'headers' => array(
                'Accept' => 'application/json',
            ),
            'body' => array(
                'license_key' => $license_key,
                'instance_name' => home_url(),
            ),
            'timeout' => 15,
        )
    );
    
    if ( is_wp_error( $response ) ) {
        return new WP_Error(
            'api_error',
            __( 'Could not connect to license server', 'enkypt-security' )
        );
    }
    
    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    
    if ( ! isset( $data['valid'] ) || ! $data['valid'] ) {
        return new WP_Error(
            'invalid_license',
            __( 'Invalid license key', 'enkypt-security' )
        );
    }
    
    if ( ! $data['activated'] ) {
        return new WP_Error(
            'not_activated',
            __( 'License not activated for this site', 'enkypt-security' )
        );
    }
    
    $license_data = array(
        'valid' => true,
        'tier' => $data['meta']['tier'] ?? 'growth',
        'expires_at' => $data['expires_at'] ?? null,
        'activations' => $data['activation_usage'] ?? 0,
        'activation_limit' => $data['activation_limit'] ?? 1,
    );
    
    // Cache for 24 hours
    set_transient(
        'enkypt_license_' . md5( $license_key ),
        $license_data,
        DAY_IN_SECONDS
    );
    
    return $license_data;
}
```

### 5.3 License Activation

```php
/**
 * Activate license for current site
 *
 * @param string $license_key License key to activate.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
public function activate_license( $license_key ) {
    $response = wp_remote_post(
        'https://api.lemonsqueezy.com/v1/licenses/activate',
        array(
            'body' => array(
                'license_key' => $license_key,
                'instance_name' => home_url(),
            ),
        )
    );
    
    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    
    if ( isset( $data['error'] ) ) {
        if ( $data['error'] === 'activation_limit_exceeded' ) {
            return new WP_Error(
                'activation_limit',
                __(
                    'License activation limit reached. Please deactivate another site first.',
                    'enkypt-security'
                )
            );
        }
        
        return new WP_Error( 'activation_failed', $data['error'] );
    }
    
    if ( $data['activated'] ) {
        // Store license locally
        update_option( 'enkypt_license_key', $license_key );
        update_option( 'enkypt_license_tier', $data['meta']['tier'] );
        
        // Clear cache
        delete_transient( 'enkypt_license_' . md5( $license_key ) );
        
        return true;
    }
    
    return new WP_Error( 'unknown_error', __( 'Activation failed', 'enkypt-security' ) );
}
```

### 5.4 License Deactivation

```php
/**
 * Deactivate license (runs on plugin deactivation)
 */
register_deactivation_hook( __FILE__, 'enkypt_deactivate_license' );

function enkypt_deactivate_license() {
    $license_key = get_option( 'enkypt_license_key' );
    
    if ( empty( $license_key ) ) {
        return;
    }
    
    // Notify LemonSqueezy API
    wp_remote_post(
        'https://api.lemonsqueezy.com/v1/licenses/deactivate',
        array(
            'body' => array(
                'license_key' => $license_key,
                'instance_name' => home_url(),
            ),
        )
    );
    
    // Clear local data
    delete_option( 'enkypt_license_key' );
    delete_option( 'enkypt_license_tier' );
    delete_transient( 'enkypt_license_' . md5( $license_key ) );
}
```

### 5.5 Feature Gating

```php
/**
 * Check if feature is available for current license
 *
 * @param string $feature Feature name (e.g., 'malware_scanner', 'waf').
 * @return bool True if available, false otherwise.
 */
public function has_feature( $feature ) {
    $license_key = get_option( 'enkypt_license_key' );
    
    // Free tier features
    $free_features = array(
        'health_score',
        'basic_login_protection',
        'activity_log',
        'file_integrity',
    );
    
    if ( in_array( $feature, $free_features, true ) ) {
        return true; // Available to all tiers
    }
    
    // Paid features require license
    if ( empty( $license_key ) ) {
        return false;
    }
    
    $license_data = $this->validate_license( $license_key );
    
    if ( is_wp_error( $license_data ) ) {
        return false;
    }
    
    $tier = $license_data['tier'] ?? 'starter';
    
    // Growth tier features
    $growth_features = array(
        'malware_scanner',
        'waf',
        'vulnerability_scanner',
        'country_blocking',
        '2fa',
        'auto_healing',
        'reports',
    );
    
    // Scale tier features (all Growth + these)
    $scale_features = array(
        'white_label',
        'multisite_dashboard',
        'priority_support',
    );
    
    if ( $tier === 'scale' ) {
        return true; // Scale has everything
    }
    
    if ( $tier === 'growth' && in_array( $feature, $growth_features, true ) ) {
        return true;
    }
    
    return false;
}
```

### 5.6 Activation Limits

**LemonSqueezy Configuration:**

1. Go to LemonSqueezy Dashboard → Products → Enkypt Security
2. Set activation limits per tier:
   - Growth: 1 activation (OR 5 if multisite network)
   - Scale: 999 activations (effectively unlimited)

**Multi-Site Handling:**

```php
/**
 * Check if current site is within multisite limit
 *
 * @return bool|WP_Error True if within limit, WP_Error if exceeded.
 */
public function check_multisite_limit() {
    if ( ! is_multisite() ) {
        return true; // Single site, no limit
    }
    
    $tier = get_option( 'enkypt_license_tier' );
    $subsite_count = get_blog_count();
    
    $limits = array(
        'growth' => 5,    // Growth: 5 subsites max
        'scale'  => 25,   // Scale: 25 subsites max
    );
    
    $limit = $limits[ $tier ] ?? 0;
    
    if ( $subsite_count > $limit ) {
        return new WP_Error(
            'multisite_limit',
            sprintf(
                /* translators: %1$d: current sites, %2$d: limit */
                __(
                    'Your %1$s plan supports up to %2$d subsites. You have %3$d subsites. Please upgrade to Scale or select which %2$d sites to protect.',
                    'enkypt-security'
                ),
                ucfirst( $tier ),
                $limit,
                $subsite_count
            )
        );
    }
    
    return true;
}
```

### 5.7 License Reset (User Self-Service)

**Users can reset licenses via LemonSqueezy Customer Portal:**

1. User receives email after purchase with Customer Portal link
2. Portal shows:
   - License key
   - Active installations (with site URLs)
   - "Deactivate" button per installation
3. User clicks "Deactivate" → frees up activation slot
4. User can activate on new site

**Admin Manual Reset (Your Dashboard):**

```bash
# Via LemonSqueezy Dashboard
1. Login to LemonSqueezy admin
2. Orders → Search customer email
3. Click order → "Manage License"
4. See all activations
5. Click "Deactivate" next to site URL
```

---

## 6. Database Schema

### 6.1 Settings Storage

**Use WordPress Options API (no custom settings table):**

```php
// All settings stored as array in wp_options
$enkypt_settings = array(
    // General
    'plugin_version' => '2.0.0',
    'setup_complete' => false,
    'first_installed' => '2026-02-15 10:30:00',
    
    // License
    'license_key' => '',
    'license_tier' => 'starter',
    'license_expires' => null,
    
    // Security Features
    'malware_scan_enabled' => true,
    'malware_scan_schedule' => 'daily',
    'waf_enabled' => true,
    'waf_mode' => 'block', // block or monitor
    'country_blocking_enabled' => false,
    'blocked_countries' => array(),
    'allowed_countries' => array(),
    '2fa_enforcement' => 'optional', // optional, admin_only, all_users
    
    // Login Protection
    'login_attempts_max' => 5,
    'login_lockout_duration' => 900, // 15 minutes
    'login_2fa_enabled' => false,
    
    // File Integrity
    'file_check_schedule' => 'daily',
    'file_check_paths' => array( ABSPATH . 'wp-includes', ABSPATH . 'wp-admin' ),
    
    // Activity Log
    'activity_log_enabled' => true,
    'activity_log_retention' => 30, // days
    
    // Reports
    'reports_enabled' => false,
    'reports_schedule' => 'weekly',
    'reports_email' => get_option( 'admin_email' ),
    
    // White-Label (Scale tier only)
    'white_label_enabled' => false,
    'white_label_plugin_name' => 'Enkypt Security',
    'white_label_support_email' => '',
);

update_option( 'enkypt_settings', $enkypt_settings );
```

### 6.2 Activity Logs Table

```sql
CREATE TABLE {$wpdb->prefix}enkypt_logs (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type VARCHAR(50) NOT NULL,
    user_id BIGINT(20) UNSIGNED DEFAULT 0,
    username VARCHAR(60) DEFAULT '',
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) DEFAULT '',
    description TEXT,
    severity ENUM('info','warning','critical') DEFAULT 'info',
    metadata LONGTEXT,
    created_at DATETIME NOT NULL,
    PRIMARY KEY  (id),
    KEY event_type (event_type),
    KEY created_at (created_at),
    KEY ip_address (ip_address),
    KEY user_id (user_id),
    KEY severity (severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Event Types:**
- `login_failed` - Failed login attempt
- `login_success` - Successful login
- `login_locked` - IP locked out due to too many attempts
- `malware_detected` - Malicious file found
- `malware_quarantined` - File moved to quarantine
- `waf_block` - WAF blocked request
- `file_modified` - Core file integrity check failed
- `file_restored` - Auto-healing restored file
- `plugin_activated` - Plugin activated
- `plugin_deactivated` - Plugin deactivated
- `settings_changed` - Security settings modified
- `vulnerability_detected` - Plugin/theme vulnerability found

### 6.3 Malware Scan Results Table

```sql
CREATE TABLE {$wpdb->prefix}enkypt_scan_results (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    scan_id VARCHAR(32) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT(20) UNSIGNED,
    file_hash VARCHAR(64),
    threat_type VARCHAR(100),
    threat_severity ENUM('low','medium','high','critical'),
    pattern_matched TEXT,
    status ENUM('clean','infected','quarantined','whitelisted','deleted') DEFAULT 'clean',
    scan_date DATETIME NOT NULL,
    resolved_date DATETIME,
    PRIMARY KEY  (id),
    KEY scan_id (scan_id),
    KEY file_path (file_path(255)),
    KEY status (status),
    KEY scan_date (scan_date),
    KEY threat_severity (threat_severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6.4 WAF Logs Table

```sql
CREATE TABLE {$wpdb->prefix}enkypt_waf_logs (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address VARCHAR(45) NOT NULL,
    attack_type VARCHAR(50) NOT NULL,
    blocked_url TEXT NOT NULL,
    request_method VARCHAR(10) DEFAULT 'GET',
    user_agent VARCHAR(255),
    rule_matched VARCHAR(100),
    severity ENUM('low','medium','high','critical') DEFAULT 'medium',
    created_at DATETIME NOT NULL,
    PRIMARY KEY  (id),
    KEY ip_address (ip_address),
    KEY attack_type (attack_type),
    KEY created_at (created_at),
    KEY severity (severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6.5 Two-Factor Authentication Table

```sql
CREATE TABLE {$wpdb->prefix}enkypt_2fa (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT(20) UNSIGNED NOT NULL,
    secret_key VARCHAR(64) NOT NULL,
    recovery_codes TEXT,
    enabled TINYINT(1) DEFAULT 0,
    last_used DATETIME,
    created_at DATETIME NOT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6.6 Vulnerability Scanner Results

```sql
CREATE TABLE {$wpdb->prefix}enkypt_vulnerabilities (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    plugin_slug VARCHAR(255),
    plugin_version VARCHAR(50),
    vulnerability_id VARCHAR(100),
    cve_id VARCHAR(50),
    severity ENUM('low','medium','high','critical'),
    description TEXT,
    fixed_in VARCHAR(50),
    detected_at DATETIME NOT NULL,
    resolved_at DATETIME,
    status ENUM('open','patched','ignored') DEFAULT 'open',
    PRIMARY KEY  (id),
    KEY plugin_slug (plugin_slug),
    KEY severity (severity),
    KEY status (status),
    KEY detected_at (detected_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 7. File Structure

```
enkypt-security/
├── enkypt-security.php                          # Main plugin file
├── uninstall.php                          # Uninstall cleanup
├── README.md                              # Developer documentation
├── LICENSE.txt                            # GPL v2 license
├── .gitignore
├── .editorconfig
│
├── composer.json                          # PHP dependencies
├── package.json                           # JS dependencies
├── phpcs.xml.dist                         # PHP CodeSniffer config
├── .eslintrc.js                           # ESLint config
├── .prettierrc.json                       # Prettier config
├── tsconfig.json                          # TypeScript config
├── vite.config.ts                         # Vite build config
├── tailwind.config.js                     # Tailwind config
├── postcss.config.js                      # PostCSS config
│
├── includes/                              # PHP backend
│   ├── class-enkypt-core.php          # Main plugin class
│   ├── class-enkypt-activator.php     # Activation logic
│   ├── class-enkypt-deactivator.php   # Deactivation logic
│   │
│   ├── modules/                           # Feature modules
│   │   ├── class-enkypt-malware-scanner.php
│   │   ├── class-enkypt-waf.php
│   │   ├── class-enkypt-vulnerability-scanner.php
│   │   ├── class-enkypt-2fa.php
│   │   ├── class-enkypt-country-blocker.php
│   │   ├── class-enkypt-file-integrity.php
│   │   ├── class-enkypt-auto-healing.php
│   │   └── class-enkypt-login-protection.php
│   │
│   ├── admin/                             # Admin functionality
│   │   ├── class-enkypt-admin.php
│   │   ├── class-enkypt-settings.php
│   │   └── class-enkypt-dashboard.php
│   │
│   ├── api/                               # REST API
│   │   ├── class-enkypt-api.php
│   │   └── endpoints/
│   │       ├── class-scan-endpoint.php
│   │       ├── class-threats-endpoint.php
│   │       ├── class-settings-endpoint.php
│   │       ├── class-logs-endpoint.php
│   │       └── class-license-endpoint.php
│   │
│   ├── utils/                             # Utility classes
│   │   ├── class-enkypt-logger.php
│   │   ├── class-enkypt-file-handler.php
│   │   ├── class-enkypt-crypto.php
│   │   └── class-enkypt-validator.php
│   │
│   └── license/                           # License management
│       └── class-enkypt-license-manager.php
│
├── admin/                                 # Admin assets
│   ├── src/                               # React source (TypeScript)
│   │   ├── main.tsx                       # Entry point
│   │   ├── App.tsx                        # Root component
│   │   │
│   │   ├── components/                    # Reusable components
│   │   │   ├── ui/
│   │   │   │   ├── Button.tsx
│   │   │   │   ├── Card.tsx
│   │   │   │   ├── Input.tsx
│   │   │   │   ├── Select.tsx
│   │   │   │   ├── Switch.tsx
│   │   │   │   ├── Badge.tsx
│   │   │   │   ├── Alert.tsx
│   │   │   │   ├── Modal.tsx
│   │   │   │   ├── Tabs.tsx
│   │   │   │   └── LoadingSpinner.tsx
│   │   │   │
│   │   │   ├── SecurityScoreCard.tsx
│   │   │   ├── ThreatAlert.tsx
│   │   │   ├── ActivityLogTable.tsx
│   │   │   ├── ScanProgressBar.tsx
│   │   │   ├── VulnerabilityCard.tsx
│   │   │   └── MultiSiteOverview.tsx
│   │   │
│   │   ├── pages/                         # Page components
│   │   │   ├── Dashboard.tsx
│   │   │   ├── Protection/
│   │   │   │   ├── MalwareScanner.tsx
│   │   │   │   ├── Firewall.tsx
│   │   │   │   ├── CountryBlocking.tsx
│   │   │   │   └── TwoFactorAuth.tsx
│   │   │   ├── MultiSite.tsx
│   │   │   ├── Reports.tsx
│   │   │   └── Settings/
│   │   │       ├── GeneralSettings.tsx
│   │   │       ├── LicenseSettings.tsx
│   │   │       └── AdvancedSettings.tsx
│   │   │
│   │   ├── stores/                        # Zustand stores
│   │   │   ├── securityStore.ts
│   │   │   ├── settingsStore.ts
│   │   │   ├── userStore.ts
│   │   │   └── themeStore.ts
│   │   │
│   │   ├── api/                           # API client
│   │   │   ├── client.ts
│   │   │   ├── security.ts
│   │   │   ├── settings.ts
│   │   │   ├── logs.ts
│   │   │   └── types.ts
│   │   │
│   │   ├── hooks/                         # Custom React hooks
│   │   │   ├── useSecurityScan.ts
│   │   │   ├── useTheme.ts
│   │   │   ├── useLicense.ts
│   │   │   └── useMultiSite.ts
│   │   │
│   │   ├── utils/                         # Helper functions
│   │   │   ├── formatters.ts
│   │   │   ├── validators.ts
│   │   │   └── constants.ts
│   │   │
│   │   └── styles/                        # CSS files
│   │       ├── globals.css
│   │       └── tailwind.css
│   │
│   ├── dist/                              # Built assets (gitignored)
│   │   ├── dashboard.js
│   │   ├── dashboard.css
│   │   └── assets/
│   │
│   └── index.html                         # Vite dev server entry
│
├── data/                                  # Data files
│   ├── malware-signatures.json           # Malware patterns
│   ├── waf-rules.json                     # WAF rules
│   └── countries.json                     # Country list for blocking
│
├── languages/                             # Translation files
│   ├── enkypt.pot                      # Template
│   ├── enkypt-security-en_US.po
│   └── enkypt-security-en_US.mo
│
└── tests/                                 # Test files
    ├── phpunit/                           # PHP unit tests
    │   ├── bootstrap.php
    │   ├── test-malware-scanner.php
    │   ├── test-waf.php
    │   ├── test-license-manager.php
    │   └── test-vulnerability-scanner.php
    │
    ├── jest/                              # JS/React tests
    │   ├── SecurityScoreCard.test.tsx
    │   ├── ThreatAlert.test.tsx
    │   └── stores/securityStore.test.ts
    │
    └── e2e/                               # End-to-end tests (optional)
        └── scan-workflow.spec.ts
```

---

*This TRD continues with sections 8-14. Due to length, I'll create the complete markdown file now...*

---

## 8. Core Features Specification

### 8.1 Security Health Score

**Purpose:** Provide users with a simple A-F grade representing their site's security posture.

**Calculation Algorithm:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

/**
 * Security Health Score Calculator
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_Health_Score {
    
    /**
     * Calculate security health score
     *
     * @return array {
     *     @type int    $score Current score (0-100)
     *     @type string $grade Letter grade (A+ to F)
     *     @type array  $checks Individual check results
     * }
     */
    public function calculate_score(): array {
        $checks = array(
            'wordpress_version'    => $this->check_wordpress_version(),      // 15 points
            'php_version'          => $this->check_php_version(),             // 10 points
            'ssl_enabled'          => $this->check_ssl(),                     // 10 points
            'file_permissions'     => $this->check_file_permissions(),        // 10 points
            'database_prefix'      => $this->check_database_prefix(),         // 5 points
            'admin_username'       => $this->check_admin_username(),          // 5 points
            'plugin_updates'       => $this->check_plugin_updates(),          // 15 points
            'theme_updates'        => $this->check_theme_updates(),           // 10 points
            'recent_backups'       => $this->check_recent_backups(),          // 10 points
            'malware_scan'         => $this->check_malware_status(),          // 10 points (Pro)
        );
        
        $total_score = array_sum( array_column( $checks, 'score' ) );
        $grade = $this->get_grade( $total_score );
        
        return array(
            'score'  => $total_score,
            'grade'  => $grade,
            'checks' => $checks,
        );
    }
    
    /**
     * Convert score to letter grade
     *
     * @param int $score Numeric score.
     * @return string Letter grade.
     */
    private function get_grade( int $score ): string {
        if ( $score >= 97 ) {
            return 'A+';
        } elseif ( $score >= 93 ) {
            return 'A';
        } elseif ( $score >= 90 ) {
            return 'A-';
        } elseif ( $score >= 87 ) {
            return 'B+';
        } elseif ( $score >= 83 ) {
            return 'B';
        } elseif ( $score >= 80 ) {
            return 'B-';
        } elseif ( $score >= 77 ) {
            return 'C+';
        } elseif ( $score >= 73 ) {
            return 'C';
        } elseif ( $score >= 70 ) {
            return 'C-';
        } elseif ( $score >= 67 ) {
            return 'D+';
        } elseif ( $score >= 63 ) {
            return 'D';
        } elseif ( $score >= 60 ) {
            return 'D-';
        } else {
            return 'F';
        }
    }
    
    /**
     * Check WordPress version
     *
     * @return array Check result.
     */
    private function check_wordpress_version(): array {
        global $wp_version;
        
        require_once ABSPATH . WPINC . '/version.php';
        
        $is_current = version_compare( $wp_version, get_bloginfo( 'version' ), '>=' );
        
        return array(
            'name'        => __( 'WordPress Version', 'enkypt-security' ),
            'score'       => $is_current ? 15 : 0,
            'max_score'   => 15,
            'status'      => $is_current ? 'pass' : 'fail',
            'message'     => $is_current 
                ? __( 'WordPress is up to date', 'enkypt-security' )
                : __( 'WordPress update available', 'enkypt-security' ),
            'action_url'  => admin_url( 'update-core.php' ),
        );
    }
    
    /**
     * Check SSL/HTTPS
     *
     * @return array Check result.
     */
    private function check_ssl(): array {
        $is_ssl = is_ssl();
        
        return array(
            'name'       => __( 'SSL Certificate', 'enkypt-security' ),
            'score'      => $is_ssl ? 10 : 0,
            'max_score'  => 10,
            'status'     => $is_ssl ? 'pass' : 'fail',
            'message'    => $is_ssl
                ? __( 'Site uses HTTPS', 'enkypt-security' )
                : __( 'Site does not use HTTPS', 'enkypt-security' ),
            'action_url' => null,
        );
    }
    
    // Additional check methods follow same pattern...
}
```

**UI Display:**

```typescript
// React component
interface HealthScoreCardProps {
  score: number;
  grade: string;
  checks: HealthCheck[];
}

export const HealthScoreCard: React.FC<HealthScoreCardProps> = ({ 
  score, 
  grade, 
  checks 
}) => {
  const getGradeColor = (): string => {
    if (grade.startsWith('A')) return 'text-green-500';
    if (grade.startsWith('B')) return 'text-blue-500';
    if (grade.startsWith('C')) return 'text-yellow-500';
    if (grade.startsWith('D')) return 'text-orange-500';
    return 'text-red-500';
  };
  
  return (
    <div className="bg-slate-800 rounded-2xl p-6">
      <h3 className="text-lg font-semibold text-white mb-4">
        Security Health Score
      </h3>
      
      <div className="flex items-center space-x-6 mb-6">
        <div className={`text-6xl font-bold ${getGradeColor()}`}>
          {grade}
        </div>
        <div>
          <div className="text-3xl font-semibold text-white">
            {score}/100
          </div>
          <ProgressBar value={score} max={100} />
        </div>
      </div>
      
      <div className="space-y-3">
        {checks.map(check => (
          <CheckItem key={check.name} {...check} />
        ))}
      </div>
    </div>
  );
};
```

---

### 8.2 Malware Scanner (Growth/Scale Tiers)

**Scan Types:**

1. **Quick Scan:** WordPress core files only (~5 minutes)
2. **Full Scan:** Core + plugins + themes + uploads (~15-30 minutes)
3. **Deep Scan:** Full scan + heuristic analysis (~30-60 minutes)

**Detection Method:** Signature-based + heuristic analysis

**Malware Signatures Database:**

```json
// data/malware-signatures.json
{
  "version": "2.0.1",
  "updated": "2026-02-15T10:00:00Z",
  "signatures": [
    {
      "id": "backdoor_001",
      "type": "backdoor",
      "severity": "critical",
      "pattern": "eval\\s*\\(\\s*base64_decode\\s*\\(",
      "description": "Base64 encoded eval backdoor",
      "cve": null
    },
    {
      "id": "webshell_001",
      "type": "webshell",
      "severity": "critical",
      "pattern": "c99shell|r57shell|WSO\\.php|b374k",
      "description": "Known webshell detected",
      "cve": null
    },
    {
      "id": "seo_spam_001",
      "type": "seo_spam",
      "severity": "high",
      "pattern": "<div\\s+style=[\"']display:\\s*none[\"']>.*?<a\\s+href",
      "description": "Hidden SEO spam links",
      "cve": null
    },
    {
      "id": "mailer_001",
      "type": "mailer",
      "severity": "high",
      "pattern": "mail\\s*\\(.*?\\$_(GET|POST|REQUEST)\\[",
      "description": "Spam mailer script",
      "cve": null
    }
  ]
}
```

**Scanner Implementation:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

/**
 * Malware Scanner
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_Malware_Scanner {
    
    /**
     * Scan files for malware
     *
     * @param array $files      Array of file paths to scan.
     * @param bool  $deep_scan  Enable heuristic analysis.
     * @return array Scan results.
     */
    public function scan_files( array $files, bool $deep_scan = false ): array {
        $scan_id = wp_generate_uuid4();
        $results = array();
        $signatures = $this->load_signatures();
        
        // Process in chunks of 100 files
        $chunks = array_chunk( $files, 100 );
        
        foreach ( $chunks as $chunk ) {
            foreach ( $chunk as $file_path ) {
                $result = $this->scan_single_file( $file_path, $signatures, $deep_scan );
                
                if ( $result['status'] === 'infected' ) {
                    // Save to database
                    $this->save_scan_result( $scan_id, $result );
                }
                
                $results[] = $result;
            }
            
            // Prevent memory bloat
            wp_cache_flush();
        }
        
        return array(
            'scan_id'       => $scan_id,
            'total_files'   => count( $files ),
            'infected'      => count( array_filter( $results, fn($r) => $r['status'] === 'infected' ) ),
            'clean'         => count( array_filter( $results, fn($r) => $r['status'] === 'clean' ) ),
            'results'       => $results,
        );
    }
    
    /**
     * Scan single file
     *
     * @param string $file_path  File to scan.
     * @param array  $signatures Malware signatures.
     * @param bool   $deep_scan  Enable heuristic analysis.
     * @return array Scan result.
     */
    private function scan_single_file( string $file_path, array $signatures, bool $deep_scan ): array {
        if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
            return array(
                'file'   => $file_path,
                'status' => 'error',
                'error'  => 'File not readable',
            );
        }
        
        $content = file_get_contents( $file_path );
        $threats = array();
        
        // Signature-based detection
        foreach ( $signatures['signatures'] as $signature ) {
            if ( preg_match( '/' . $signature['pattern'] . '/i', $content ) ) {
                $threats[] = array(
                    'id'          => $signature['id'],
                    'type'        => $signature['type'],
                    'severity'    => $signature['severity'],
                    'description' => $signature['description'],
                );
            }
        }
        
        // Heuristic analysis (if deep scan enabled)
        if ( $deep_scan ) {
            $heuristic_threats = $this->heuristic_analysis( $content );
            $threats = array_merge( $threats, $heuristic_threats );
        }
        
        return array(
            'file'     => $file_path,
            'status'   => empty( $threats ) ? 'clean' : 'infected',
            'threats'  => $threats,
            'filesize' => filesize( $file_path ),
            'hash'     => md5_file( $file_path ),
        );
    }
    
    /**
     * Heuristic analysis
     *
     * @param string $content File content.
     * @return array Detected threats.
     */
    private function heuristic_analysis( string $content ): array {
        $threats = array();
        
        // Check for suspicious function combinations
        $suspicious_patterns = array(
            'eval + base64' => 'eval.*base64_decode',
            'exec + user input' => 'exec.*\\$_(GET|POST|REQUEST)',
            'file_put_contents + user input' => 'file_put_contents.*\\$_(GET|POST|REQUEST)',
        );
        
        foreach ( $suspicious_patterns as $name => $pattern ) {
            if ( preg_match( '/' . $pattern . '/i', $content ) ) {
                $threats[] = array(
                    'id'          => 'heuristic_' . sanitize_title( $name ),
                    'type'        => 'suspicious',
                    'severity'    => 'medium',
                    'description' => sprintf( 'Suspicious pattern: %s', $name ),
                );
            }
        }
        
        return $threats;
    }
}
```

**Quarantine System:**

```php
/**
 * Quarantine infected file
 *
 * @param string $file_path File to quarantine.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
public function quarantine_file( string $file_path ) {
    $quarantine_dir = WP_CONTENT_DIR . '/enkypt-quarantine/';
    
    // Create quarantine directory if it doesn't exist
    if ( ! file_exists( $quarantine_dir ) ) {
        wp_mkdir_p( $quarantine_dir );
        
        // Add .htaccess to prevent execution
        file_put_contents(
            $quarantine_dir . '.htaccess',
            "deny from all\n"
        );
    }
    
    $filename = basename( $file_path );
    $quarantine_path = $quarantine_dir . time() . '_' . $filename;
    
    // Move file to quarantine
    if ( rename( $file_path, $quarantine_path ) ) {
        // Log action
        $this->log_quarantine( $file_path, $quarantine_path );
        
        return true;
    }
    
    return new WP_Error( 'quarantine_failed', __( 'Failed to quarantine file', 'enkypt-security' ) );
}
```

---

### 8.3 Web Application Firewall (WAF)

**WAF Rules Database:**

```json
// data/waf-rules.json
{
  "version": "2.0.1",
  "updated": "2026-02-15T10:00:00Z",
  "rules": [
    {
      "id": "sql_injection_001",
      "name": "SQL Injection - UNION SELECT",
      "pattern": "UNION.*SELECT|SELECT.*FROM.*WHERE",
      "severity": "critical",
      "action": "block"
    },
    {
      "id": "xss_001",
      "name": "XSS - Script tags",
      "pattern": "<script[^>]*>.*?</script>",
      "severity": "high",
      "action": "block"
    },
    {
      "id": "lfi_001",
      "name": "Local File Inclusion",
      "pattern": "\\.\\./|\\.\\.\\\|etc/passwd|boot\\.ini",
      "severity": "critical",
      "action": "block"
    },
    {
      "id": "bad_bot_001",
      "name": "Malicious User Agent",
      "pattern": "sqlmap|nikto|acunetix|nessus",
      "severity": "high",
      "action": "block"
    }
  ]
}
```

**WAF Implementation:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

/**
 * Web Application Firewall
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_WAF {
    
    /**
     * Initialize WAF
     *
     * @return void
     */
    public function init(): void {
        // Run early in WordPress execution
        add_action( 'plugins_loaded', array( $this, 'check_request' ), 1 );
    }
    
    /**
     * Check incoming request against WAF rules
     *
     * @return void
     */
    public function check_request(): void {
        $rules = $this->load_rules();
        $request_data = $this->get_request_data();
        
        foreach ( $rules['rules'] as $rule ) {
            if ( $this->check_rule( $rule, $request_data ) ) {
                $this->handle_threat( $rule, $request_data );
                return; // Stop execution after first match
            }
        }
    }
    
    /**
     * Get request data
     *
     * @return array Request data.
     */
    private function get_request_data(): array {
        return array(
            'uri'        => $_SERVER['REQUEST_URI'] ?? '',
            'query'      => $_GET,
            'post'       => $_POST,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'ip'         => $this->get_client_ip(),
            'method'     => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        );
    }
    
    /**
     * Check rule against request
     *
     * @param array $rule         WAF rule.
     * @param array $request_data Request data.
     * @return bool True if rule matched.
     */
    private function check_rule( array $rule, array $request_data ): bool {
        $pattern = $rule['pattern'];
        
        // Check URI
        if ( preg_match( '/' . $pattern . '/i', $request_data['uri'] ) ) {
            return true;
        }
        
        // Check query parameters
        foreach ( $request_data['query'] as $value ) {
            if ( is_string( $value ) && preg_match( '/' . $pattern . '/i', $value ) ) {
                return true;
            }
        }
        
        // Check POST data
        foreach ( $request_data['post'] as $value ) {
            if ( is_string( $value ) && preg_match( '/' . $pattern . '/i', $value ) ) {
                return true;
            }
        }
        
        // Check user agent
        if ( preg_match( '/' . $pattern . '/i', $request_data['user_agent'] ) ) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Handle detected threat
     *
     * @param array $rule         Matched rule.
     * @param array $request_data Request data.
     * @return void
     */
    private function handle_threat( array $rule, array $request_data ): void {
        // Log the event
        $this->log_waf_event( $rule, $request_data );
        
        // Block request
        if ( $rule['action'] === 'block' ) {
            status_header( 403 );
            wp_die(
                esc_html__( 'Access Forbidden', 'enkypt-security' ),
                esc_html__( 'Security Alert', 'enkypt-security' ),
                array( 'response' => 403 )
            );
        }
    }
    
    /**
     * Log WAF event
     *
     * @param array $rule         Matched rule.
     * @param array $request_data Request data.
     * @return void
     */
    private function log_waf_event( array $rule, array $request_data ): void {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'enkypt_waf_logs',
            array(
                'ip_address'    => $request_data['ip'],
                'attack_type'   => $rule['id'],
                'blocked_url'   => $request_data['uri'],
                'request_method' => $request_data['method'],
                'user_agent'    => substr( $request_data['user_agent'], 0, 255 ),
                'rule_matched'  => $rule['name'],
                'severity'      => $rule['severity'],
                'created_at'    => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
    }
}
```

---

### 8.4 Vulnerability Scanner (Growth/Scale Tiers)

**Integration:** WPScan API (https://wpscan.com/api)

**API Rate Limits:**
- Free: 25 requests/day
- Paid: 1,000 requests/day

**Implementation:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

/**
 * Vulnerability Scanner
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_Vulnerability_Scanner {
    
    /**
     * WPScan API endpoint
     *
     * @var string
     */
    private $api_url = 'https://wpscan.com/api/v3/';
    
    /**
     * Scan installed plugins for vulnerabilities
     *
     * @return array Vulnerability results.
     */
    public function scan_plugins(): array {
        $plugins = get_plugins();
        $vulnerabilities = array();
        
        foreach ( $plugins as $plugin_file => $plugin_data ) {
            $slug = dirname( $plugin_file );
            
            // Skip if not a real plugin (single-file plugins)
            if ( $slug === '.' ) {
                $slug = basename( $plugin_file, '.php' );
            }
            
            $vulns = $this->check_plugin_vulnerabilities( $slug, $plugin_data['Version'] );
            
            if ( ! empty( $vulns ) ) {
                $vulnerabilities[] = array(
                    'plugin'          => $plugin_data['Name'],
                    'slug'            => $slug,
                    'current_version' => $plugin_data['Version'],
                    'vulnerabilities' => $vulns,
                );
            }
        }
        
        return $vulnerabilities;
    }
    
    /**
     * Check plugin for known vulnerabilities
     *
     * @param string $slug    Plugin slug.
     * @param string $version Installed version.
     * @return array Vulnerabilities found.
     */
    private function check_plugin_vulnerabilities( string $slug, string $version ): array {
        // Check cache first
        $cache_key = 'enkypt_vuln_' . md5( $slug . $version );
        $cached = get_transient( $cache_key );
        
        if ( false !== $cached ) {
            return $cached;
        }
        
        // Check rate limit
        if ( ! $this->check_api_rate_limit() ) {
            return array();
        }
        
        // Call WPScan API
        $response = wp_remote_get(
            $this->api_url . 'plugins/' . $slug,
            array(
                'headers' => array(
                    'Authorization' => 'Token ' . get_option( 'enkypt_wpscan_api_key', '' ),
                ),
                'timeout' => 10,
            )
        );
        
        if ( is_wp_error( $response ) ) {
            return array();
        }
        
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        
        if ( ! isset( $data[ $slug ]['vulnerabilities'] ) ) {
            // Cache negative result for 24 hours
            set_transient( $cache_key, array(), DAY_IN_SECONDS );
            return array();
        }
        
        $vulnerabilities = array();
        
        foreach ( $data[ $slug ]['vulnerabilities'] as $vuln ) {
            // Check if current version is affected
            if ( $this->is_version_vulnerable( $version, $vuln ) ) {
                $vulnerabilities[] = array(
                    'id'          => $vuln['id'] ?? '',
                    'title'       => $vuln['title'] ?? '',
                    'cve'         => $vuln['cve'] ?? '',
                    'severity'    => $this->get_severity( $vuln ),
                    'fixed_in'    => $vuln['fixed_in'] ?? null,
                    'description' => $vuln['description'] ?? '',
                );
            }
        }
        
        // Cache for 24 hours
        set_transient( $cache_key, $vulnerabilities, DAY_IN_SECONDS );
        
        // Increment API request counter
        $this->increment_api_usage();
        
        return $vulnerabilities;
    }
    
    /**
     * Check API rate limit
     *
     * @return bool True if within limit.
     */
    private function check_api_rate_limit(): bool {
        $today = date( 'Y-m-d' );
        $count_key = 'enkypt_wpscan_count_' . $today;
        $count = (int) get_transient( $count_key );
        
        // Free tier: 25 requests/day
        $limit = 25;
        
        if ( $count >= $limit ) {
            error_log( 'Enkypt Security: WPScan API rate limit reached for today' );
            return false;
        }
        
        return true;
    }
    
    /**
     * Increment API usage counter
     *
     * @return void
     */
    private function increment_api_usage(): void {
        $today = date( 'Y-m-d' );
        $count_key = 'enkypt_wpscan_count_' . $today;
        $count = (int) get_transient( $count_key );
        
        set_transient( $count_key, $count + 1, DAY_IN_SECONDS );
    }
}
```

---

### 8.5 Two-Factor Authentication (2FA)

**Method:** TOTP (Time-based One-Time Password) compatible with Google Authenticator, Authy, etc.

**Library:** spomky-labs/otphp

**Implementation:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

use OTPHP\TOTP;

/**
 * Two-Factor Authentication
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_2FA {
    
    /**
     * Generate 2FA secret for user
     *
     * @param int $user_id User ID.
     * @return array {
     *     @type string $secret     Base32 secret key
     *     @type string $qr_code    QR code image data URL
     *     @type array  $backup_codes Array of backup codes
     * }
     */
    public function generate_secret( int $user_id ): array {
        $user = get_userdata( $user_id );
        
        // Generate TOTP secret
        $totp = TOTP::create();
        $totp->setLabel( $user->user_email );
        $totp->setIssuer( 'Enkypt Security' );
        
        $secret = $totp->getSecret();
        
        // Generate QR code
        $qr_code_url = $totp->getQrCodeUri(
            'https://api.qrserver.com/v1/create-qr-code/',
            array( 'size' => '300x300' )
        );
        
        // Generate backup codes (10 codes)
        $backup_codes = array();
        for ( $i = 0; $i < 10; $i++ ) {
            $backup_codes[] = $this->generate_backup_code();
        }
        
        return array(
            'secret'       => $secret,
            'qr_code'      => $qr_code_url,
            'backup_codes' => $backup_codes,
        );
    }
    
    /**
     * Verify 2FA code
     *
     * @param int    $user_id User ID.
     * @param string $code    6-digit code from authenticator app.
     * @return bool True if valid.
     */
    public function verify_code( int $user_id, string $code ): bool {
        global $wpdb;
        
        // Get user's secret
        $secret = $wpdb->get_var( $wpdb->prepare(
            "SELECT secret_key FROM {$wpdb->prefix}enkypt_2fa WHERE user_id = %d",
            $user_id
        ) );
        
        if ( ! $secret ) {
            return false;
        }
        
        // Verify TOTP code
        $totp = TOTP::create( $secret );
        
        if ( $totp->verify( $code, null, 2 ) ) { // Allow 2 time steps (±60 seconds)
            // Update last used timestamp
            $wpdb->update(
                $wpdb->prefix . 'enkypt_2fa',
                array( 'last_used' => current_time( 'mysql' ) ),
                array( 'user_id' => $user_id ),
                array( '%s' ),
                array( '%d' )
            );
            
            return true;
        }
        
        // Try backup codes
        return $this->verify_backup_code( $user_id, $code );
    }
    
    /**
     * Generate backup code
     *
     * @return string 8-character backup code.
     */
    private function generate_backup_code(): string {
        return strtoupper( bin2hex( random_bytes( 4 ) ) );
    }
    
    /**
     * Verify backup code
     *
     * @param int    $user_id User ID.
     * @param string $code    Backup code.
     * @return bool True if valid.
     */
    private function verify_backup_code( int $user_id, string $code ): bool {
        global $wpdb;
        
        $backup_codes_json = $wpdb->get_var( $wpdb->prepare(
            "SELECT recovery_codes FROM {$wpdb->prefix}enkypt_2fa WHERE user_id = %d",
            $user_id
        ) );
        
        if ( ! $backup_codes_json ) {
            return false;
        }
        
        $backup_codes = json_decode( $backup_codes_json, true );
        
        foreach ( $backup_codes as $index => $stored_code_hash ) {
            if ( password_verify( $code, $stored_code_hash ) ) {
                // Remove used backup code
                unset( $backup_codes[ $index ] );
                
                $wpdb->update(
                    $wpdb->prefix . 'enkypt_2fa',
                    array( 'recovery_codes' => wp_json_encode( array_values( $backup_codes ) ) ),
                    array( 'user_id' => $user_id ),
                    array( '%s' ),
                    array( '%d' )
                );
                
                return true;
            }
        }
        
        return false;
    }
}
```

**Login Flow Integration:**

```php
/**
 * Add 2FA to login process
 *
 * @param WP_User $user     User object.
 * @param string  $username Username.
 * @param string  $password Password.
 * @return WP_User|WP_Error
 */
public function authenticate_2fa( $user, $username, $password ) {
    // Only check if user successfully authenticated with password
    if ( ! is_wp_error( $user ) && $user instanceof WP_User ) {
        $is_2fa_enabled = $this->is_2fa_enabled( $user->ID );
        
        if ( $is_2fa_enabled ) {
            // Store user ID in session for 2FA verification page
            set_transient( 'enkypt_2fa_user_' . session_id(), $user->ID, 5 * MINUTE_IN_SECONDS );
            
            // Redirect to 2FA verification page
            wp_safe_redirect( admin_url( '?enkypt_2fa=verify' ) );
            exit;
        }
    }
    
    return $user;
}
```

---


## 9. Frontend Architecture (React)

### 9.1 Component Structure

**Atomic Design Pattern:**

```
admin/src/
├── components/
│   ├── atoms/          # Smallest components
│   │   ├── Button.tsx
│   │   ├── Input.tsx
│   │   ├── Badge.tsx
│   │   └── Icon.tsx
│   │
│   ├── molecules/      # Simple combinations
│   │   ├── FormField.tsx
│   │   ├── Card.tsx
│   │   └── StatCard.tsx
│   │
│   ├── organisms/      # Complex components
│   │   ├── SecurityScoreCard.tsx
│   │   ├── ThreatList.tsx
│   │   ├── ScannerControls.tsx
│   │   └── MultiSiteTable.tsx
│   │
│   └── templates/      # Page layouts
│       ├── DashboardLayout.tsx
│       └── SettingsLayout.tsx
```

### 9.2 State Management (Zustand)

**Security Store:**

```typescript
// stores/securityStore.ts
import { create } from 'zustand';

interface Threat {
  id: string;
  file: string;
  type: string;
  severity: 'low' | 'medium' | 'high' | 'critical';
  description: string;
}

interface ScanStatus {
  isScanning: boolean;
  progress: number;
  currentFile: string;
}

interface SecurityState {
  // State
  healthScore: number;
  grade: string;
  threats: Threat[];
  scanStatus: ScanStatus;
  lastScanDate: Date | null;
  
  // Actions
  setHealthScore: (score: number, grade: string) => void;
  addThreat: (threat: Threat) => void;
  removeThreat: (id: string) => void;
  updateScanStatus: (status: Partial<ScanStatus>) => void;
  startScan: () => void;
  completeScan: (results: { score: number; grade: string; threats: Threat[] }) => void;
}

export const useSecurityStore = create<SecurityState>((set) => ({
  // Initial state
  healthScore: 0,
  grade: 'F',
  threats: [],
  scanStatus: {
    isScanning: false,
    progress: 0,
    currentFile: '',
  },
  lastScanDate: null,
  
  // Actions
  setHealthScore: (score, grade) => set({ healthScore: score, grade }),
  
  addThreat: (threat) => set((state) => ({
    threats: [...state.threats, threat],
  })),
  
  removeThreat: (id) => set((state) => ({
    threats: state.threats.filter((t) => t.id !== id),
  })),
  
  updateScanStatus: (status) => set((state) => ({
    scanStatus: { ...state.scanStatus, ...status },
  })),
  
  startScan: () => set({
    scanStatus: { isScanning: true, progress: 0, currentFile: '' },
  }),
  
  completeScan: (results) => set({
    healthScore: results.score,
    grade: results.grade,
    threats: results.threats,
    scanStatus: { isScanning: false, progress: 100, currentFile: '' },
    lastScanDate: new Date(),
  }),
}));
```

### 9.3 API Client

**WordPress REST API Integration:**

```typescript
// api/client.ts
import apiFetch from '@wordpress/api-fetch';

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  message?: string;
}

export class Enkypt SecurityAPI {
  private basePath = '/enkypt/v1';
  
  /**
   * Trigger security scan
   */
  async triggerScan(options: { deepScan?: boolean } = {}): Promise<ApiResponse<ScanResult>> {
    return await apiFetch<ApiResponse<ScanResult>>({
      path: `${this.basePath}/scan`,
      method: 'POST',
      data: {
        deep_scan: options.deepScan ?? false,
      },
    });
  }
  
  /**
   * Get security health score
   */
  async getHealthScore(): Promise<ApiResponse<HealthScore>> {
    return await apiFetch<ApiResponse<HealthScore>>({
      path: `${this.basePath}/health-score`,
      method: 'GET',
    });
  }
  
  /**
   * Get threats
   */
  async getThreats(params?: { limit?: number; offset?: number }): Promise<ApiResponse<Threat[]>> {
    const query = new URLSearchParams();
    if (params?.limit) query.append('limit', params.limit.toString());
    if (params?.offset) query.append('offset', params.offset.toString());
    
    return await apiFetch<ApiResponse<Threat[]>>({
      path: `${this.basePath}/threats?${query.toString()}`,
      method: 'GET',
    });
  }
  
  /**
   * Quarantine file
   */
  async quarantineFile(filePath: string): Promise<ApiResponse<{ success: boolean }>> {
    return await apiFetch<ApiResponse<{ success: boolean }>>({
      path: `${this.basePath}/quarantine`,
      method: 'POST',
      data: { file_path: filePath },
    });
  }
  
  /**
   * Activate license
   */
  async activateLicense(licenseKey: string): Promise<ApiResponse<LicenseData>> {
    return await apiFetch<ApiResponse<LicenseData>>({
      path: `${this.basePath}/license/activate`,
      method: 'POST',
      data: { license_key: licenseKey },
    });
  }
}

export const api = new Enkypt SecurityAPI();
```

### 9.4 Key React Components

**Security Score Card:**

```typescript
// components/organisms/SecurityScoreCard.tsx
import React from 'react';
import { motion } from 'framer-motion';
import { useSecurityStore } from '@/stores/securityStore';
import { Card } from '@/components/molecules/Card';
import { Badge } from '@/components/atoms/Badge';

export const SecurityScoreCard: React.FC = () => {
  const { healthScore, grade, lastScanDate } = useSecurityStore();
  
  const getGradeColor = (): string => {
    if (grade.startsWith('A')) return 'from-green-500 to-green-600';
    if (grade.startsWith('B')) return 'from-blue-500 to-blue-600';
    if (grade.startsWith('C')) return 'from-yellow-500 to-yellow-600';
    if (grade.startsWith('D')) return 'from-orange-500 to-orange-600';
    return 'from-red-500 to-red-600';
  };
  
  return (
    <Card className="bg-slate-800 border-slate-700">
      <div className="flex justify-between items-start mb-6">
        <h3 className="text-lg font-semibold text-white">
          Security Health Score
        </h3>
        {lastScanDate && (
          <span className="text-sm text-slate-400">
            Last scan: {new Date(lastScanDate).toLocaleDateString()}
          </span>
        )}
      </div>
      
      <div className="flex items-center space-x-8 mb-6">
        <motion.div
          initial={{ scale: 0 }}
          animate={{ scale: 1 }}
          transition={{ type: "spring", stiffness: 260, damping: 20 }}
          className={`text-7xl font-bold bg-gradient-to-r ${getGradeColor()} bg-clip-text text-transparent`}
        >
          {grade}
        </motion.div>
        
        <div className="flex-1">
          <div className="text-3xl font-semibold text-white mb-2">
            {healthScore}/100
          </div>
          
          <div className="w-full bg-slate-700 rounded-full h-3 overflow-hidden">
            <motion.div
              initial={{ width: 0 }}
              animate={{ width: `${healthScore}%` }}
              transition={{ duration: 0.8, ease: "easeOut" }}
              className={`h-full bg-gradient-to-r ${getGradeColor()}`}
            />
          </div>
        </div>
      </div>
      
      <div className="flex justify-between text-sm">
        <Badge variant={healthScore >= 90 ? "success" : healthScore >= 70 ? "warning" : "danger"}>
          {healthScore >= 90 ? "Excellent" : healthScore >= 70 ? "Good" : "Needs Improvement"}
        </Badge>
      </div>
    </Card>
  );
};
```

---

## 10. REST API Endpoints

### 10.1 API Structure

**Base URL:** `/wp-json/enkypt/v1/`

**Authentication:** WordPress nonce + capability checks

### 10.2 Endpoint Specifications

#### **10.2.1 Health Score**

```
GET /enkypt/v1/health-score
```

**Response:**
```json
{
  "success": true,
  "data": {
    "score": 95,
    "grade": "A",
    "checks": [
      {
        "name": "WordPress Version",
        "score": 15,
        "max_score": 15,
        "status": "pass",
        "message": "WordPress is up to date"
      }
    ]
  }
}
```

#### **10.2.2 Trigger Scan**

```
POST /enkypt/v1/scan
```

**Request Body:**
```json
{
  "deep_scan": false,
  "scan_type": "quick"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "scan_id": "550e8400-e29b-41d4-a716-446655440000",
    "status": "running",
    "progress": 0
  }
}
```

#### **10.2.3 Get Scan Progress**

```
GET /enkypt/v1/scan/{scan_id}/progress
```

**Response:**
```json
{
  "success": true,
  "data": {
    "status": "running",
    "progress": 45,
    "current_file": "/wp-content/plugins/example/file.php",
    "total_files": 1250,
    "scanned_files": 562
  }
}
```

#### **10.2.4 Get Threats**

```
GET /enkypt/v1/threats?limit=50&offset=0
```

**Response:**
```json
{
  "success": true,
  "data": {
    "threats": [
      {
        "id": "threat_123",
        "file": "/wp-content/uploads/suspicious.php",
        "type": "backdoor",
        "severity": "critical",
        "description": "Base64 encoded eval backdoor",
        "detected_at": "2026-02-15T10:30:00Z",
        "status": "quarantined"
      }
    ],
    "total": 3,
    "limit": 50,
    "offset": 0
  }
}
```

#### **10.2.5 Quarantine File**

```
POST /enkypt/v1/quarantine
```

**Request Body:**
```json
{
  "file_path": "/wp-content/uploads/malicious.php"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "quarantined": true,
    "quarantine_path": "/wp-content/enkypt-quarantine/1708000000_malicious.php"
  }
}
```

#### **10.2.6 Activate License**

```
POST /enkypt/v1/license/activate
```

**Request Body:**
```json
{
  "license_key": "XXXX-XXXX-XXXX-XXXX"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "tier": "growth",
    "expires_at": "2027-02-15T00:00:00Z",
    "activations": 1,
    "activation_limit": 1
  }
}
```

### 10.3 API Implementation

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\API;

/**
 * REST API Handler
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_API {
    
    /**
     * Register REST API routes
     *
     * @return void
     */
    public function register_routes(): void {
        register_rest_route( 'enkypt/v1', '/health-score', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_health_score' ),
            'permission_callback' => array( $this, 'check_permissions' ),
        ) );
        
        register_rest_route( 'enkypt/v1', '/scan', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'trigger_scan' ),
            'permission_callback' => array( $this, 'check_permissions' ),
            'args'                => array(
                'deep_scan' => array(
                    'type'    => 'boolean',
                    'default' => false,
                ),
            ),
        ) );
        
        register_rest_route( 'enkypt/v1', '/threats', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_threats' ),
            'permission_callback' => array( $this, 'check_permissions' ),
            'args'                => array(
                'limit' => array(
                    'type'    => 'integer',
                    'default' => 50,
                ),
                'offset' => array(
                    'type'    => 'integer',
                    'default' => 0,
                ),
            ),
        ) );
    }
    
    /**
     * Check user permissions
     *
     * @return bool True if user has permission.
     */
    public function check_permissions(): bool {
        return current_user_can( 'manage_options' );
    }
    
    /**
     * Get health score
     *
     * @return WP_REST_Response
     */
    public function get_health_score(): \WP_REST_Response {
        $health_score = new \Enkypt Security\Modules\Enkypt Security_Health_Score();
        $result = $health_score->calculate_score();
        
        return new \WP_REST_Response( array(
            'success' => true,
            'data'    => $result,
        ), 200 );
    }
}
```

---

## 11. Build System & Development

### 11.1 NPM Scripts

```json
{
  "scripts": {
    "dev": "vite",
    "build": "vite build",
    "preview": "vite preview",
    "lint": "eslint admin/src --ext .ts,.tsx",
    "lint:fix": "eslint admin/src --ext .ts,.tsx --fix",
    "type-check": "tsc --noEmit",
    "format": "prettier --write \"admin/src/**/*.{ts,tsx,css}\"",
    "test": "jest",
    "test:watch": "jest --watch",
    "test:coverage": "jest --coverage"
  }
}
```

### 11.2 Vite Configuration

```typescript
// vite.config.ts
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
  plugins: [react()],
  build: {
    outDir: 'admin/dist',
    emptyOutDir: true,
    rollupOptions: {
      input: {
        dashboard: path.resolve(__dirname, 'admin/src/main.tsx'),
      },
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: 'chunks/[name]-[hash].js',
        assetFileNames: 'assets/[name]-[hash][extname]',
      },
    },
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, 'admin/src'),
    },
  },
});
```

### 11.3 Composer Configuration

```json
{
  "name": "enkypt/enkypt-security",
  "type": "wordpress-plugin",
  "require": {
    "php": ">=7.4",
    "geoip2/geoip2": "^2.13",
    "spomky-labs/otphp": "^11.2"
  },
  "require-dev": {
    "phpunit/phpunit": "^9.0",
    "squizlabs/php_codesniffer": "^3.7",
    "wp-coding-standards/wpcs": "^3.0"
  },
  "autoload": {
    "psr-4": {
      "Enkypt Security\\": "includes/"
    }
  },
  "scripts": {
    "phpcs": "phpcs --standard=WordPress includes/",
    "phpcbf": "phpcbf --standard=WordPress includes/",
    "test": "phpunit"
  }
}
```

---

## 12. Testing Requirements

### 12.1 PHPUnit Tests

**Test Structure:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Tests;

class Test_Malware_Scanner extends \WP_UnitTestCase {
    
    private $scanner;
    
    public function setUp(): void {
        parent::setUp();
        $this->scanner = new \Enkypt Security\Modules\Enkypt Security_Malware_Scanner();
    }
    
    public function test_clean_file_passes_scan(): void {
        $test_file = WP_CONTENT_DIR . '/test-clean.php';
        file_put_contents( $test_file, '<?php echo "Hello"; ?>' );
        
        $result = $this->scanner->scan_files( array( $test_file ) );
        
        $this->assertEquals( 1, $result['clean'] );
        $this->assertEquals( 0, $result['infected'] );
        
        unlink( $test_file );
    }
    
    public function test_malware_is_detected(): void {
        $test_file = WP_CONTENT_DIR . '/test-malware.php';
        file_put_contents( $test_file, '<?php eval(base64_decode($_GET["code"])); ?>' );
        
        $result = $this->scanner->scan_files( array( $test_file ) );
        
        $this->assertEquals( 0, $result['clean'] );
        $this->assertEquals( 1, $result['infected'] );
        
        unlink( $test_file );
    }
}
```

**Run tests:**
```bash
vendor/bin/phpunit tests/phpunit/
```

### 12.2 Jest Tests

```typescript
// __tests__/SecurityScoreCard.test.tsx
import { render, screen } from '@testing-library/react';
import { SecurityScoreCard } from '@/components/organisms/SecurityScoreCard';

describe('SecurityScoreCard', () => {
  it('renders score and grade', () => {
    render(<SecurityScoreCard />);
    
    expect(screen.getByText(/Security Health Score/i)).toBeInTheDocument();
  });
  
  it('displays correct color for grade A', () => {
    const { container } = render(<SecurityScoreCard />);
    
    const gradeElement = screen.getByText('A');
    expect(gradeElement).toHaveClass('from-green-500');
  });
});
```

**Run tests:**
```bash
npm run test
```

---

## 13. Deployment Checklist

### 13.1 Pre-Launch Checklist

**Code Quality:**
- [ ] All PHP files have `declare(strict_types=1);`
- [ ] PHPCS passes with WordPress standards
- [ ] ESLint passes with no errors
- [ ] TypeScript compiles without errors
- [ ] All unit tests pass (PHP + JS)
- [ ] No console.log() in production code
- [ ] No PHP errors with WP_DEBUG enabled

**Security:**
- [ ] All user inputs sanitized
- [ ] All outputs escaped
- [ ] Nonces verified on all forms
- [ ] SQL queries use $wpdb->prepare()
- [ ] File uploads validated
- [ ] Security headers implemented
- [ ] Rate limiting active

**Performance:**
- [ ] JavaScript bundle < 200KB gzipped
- [ ] Dashboard loads in < 1 second
- [ ] Malware scan completes in < 5 seconds (100 files)
- [ ] Database queries optimized
- [ ] Transient caching implemented

**WordPress.org Compliance:**
- [ ] readme.txt formatted correctly
- [ ] Plugin header complete
- [ ] License GPL v2 or later
- [ ] No phone-home code
- [ ] No obfuscated code
- [ ] Assets (screenshots, banner) ready

### 13.2 WordPress.org Submission

**Required Files:**

**readme.txt:**
```
=== Enkypt Security ===
Contributors: yourusername
Tags: security, malware, firewall, 2fa, vulnerability
Requires at least: 6.0
Tested up to: 6.4
Stable tag: 2.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.

== Description ==

Enkypt Security provides enterprise-grade security for small-to-medium WordPress sites.

**Features:**
* Security health score (A-F grading)
* Login protection with rate limiting
* Activity logging
* File integrity monitoring
* [Growth tier] Malware scanner
* [Growth tier] Web Application Firewall (WAF)
* [Growth tier] Vulnerability scanner
* [Growth tier] Two-factor authentication (2FA)
* [Growth tier] Country blocking

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/enkypt-security/`
2. Activate the plugin through the 'Plugins' screen
3. Navigate to Enkypt Security → Dashboard to configure

== Frequently Asked Questions ==

= Is the free version functional? =
Yes! The free version includes security health scoring, login protection, and activity logging.

= What's the difference between Growth and Scale tiers? =
Growth tier is for single sites (with multisite support up to 5 subsites). Scale tier is for agencies managing up to 25 sites.

== Changelog ==

= 2.0.0 =
* Initial release
* Security health score
* Malware scanner (Growth/Scale)
* WAF (Growth/Scale)
* Vulnerability scanner (Growth/Scale)
```

**Plugin Header (enkypt-security.php):**
```php
<?php
/**
 * Plugin Name: Enkypt Security
 * Plugin URI: https://enkypt.com
 * Description: Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Your Name
 * Author URI: https://enkypt.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: enkypt-security
 * Domain Path: /languages
 *
 * @package Enkypt Security
 */

declare( strict_types=1 );

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}
```

### 13.3 Build Process

```bash
# 1. Install dependencies
composer install --no-dev
npm ci

# 2. Build frontend
npm run build

# 3. Run tests
vendor/bin/phpunit
npm run test

# 4. Check code quality
vendor/bin/phpcs --standard=WordPress includes/
npm run lint

# 5. Create release
version="2.0.0"
mkdir -p releases
zip -r releases/enkypt-security-$version.zip \
  enkypt-security.php \
  uninstall.php \
  readme.txt \
  LICENSE.txt \
  includes/ \
  admin/dist/ \
  data/ \
  languages/ \
  vendor/ \
  -x "*.git*" "*.DS_Store" "node_modules/*" "tests/*"
```

---

## 14. WordPress.org Compliance & Guidelines

### 14.1 Required Compliance

**Must NOT:**
- Include phone-home code (except for license validation with user consent)
- Use obfuscated code
- Include affiliate links
- Modify WordPress core files
- Make external requests without user consent
- Include cryptocurrency miners
- Violate GPL license

**Must DO:**
- Use WordPress Coding Standards
- Escape all output
- Sanitize all input
- Use nonces for forms
- Internationalize all strings
- Provide uninstall.php for cleanup
- Include only one "Upgrade" menu item

### 14.2 Upgrade Menu Item

**Allowed (one only):**
```php
add_submenu_page(
    'enkypt-security',
    __( 'Upgrade to Growth', 'enkypt-security' ),
    '<span style="color:#00d1b2">' . __( 'Upgrade', 'enkypt-security' ) . '</span>',
    'manage_options',
    'enkypt-security-upgrade',
    array( $this, 'render_upgrade_page' )
);
```

### 14.3 License Validation Compliance

**Allowed approach:**
```php
// Only validate license when user explicitly activates
// Store result in database, cache for 24 hours
// NEVER auto-validate on every page load
```

**User consent:**
```
By activating a license, you agree to periodic checks with enkypt.com 
to verify your license status. This helps prevent unauthorized use.
```

---

## 🎯 FINAL NOTES FOR CLAUDE CODE

### Development Priorities:

1. **Week 1-2:** Core infrastructure (database, settings, admin UI scaffold)
2. **Week 3-4:** Free tier features (health score, login protection, logs)
3. **Week 5-8:** Growth tier features (malware scanner, WAF, vulnerability scanner)
4. **Week 9-10:** Scale tier features (multi-site dashboard, white-label)
5. **Week 11-12:** Testing, optimization, documentation
6. **Week 13-14:** WordPress.org submission preparation
7. **Week 15-16:** Beta testing, bug fixes, final polish

### Success Criteria:

- All tests pass (PHPUnit + Jest)
- PHPCS compliance: 100%
- Page load time: < 1 second
- Malware scan (100 files): < 5 seconds
- Security health score: Accurate within 5%
- No PHP errors with WP_DEBUG
- No JavaScript console errors
- WordPress.org guidelines: 100% compliant

---

**END OF TECHNICAL REQUIREMENTS DOCUMENT**

**Version:** 2.0.0  
**Last Updated:** February 15, 2026  
**Total Pages:** ~60 (when printed)  
**For:** Claude Code Development Team

---
