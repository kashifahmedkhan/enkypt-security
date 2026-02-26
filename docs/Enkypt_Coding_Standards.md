# Enkypt Security - Coding Standards & Development Guidelines

**Version:** 1.0  
**Last Updated:** February 14, 2026  
**Purpose:** Comprehensive coding standards for Enkypt Security development team and Claude Code  
**Scope:** All PHP, JavaScript, CSS, and documentation

---

## 📋 Table of Contents

1. [General Principles](#general-principles)
2. [PHP Standards](#php-standards)
3. [JavaScript/React Standards](#javascript-react-standards)
4. [CSS/Tailwind Standards](#css-tailwind-standards)
5. [Database Standards](#database-standards)
6. [Security Requirements](#security-requirements)
7. [File Organization](#file-organization)
8. [Documentation Standards](#documentation-standards)
9. [Testing Requirements](#testing-requirements)
10. [Git Workflow](#git-workflow)
11. [Performance Standards](#performance-standards)
12. [Accessibility Requirements](#accessibility-requirements)

---

## 1. General Principles

### 1.1 Code Philosophy

**SOLID Principles:**
- **S**ingle Responsibility: Each class has one reason to change
- **O**pen/Closed: Open for extension, closed for modification
- **L**iskov Substitution: Derived classes must be substitutable
- **I**nterface Segregation: Many client-specific interfaces
- **D**ependency Inversion: Depend on abstractions, not concretions

**DRY (Don't Repeat Yourself):**
- Extract reusable logic into functions/classes
- Use inheritance and composition appropriately
- Avoid copy-paste programming

**KISS (Keep It Simple, Stupid):**
- Prefer simple solutions over complex ones
- Avoid premature optimization
- Write self-documenting code

### 1.2 Naming Conventions

**Universal Rules:**
- Use descriptive names (no abbreviations except common ones: `id`, `url`, `api`)
- Avoid single-letter variables except loop counters (`$i`, `$j`)
- Boolean variables start with `is_`, `has_`, `can_`, `should_`
- Constants in SCREAMING_SNAKE_CASE
- Avoid negations in booleans (`is_enabled` not `is_not_disabled`)

---

## 2. PHP Standards

### 2.1 WordPress Coding Standards

**Follow WordPress Coding Standards exactly:**
- https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/

### 2.2 CRITICAL: PHP Strict Types (MANDATORY)

**EVERY PHP file MUST start with strict types declaration:**

```php
<?php
/**
 * File description
 *
 * @package Enkypt Security
 */

declare( strict_types=1 );

namespace Enkypt Security\Modules;

// Rest of code...
```

**Why strict types:**
- Prevents type juggling bugs
- Catches errors at development time
- Improves code reliability
- Required for type safety with modern PHP

**Key Rules:**
```php
// ✅ CORRECT - With strict types and type hints
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

function enkypt_scan_files( array $files, bool $deep_scan = false ): array {
    $results = array();
    
    if ( empty( $files ) ) {
        return new WP_Error( 'no_files', __( 'No files to scan', 'enkypt-security' ) );
    }
    
    foreach ( $files as $file ) {
        $results[] = $this->scan_file( $file, $deep_scan );
    }
    
    return $results;
}

// ❌ WRONG - No strict types, no type hints
function ScanFiles($dir) {  // Wrong naming, wrong brace style, no types
    $Files = Array();      // Wrong capitalization
    if(!is_dir($dir))      // Missing spaces
        return false;      // No braces, inconsistent return type
    return $Files;
}
```

### 2.2 Namespace & Class Naming

**Namespace Structure:**
```php
<?php
/**
 * Malware Scanner Module
 *
 * @package Enkypt Security
 * @subpackage Modules
 * @since 2.0.0
 */

namespace Enkypt Security\Modules;

use Enkypt Security\Core\License_Manager;
use Enkypt Security\Utils\File_Handler;

/**
 * Class Enkypt Security_Malware_Scanner
 *
 * Scans files for malicious code patterns.
 *
 * @since 2.0.0
 */
class Enkypt Security_Malware_Scanner {
    
    /**
     * Scanner instance
     *
     * @var Enkypt Security_Malware_Scanner
     */
    private static $instance = null;
    
    /**
     * Get singleton instance
     *
     * @return Enkypt Security_Malware_Scanner
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Private constructor (Singleton pattern)
     */
    private function __construct() {
        $this->init_hooks();
    }
}
```

### 2.3 Function Naming

**Prefixes (CRITICAL):**
```php
// ✅ CORRECT - All functions prefixed
function enkypt_scan_file( $file_path ) {}
function enkypt_get_threat_level( $scan_result ) {}
function enkypt_quarantine_file( $file_path ) {}

// Class methods don't need prefix (namespace protects them)
class Enkypt Security_Scanner {
    public function scan_file( $path ) {}  // OK - in namespaced class
    private function detect_patterns() {} // OK - private method
}

// ❌ WRONG - Missing prefix
function scan_file( $path ) {}  // Conflicts with other plugins
function get_threats() {}       // Too generic
```

### 2.4 Security - MANDATORY CHECKS

**Input Sanitization (ALWAYS):**
```php
// ✅ CORRECT
$user_input = sanitize_text_field( $_POST['enkypt_setting'] );
$email = sanitize_email( $_POST['enkypt_email'] );
$url = esc_url_raw( $_POST['enkypt_url'] );
$int = absint( $_POST['enkypt_count'] );
$array = array_map( 'sanitize_text_field', $_POST['enkypt_items'] );

// ❌ WRONG - Direct usage
$setting = $_POST['enkypt_setting'];  // NEVER DO THIS
```

**Output Escaping (ALWAYS):**
```php
// ✅ CORRECT
echo esc_html( $user_name );
echo esc_attr( $input_value );
echo esc_url( $redirect_url );
echo wp_kses_post( $html_content );  // For trusted HTML

// ❌ WRONG - Direct output
echo $user_name;  // XSS vulnerability
echo "<a href='$url'>Link</a>";  // XSS vulnerability
```

**Nonce Verification (ALWAYS):**
```php
// ✅ CORRECT - Form submission
if ( ! isset( $_POST['enkypt_nonce'] ) || 
     ! wp_verify_nonce( $_POST['enkypt_nonce'], 'enkypt_save_settings' ) ) {
    wp_die( __( 'Security check failed', 'enkypt-security' ) );
}

// ✅ CORRECT - AJAX request
check_ajax_referer( 'enkypt_scan_action', 'security' );

// ❌ WRONG - No verification
if ( isset( $_POST['enkypt_setting'] ) ) {
    update_option( 'enkypt_setting', $_POST['enkypt_setting'] );
}
```

**Capability Checks (ALWAYS):**
```php
// ✅ CORRECT
if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( __( 'Insufficient permissions', 'enkypt-security' ) );
}

// Custom capability
if ( ! current_user_can( 'enkypt_manage_security' ) ) {
    return new WP_Error( 'forbidden', __( 'Access denied', 'enkypt-security' ) );
}

// ❌ WRONG - No capability check
function enkypt_delete_all_logs() {
    global $wpdb;
    $wpdb->query( "DELETE FROM {$wpdb->prefix}enkypt_logs" );
}
```

**Database Queries (ALWAYS use prepare):**
```php
// ✅ CORRECT
global $wpdb;
$results = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}enkypt_logs 
         WHERE ip_address = %s 
         AND created_at > %s 
         ORDER BY id DESC 
         LIMIT %d",
        $ip_address,
        $date,
        $limit
    )
);

// ❌ WRONG - SQL injection vulnerability
$results = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}enkypt_logs WHERE ip_address = '$ip_address'"
);
```

### 2.5 Error Handling

**Use WP_Error consistently:**
```php
// ✅ CORRECT
function enkypt_scan_file( $file_path ) {
    if ( ! file_exists( $file_path ) ) {
        return new WP_Error(
            'file_not_found',
            sprintf(
                /* translators: %s: file path */
                __( 'File not found: %s', 'enkypt-security' ),
                $file_path
            )
        );
    }
    
    $scan_result = $this->perform_scan( $file_path );
    
    if ( is_wp_error( $scan_result ) ) {
        return $scan_result;
    }
    
    return $scan_result;
}

// ✅ CORRECT - Checking for errors
$result = enkypt_scan_file( $path );
if ( is_wp_error( $result ) ) {
    error_log( 'Enkypt Security: ' . $result->get_error_message() );
    return false;
}

// ❌ WRONG - Throwing exceptions (WordPress doesn't use them)
function scan_file( $path ) {
    if ( ! file_exists( $path ) ) {
        throw new Exception( 'File not found' );  // Don't use exceptions
    }
}
```

### 2.6 Internationalization (i18n) - COMPLETE GUIDE

**All user-facing strings MUST be translatable. Text domain: 'enkypt-security'**

#### **Basic Translation Functions:**

```php
// ✅ Simple translation
__( 'Security scan complete', 'enkypt-security' );

// ✅ Translation with echo
_e( 'No threats detected', 'enkypt-security' );

// ✅ Escaped translation (for HTML output)
esc_html__( 'Malware Scanner', 'enkypt-security' );
esc_attr__( 'Scan now', 'enkypt-security' );
esc_html_e( 'Dashboard', 'enkypt-security' );

// ❌ WRONG - Hardcoded strings
echo 'Security scan complete';  // Not translatable
echo "Found $count threats";    // Variable in string
```

#### **Translation with Variables (sprintf):**

```php
// ✅ CORRECT - Variables via sprintf
sprintf(
    /* translators: %d: number of threats detected */
    __( 'Found %d threats', 'enkypt-security' ),
    $threat_count
);

sprintf(
    /* translators: 1: plugin name, 2: version number */
    __( '%1$s version %2$s activated', 'enkypt-security' ),
    'Enkypt Security',
    '2.0.0'
);

// ❌ WRONG - Variable in translatable string
__( "Found $threat_count threats", 'enkypt-security' );  // Won't work
__( 'Found ' . $threat_count . ' threats', 'enkypt-security' );  // Won't work
```

#### **Pluralization (_n):**

```php
// ✅ CORRECT - Pluralization
sprintf(
    /* translators: %d: number of files scanned */
    _n(
        '%d file scanned',
        '%d files scanned',
        $file_count,
        'enkypt-security'
    ),
    number_format_i18n( $file_count )
);

sprintf(
    _n(
        'One threat detected',
        '%d threats detected',
        $threat_count,
        'enkypt-security'
    ),
    number_format_i18n( $threat_count )
);

// ❌ WRONG - No pluralization
sprintf( __( '%d file(s) scanned', 'enkypt-security' ), $count );  // "(s)" not translatable
```

#### **Context-Specific Translations (_x):**

```php
// ✅ Use _x when same word has different meanings
_x( 'Post', 'noun', 'enkypt-security' );  // A blog post
_x( 'Post', 'verb', 'enkypt-security' );  // To post something

_x( 'Read', 'past tense', 'enkypt-security' );  // I read the book
_x( 'Read', 'imperative', 'enkypt-security' );  // Read this now

_x( 'Security', 'menu title', 'enkypt-security' );
_x( 'Security', 'page heading', 'enkypt-security' );

// With escaped output
esc_html_x( 'Scan', 'noun', 'enkypt-security' );
esc_html_x( 'Scan', 'verb', 'enkypt-security' );
```

#### **Translator Comments (CRITICAL):**

```php
// ✅ ALWAYS add translator comments for:
// 1. Variables/placeholders
/* translators: %s: file path */
sprintf( __( 'File not found: %s', 'enkypt-security' ), $path );

// 2. Ambiguous terms
/* translators: Security scan status */
__( 'Complete', 'enkypt-security' );

// 3. String limits
/* translators: Maximum 20 characters */
__( 'Scan', 'enkypt-security' );

// 4. Concatenated strings
/* translators: 1: Open link tag, 2: Close link tag */
sprintf(
    __( 'Please %1$supgrade%2$s to continue', 'enkypt-security' ),
    '<a href="' . esc_url( $upgrade_url ) . '">',
    '</a>'
);

// ❌ WRONG - No translator comment
sprintf( __( 'Error: %s', 'enkypt-security' ), $message );  // What is %s?
```

#### **Escaping with Translation:**

```php
// ✅ CORRECT - Escape after translation
echo esc_html__( 'Malware detected', 'enkypt-security' );
echo '<input type="text" placeholder="' . esc_attr__( 'Enter license key', 'enkypt-security' ) . '">';
echo '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Learn more', 'enkypt-security' ) . '</a>';

// ❌ WRONG - Order matters
echo __( esc_html( 'Text' ), 'enkypt-security' );  // Wrong order
echo esc_html( 'Hardcoded' );  // Not translated
```

#### **Numbers and Dates:**

```php
// ✅ Use i18n functions for numbers and dates
number_format_i18n( 1234567 );  // Formats per locale: 1,234,567 or 1.234.567
date_i18n( get_option( 'date_format' ), $timestamp );  // Locale-aware date
date_i18n( get_option( 'time_format' ), $timestamp );  // Locale-aware time

// ✅ Complete example
sprintf(
    /* translators: 1: formatted number, 2: formatted date */
    __( '%1$s threats found on %2$s', 'enkypt-security' ),
    number_format_i18n( $threat_count ),
    date_i18n( get_option( 'date_format' ), $scan_date )
);
```

#### **Common Mistakes to Avoid:**

```php
// ❌ WRONG - Variables in translation string
__( "Found $count threats", 'enkypt-security' );

// ❌ WRONG - Concatenation
__( 'Found ' . $count . ' threats', 'enkypt-security' );

// ❌ WRONG - HTML in translation
__( '<strong>Error:</strong> File not found', 'enkypt-security' );

// ❌ WRONG - Splitting sentences
__( 'Click ', 'enkypt-security' ) . '<a href="#">' . __( 'here', 'enkypt-security' ) . '</a>';

// ✅ CORRECT alternatives
sprintf( __( 'Found %d threats', 'enkypt-security' ), $count );
sprintf( __( '<strong>Error:</strong> %s', 'enkypt-security' ), __( 'File not found', 'enkypt-security' ) );
sprintf(
    /* translators: %s: clickable link */
    __( 'Click %s to continue', 'enkypt-security' ),
    '<a href="#">' . __( 'here', 'enkypt-security' ) . '</a>'
);
```

#### **JavaScript Translation:**

```javascript
// ✅ wp_localize_script for JS translations
wp_localize_script( 'enkypt-security-dashboard', 'enkyptL10n', array(
    'scanComplete' => __( 'Scan complete', 'enkypt-security' ),
    'threatsFound' => __( 'Threats found: %d', 'enkypt-security' ),
    'confirmDelete' => __( 'Are you sure you want to delete?', 'enkypt-security' ),
) );

// In JavaScript:
alert( enkyptL10n.scanComplete );
console.log( enkyptL10n.threatsFound.replace( '%d', count ) );
```

### 2.7 Type Hinting (PHP 7.4+)

**Use strict types:**
```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Modules;

/**
 * Malware Scanner
 */
class Enkypt Security_Malware_Scanner {
    
    /**
     * Scan files
     *
     * @param array  $files List of file paths.
     * @param bool   $deep_scan Enable deep scanning.
     * @return array Scan results.
     */
    public function scan_files( array $files, bool $deep_scan = false ): array {
        $results = array();
        
        foreach ( $files as $file ) {
            $results[] = $this->scan_single_file( $file, $deep_scan );
        }
        
        return $results;
    }
    
    /**
     * Scan single file
     *
     * @param string $file_path File to scan.
     * @param bool   $deep_scan Enable deep scanning.
     * @return array|\WP_Error Scan result or error.
     */
    private function scan_single_file( string $file_path, bool $deep_scan ): array {
        // Implementation
        return array(
            'file'      => $file_path,
            'threats'   => array(),
            'is_clean'  => true,
        );
    }
}
```

---

## 3. JavaScript/React Standards

### 3.1 React Component Structure

**Functional components with TypeScript:**
```typescript
// ✅ CORRECT - components/SecurityScoreCard.tsx
import React from 'react';
import { motion } from 'framer-motion';

interface SecurityScoreCardProps {
  score: number;
  maxScore: number;
  grade: 'A' | 'B' | 'C' | 'D' | 'F';
  onRefresh?: () => void;
}

/**
 * Security Score Card Component
 * 
 * Displays the site's security health score with grade and progress bar.
 * 
 * @param props - Component properties
 * @returns Security score card JSX
 */
export const SecurityScoreCard: React.FC<SecurityScoreCardProps> = ({
  score,
  maxScore,
  grade,
  onRefresh
}) => {
  const percentage = (score / maxScore) * 100;
  
  const getGradeColor = (): string => {
    switch (grade) {
      case 'A': return 'text-green-500';
      case 'B': return 'text-blue-500';
      case 'C': return 'text-yellow-500';
      case 'D': return 'text-orange-500';
      case 'F': return 'text-red-500';
      default: return 'text-gray-500';
    }
  };
  
  return (
    <motion.div
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      className="bg-slate-800 rounded-2xl p-6 border border-slate-700"
    >
      <div className="flex justify-between items-center mb-4">
        <h3 className="text-lg font-semibold text-white">
          Security Health Score
        </h3>
        {onRefresh && (
          <button
            onClick={onRefresh}
            className="text-blue-400 hover:text-blue-300 transition-colors"
            aria-label="Refresh security score"
          >
            <RefreshIcon className="w-5 h-5" />
          </button>
        )}
      </div>
      
      <div className="flex items-center space-x-4">
        <div className={`text-5xl font-bold ${getGradeColor()}`}>
          {grade}
        </div>
        <div className="flex-1">
          <div className="text-2xl font-semibold text-white mb-2">
            {score}/{maxScore}
          </div>
          <div className="w-full bg-slate-700 rounded-full h-2">
            <motion.div
              initial={{ width: 0 }}
              animate={{ width: `${percentage}%` }}
              transition={{ duration: 0.8, ease: 'easeOut' }}
              className={`h-2 rounded-full ${
                percentage >= 90 ? 'bg-green-500' :
                percentage >= 70 ? 'bg-blue-500' :
                percentage >= 50 ? 'bg-yellow-500' :
                'bg-red-500'
              }`}
            />
          </div>
        </div>
      </div>
    </motion.div>
  );
};

// ❌ WRONG - No TypeScript, no documentation, unclear naming
export function Card({ s, m, g }) {
  return (
    <div className="card">
      <span>{g}</span>
      <p>{s}/{m}</p>
    </div>
  );
}
```

### 3.2 State Management (Zustand)

**Global store pattern:**
```typescript
// ✅ CORRECT - stores/securityStore.ts
import { create } from 'zustand';

interface SecurityState {
  // State
  score: number;
  threats: Threat[];
  isScanning: boolean;
  lastScanDate: Date | null;
  
  // Actions
  setScore: (score: number) => void;
  addThreat: (threat: Threat) => void;
  startScan: () => void;
  completeScan: (results: ScanResults) => void;
  clearThreats: () => void;
}

export const useSecurityStore = create<SecurityState>((set) => ({
  // Initial state
  score: 0,
  threats: [],
  isScanning: false,
  lastScanDate: null,
  
  // Actions
  setScore: (score) => set({ score }),
  
  addThreat: (threat) => set((state) => ({
    threats: [...state.threats, threat]
  })),
  
  startScan: () => set({ isScanning: true }),
  
  completeScan: (results) => set({
    isScanning: false,
    threats: results.threats,
    score: results.score,
    lastScanDate: new Date()
  }),
  
  clearThreats: () => set({ threats: [] })
}));

// Usage in component
import { useSecurityStore } from '@/stores/securityStore';

export const ScanButton: React.FC = () => {
  const { isScanning, startScan } = useSecurityStore();
  
  const handleScan = async () => {
    startScan();
    // API call here
  };
  
  return (
    <button onClick={handleScan} disabled={isScanning}>
      {isScanning ? 'Scanning...' : 'Start Scan'}
    </button>
  );
};
```

### 3.3 API Communication

**WordPress REST API integration:**
```typescript
// ✅ CORRECT - api/security.ts
import apiFetch from '@wordpress/api-fetch';

export interface ScanResponse {
  success: boolean;
  data: {
    score: number;
    threats: Threat[];
    scannedFiles: number;
  };
  message?: string;
}

/**
 * Trigger security scan via WordPress REST API
 * 
 * @param options - Scan options
 * @returns Scan results
 * @throws Error if scan fails
 */
export async function triggerSecurityScan(
  options: { deepScan?: boolean } = {}
): Promise<ScanResponse> {
  try {
    const response = await apiFetch<ScanResponse>({
      path: '/enkypt/v1/scan',
      method: 'POST',
      data: {
        deep_scan: options.deepScan ?? false
      }
    });
    
    return response;
  } catch (error) {
    console.error('Security scan failed:', error);
    throw new Error('Failed to complete security scan');
  }
}

// Usage in component
import { triggerSecurityScan } from '@/api/security';
import { useSecurityStore } from '@/stores/securityStore';

export const ScanButton: React.FC = () => {
  const { startScan, completeScan } = useSecurityStore();
  const [error, setError] = React.useState<string | null>(null);
  
  const handleScan = async () => {
    try {
      startScan();
      setError(null);
      
      const result = await triggerSecurityScan({ deepScan: true });
      
      if (result.success) {
        completeScan(result.data);
      } else {
        setError(result.message ?? 'Scan failed');
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unknown error');
    }
  };
  
  return (
    <>
      <button onClick={handleScan}>Start Scan</button>
      {error && <ErrorMessage message={error} />}
    </>
  );
};
```

### 3.4 Naming Conventions (JavaScript/TypeScript)

```typescript
// ✅ CORRECT
// Components: PascalCase
export const SecurityDashboard: React.FC = () => {};
export const ThreatCard: React.FC = () => {};

// Functions: camelCase
function calculateSecurityScore(checks: SecurityCheck[]): number {}
const formatThreatLevel = (level: string): string => {};

// Constants: SCREAMING_SNAKE_CASE
const API_BASE_URL = '/wp-json/enkypt/v1';
const MAX_SCAN_FILES = 1000;

// Interfaces/Types: PascalCase
interface SecurityScore {
  value: number;
  grade: string;
}

type ThreatLevel = 'low' | 'medium' | 'high' | 'critical';

// Enums: PascalCase
enum ScanStatus {
  Idle = 'idle',
  Running = 'running',
  Complete = 'complete',
  Failed = 'failed'
}

// ❌ WRONG
function CalculateScore() {}  // Should be camelCase
const api_url = '/api';       // Should be SCREAMING_SNAKE_CASE
interface securityScore {}    // Should be PascalCase
```

---

## 4. CSS/Tailwind Standards

### 4.1 WordPress CSS Standards (For Custom CSS)

**When writing custom CSS (not Tailwind), follow WordPress standards:**

#### **Structure:**

```css
/* ✅ CORRECT - WordPress CSS Standards */

/* Use tabs, not spaces, for indentation */
#selector-1,
#selector-2,
#selector-3 {
	background: #fff;  /* Lowercase hex, shorthand */
	color: #000;
	margin: 0;
	padding: 10px 20px;  /* Shorthand when possible */
}

/* Two blank lines between sections */


/* New section */
.another-selector {
	display: block;
}

/* ❌ WRONG */
#selector-1, #selector-2 {  /* Multiple selectors on one line */
  background: #FFFFFF;  /* Spaces instead of tabs, uppercase hex */
  COLOR: #000;  /* Uppercase property */
  margin-left: 20PX;  /* Uppercase unit */
}
```

#### **Selectors:**

```css
/* ✅ CORRECT */
#comment-form {
	margin: 1em 0;
}

input[type="text"] {  /* Double quotes */
	line-height: 1.1;
}

.container {  /* No over-qualification */
	width: 100%;
}

/* ❌ WRONG */
#commentForm {  /* Avoid camelCase */
	margin: 0;
}

#comment_form {  /* Avoid underscores */
	margin: 0;
}

div#comment_form {  /* Over-qualified */
	margin: 0;
}

input[type=text] {  /* Missing quotes */
	line-height: 1.1;
}

#c1-xr {  /* Unclear name */
	margin: 0;
}
```

#### **Properties:**

```css
/* ✅ CORRECT */
#selector-1 {
	background: #fff;  /* Hex code, lowercase, shorthand */
	display: block;  /* Lowercase value */
	margin: 0;
	margin-left: 20px;  /* Lowercase unit */
}

/* Using rgba for opacity */
.overlay {
	background: rgba(0, 0, 0, 0.5);
}

/* ❌ WRONG */
#selector-1 {
	background:#FFFFFF;  /* No space after colon, uppercase hex */
	display: BLOCK;  /* Uppercase value */
	margin-left: 20PX;  /* Uppercase unit */
	margin: 0;  /* margin-left should come after margin */
}
```

#### **Naming Conventions:**

```css
/* ✅ CORRECT - Lowercase with hyphens */
.enkypt-security-dashboard { }
.enkypt-threat-alert { }
.enkypt-scan-button { }

/* ❌ WRONG */
.enkyptSecurityDashboard { }  /* camelCase */
.enkypt_dashboard { }  /* Underscores */
.Enkypt SecurityDashboard { }  /* PascalCase */
```

### 4.2 Tailwind Usage (For React Components)

**Component-based Tailwind:**
```typescript
// ✅ CORRECT - Using clsx for conditional classes
import clsx from 'clsx';

interface ButtonProps {
  variant: 'primary' | 'secondary' | 'danger';
  size: 'sm' | 'md' | 'lg';
  isLoading?: boolean;
  children: React.ReactNode;
}

export const Button: React.FC<ButtonProps> = ({
  variant,
  size,
  isLoading,
  children
}) => {
  const baseClasses = 'rounded-lg font-semibold transition-all duration-200';
  
  const variantClasses = {
    primary: 'bg-blue-600 hover:bg-blue-700 text-white',
    secondary: 'bg-slate-700 hover:bg-slate-600 text-white',
    danger: 'bg-red-600 hover:bg-red-700 text-white'
  };
  
  const sizeClasses = {
    sm: 'px-3 py-1.5 text-sm',
    md: 'px-4 py-2 text-base',
    lg: 'px-6 py-3 text-lg'
  };
  
  return (
    <button
      className={clsx(
        baseClasses,
        variantClasses[variant],
        sizeClasses[size],
        isLoading && 'opacity-50 cursor-not-allowed'
      )}
      disabled={isLoading}
    >
      {isLoading ? 'Loading...' : children}
    </button>
  );
};

// ❌ WRONG - Inline conditionals, hard to read
<button className={`rounded-lg ${variant === 'primary' ? 'bg-blue-600' : variant === 'secondary' ? 'bg-slate-700' : 'bg-red-600'} ${size === 'sm' ? 'px-3 py-1.5' : size === 'md' ? 'px-4 py-2' : 'px-6 py-3'}`}>
  Click me
</button>
```

### 4.2 Color System

**Use CSS custom properties for theme consistency:**
```css
/* ✅ CORRECT - globals.css */
:root {
  /* Dark theme (default) */
  --color-bg-primary: #0A0E14;
  --color-bg-secondary: #1A1F2E;
  --color-text-primary: #F9FAFB;
  --color-accent-primary: #0A84FF;
}

[data-theme="light"] {
  /* Light theme */
  --color-bg-primary: #FFFFFF;
  --color-bg-secondary: #F3F4F6;
  --color-text-primary: #111827;
  --color-accent-primary: #0A84FF;
}

/* Tailwind config extension */
// tailwind.config.js
module.exports = {
  theme: {
    extend: {
      colors: {
        'bg-primary': 'var(--color-bg-primary)',
        'bg-secondary': 'var(--color-bg-secondary)',
        'text-primary': 'var(--color-text-primary)',
        'accent-primary': 'var(--color-accent-primary)'
      }
    }
  }
};

// Usage in components
<div className="bg-bg-primary text-text-primary">
  Content adapts to theme
</div>
```

---

## 5. Database Standards

### 5.1 Table Creation

**Always use dbDelta for schema:**
```php
// ✅ CORRECT
function enkypt_create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $table_name = $wpdb->prefix . 'enkypt_logs';
    
    // Note: Exact syntax required for dbDelta
    $sql = "CREATE TABLE $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        event_type VARCHAR(50) NOT NULL,
        user_id BIGINT(20) UNSIGNED DEFAULT 0,
        username VARCHAR(60) DEFAULT '',
        ip_address VARCHAR(45) NOT NULL,
        description TEXT,
        severity ENUM('info','warning','critical') DEFAULT 'info',
        metadata LONGTEXT,
        created_at DATETIME NOT NULL,
        PRIMARY KEY  (id),
        KEY event_type (event_type),
        KEY created_at (created_at),
        KEY ip_address (ip_address),
        KEY user_id (user_id)
    ) $charset_collate;";
    
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}

// ❌ WRONG - Direct CREATE TABLE
$wpdb->query( "CREATE TABLE IF NOT EXISTS..." );  // Don't use
```

### 5.2 Table Naming Conventions

```
✅ CORRECT:
wp_enkypt_logs
wp_enkypt_scan_results
wp_enkypt_waf_logs
wp_enkypt_2fa
wp_enkypt_vulnerabilities

❌ WRONG:
wp_logs           // Too generic, conflicts likely
wp_security_logs  // Naming does not match plugin slug convention
enkypt_logs     // Missing wp_ prefix
wp_wpc_logs       // Abbreviations unclear
```

### 5.3 Data Types

**Use appropriate MySQL types:**
```sql
-- ✅ CORRECT
id BIGINT(20) UNSIGNED          -- Primary keys
user_id BIGINT(20) UNSIGNED     -- Foreign keys to wp_users
count INT(11) UNSIGNED           -- Counts, integers
slug VARCHAR(255)                -- Slugs, short strings
email VARCHAR(100)               -- Email addresses
ip_address VARCHAR(45)           -- IPv4 (15) or IPv6 (45)
description TEXT                 -- Long text
metadata LONGTEXT                -- JSON data
is_active TINYINT(1)            -- Boolean (0/1)
severity ENUM('low','medium','high','critical')  -- Fixed values
created_at DATETIME              -- Timestamps
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

-- ❌ WRONG
id INT                           -- Too small for primary key
is_active BOOLEAN                -- MySQL doesn't have BOOLEAN
created_at TIMESTAMP             -- Use DATETIME for consistency
```

---

## 6. Security Requirements

### 6.1 Security Checklist (ALL code must pass)

**Before committing ANY code:**

- [ ] All user inputs sanitized
- [ ] All outputs escaped
- [ ] Nonces verified on forms/AJAX
- [ ] Capability checks on admin functions
- [ ] SQL queries use $wpdb->prepare()
- [ ] File operations check permissions
- [ ] No eval() or exec() usage
- [ ] No base64_decode() of user input
- [ ] No serialize()/unserialize() of user data
- [ ] HTTPS enforced for sensitive operations
- [ ] Rate limiting on authentication
- [ ] CSRF tokens on state-changing operations

### 6.2 Forbidden Functions

**NEVER use these functions with user input:**
```php
// ❌ FORBIDDEN
eval( $user_input );
exec( $user_command );
system( $user_command );
passthru( $user_command );
shell_exec( $user_command );
create_function( $args, $code );
assert( $user_input );
preg_replace( '/pattern/e', $replacement );  // /e modifier
unserialize( $_POST['data'] );  // Use JSON instead

// ✅ SAFE ALTERNATIVES
json_decode( $user_input );     // For data structures
wp_safe_redirect( $url );       // For redirects
sanitize_*() functions           // For user input
```

---

## 7. File Organization

### 7.1 Directory Structure

```
enkypt-security/
├── enkypt-security.php                      # Main plugin file
├── uninstall.php                      # Uninstall cleanup
├── README.md                          # Developer documentation
├── package.json                       # npm dependencies
├── composer.json                      # PHP dependencies
├── phpcs.xml                          # PHP CodeSniffer config
├── .eslintrc.js                       # ESLint config
├── tsconfig.json                      # TypeScript config
├── vite.config.ts                     # Vite build config
│
├── includes/                          # PHP backend
│   ├── class-enkypt-core.php      # Main plugin class
│   ├── class-enkypt-activator.php # Activation logic
│   ├── class-enkypt-deactivator.php
│   │
│   ├── modules/                       # Feature modules
│   │   ├── class-enkypt-malware-scanner.php
│   │   ├── class-enkypt-waf.php
│   │   ├── class-enkypt-vulnerability-scanner.php
│   │   ├── class-enkypt-2fa.php
│   │   └── class-enkypt-country-blocker.php
│   │
│   ├── admin/                         # Admin functionality
│   │   ├── class-enkypt-admin.php
│   │   ├── class-enkypt-settings.php
│   │   └── class-enkypt-dashboard.php
│   │
│   ├── api/                           # REST API endpoints
│   │   ├── class-enkypt-api.php
│   │   └── endpoints/
│   │       ├── class-scan-endpoint.php
│   │       ├── class-threats-endpoint.php
│   │       └── class-settings-endpoint.php
│   │
│   ├── utils/                         # Utility classes
│   │   ├── class-enkypt-logger.php
│   │   ├── class-enkypt-file-handler.php
│   │   └── class-enkypt-crypto.php
│   │
│   └── license/                       # License management
│       └── class-enkypt-license-manager.php
│
├── admin/                             # Admin assets
│   ├── src/                           # React source (TypeScript)
│   │   ├── main.tsx                   # Entry point
│   │   ├── App.tsx                    # Root component
│   │   │
│   │   ├── components/                # Reusable components
│   │   │   ├── Button.tsx
│   │   │   ├── Card.tsx
│   │   │   ├── SecurityScoreCard.tsx
│   │   │   └── ThreatAlert.tsx
│   │   │
│   │   ├── pages/                     # Page components
│   │   │   ├── Dashboard.tsx
│   │   │   ├── Protection.tsx
│   │   │   ├── Reports.tsx
│   │   │   └── Settings.tsx
│   │   │
│   │   ├── stores/                    # Zustand stores
│   │   │   ├── securityStore.ts
│   │   │   ├── settingsStore.ts
│   │   │   └── userStore.ts
│   │   │
│   │   ├── api/                       # API client
│   │   │   ├── security.ts
│   │   │   ├── settings.ts
│   │   │   └── types.ts
│   │   │
│   │   ├── hooks/                     # Custom React hooks
│   │   │   ├── useSecurityScan.ts
│   │   │   └── useTheme.ts
│   │   │
│   │   └── styles/                    # CSS files
│   │       ├── globals.css
│   │       └── tailwind.css
│   │
│   └── dist/                          # Built assets (gitignored)
│       ├── dashboard.js
│       └── dashboard.css
│
├── languages/                         # Translation files
│   ├── enkypt.pot                  # Template
│   ├── enkypt-security-en_US.po
│   └── enkypt-security-en_US.mo
│
└── tests/                             # Test files
    ├── phpunit/                       # PHP unit tests
    │   ├── bootstrap.php
    │   └── test-malware-scanner.php
    │
    └── jest/                          # JS/React tests
        └── SecurityScoreCard.test.tsx
```

### 7.2 File Naming Conventions

```
✅ CORRECT:
class-enkypt-malware-scanner.php    # Classes
interface-scanner.php                   # Interfaces
trait-logging.php                       # Traits
SecurityScoreCard.tsx                   # React components
securityStore.ts                        # TypeScript files
enkypt-security-admin.css                     # CSS files

❌ WRONG:
malware_scanner.php                     # Use dashes, not underscores
MalwareScanner.php                      # No PascalCase for PHP
security-score-card.tsx                 # Use PascalCase for React
```

---

## 8. Documentation Standards

### 8.1 PHP DocBlocks

**Every class, method, function needs docblock:**
```php
/**
 * Malware Scanner Module
 *
 * Scans WordPress files for malicious code patterns using
 * signature-based detection and heuristic analysis.
 *
 * @package Enkypt Security
 * @subpackage Modules
 * @since 2.0.0
 */
class Enkypt Security_Malware_Scanner {
    
    /**
     * Malware signature patterns
     *
     * @var array<string, array> Associative array of pattern categories.
     * @since 2.0.0
     */
    private $signatures = array();
    
    /**
     * Scan files for malware
     *
     * Performs signature-based scanning on provided files,
     * optionally using deep heuristic analysis.
     *
     * @since 2.0.0
     *
     * @param array $files      Array of file paths to scan.
     * @param bool  $deep_scan  Optional. Enable heuristic analysis. Default false.
     * @return array|\WP_Error  Scan results or WP_Error on failure.
     *
     * @example
     * $scanner = new Enkypt Security_Malware_Scanner();
     * $results = $scanner->scan_files( ['/path/to/file.php'], true );
     * if ( ! is_wp_error( $results ) ) {
     *     foreach ( $results as $result ) {
     *         echo $result['file'] . ': ' . $result['status'];
     *     }
     * }
     */
    public function scan_files( array $files, bool $deep_scan = false ) {
        // Implementation
    }
}
```

### 8.2 Inline Comments

**When to comment:**
```php
// ✅ CORRECT - Comment WHY, not WHAT
// Prevent race condition when multiple scans run simultaneously
$lock = $this->acquire_scan_lock();

// WPScan API has rate limit of 25 requests/day on free tier
if ( $this->get_daily_request_count() >= 25 ) {
    return new WP_Error( 'rate_limit', __( 'API limit reached', 'enkypt-security' ) );
}

// ❌ WRONG - Comments that just repeat the code
// Set variable to true
$is_active = true;

// Loop through files
foreach ( $files as $file ) {
    // Scan the file
    $this->scan( $file );
}
```

### 8.3 README Files

**Every major module needs README.md:**
```markdown
# Malware Scanner Module

## Overview
Scans WordPress files for malicious code using signature-based detection.

## Features
- 500+ known malware patterns
- Heuristic analysis for zero-day threats
- Automatic quarantine of infected files
- Integration with WPScan vulnerability database

## Usage
```php
$scanner = new Enkypt Security_Malware_Scanner();
$results = $scanner->scan_files( $file_paths, $deep_scan = true );
```

## Architecture
- `class-enkypt-malware-scanner.php` - Main scanner class
- `signatures/` - Malware pattern database
- `quarantine/` - Isolated infected files

## Performance
- Scans ~100 files/second
- Chunked processing (100 files/request)
- Background processing via wp_cron

## Testing
```bash
phpunit tests/phpunit/test-malware-scanner.php
```
```

---

## 9. Testing Requirements

### 9.1 PHP Unit Tests (PHPUnit)

**Test structure:**
```php
<?php
/**
 * Malware Scanner Tests
 *
 * @package Enkypt Security
 * @subpackage Tests
 */

class Test_Enkypt Security_Malware_Scanner extends WP_UnitTestCase {
    
    /**
     * Scanner instance
     *
     * @var Enkypt Security_Malware_Scanner
     */
    private $scanner;
    
    /**
     * Set up test environment
     */
    public function setUp(): void {
        parent::setUp();
        $this->scanner = new Enkypt Security_Malware_Scanner();
    }
    
    /**
     * Test clean file detection
     *
     * @covers Enkypt Security_Malware_Scanner::scan_files
     */
    public function test_clean_file_passes_scan() {
        $clean_file = WP_CONTENT_DIR . '/uploads/clean-test.php';
        file_put_contents( $clean_file, '<?php echo "Hello World"; ?>' );
        
        $results = $this->scanner->scan_files( array( $clean_file ) );
        
        $this->assertFalse( is_wp_error( $results ) );
        $this->assertEquals( 'clean', $results[0]['status'] );
        
        // Cleanup
        unlink( $clean_file );
    }
    
    /**
     * Test malware detection
     *
     * @covers Enkypt Security_Malware_Scanner::scan_files
     */
    public function test_malware_is_detected() {
        $infected_file = WP_CONTENT_DIR . '/uploads/infected-test.php';
        file_put_contents( $infected_file, '<?php eval($_GET["code"]); ?>' );
        
        $results = $this->scanner->scan_files( array( $infected_file ) );
        
        $this->assertFalse( is_wp_error( $results ) );
        $this->assertEquals( 'infected', $results[0]['status'] );
        $this->assertNotEmpty( $results[0]['threats'] );
        
        // Cleanup
        unlink( $infected_file );
    }
    
    /**
     * Test error handling for non-existent file
     *
     * @covers Enkypt Security_Malware_Scanner::scan_files
     */
    public function test_nonexistent_file_returns_error() {
        $results = $this->scanner->scan_files( array( '/nonexistent/file.php' ) );
        
        $this->assertTrue( is_wp_error( $results ) );
        $this->assertEquals( 'file_not_found', $results->get_error_code() );
    }
}
```

### 9.2 React Component Tests (Jest + React Testing Library)

```typescript
// ✅ CORRECT - SecurityScoreCard.test.tsx
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { SecurityScoreCard } from './SecurityScoreCard';

describe('SecurityScoreCard', () => {
  test('renders score and grade correctly', () => {
    render(
      <SecurityScoreCard
        score={95}
        maxScore={100}
        grade="A"
      />
    );
    
    expect(screen.getByText('A')).toBeInTheDocument();
    expect(screen.getByText('95/100')).toBeInTheDocument();
  });
  
  test('calls onRefresh when refresh button clicked', async () => {
    const handleRefresh = jest.fn();
    const user = userEvent.setup();
    
    render(
      <SecurityScoreCard
        score={80}
        maxScore={100}
        grade="B"
        onRefresh={handleRefresh}
      />
    );
    
    const refreshButton = screen.getByLabelText('Refresh security score');
    await user.click(refreshButton);
    
    expect(handleRefresh).toHaveBeenCalledTimes(1);
  });
  
  test('displays correct color for grade F', () => {
    const { container } = render(
      <SecurityScoreCard
        score={40}
        maxScore={100}
        grade="F"
      />
    );
    
    const gradeElement = screen.getByText('F');
    expect(gradeElement).toHaveClass('text-red-500');
  });
});
```

---

## 10. Git Workflow

### 10.1 Branch Naming

```
✅ CORRECT:
main                           # Production-ready code
develop                        # Integration branch
feature/malware-scanner        # New features
feature/waf-rule-engine
bugfix/scan-timeout-issue      # Bug fixes
bugfix/react-state-update
hotfix/security-vulnerability  # Critical fixes
release/v2.0.0                 # Release branches

❌ WRONG:
master                         # Use 'main' instead
dev                            # Use 'develop' instead
john-feature                   # Use descriptive names
fix123                         # Include context
```

### 10.2 Commit Messages

**Follow Conventional Commits:**
```
✅ CORRECT:
feat(scanner): add heuristic malware detection
fix(waf): prevent SQL injection in rule parser
docs(readme): update installation instructions
refactor(license): improve validation performance
test(scanner): add unit tests for quarantine
chore(deps): update React to 18.3.1
perf(scanner): optimize file reading with streams
style(admin): fix Tailwind class ordering

❌ WRONG:
updated files
fix bug
changes
WIP
asdf
```

**Commit message structure:**
```
<type>(<scope>): <subject>

<body>

<footer>
```

**Example:**
```
feat(scanner): add real-time scanning capability

Implements WebSocket-based real-time file monitoring
that triggers automatic scans when files are modified.

- Added FileWatcher class with inotify integration
- Created WebSocket server for scan notifications
- Updated React dashboard with real-time alerts

Closes #123
```

### 10.3 Pull Request Template

```markdown
## Description
Brief description of changes

## Type of Change
- [ ] Bug fix
- [ ] New feature
- [ ] Breaking change
- [ ] Documentation update

## Testing
- [ ] Unit tests pass
- [ ] Manual testing completed
- [ ] No console errors
- [ ] Cross-browser tested

## Security Checklist
- [ ] Input sanitization implemented
- [ ] Output escaping implemented
- [ ] Nonce verification added
- [ ] Capability checks added
- [ ] SQL queries use prepare()

## Screenshots (if applicable)

## Related Issues
Closes #issue_number
```

---

## 11. Performance Standards

### 11.1 PHP Performance

**Benchmarks:**
```php
// ✅ Target performance metrics
- Single file scan: < 100ms
- 100 file batch: < 5 seconds
- Database query: < 50ms
- API response: < 200ms
- Page load (admin): < 1 second

// Monitoring
$start = microtime( true );
$this->perform_scan( $files );
$duration = microtime( true ) - $start;

if ( $duration > 5.0 ) {
    error_log( "Enkypt Security: Scan took {$duration}s (threshold: 5s)" );
}
```

**Optimization techniques:**
```php
// ✅ CORRECT - Batch processing
$files = array_chunk( $all_files, 100 );
foreach ( $files as $batch ) {
    $this->scan_batch( $batch );
    wp_cache_flush();  // Prevent memory bloat
}

// ✅ CORRECT - Caching
$cached = get_transient( 'enkypt_scan_results' );
if ( false === $cached ) {
    $cached = $this->perform_scan();
    set_transient( 'enkypt_scan_results', $cached, HOUR_IN_SECONDS );
}

// ✅ CORRECT - Lazy loading
public function get_signatures() {
    if ( null === $this->signatures ) {
        $this->signatures = $this->load_signatures();
    }
    return $this->signatures;
}

// ❌ WRONG - Loading everything upfront
public function __construct() {
    $this->signatures = $this->load_all_10000_signatures();  // Slow
}
```

### 11.2 React Performance

**Optimization checklist:**
```typescript
// ✅ CORRECT - Memoization
import React, { useMemo } from 'react';

export const ThreatList: React.FC<{ threats: Threat[] }> = ({ threats }) => {
  const criticalThreats = useMemo(
    () => threats.filter(t => t.severity === 'critical'),
    [threats]
  );
  
  return <>{/* Render critical threats */}</>;
};

// ✅ CORRECT - useCallback for event handlers
import React, { useCallback } from 'react';

export const ScanButton: React.FC = () => {
  const handleScan = useCallback(async () => {
    await triggerScan();
  }, []);
  
  return <button onClick={handleScan}>Scan</button>;
};

// ✅ CORRECT - Code splitting
const Reports = React.lazy(() => import('./pages/Reports'));

export const App: React.FC = () => (
  <React.Suspense fallback={<LoadingSpinner />}>
    <Reports />
  </React.Suspense>
);

// ❌ WRONG - Inline function creation
<button onClick={() => triggerScan()}>  // Recreated on every render
  Scan
</button>
```

---

## 12. Accessibility Requirements

### 12.1 ARIA Labels

```typescript
// ✅ CORRECT - Proper ARIA labels
<button
  onClick={handleScan}
  aria-label="Start security scan"
  aria-describedby="scan-description"
>
  <ScanIcon />
</button>

<p id="scan-description" className="sr-only">
  Scans all files for malware and vulnerabilities
</p>

// Interactive elements must have accessible names
<input
  type="text"
  id="scan-path"
  aria-label="Directory path to scan"
  aria-required="true"
/>

// ❌ WRONG - No accessible name
<button onClick={handleScan}>
  <ScanIcon />  {/* Screen reader can't describe this */}
</button>
```

### 12.2 Keyboard Navigation

```typescript
// ✅ CORRECT - Keyboard accessible
<div
  role="button"
  tabIndex={0}
  onClick={handleClick}
  onKeyDown={(e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      handleClick();
    }
  }}
>
  Action
</div>

// ✅ CORRECT - Focus management
const dialogRef = useRef<HTMLDivElement>(null);

useEffect(() => {
  if (isOpen) {
    dialogRef.current?.focus();
  }
}, [isOpen]);

<dialog ref={dialogRef} aria-modal="true">
  {/* Dialog content */}
</dialog>
```

### 12.3 Color Contrast

```css
/* ✅ CORRECT - WCAG AA compliant (4.5:1 minimum) */
.text-primary {
  color: #F9FAFB;  /* White text */
  background: #1A1F2E;  /* Dark background */
  /* Contrast ratio: 15.5:1 ✓ */
}

.button-primary {
  color: #FFFFFF;
  background: #0A84FF;
  /* Contrast ratio: 8.6:1 ✓ */
}

/* ❌ WRONG - Insufficient contrast */
.text-muted {
  color: #888888;
  background: #AAAAAA;
  /* Contrast ratio: 1.8:1 ✗ */
}
```

---

## 13. Security Hardening Requirements

### 13.1 WordPress Security Best Practices

**Enkypt Security must implement these security measures for itself:**

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Core;

/**
 * Security Hardening
 *
 * Implements WordPress security best practices
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_Security_Hardening {
    
    /**
     * Initialize security hardening
     *
     * @return void
     */
    public function init(): void {
        // Disable XML-RPC (unless specifically needed)
        add_filter( 'xmlrpc_enabled', '__return_false' );
        
        // Remove WordPress version from headers
        remove_action( 'wp_head', 'wp_generator' );
        remove_filter( 'wp_head', 'wp_generator' );
        add_filter( 'the_generator', '__return_empty_string' );
        
        // Disable file editing in WordPress admin
        $this->disable_file_editing();
        
        // Force HTTPS on admin pages
        $this->force_admin_ssl();
        
        // Add security headers
        add_action( 'send_headers', array( $this, 'add_security_headers' ) );
        
        // Secure session cookies
        add_action( 'init', array( $this, 'secure_session_cookies' ), 1 );
        
        // Remove sensitive information from REST API
        add_filter( 'rest_authentication_errors', array( $this, 'restrict_rest_api' ) );
    }
    
    /**
     * Disable file editing in WordPress admin
     *
     * @return void
     */
    private function disable_file_editing(): void {
        if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
            define( 'DISALLOW_FILE_EDIT', true );
        }
        
        if ( ! defined( 'DISALLOW_FILE_MODS' ) ) {
            // Only if user wants complete lockdown
            // define( 'DISALLOW_FILE_MODS', true );
        }
    }
    
    /**
     * Force HTTPS on admin pages
     *
     * @return void
     */
    private function force_admin_ssl(): void {
        if ( ! defined( 'FORCE_SSL_ADMIN' ) ) {
            define( 'FORCE_SSL_ADMIN', true );
        }
    }
    
    /**
     * Add security headers
     *
     * @return void
     */
    public function add_security_headers(): void {
        // Prevent MIME type sniffing
        header( 'X-Content-Type-Options: nosniff' );
        
        // Prevent clickjacking
        header( 'X-Frame-Options: SAMEORIGIN' );
        
        // XSS protection
        header( 'X-XSS-Protection: 1; mode=block' );
        
        // Referrer policy
        header( 'Referrer-Policy: strict-origin-when-cross-origin' );
        
        // Content Security Policy (adjust as needed)
        $csp = "default-src 'self'; "
             . "script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
             . "style-src 'self' 'unsafe-inline'; "
             . "img-src 'self' data: https:; "
             . "font-src 'self' data:; "
             . "connect-src 'self';";
        header( "Content-Security-Policy: $csp" );
        
        // Permissions Policy (formerly Feature-Policy)
        header( "Permissions-Policy: geolocation=(), microphone=(), camera=()" );
    }
    
    /**
     * Secure session cookies
     *
     * @return void
     */
    public function secure_session_cookies(): void {
        // Regenerate session ID on login
        if ( ! session_id() ) {
            session_start();
        }
        
        // Set secure cookie parameters
        $params = session_get_cookie_params();
        session_set_cookie_params(
            $params['lifetime'],
            $params['path'],
            $params['domain'],
            true,  // Secure (HTTPS only)
            true   // HTTPOnly (no JavaScript access)
        );
    }
    
    /**
     * Restrict REST API access
     *
     * @param WP_Error|null|bool $result Error if authentication failed.
     * @return WP_Error|null|bool
     */
    public function restrict_rest_api( $result ) {
        // Allow logged-in users
        if ( is_user_logged_in() ) {
            return $result;
        }
        
        // Allow public endpoints
        $allowed_routes = array(
            '/enkypt/v1/health',  // Public health check
        );
        
        $current_route = $_SERVER['REQUEST_URI'] ?? '';
        foreach ( $allowed_routes as $route ) {
            if ( strpos( $current_route, $route ) !== false ) {
                return $result;
            }
        }
        
        // Block all other unauthenticated requests
        return new \WP_Error(
            'rest_forbidden',
            __( 'Authentication required', 'enkypt-security' ),
            array( 'status' => 401 )
        );
    }
}
```

### 13.2 Rate Limiting

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Core;

/**
 * Rate Limiter
 *
 * Prevents abuse of API endpoints and license validation
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_Rate_Limiter {
    
    /**
     * Check if request should be rate limited
     *
     * @param string $key     Rate limit key (e.g., IP address, user ID).
     * @param int    $limit   Maximum requests allowed.
     * @param int    $window  Time window in seconds.
     * @return bool True if allowed, false if rate limited.
     */
    public function check_rate_limit( string $key, int $limit = 60, int $window = 3600 ): bool {
        $transient_key = 'enkypt_rate_limit_' . md5( $key );
        $current_count = (int) get_transient( $transient_key );
        
        if ( $current_count >= $limit ) {
            // Rate limit exceeded
            $this->log_rate_limit_exceeded( $key, $current_count, $limit );
            return false;
        }
        
        // Increment counter
        $new_count = $current_count + 1;
        set_transient( $transient_key, $new_count, $window );
        
        return true;
    }
    
    /**
     * Get client IP address
     *
     * @return string
     */
    public function get_client_ip(): string {
        $ip = '';
        
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return sanitize_text_field( $ip );
    }
    
    /**
     * Rate limit login attempts
     *
     * @param string $username Username attempting login.
     * @return bool True if allowed, false if rate limited.
     */
    public function check_login_rate_limit( string $username ): bool {
        $ip = $this->get_client_ip();
        $key = 'login_' . $username . '_' . $ip;
        
        // 5 attempts per 15 minutes
        return $this->check_rate_limit( $key, 5, 900 );
    }
    
    /**
     * Rate limit license validation
     *
     * @return bool True if allowed, false if rate limited.
     */
    public function check_license_rate_limit(): bool {
        $site_url = home_url();
        $key = 'license_validation_' . md5( $site_url );
        
        // 10 checks per hour (more than enough for normal use)
        return $this->check_rate_limit( $key, 10, 3600 );
    }
    
    /**
     * Log rate limit exceeded event
     *
     * @param string $key   Rate limit key.
     * @param int    $count Current count.
     * @param int    $limit Limit that was exceeded.
     * @return void
     */
    private function log_rate_limit_exceeded( string $key, int $count, int $limit ): void {
        error_log(
            sprintf(
                'Enkypt Security: Rate limit exceeded for %s (%d requests, limit: %d)',
                $key,
                $count,
                $limit
            )
        );
    }
}
```

### 13.3 Secure File Handling

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Utils;

/**
 * Secure File Handler
 *
 * Handles file operations with security checks
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_File_Handler {
    
    /**
     * Allowed file types for uploads
     *
     * @var array
     */
    private $allowed_types = array(
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
    );
    
    /**
     * Maximum file size (5MB)
     *
     * @var int
     */
    private $max_file_size = 5242880;
    
    /**
     * Validate uploaded file
     *
     * @param array $file $_FILES array element.
     * @return bool|WP_Error True if valid, WP_Error otherwise.
     */
    public function validate_upload( array $file ) {
        // Check for upload errors
        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            return new \WP_Error(
                'upload_error',
                __( 'File upload failed', 'enkypt-security' )
            );
        }
        
        // Check file size
        if ( $file['size'] > $this->max_file_size ) {
            return new \WP_Error(
                'file_too_large',
                sprintf(
                    /* translators: %s: maximum file size */
                    __( 'File exceeds maximum size of %s', 'enkypt-security' ),
                    size_format( $this->max_file_size )
                )
            );
        }
        
        // Check MIME type
        $finfo = finfo_open( FILEINFO_MIME_TYPE );
        $mime_type = finfo_file( $finfo, $file['tmp_name'] );
        finfo_close( $finfo );
        
        if ( ! in_array( $mime_type, $this->allowed_types, true ) ) {
            return new \WP_Error(
                'invalid_file_type',
                __( 'File type not allowed', 'enkypt-security' )
            );
        }
        
        // Check file extension matches MIME type
        $extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        $mime_to_ext = array(
            'image/jpeg' => array( 'jpg', 'jpeg' ),
            'image/png'  => array( 'png' ),
            'image/gif'  => array( 'gif' ),
            'application/pdf' => array( 'pdf' ),
        );
        
        if ( ! isset( $mime_to_ext[ $mime_type ] ) ||
             ! in_array( $extension, $mime_to_ext[ $mime_type ], true ) ) {
            return new \WP_Error(
                'extension_mismatch',
                __( 'File extension does not match content', 'enkypt-security' )
            );
        }
        
        return true;
    }
    
    /**
     * Sanitize file path
     *
     * @param string $path File path to sanitize.
     * @return string Sanitized path.
     */
    public function sanitize_path( string $path ): string {
        // Remove null bytes
        $path = str_replace( chr( 0 ), '', $path );
        
        // Normalize path separators
        $path = str_replace( '\\', '/', $path );
        
        // Remove multiple slashes
        $path = preg_replace( '|/+|', '/', $path );
        
        // Remove ../ directory traversal
        $path = preg_replace( '|/\.\./|', '/', $path );
        
        return $path;
    }
}
```

### 13.4 Password Security

```php
<?php
declare( strict_types=1 );

namespace Enkypt Security\Utils;

/**
 * Password Security
 *
 * Handles secure password hashing for 2FA backup codes
 *
 * @package Enkypt Security
 * @since 2.0.0
 */
class Enkypt Security_Password_Security {
    
    /**
     * Hash a password (for 2FA backup codes)
     *
     * @param string $password Plain text password.
     * @return string Hashed password.
     */
    public function hash_password( string $password ): string {
        return password_hash( $password, PASSWORD_ARGON2ID, array(
            'memory_cost' => 65536,
            'time_cost'   => 4,
            'threads'     => 2,
        ) );
    }
    
    /**
     * Verify a password
     *
     * @param string $password Plain text password.
     * @param string $hash     Hashed password.
     * @return bool True if password matches hash.
     */
    public function verify_password( string $password, string $hash ): bool {
        return password_verify( $password, $hash );
    }
    
    /**
     * Generate cryptographically secure random string
     *
     * @param int $length Length of string to generate.
     * @return string Random string.
     */
    public function generate_secure_random( int $length = 32 ): string {
        return bin2hex( random_bytes( $length / 2 ) );
    }
}
```

---

## 14. Checklist: Before Committing Code

Every commit must pass this checklist:

### PHP Code
- [ ] Follows WordPress Coding Standards
- [ ] All functions have docblocks
- [ ] Input sanitized with sanitize_*() functions
- [ ] Output escaped with esc_*() functions
- [ ] Nonces verified on forms/AJAX
- [ ] Capability checks on admin functions
- [ ] SQL queries use $wpdb->prepare()
- [ ] Strings wrapped in __() or _e()
- [ ] Error handling with WP_Error
- [ ] No PHP warnings/errors with WP_DEBUG

### JavaScript/React Code
- [ ] TypeScript types defined
- [ ] Components have proper props interfaces
- [ ] Accessibility attributes added (aria-*)
- [ ] Performance optimizations (useMemo, useCallback)
- [ ] No console.log() in production code
- [ ] API calls have error handling
- [ ] Loading states implemented

### CSS/Tailwind
- [ ] Uses design system colors
- [ ] Responsive (mobile/tablet/desktop)
- [ ] Color contrast WCAG AA compliant
- [ ] No hardcoded colors (use CSS variables)
- [ ] Follows component naming conventions

### Database
- [ ] Tables use dbDelta()
- [ ] Proper indexes on frequently queried columns
- [ ] Foreign keys use BIGINT(20) UNSIGNED
- [ ] Charset and collation set correctly

### Testing
- [ ] Unit tests written for new features
- [ ] Existing tests still pass
- [ ] Manual testing completed
- [ ] No breaking changes to API

### Documentation
- [ ] README.md updated if needed
- [ ] Inline comments explain WHY
- [ ] CHANGELOG.md entry added
- [ ] API documentation updated

### Security
- [ ] No sensitive data in logs
- [ ] No credentials in code
- [ ] File uploads validated
- [ ] Rate limiting on sensitive operations
- [ ] CSRF protection implemented

---

## 🎯 Enforcement

**These standards are MANDATORY, not optional.**

**Tools for enforcement:**
```bash
# PHP CodeSniffer (WordPress standards)
vendor/bin/phpcs --standard=WordPress includes/

# ESLint (JavaScript/TypeScript)
npm run lint

# TypeScript compiler
npm run type-check

# Prettier (code formatting)
npm run format

# Run all checks
npm run validate
```

**Pre-commit hook:**
```bash
#!/bin/bash
# .git/hooks/pre-commit

echo "Running validation checks..."

# PHP linting
vendor/bin/phpcs --standard=WordPress includes/
if [ $? -ne 0 ]; then
    echo "❌ PHP linting failed. Commit aborted."
    exit 1
fi

# TypeScript checks
npm run type-check
if [ $? -ne 0 ]; then
    echo "❌ TypeScript checks failed. Commit aborted."
    exit 1
fi

# ESLint
npm run lint
if [ $? -ne 0 ]; then
    echo "❌ ESLint failed. Commit aborted."
    exit 1
fi

echo "✅ All checks passed. Proceeding with commit."
exit 0
```

---

## 📚 Additional Resources

- **WordPress Coding Standards:** https://developer.wordpress.org/coding-standards/
- **React Best Practices:** https://react.dev/learn
- **TypeScript Handbook:** https://www.typescriptlang.org/docs/
- **Tailwind CSS:** https://tailwindcss.com/docs
- **WCAG Accessibility:** https://www.w3.org/WAI/WCAG21/quickref/
- **WordPress Plugin Handbook:** https://developer.wordpress.org/plugins/

---

**Last Updated:** February 14, 2026  
**Version:** 1.0  
**Maintained By:** Enkypt Security Development Team

This document is a living standard and will be updated as the project evolves.
