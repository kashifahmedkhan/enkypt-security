import apiFetch from '@wordpress/api-fetch';
import type {
	ApiResponse,
	HealthScore,
	LatestScanSummary,
	ScanState,
	ThreatsResponse,
	PluginSettings,
	LogsResponse,
	LicenseData,
	LicenseStatus,
	FileIntegrityResult,
	WafStats,
	WafLogsResponse,
	WafIpList,
	VulnerabilitiesResponse,
	VulnerabilityScanStatus,
	TwoFactorSetup,
	TwoFactorStatus,
	BackupCodes,
	CountryBlockingConfig,
	SecurityReport,
	ReportSummary,
	MultisiteOverview,
	MultisiteBulkScanResult,
	SettingsExportPayload,
} from './types';

const BASE_PATH = '/cipherwiz/v1';
type SettingsScope = 'site' | 'network';

function decodeBase64(base64: string): string {
	const runtime = globalThis as {
		atob?: (value: string) => string;
		Buffer?: {
			from: (value: string, encoding: string) => { toString: (encoding: string) => string };
		};
	};

	if (typeof runtime.atob === 'function') {
		return runtime.atob(base64);
	}

	if (runtime.Buffer) {
		return runtime.Buffer.from(base64, 'base64').toString('binary');
	}

	throw new Error('Base64 decoding is not available in this environment.');
}

export async function getHealthScore(): Promise<ApiResponse<HealthScore>> {
	return apiFetch<ApiResponse<HealthScore>>({
		path: `${BASE_PATH}/health-score`,
		method: 'GET',
	});
}

export async function triggerScan(options: {
	deepScan?: boolean;
	scanType: 'quick' | 'full' | 'deep';
}): Promise<ApiResponse<ScanState>> {
	return apiFetch<ApiResponse<ScanState>>({
		path: `${BASE_PATH}/scan`,
		method: 'POST',
		data: {
			deep_scan: options.deepScan ?? false,
			scan_type: options.scanType,
		},
	});
}

export async function getScanProgress(
	scanId: string,
): Promise<ApiResponse<ScanState>> {
	return apiFetch<ApiResponse<ScanState>>({
		path: `${BASE_PATH}/scan/${scanId}/progress`,
		method: 'GET',
	});
}

export async function getLatestScanSummary(): Promise<
	ApiResponse<LatestScanSummary>
> {
	return apiFetch<ApiResponse<LatestScanSummary>>({
		path: `${BASE_PATH}/scan/latest`,
		method: 'GET',
	});
}

export async function getThreats(params: {
	limit: number;
	offset: number;
	status?: 'all' | 'infected' | 'quarantined' | 'whitelisted';
}): Promise<ApiResponse<ThreatsResponse>> {
	const query = new URLSearchParams({
		limit: params.limit.toString(),
		offset: params.offset.toString(),
	});
	if (params.status) {
		query.append('status', params.status);
	}

	return apiFetch<ApiResponse<ThreatsResponse>>({
		path: `${BASE_PATH}/threats?${query.toString()}`,
		method: 'GET',
	});
}

export async function quarantineFile(
	filePath: string,
	threatId: number,
): Promise<ApiResponse<{ quarantined: boolean; quarantine_path: string }>> {
	return apiFetch({
		path: `${BASE_PATH}/quarantine`,
		method: 'POST',
		data: { file_path: filePath, threat_id: threatId },
	});
}

export async function deleteThreat(
	id: number,
): Promise<ApiResponse<{ deleted: boolean }>> {
	return apiFetch({
		path: `${BASE_PATH}/threats/${id}`,
		method: 'DELETE',
	});
}

export async function clearOldThreats(): Promise<
	ApiResponse<{ deleted: number }>
> {
	return apiFetch({
		path: `${BASE_PATH}/threats/clear-old`,
		method: 'POST',
	});
}

export async function whitelistFile(
	filePath: string,
	threatId: number,
): Promise<ApiResponse<{ whitelisted: boolean }>> {
	return apiFetch({
		path: `${BASE_PATH}/threats/${threatId}/whitelist`,
		method: 'POST',
		data: { file_path: filePath },
	});
}

