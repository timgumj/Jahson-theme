import { defineConfig, devices } from '@playwright/test';
export default defineConfig({
	testDir: './tests/editor',
	workers: 1,
	reporter: 'list',
	use: { ...devices['Desktop Firefox'] },
});
