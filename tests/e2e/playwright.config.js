const { defineConfig } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: __dirname,
	timeout: 90 * 1000,
	expect: { timeout: 15 * 1000 },
	fullyParallel: false,
	workers: 1,
	retries: process.env.CI ? 1 : 0,
	reporter: [ [ 'list' ] ],
	use: {
		baseURL: process.env.E2E_BASE_URL || 'http://127.0.0.1:8080',
		headless: true,
		screenshot: 'only-on-failure',
		trace: 'retain-on-failure',
	},
} );