export async function getSettings(
	scope: SettingsScope = 'site',
): Promise<ApiResponse<PluginSettings>> {
	return apiFetch<ApiResponse<PluginSettings>>({
		path: `${BASE_PATH}/settings?scope=${scope}`,
		method: 'GET',
	});
}

export async function updateSettings(
	settings: Partial<PluginSettings>,
	scope: SettingsScope = 'site',
): Promise<ApiResponse<PluginSettings>> {
	return apiFetch<ApiResponse<PluginSettings>>({
		path: `${BASE_PATH}/settings?scope=${scope}`,
		method: 'POST',
		data: settings,
	});
}

export async function exportSettings(
	scope: SettingsScope = 'site',
): Promise<ApiResponse<SettingsExportPayload>> {
	return apiFetch<ApiResponse<SettingsExportPayload>>({
		path: `${BASE_PATH}/settings/export?scope=${scope}`,
		method: 'GET',
	});
}

export async function importSettings(
	settings: Partial<PluginSettings>,
	scope: SettingsScope = 'site',
): Promise<ApiResponse<PluginSettings>> {
	return apiFetch<ApiResponse<PluginSettings>>({
		path: `${BASE_PATH}/settings/import?scope=${scope}`,
		method: 'POST',
		data: { settings },
	});
}

export async function getLogs(params: {
	limit: number;
	offset: number;
	eventType?: string;
	severity?: string;
}): Promise<ApiResponse<LogsResponse>> {
	const query = new URLSearchParams({
		limit: params.limit.toString(),
		offset: params.offset.toString(),
	});

	if (params.eventType) {
		query.append('event_type', params.eventType);
	}

	if (params.severity) {
		query.append('severity', params.severity);
	}

	return apiFetch<ApiResponse<LogsResponse>>({
		path: `${BASE_PATH}/logs?${query.toString()}`,
		method: 'GET',
	});
}

export async function clearLogs(): Promise<ApiResponse<{ cleared: boolean }>> {
	return apiFetch({
		path: `${BASE_PATH}/logs/clear`,
		method: 'DELETE',
	});
}

export async function getFileIntegrity(): Promise<
	ApiResponse<FileIntegrityResult>
> {
	return apiFetch<ApiResponse<FileIntegrityResult>>({
		path: `${BASE_PATH}/file-integrity`,
		method: 'GET',
	});
}

export async function setFileIntegrityBaseline(): Promise<
	ApiResponse<{ file_count: number; set_at: string }>
> {
	return apiFetch({
		path: `${BASE_PATH}/file-integrity/baseline`,
		method: 'POST',
	});
}

export async function runFileIntegrityCheck(): Promise<
	ApiResponse<FileIntegrityResult>
> {
	return apiFetch<ApiResponse<FileIntegrityResult>>({
		path: `${BASE_PATH}/file-integrity/check`,
		method: 'POST',
	});
}

export async function activateLicense(
	licenseKey: string,
): Promise<ApiResponse<LicenseData>> {
	return apiFetch<ApiResponse<LicenseData>>({
		path: `${BASE_PATH}/license/activate`,
		method: 'POST',
		data: { license_key: licenseKey },
	});
}

export async function deactivateLicense(): Promise<
	ApiResponse<{ deactivated: boolean }>
> {
	return apiFetch({
		path: `${BASE_PATH}/license/deactivate`,
		method: 'POST',
	});
}

export async function getLicenseStatus(): Promise<ApiResponse<LicenseStatus>> {
	return apiFetch<ApiResponse<LicenseStatus>>({
		path: `${BASE_PATH}/license/status`,
		method: 'GET',
	});
}

export async function getWafStats(): Promise<ApiResponse<WafStats>> {
	return apiFetch<ApiResponse<WafStats>>({
		path: `${BASE_PATH}/waf/stats`,
		method: 'GET',
	});
}

export async function getWafLogs(params: {
	limit: number;
	offset: number;
	attackType?: string;
	severity?: string;
}): Promise<ApiResponse<WafLogsResponse>> {
	const query = new URLSearchParams({
		limit: params.limit.toString(),
		offset: params.offset.toString(),
	});
	if (params.attackType) query.append('attack_type', params.attackType);
	if (params.severity) query.append('severity', params.severity);

	return apiFetch<ApiResponse<WafLogsResponse>>({
		path: `${BASE_PATH}/waf/logs?${query.toString()}`,
		method: 'GET',
	});
}

