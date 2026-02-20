const { useSecurityStore } = require('@/stores/securityStore');

describe('securityStore', () => {
	let initialState;

	beforeEach(() => {
		initialState = useSecurityStore.getState();
		useSecurityStore.setState(initialState, true);
	});

	test('startScan and completeScan update scan lifecycle state', () => {
		useSecurityStore.getState().startScan();
		let state = useSecurityStore.getState();
		expect(state.scanStatus.isScanning).toBe(true);
		expect(state.scanStatus.progress).toBe(0);

		useSecurityStore.getState().completeScan({
			score: 88,
			grade: 'B+',
			threats: [],
		});

		state = useSecurityStore.getState();
		expect(state.healthScore).toBe(88);
		expect(state.grade).toBe('B+');
		expect(state.scanStatus.isScanning).toBe(false);
		expect(state.scanStatus.progress).toBe(100);
		expect(typeof state.lastScanDate).toBe('string');
	});

	test('addThreat and removeThreat mutate threat collection correctly', () => {
		const threat = {
			id: 'threat-1',
			file: '/tmp/malware.php',
			type: 'backdoor',
			severity: 'high',
			description: 'Suspicious code',
			detected_at: '2026-02-20 00:00:00',
			status: 'infected',
		};

		useSecurityStore.getState().addThreat(threat);
		expect(useSecurityStore.getState().threats).toHaveLength(1);

		useSecurityStore.getState().removeThreat('threat-1');
		expect(useSecurityStore.getState().threats).toHaveLength(0);
	});

	test('setter actions update scalar and collection fields', () => {
		const checks = [
			{
				name: 'SSL Certificate',
				score: 10,
				max_score: 10,
				status: 'pass',
				message: 'ok',
				action_url: null,
			},
		];

		useSecurityStore.getState().setHealthScore(77, 'C+');
		useSecurityStore.getState().setHealthChecks(checks);
		useSecurityStore.getState().setLoadingHealthScore(true);
		useSecurityStore.getState().setThreats([]);
		useSecurityStore.getState().setLastScanDate('2026-02-20T00:00:00.000Z');
		useSecurityStore.getState().updateScanStatus({
			progress: 55,
			currentFile: '/tmp/test.php',
		});

		const state = useSecurityStore.getState();
		expect(state.healthScore).toBe(77);
		expect(state.grade).toBe('C+');
		expect(state.healthChecks).toHaveLength(1);
		expect(state.isLoadingHealthScore).toBe(true);
		expect(state.lastScanDate).toBe('2026-02-20T00:00:00.000Z');
		expect(state.scanStatus.progress).toBe(55);
		expect(state.scanStatus.currentFile).toBe('/tmp/test.php');
	});
});
