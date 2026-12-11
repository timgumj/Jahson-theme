import { defineConfig, devices } from '@playwright/test';
export default defineConfig({
	testDir: './tests/browser',
	timeout: 60000,
	fullyParallel: false,
	workers: 1,
	retries: process.env.CI ? 1 : 0,
	reporter: [['list'], ['html', { open: 'never' }]],
	use: { baseURL: process.env.JTS_BASE_URL || 'http://127.0.0.1:8088', trace: 'retain-on-failure' },
	projects: [
		{ name: 'firefox-desktop', use: { ...devices['Desktop Firefox'] } },
		{
			name: 'firefox-tablet',
			use: { ...devices['Desktop Firefox'], viewport: { width: 820, height: 1180 } },
		},
		{
			name: 'firefox-mobile',
			use: { ...devices['Desktop Firefox'], viewport: { width: 390, height: 844 } },
		},
	],
});
