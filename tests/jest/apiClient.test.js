jest.mock('@wordpress/api-fetch');

const apiFetch = require('@wordpress/api-fetch');
const client = require('@/api/client');
const { Blob: NodeBlob } = require('buffer');

describe('api client', () => {
	beforeEach(() => {
		apiFetch.mockReset();
		global.Blob = NodeBlob;
		global.window = {
			atob: (value) => Buffer.from(value, 'base64').toString('binary'),
		};
	});

	test('getSettings sends expected scoped request', async () => {
		apiFetch.mockResolvedValue({ success: true, data: {} });

		await client.getSettings('network');

		expect(apiFetch).toHaveBeenCalledWith({
			path: '/cipherwiz/v1/settings?scope=network',
			method: 'GET',
		});
	});

	test('triggerScan sends scan_type and deep_scan payload', async () => {
		apiFetch.mockResolvedValue({ success: true, data: {} });

		await client.triggerScan({ scanType: 'deep', deepScan: true });

		expect(apiFetch).toHaveBeenCalledWith({
			path: '/cipherwiz/v1/scan',
			method: 'POST',
			data: {
				deep_scan: true,
				scan_type: 'deep',
			},
		});
	});

	test('downloadLatestReportPdf decodes base64 payload to a Blob', async () => {
		apiFetch.mockResolvedValue({
			success: true,
			data: {
				filename: 'report.pdf',
				pdf_base64: Buffer.from('PDF_CONTENT').toString('base64'),
			},
		});

		const blob = await client.downloadLatestReportPdf();

		expect(blob).toBeInstanceOf(Blob);
		expect(blob.type).toBe('application/pdf');
		expect(blob.size).toBeGreaterThan(0);
	});

	test('downloadLatestReportPdf throws when API payload is invalid', async () => {
		apiFetch.mockResolvedValue({ success: false, data: null });

		await expect(client.downloadLatestReportPdf()).rejects.toThrow(
			'Invalid PDF response',
		);
	});

	test('exposes expected request contracts for scan and threat endpoints', async () => {
		apiFetch.mockResolvedValue({ success: true, data: {} });

		await client.getHealthScore();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/health-score',
			method: 'GET',
		});

		await client.getScanProgress('scan-1');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/scan/scan-1/progress',
			method: 'GET',
		});

		await client.getLatestScanSummary();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/scan/latest',
			method: 'GET',
		});

		await client.getThreats({ limit: 20, offset: 0, status: 'infected' });
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/threats?limit=20&offset=0&status=infected',
			method: 'GET',
		});

		await client.quarantineFile('/tmp/infected.php', 5);
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/quarantine',
			method: 'POST',
			data: { file_path: '/tmp/infected.php', threat_id: 5 },
		});

		await client.deleteThreat(5);
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/threats/5',
			method: 'DELETE',
		});

		await client.clearOldThreats();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/threats/clear-old',
			method: 'POST',
		});

		await client.whitelistFile('/tmp/infected.php', 5);
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/threats/5/whitelist',
			method: 'POST',
			data: { file_path: '/tmp/infected.php' },
		});
	});

	test('exposes expected request contracts for settings, logs and license endpoints', async () => {
		apiFetch.mockResolvedValue({ success: true, data: {} });

		await client.updateSettings({ debug_mode: true }, 'network');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/settings?scope=network',
			method: 'POST',
			data: { debug_mode: true },
		});

		await client.exportSettings('network');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/settings/export?scope=network',
			method: 'GET',
		});

		await client.importSettings({ waf_mode: 'monitor' }, 'site');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/settings/import?scope=site',
			method: 'POST',
			data: { settings: { waf_mode: 'monitor' } },
		});

		await client.getLogs({ limit: 10, offset: 20, eventType: 'login_failed', severity: 'warning' });
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/logs?limit=10&offset=20&event_type=login_failed&severity=warning',
			method: 'GET',
		});

		await client.clearLogs();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/logs/clear',
			method: 'DELETE',
		});

		await client.getFileIntegrity();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/file-integrity',
			method: 'GET',
		});

		await client.setFileIntegrityBaseline();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/file-integrity/baseline',
			method: 'POST',
		});

		await client.runFileIntegrityCheck();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/file-integrity/check',
			method: 'POST',
		});

		await client.activateLicense('AAAA-BBBB-CCCC-DDDD');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/license/activate',
			method: 'POST',
			data: { license_key: 'AAAA-BBBB-CCCC-DDDD' },
		});

		await client.deactivateLicense();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/license/deactivate',
			method: 'POST',
		});

		await client.getLicenseStatus();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/license/status',
			method: 'GET',
		});
	});

	test('exposes expected request contracts for WAF, vulnerabilities and 2FA endpoints', async () => {
		apiFetch.mockResolvedValue({ success: true, data: {} });

		await client.getWafStats();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/stats',
			method: 'GET',
		});

		await client.getWafLogs({ limit: 10, offset: 0, attackType: 'xss', severity: 'high' });
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/logs?limit=10&offset=0&attack_type=xss&severity=high',
			method: 'GET',
		});

		await client.updateWafMode('monitor');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/mode',
			method: 'POST',
			data: { mode: 'monitor' },
		});

		await client.toggleWaf(true);
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/toggle',
			method: 'POST',
			data: { enabled: true },
		});

		await client.getWafIpList();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/ip-list',
			method: 'GET',
		});

		await client.addWafIp('203.0.113.2', 'blacklist');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/ip-list/add',
			method: 'POST',
			data: { ip: '203.0.113.2', list: 'blacklist' },
		});

		await client.removeWafIp('203.0.113.2', 'blacklist');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/waf/ip-list/remove',
			method: 'POST',
			data: { ip: '203.0.113.2', list: 'blacklist' },
		});

		await client.getVulnerabilities({ limit: 10, offset: 0, status: 'open' });
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/vulnerabilities?limit=10&offset=0&status=open',
			method: 'GET',
		});

		await client.runVulnerabilityScan();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/vulnerabilities/scan',
			method: 'POST',
		});

		await client.getVulnerabilityScanStatus();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/vulnerabilities/status',
			method: 'GET',
		});

		await client.ignoreVulnerability(12);
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/vulnerabilities/12/ignore',
			method: 'POST',
		});

		await client.getTwoFactorStatus();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/2fa/status',
			method: 'GET',
		});

		await client.setupTwoFactor();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/2fa/setup',
			method: 'POST',
		});

		await client.confirmTwoFactor('123456');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/2fa/confirm',
			method: 'POST',
			data: { code: '123456' },
		});

		await client.disableTwoFactor('123456');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/2fa/disable',
			method: 'POST',
			data: { code: '123456' },
		});

		await client.regenerateBackupCodes();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/2fa/backup-codes',
			method: 'POST',
		});
	});

	test('exposes expected request contracts for country, reports and multisite endpoints', async () => {
		apiFetch.mockResolvedValue({ success: true, data: {} });

		await client.getCountryBlockingConfig();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/country-blocking',
			method: 'GET',
		});

		await client.updateCountryBlockingConfig({ enabled: true, mode: 'block', countries: ['US'] });
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/country-blocking',
			method: 'POST',
			data: { enabled: true, mode: 'block', countries: ['US'] },
		});

		await client.getLatestReport();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/reports/latest',
			method: 'GET',
		});

		await client.getReportHistory();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/reports/history',
			method: 'GET',
		});

		await client.generateReport();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/reports/generate',
			method: 'POST',
		});

		await client.emailReport('ops@example.test');
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/reports/email',
			method: 'POST',
			data: { to: 'ops@example.test' },
		});

		await client.emailReport();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/reports/email',
			method: 'POST',
			data: {},
		});

		await client.getMultisiteOverview();
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/multisite/overview',
			method: 'GET',
		});

		await client.bulkScanMultisite([1, 2, 3]);
		expect(apiFetch).toHaveBeenLastCalledWith({
			path: '/cipherwiz/v1/multisite/bulk-scan',
			method: 'POST',
			data: { site_ids: [1, 2, 3], scan_type: 'quick' },
		});
	});
});
