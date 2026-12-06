const { defineConfig } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: 'tests/e2e',
	fullyParallel: true,
	forbidOnly: Boolean( process.env.CI ),
	retries: process.env.CI ? 1 : 0,
	reporter: 'list',
	use: {
		baseURL: process.env.WP_BASE_URL || 'http://yatchly-wp.test',
		trace: 'on-first-retry',
	},
	expect: {
		toHaveScreenshot: {
			maxDiffPixelRatio: 0.02,
		},
	},
	projects: [
		{
			name: 'chromium',
			use: { browserName: 'chromium' },
		},
	],
} );
