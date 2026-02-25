export interface ApiResponse<T> {
	success: boolean;
	data: T;
	message?: string;
}

export interface HealthCheck {
	name: string;
	score: number;
	max_score: number;
	status: 'pass' | 'fail' | 'warning' | 'skipped';
	message: string;
	action_url: string | null;
}

export interface HealthScore {
	score: number;
	grade: string;
	checks: HealthCheck[];
}

export interface Threat {
	id: string;
	file: string;
	type: string;
	severity: 'low' | 'medium' | 'high' | 'critical';
	description: string;
	detected_at: string;
	status: 'infected' | 'quarantined' | 'whitelisted' | 'deleted';
}

export interface ScanResult {
	scan_id: string;
	status: 'running' | 'complete' | 'failed';
	progress: number;
	current_file?: string;
	total_files?: number;
	scanned_files?: number;
}

export interface ScanState {
	scan_id: string;
	status: 'running' | 'complete' | 'failed';
	progress: number;
	current_file?: string;
	total_files: number;
	scanned_files: number;
	threats_found: number;
	scan_type: string;
	started_at: string;
	completed_at: string | null;
}

export interface ThreatsResponse {
	threats: Threat[];
	total: number;
	limit: number;
	offset: number;
}

export interface LatestScanSummary {
	scan_id: string;
	status: string;
	scanned_at: string;
	scanned_files: number;
	threats_found: number;
	scan_type: string;
}

export interface LogEntry {
	id: number;
	event_type: string;
	user_id: number;
	username: string;
	ip_address: string;
	description: string;
	severity: 'info' | 'warning' | 'critical';
	created_at: string;
}

export interface LogsResponse {
	logs: LogEntry[];
	total: number;
	limit: number;
	offset: number;
}

export interface LicenseData {
	tier: 'starter' | 'growth' | 'scale';
	status: 'active' | 'inactive' | 'expired';
	expires_at: string | null;
	activations: number;
	activation_limit: number;
}

export interface LicenseStatus {
	has_license: boolean;
	tier: 'starter' | 'growth' | 'scale';
	status: 'active' | 'inactive' | 'expired';
	key_masked: string;
	expires_at: string | null;
	activations: number;
	activation_limit: number;
}

export interface PluginSettings {
	plugin_version: string;
	setup_complete: boolean;
	license_key: string;
	license_tier: string;
	license_expires: string | null;
	malware_scan_enabled: boolean;
	malware_scan_schedule: string;
	waf_enabled: boolean;
	waf_mode: string;
	wpscan_api_key: string;
	country_blocking_enabled: boolean;
	country_blocking_mode: 'block' | 'allow';
	blocked_countries: string[];
	allowed_countries: string[];
	hardening_enabled: boolean;
	hardening_profile: 'baseline';
	hardening_disable_xmlrpc: boolean;
	hardening_hide_wp_version: boolean;
	hardening_block_user_enumeration: boolean;
	hardening_xmlrpc_policy: 'disabled' | 'allow_jetpack' | 'allowlist_only';
	hardening_enum_block_query_param: boolean;
	hardening_enum_block_author_archive: boolean;
	hardening_enum_rest_users_policy: 'hide_all' | 'hide_directory' | 'allow';
	hardening_exception_ip_allowlist: string[];
	hardening_exception_route_allowlist: string[];
	hardening_exception_plugin_allowlist: string[];
	hardening_exception_bypass_until: string;
	hardening_advanced_override: boolean;
	'2fa_enforcement': string;
	login_attempts_max: number;
	login_lockout_duration: number;
	login_2fa_enabled: boolean;
	file_check_schedule: string;
	activity_log_enabled: boolean;
	activity_log_retention: number;
	log_cleanup_schedule: string;
	debug_mode: boolean;
	reports_enabled: boolean;
	reports_schedule: string;
	reports_email: string;
	white_label_enabled: boolean;
	white_label_plugin_name: string;
	white_label_logo_url: string;
	white_label_support_email: string;
}

export interface WafLog {
	id: number;
	ip_address: string;
	attack_type: string;
	blocked_url: string;
	request_method: string;
	user_agent: string;
	rule_matched: string;
	severity: 'low' | 'medium' | 'high' | 'critical';
	created_at: string;
}

export interface WafStats {
	total_today: number;
	total_week: number;
	total_month: number;
	by_type: Record<string, number>;
	mode: 'block' | 'monitor';
	enabled: boolean;
}

export interface WafLogsResponse {
	logs: WafLog[];
	total: number;
	limit: number;
	offset: number;
}

export interface WafIpList {
	whitelist: string[];
	blacklist: string[];
}

