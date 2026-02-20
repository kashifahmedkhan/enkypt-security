jest.mock('framer-motion', () => ({
	motion: new Proxy(
		{},
		{
			get: () => 'div',
		},
	),
}));

jest.mock('@/stores/securityStore', () => ({
	useSecurityStore: jest.fn(),
}));

const { SecurityScoreCard } = require('@/components/SecurityScoreCard');
const { useSecurityStore } = require('@/stores/securityStore');
const { collectText } = require('./helpers.reactTree');

describe('SecurityScoreCard', () => {
	test('shows score details when a health score is present', () => {
		useSecurityStore.mockReturnValue({
			healthScore: 92,
			grade: 'A',
			isLoadingHealthScore: false,
			lastScanDate: null,
		});

		const element = SecurityScoreCard({ onRefresh: jest.fn() });
		const text = collectText(element, []).join(' ');
		const actionText = collectText(element.props.action, []).join(' ');

		expect(element.props.title).toBe('Security Health Score');
		expect(text).toContain('92');
		expect(text).toContain('Excellent');
		expect(actionText).toContain('Refresh');
	});

	test('shows empty-state call to action when no score is available', () => {
		useSecurityStore.mockReturnValue({
			healthScore: 0,
			grade: 'F',
			isLoadingHealthScore: false,
			lastScanDate: null,
		});

		const element = SecurityScoreCard({ onRefresh: jest.fn() });
		const text = collectText(element, []).join(' ');

		expect(text).toContain('Run Health Check');
		expect(text).toContain('security score across 10 criteria');
	});
});
