=== CipherWiz ===
Contributors: kashifahmedkhan
Tags: security, malware scanner, firewall, waf, vulnerability scanner
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

All-in-one WordPress security: malware scanner, firewall, login protection, 2FA, and vulnerability detection — completely free.

== Description ==

Every day thousands of WordPress sites are compromised through outdated plugins, weak passwords, and unpatched vulnerabilities. Most site owners only find out after the damage is done.

CipherWiz gives you a complete security command centre right inside your WordPress dashboard. Monitor threats, harden your defences, and respond to incidents — all from a single, modern interface. Every feature is included for free, with no premium tiers or upsells.

= Detect =

* **Security Health Score** — Get an at-a-glance rating of your site's security posture with actionable recommendations to improve it.
* **Vulnerability Scanner** — Automatically check your plugins and themes against the WPScan vulnerability database so you can patch before attackers strike.
* **File Integrity Monitoring** — Know immediately when core WordPress files are modified, added, or deleted unexpectedly.

= Protect =

* **Web Application Firewall (WAF)** — Block malicious requests with configurable monitoring and blocking modes, including real-time traffic analysis.
* **Login Protection** — Stop brute-force attacks with intelligent lockout controls, failed-login tracking, and account protection policies.
* **Two-Factor Authentication (2FA)** — Add a second layer of defence to admin accounts with TOTP-based two-factor authentication.
* **Security Hardening** — One-click baseline hardening plus advanced policy controls: disable XML-RPC, hide WordPress version, block user enumeration, and more.
* **Country Blocking** — Restrict access from high-risk regions using GeoIP lookup to reduce your attack surface.

= Monitor =

* **Activity Logs** — Track every security-relevant event on your site with detailed, filterable logs and configurable retention.
* **Security Reports** — Receive scheduled email summaries of your site's security status so nothing slips through the cracks.

= Respond =

* **Malware Scanner** — Scan your entire WordPress installation for malicious code with a quarantine workflow to isolate and review threats safely.
* **Multisite Overview** — Manage security across your entire multisite network from a single dashboard.

= Why CipherWiz? =

* **Truly free** — Every feature is included. No premium tiers, no feature gates, no upsells.
* **All-in-one** — 10+ security modules replace multiple single-purpose plugins.
* **Modern interface** — A clean, React-powered dashboard that makes security management intuitive.
* **Zero configuration** — Activate the plugin and your site is already more secure. Fine-tune settings when you are ready.
* **Lightweight** — Designed with performance in mind so your site stays fast while staying protected.

== Frequently Asked Questions ==

= Does CipherWiz slow down my site? =

No. CipherWiz is designed to be lightweight. Security checks and scans run on optimised background schedules, and the WAF adds negligible overhead to page loads.

= Does CipherWiz work on multisite? =

Yes. CipherWiz includes a multisite-aware dashboard that lets you monitor and manage security across your entire network from the network admin.

= What data does CipherWiz send to external services? =

CipherWiz contacts external services only for features you explicitly enable:

* **WPScan Vulnerability Database** — When the vulnerability scanner is run, plugin and theme identifiers are sent to the WPScan API (https://wpscan.com/) to check for known vulnerabilities. No personal data is transmitted.
* **MaxMind GeoIP2** — When country blocking is enabled, visitor IP addresses are resolved to countries using a local GeoIP2 database file provided by MaxMind (https://www.maxmind.com/). The lookup is performed locally; no visitor data is sent to MaxMind servers at runtime.

No other data is sent to any third-party service.

= Do I need to configure anything after installation? =

CipherWiz works out of the box with sensible defaults. After activation, visit the CipherWiz dashboard to review your Security Health Score and enable additional modules like the malware scanner or WAF as needed.

= Is CipherWiz really free? =

Yes. CipherWiz is 100% free and open source under the GPLv2 license. There are no premium plans, no feature restrictions, and no upsell prompts.

= How is CipherWiz different? =

CipherWiz is a modern, all-in-one security plugin built from the ground up with a clean React-based interface. All features are free — there is no freemium model. It covers the whole ground (firewall, scanner, hardening, 2FA) while adding features like a security health score, file integrity monitoring, and country blocking at no cost.

= Can I use CipherWiz alongside other security plugins? =

While CipherWiz is designed to be a complete security solution, it can coexist with other plugins. However, running two firewalls or two login-protection systems simultaneously may cause conflicts. We recommend disabling overlapping features in one plugin if you choose to run both.

== Screenshots ==

1. Security dashboard with health score and alerts.
2. One-Click Security Hardening.
3. File Integrity Monitoring.
4. Security Features, Login Protection, and Notifications.
5. Multisite overview (when applicable).
6. Scheduler and Data Management.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install directly from the WordPress plugin screen by searching for "CipherWiz".
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **CipherWiz** in the admin menu to view your Security Health Score.
4. Enable additional modules (malware scanner, WAF, 2FA, country blocking) as needed from the dashboard.

== Changelog ==

= 1.0.0 =
* Initial public release with core security dashboard, scanner, WAF, hardening, reporting, and multisite-aware workflows.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
