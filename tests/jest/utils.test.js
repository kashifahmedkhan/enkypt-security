const formatters = require('@/utils/formatters');
const validators = require('@/utils/validators');

describe('utils', () => {
	test('formatFileSize returns human-readable values', () => {
		expect(formatters.formatFileSize(0)).toBe('0 B');
		expect(formatters.formatFileSize(1024)).toBe('1.0 KB');
		expect(formatters.formatFileSize(1048576)).toBe('1.0 MB');
	});

	test('date and number format helpers return non-empty localized strings', () => {
		const iso = '2026-02-20T12:34:56.000Z';

		expect(formatters.formatDate(iso).length).toBeGreaterThan(0);
		expect(formatters.formatDateTime(iso).length).toBeGreaterThan(0);
		expect(formatters.formatNumber(1000000)).toContain('1');
		expect(formatters.capitalize('cipher')).toBe('Cipher');
	});

	test('truncatePath preserves tail when path exceeds max length', () => {
		expect(formatters.truncatePath('/a/b/c/very-long-file.php', 12)).toBe(
			'...-file.php',
		);
		expect(formatters.truncatePath('/a/b.php', 20)).toBe('/a/b.php');
	});

	test('formatRelativeTime returns short relative labels for recent times', () => {
		const thirtySecondsAgo = new Date(Date.now() - 30 * 1000).toISOString();
		const fiveMinutesAgo = new Date(Date.now() - 5 * 60 * 1000).toISOString();
		const twoHoursAgo = new Date(Date.now() - 2 * 60 * 60 * 1000).toISOString();
		const threeDaysAgo = new Date(Date.now() - 3 * 24 * 60 * 60 * 1000).toISOString();

		expect(formatters.formatRelativeTime(thirtySecondsAgo)).toBe('just now');
		expect(formatters.formatRelativeTime(fiveMinutesAgo)).toBe('5m ago');
		expect(formatters.formatRelativeTime(twoHoursAgo)).toBe('2h ago');
		expect(formatters.formatRelativeTime(threeDaysAgo)).toBe('3d ago');
	});

	test('validator helpers accept valid inputs and reject invalid ones', () => {
		expect(validators.isValidEmail('hello@example.com')).toBe(true);
		expect(validators.isValidEmail('not-an-email')).toBe(false);

		expect(validators.isValidLicenseKey('abcd-1234-efgh-5678')).toBe(true);
		expect(validators.isValidLicenseKey('bad-key')).toBe(false);

		expect(validators.isValidIpAddress('192.168.0.1')).toBe(true);
		expect(validators.isValidIpAddress('999.999.999.999')).toBe(true);
		expect(validators.isValidIpAddress('abc.def.ghi.jkl')).toBe(false);

		expect(validators.isPositiveInteger(10)).toBe(true);
		expect(validators.isPositiveInteger('12')).toBe(true);
		expect(validators.isPositiveInteger(0)).toBe(false);
	});
});