export async function updateWafMode(
	mode: 'block' | 'monitor',
): Promise<ApiResponse<{ mode: string }>> {
	return apiFetch({
		path: `${BASE_PATH}/waf/mode`,
		method: 'POST',
		data: { mode },
	});
}

export async function toggleWaf(
	enabled: boolean,
): Promise<ApiResponse<{ enabled: boolean }>> {
	return apiFetch({
		path: `${BASE_PATH}/waf/toggle`,
		method: 'POST',
		data: { enabled },
	});
}

export async function getWafIpList(): Promise<ApiResponse<WafIpList>> {
	return apiFetch<ApiResponse<WafIpList>>({
		path: `${BASE_PATH}/waf/ip-list`,
		method: 'GET',
	});
}

export async function addWafIp(
	ip: string,
	list: 'whitelist' | 'blacklist',
): Promise<ApiResponse<{ added: boolean; ip: string; list: string }>> {
	return apiFetch({
		path: `${BASE_PATH}/waf/ip-list/add`,
		method: 'POST',
		data: { ip, list },
	});
}

export async function removeWafIp(
	ip: string,
	list: 'whitelist' | 'blacklist',
): Promise<ApiResponse<{ removed: boolean; ip: string; list: string }>> {
	return apiFetch({
		path: `${BASE_PATH}/waf/ip-list/remove`,
		method: 'POST',
		data: { ip, list },
	});
}

// ─── Vulnerability Scanner ────────────────────────────────────────────────────

export async function getVulnerabilities(params: {
	limit: number;
	offset: number;
	status?: string;
}): Promise<ApiResponse<VulnerabilitiesResponse>> {
	const query = new URLSearchParams({
		limit: params.limit.toString(),
		offset: params.offset.toString(),
	});
	if (params.status) query.append('status', params.status);

	return apiFetch<ApiResponse<VulnerabilitiesResponse>>({
		path: `${BASE_PATH}/vulnerabilities?${query.toString()}`,
		method: 'GET',
	});
}

export async function runVulnerabilityScan(): Promise<
	ApiResponse<{ scanned: number; found: number; error: string | null }>
> {
	return apiFetch({
		path: `${BASE_PATH}/vulnerabilities/scan`,
		method: 'POST',
	});
}

export async function getVulnerabilityScanStatus(): Promise<
	ApiResponse<VulnerabilityScanStatus>
> {
	return apiFetch<ApiResponse<VulnerabilityScanStatus>>({
		path: `${BASE_PATH}/vulnerabilities/status`,
		method: 'GET',
	});
}

export async function ignoreVulnerability(
	id: number,
): Promise<ApiResponse<{ ignored: boolean; id: number }>> {
	return apiFetch({
		path: `${BASE_PATH}/vulnerabilities/${id}/ignore`,
		method: 'POST',
	});
}

// ─── Two-Factor Authentication ────────────────────────────────────────────────

export async function getTwoFactorStatus(): Promise<
	ApiResponse<TwoFactorStatus>
> {
	return apiFetch<ApiResponse<TwoFactorStatus>>({
		path: `${BASE_PATH}/2fa/status`,
		method: 'GET',
	});
}

export async function setupTwoFactor(): Promise<ApiResponse<TwoFactorSetup>> {
	return apiFetch<ApiResponse<TwoFactorSetup>>({
		path: `${BASE_PATH}/2fa/setup`,
		method: 'POST',
	});
}

export async function confirmTwoFactor(
	code: string,
): Promise<ApiResponse<BackupCodes>> {
	return apiFetch<ApiResponse<BackupCodes>>({
		path: `${BASE_PATH}/2fa/confirm`,
		method: 'POST',
		data: { code },
	});
}

export async function disableTwoFactor(
	code: string,
): Promise<ApiResponse<{ disabled: boolean }>> {
	return apiFetch({
		path: `${BASE_PATH}/2fa/disable`,
		method: 'POST',
		data: { code },
	});
}

export async function regenerateBackupCodes(): Promise<
	ApiResponse<BackupCodes>
