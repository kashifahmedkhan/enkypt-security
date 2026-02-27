=== Enkypt Security ===
Contributors: kashifahmedkhan
Tags: security, malware scanner, firewall, waf, vulnerability scanner
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modern WordPress security plugin with health checks, hardening, file integrity, and premium protection modules.

== Description ==

Enkypt Security helps protect WordPress sites with a modern dashboard and layered protection controls.

Starter (Free) includes:

* Security health score with actionable checks
* Login protection and lockout controls
* One-click hardening baseline
* File integrity monitoring
* Activity logging

Growth adds:

* Malware scanning
* Web Application Firewall (WAF)
* Vulnerability scanning
* Country blocking
* Two-factor authentication (2FA)
* Security reports and premium operations tools

Scale adds:

* Multi-site support
* Multi-site dashboard and network visibility

Licensing and account management are handled through Freemius from inside the WordPress admin.

== Frequently Asked Questions ==

= How do I activate my paid plan? =

Go to `Enkypt Security > Account` to connect/manage your license and account. Use `Enkypt Security > Pricing` to upgrade plans.

= Does Enkypt Security work on multisite? =

Yes, on the Scale plan. Multi-site support and multi-site dashboard are Scale-only features.

= Does Enkypt Security send data to third parties? =

Only for explicitly enabled/used features.

1. Freemius (licensing, plan/account management, checkout):
Service URL: https://freemius.com
Data sent: site/admin/license metadata required for activation, plan validation, account and billing flows.

2. WPScan Vulnerability Database API (vulnerability intelligence):
Service URL: https://wpscan.com
Data sent: installed WordPress/plugin/theme version metadata needed to check known vulnerabilities.

== Screenshots ==

1. Security dashboard with health score and alerts.
2. One-Click Security Hardening.
3. File Integrity Monitoring.
4. Protection modules and upgrade prompts.
5. License/account management via Freemius Account and Pricing pages.
6. Multi-site overview (Scale plan).

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install via the WordPress plugin screen.
2. Activate the plugin through the `Plugins` screen in WordPress.
3. Open `Enkypt Security` in wp-admin.
4. Configure Starter features from Dashboard, Protection, Reports, and Settings.
5. To unlock paid features, open `Enkypt Security > Account` to connect/activate your paid plan.

== Changelog ==

= 1.0.0 =
* Initial public release candidate with free and paid security workflows, Freemius-powered licensing, and Scale-only multi-site support.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
