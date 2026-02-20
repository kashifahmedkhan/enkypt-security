module.exports = {
	rootDir: '../..',
	testEnvironment: 'node',
	testMatch: ['<rootDir>/tests/jest/**/*.test.js'],
	moduleNameMapper: {
		'^@/(.*)$': '<rootDir>/tests/.compiled/admin/src/$1',
		'^@wordpress/api-fetch$': '<rootDir>/tests/jest/mocks/apiFetch.js',
	},
	collectCoverageFrom: [
		'<rootDir>/tests/.compiled/admin/src/components/SecurityScoreCard.js',
		'<rootDir>/tests/.compiled/admin/src/components/ThreatAlert.js',
		'<rootDir>/tests/.compiled/admin/src/stores/securityStore.js',
		'<rootDir>/tests/.compiled/admin/src/api/client.js',
		'<rootDir>/tests/.compiled/admin/src/utils/formatters.js',
		'<rootDir>/tests/.compiled/admin/src/utils/validators.js',
	],
	coverageDirectory: '<rootDir>/coverage/jest',
};