> {
	return apiFetch<ApiResponse<BackupCodes>>({
		path: `${BASE_PATH}/2fa/backup-codes`,
		method: 'POST',
	});
}

// ─── Country Blocking ─────────────────────────────────────────────────────────

export async function getCountryBlockingConfig(): Promise<
	ApiResponse<CountryBlockingConfig>
> {
	return apiFetch<ApiResponse<CountryBlockingConfig>>({
		path: `${BASE_PATH}/country-blocking`,
		method: 'GET',
	});
}

export async function updateCountryBlockingConfig(params: {
	enabled?: boolean;
	mode?: 'block' | 'allow';
	countries?: string[];
}): Promise<ApiResponse<CountryBlockingConfig>> {
	return apiFetch({
		path: `${BASE_PATH}/country-blocking`,
		method: 'POST',
		data: params,
	});
}

export async function uploadCountryBlockingDatabase(
	file: File,
): Promise<ApiResponse<CountryBlockingConfig>> {
	const formData = new FormData();
	formData.append('database', file);

	const payload = await apiFetch<ApiResponse<CountryBlockingConfig>>({
		path: `${BASE_PATH}/country-blocking/database`,
		method: 'POST',
		body: formData,
	});

	if (!payload.success) {
		throw new Error(payload?.message ?? 'Failed to upload GeoIP database.');
	}

	return payload;
}

// ─── Reports ──────────────────────────────────────────────────────────────────

export async function getLatestReport(): Promise<
	ApiResponse<SecurityReport | null>
> {
	return apiFetch<ApiResponse<SecurityReport | null>>({
		path: `${BASE_PATH}/reports/latest`,
		method: 'GET',
	});
}

export async function getReportHistory(): Promise<
	ApiResponse<ReportSummary[]>
> {
	return apiFetch<ApiResponse<ReportSummary[]>>({
		path: `${BASE_PATH}/reports/history`,
		method: 'GET',
	});
}

export async function generateReport(): Promise<ApiResponse<SecurityReport>> {
	return apiFetch<ApiResponse<SecurityReport>>({
		path: `${BASE_PATH}/reports/generate`,
		method: 'POST',
	});
}

export async function emailReport(
	to?: string,
): Promise<ApiResponse<{ sent: boolean }>> {
	return apiFetch({
		path: `${BASE_PATH}/reports/email`,
		method: 'POST',
		data: to ? { to } : {},
	});
}

export async function downloadLatestReportPdf(): Promise<Blob> {
	const res = await apiFetch<
		ApiResponse<{ filename: string; pdf_base64: string }>
	>({
		path: `${BASE_PATH}/reports/download`,
		method: 'GET',
	});

	if (!res.success || !res.data?.pdf_base64) {
		throw new Error('Invalid PDF response');
	}

	const binary = decodeBase64(res.data.pdf_base64);
	const bytes = new Uint8Array(binary.length);
	for (let i = 0; i < binary.length; i += 1) {
		bytes[i] = binary.charCodeAt(i);
	}

	return new Blob([bytes], { type: 'application/pdf' });
}

// ─── Multisite ───────────────────────────────────────────────────────────────

export async function getMultisiteOverview(): Promise<
	ApiResponse<MultisiteOverview>
> {
	return apiFetch<ApiResponse<MultisiteOverview>>({
		path: `${BASE_PATH}/multisite/overview`,
		method: 'GET',
	});
}

export async function bulkScanMultisite(
	siteIds: number[],
	scanType: 'quick' | 'full' | 'deep' = 'quick',
): Promise<ApiResponse<MultisiteBulkScanResult>> {
	const sanitizedSiteIds = siteIds
		.filter((siteId) => Number.isInteger(siteId) && siteId > 0)
		.map((siteId) => Number(siteId));

	if (sanitizedSiteIds.length === 0) {
		throw new Error('No valid site IDs were provided for multisite scan.');
	}

	return apiFetch<ApiResponse<MultisiteBulkScanResult>>({
		path: `${BASE_PATH}/multisite/bulk-scan`,
		method: 'POST',
		data: { site_ids: sanitizedSiteIds, scan_type: scanType },
	});
}
