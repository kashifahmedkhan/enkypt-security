export const ROUTES = {
	DASHBOARD: 'enkypt-security',
	PROTECTION: 'enkypt-security-protection',
	REPORTS: 'enkypt-security-reports',
	SETTINGS: 'enkypt-security-settings',
	MULTISITE: 'enkypt-security-multisite',
	UPGRADE: 'enkypt-security-upgrade',
} as const;

export const SEVERITY_COLORS = {
	info: 'text-blue-400',
	low: 'text-blue-400',
	medium: 'text-yellow-400',
	warning: 'text-yellow-400',
	high: 'text-orange-400',
	critical: 'text-red-400',
} as const;

export const SEVERITY_BG_COLORS = {
	info: 'bg-blue-500/10 text-blue-400',
	low: 'bg-blue-500/10 text-blue-400',
	medium: 'bg-yellow-500/10 text-yellow-400',
	warning: 'bg-yellow-500/10 text-yellow-400',
	high: 'bg-orange-500/10 text-orange-400',
	critical: 'bg-red-500/10 text-red-400',
} as const;

export const GRADE_COLORS = {
	'A+': 'from-green-500 to-green-600',
	A: 'from-green-500 to-green-600',
	'A-': 'from-green-500 to-green-600',
	'B+': 'from-blue-500 to-blue-600',
	B: 'from-blue-500 to-blue-600',
	'B-': 'from-blue-500 to-blue-600',
	'C+': 'from-yellow-500 to-yellow-600',
	C: 'from-yellow-500 to-yellow-600',
	'C-': 'from-yellow-500 to-yellow-600',
	'D+': 'from-orange-500 to-orange-600',
	D: 'from-orange-500 to-orange-600',
	'D-': 'from-orange-500 to-orange-600',
	F: 'from-red-500 to-red-600',
} as const;

export const FREE_FEATURES = [
	'health_score',
	'basic_login_protection',
	'activity_log',
	'file_integrity',
] as const;

export const GROWTH_FEATURES = [
	...FREE_FEATURES,
	'hardening_advanced_policy',
	'malware_scanner',
	'waf',
	'vulnerability_scanner',
	'country_blocking',
	'2fa',
	'reports',
	'notifications',
	'scheduler',
	'data_management',
	'settings_export_import',
	'priority_support',
] as const;

export const SCALE_FEATURES = [
	...GROWTH_FEATURES,
	'white_label',
	'multisite_support',
	'multisite_dashboard',
] as const;
