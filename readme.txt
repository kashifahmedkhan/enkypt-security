=== CipherWiz ===
Contributors: cipherwiz
Tags: security, malware scanner, firewall, waf, vulnerability scanner
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced WordPress security platform with malware scanning, WAF, and vulnerability detection.

== Description ==

CipherWiz helps protect WordPress sites with a modern security dashboard and layered protection controls.

Core capabilities include:

* Security health score with actionable checks
* Malware scanning with quarantine workflow
* Web Application Firewall (WAF) monitoring and blocking modes
* Login protection and lockout controls
* File integrity monitoring
* Vulnerability scanner workflow
* Country blocking controls
* Security reports and activity logs
* Two-factor authentication (2FA)
* Multisite-aware security overview (tier dependent)

External services:

* Optional license validation requests to LemonSqueezy when a license key is activated.
* Optional vulnerability intelligence requests to WPScan when vulnerability scanning is enabled/configured.

The plugin does not obfuscate code and does not perform hidden telemetry collection.

== Frequently Asked Questions ==

= Does CipherWiz work on multisite? =

Yes. CipherWiz supports multisite-aware administration and reporting based on plan/tier features.

= Does CipherWiz send data to third parties? =

Only for explicitly enabled/used features:

* License validation (LemonSqueezy) when activating/deactivating a license key.
* Vulnerability scanner lookups (WPScan) when that scanner is run/configured.

= Can I use CipherWiz on localhost without a paid key? =

Yes. Developer test keys are supported via `wp-config.php` constants for local/dev workflows.

== Screenshots ==

1. Security dashboard with health score and alerts.
2. Malware scanner controls with progress and threat list.
3. WAF event log and protection mode controls.
4. Settings and hardening controls.
5. Reports and export workflow.
6. Multisite overview (when applicable).

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/cipherwiz` directory, or install via the WordPress plugin screen.
2. Activate the plugin through the `Plugins` screen in WordPress.
3. Open `CipherWiz` in the admin menu and configure your security settings.

== Changelog ==

= 1.0.0 =
* Initial public release candidate with core security dashboard, scanner, WAF, hardening, reporting, and multisite-aware workflows.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
