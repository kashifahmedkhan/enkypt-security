module.exports = {
	rootDir: '../..',
	testEnvironment: 'node',
	testMatch: ['<rootDir>/tests/jest/**/*.test.js'],
	moduleNameMapper: {
		'^@/(.*)$': '<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/$1',
		'^@wordpress/api-fetch$': '<rootDir>/tests/jest/mocks/apiFetch.js',
	},
	collectCoverageFrom: [
		'<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/components/SecurityScoreCard.js',
		'<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/components/ThreatAlert.js',
		'<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/stores/securityStore.js',
		'<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/api/client.js',
		'<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/utils/formatters.js',
		'<rootDir>/node_modules/.cache/cipherwiz-tests/admin/src/utils/validators.js',
	],
	coverageDirectory: '<rootDir>/node_modules/.cache/cipherwiz-coverage/jest',
};
