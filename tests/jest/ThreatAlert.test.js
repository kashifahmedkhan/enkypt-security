const { ThreatAlert } = require('@/components/ThreatAlert');
const { collectText, collectClickables } = require('./helpers.reactTree');

describe('ThreatAlert', () => {
	const threat = {
		id: '1',
		file: '/var/www/html/wp-content/plugins/bad.php',
		type: 'backdoor',
		severity: 'critical',
		description: 'Suspicious payload',
		detected_at: '2026-02-20 00:00:00',
		status: 'infected',
	};

	test('renders delete action title and threat details', () => {
		const element = ThreatAlert({
			threat,
			action: 'delete',
			onConfirm: jest.fn(),
			onCancel: jest.fn(),
		});

		const text = collectText(element, []).join(' ');

		expect(element.props.title).toBe('Delete Threat');
		expect(text).toContain(threat.file);
		expect(text).toContain('CRITICAL');
		expect(text).toContain('cannot be undone');
	});

	test('wires cancel and confirm actions to the corresponding buttons', () => {
		const onConfirm = jest.fn();
		const onCancel = jest.fn();

		const element = ThreatAlert({
			threat,
			action: 'quarantine',
			onConfirm,
			onCancel,
		});

		const clickables = collectClickables(element, []);
		const cancelBtn = clickables.find((item) => item.label === 'Cancel');
		const confirmBtn = clickables.find((item) => item.label === 'Quarantine File');

		expect(cancelBtn).toBeDefined();
		expect(confirmBtn).toBeDefined();
		expect(cancelBtn.onClick).toBe(onCancel);
		expect(confirmBtn.onClick).toBe(onConfirm);
	});
});