export interface FileChange {
	file: string;
	type: 'modified' | 'added' | 'deleted';
}

export interface FileIntegrityResult {
	status: 'clean' | 'changed' | 'no_baseline' | 'not_checked';
	changed: FileChange[];
	last_check: string | null;
	total_monitored: number;
	baseline_set_at: string | null;
	baseline_file_count: number;
	baseline_wp_version: string | null;
}

export interface Vulnerability {
	id: number;
	plugin_slug: string;
	plugin_version: string;
	vulnerability_id: string;
	cve_id: string;
	severity: 'low' | 'medium' | 'high' | 'critical';
	description: string;
	fixed_in: string;
	detected_at: string;
	resolved_at: string | null;
	status: 'open' | 'patched' | 'ignored';
}

export interface VulnerabilitiesResponse {
	vulnerabilities: Vulnerability[];
	total: number;
	limit: number;
	offset: number;
}

export interface VulnerabilityScanStatus {
	last_scan: string | null;
	total_open: number;
	total_ignored: number;
	has_api_key: boolean;
}

export interface TwoFactorSetup {
	secret: string;
	provisioning_uri: string;
}

export interface TwoFactorStatus {
	enabled: boolean;
	has_setup_pending: boolean;
}

export interface BackupCodes {
	backup_codes: string[];
}

export interface Country {
	code: string;
	name: string;
}

export interface CountryBlockingConfig {
	enabled: boolean;
	mode: 'block' | 'allow';
	blocked_countries: string[];
	allowed_countries: string[];
	has_database: boolean;
	database_source?: 'uploads' | 'legacy' | 'missing';
	database_path?: string;
	expected_path?: string;
	stats: {
		total: number;
		by_country: Record<string, number>;
	};
	countries: Country[];
}

export interface ReportHealthCheck {
	name: string;
	status: string;
	message: string;
}

export interface SecurityReport {
	generated_at: string;
	site_url: string;
	site_name: string;
	wp_version: string;
	health: {
		score: number;
		grade: string;
		checks: ReportHealthCheck[];
	};
	malware: {
		total_active: number;
		quarantined: number;
		by_severity: Record<string, number>;
	};
	waf: {
		total_today: number;
		total_week: number;
		total_month: number;
		top_types: Record<string, number>;
	};
	vulnerabilities: {
		total_open: number;
		critical: number;
		high: number;
		recent: Array<{
			plugin_slug: string;
			severity: string;
			description: string;
			fixed_in: string;
		}>;
	};
	activity: Array<{
		event_type: string;
		ip_address: string;
		description: string;
		severity: string;
		created_at: string;
	}>;
}

export interface ReportSummary {
	generated_at: string;
	score: number;
	threats: number;
	waf_blocks: number;
	open_vulns: number;
}

export interface MultisiteSiteOverview {
	blog_id: number;
	name: string;
	url: string;
	health_score: number;
	health_grade: string;
	open_threats: number;
	open_vulnerabilities: number;
	waf_blocked_today: number;
	last_scan_status: string;
	last_scanned_at: string;
	scan_progress: number;
}

export interface MultisiteOverview {
	generated_at: string;
	license: {
		tier: 'starter' | 'growth' | 'scale';
		site_limit: number;
		within_limit: boolean;
		message: string;
	};
	totals: {
		sites: number;
		average_health_score: number;
		open_threats: number;
		open_vulnerabilities: number;
		waf_blocked_today: number;
	};
	sites: MultisiteSiteOverview[];
}

export interface MultisiteScanStart {
	blog_id: number;
	scan_id: string;
	status: string;
	progress: number;
	enqueued?: boolean;
	already_active?: boolean;
}

export interface MultisiteBulkScanResult {
	started: MultisiteScanStart[];
	total_sites: number;
	queued_sites?: number;
	already_active_sites?: number;
	runner?: {
		processed: number;
		remaining: number;
	};
}

export interface SettingsExportPayload {
	version: string;
	scope: 'site' | 'network';
	exported_at: string;
	settings: PluginSettings;
}

export interface CipherWizData {
	restRoot: string;
	apiUrl: string;
	nonce: string;
	pluginUrl: string;
	version: string;
	adminUrl: string;
	licenseTier: string;
	isMultisite: boolean;
	isNetwork: boolean;
	branding: {
		enabled: boolean;
		pluginName: string;
		logoUrl: string;
		supportEmail: string;
	};
	currentPage: string;
	user: {
		id: number;
		displayName: string;
		email: string;
	};
	l10n: Record<string, string>;
}

declare global {
	interface Window {
		cipherwizData: CipherWizData;
	}
}
