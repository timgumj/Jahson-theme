import js from '@eslint/js';
import globals from 'globals';
export default [
	{
		ignores: [
			'assets/**',
			'vendor/**',
			'node_modules/**',
			'dist/**',
			'playwright-report/**',
			'test-results/**',
		],
	},
	js.configs.recommended,
	{
		files: ['src/**/*.js'],
		languageOptions: {
			globals: {
				...globals.browser,
				wp: 'readonly',
				JTS_EDITOR: 'readonly',
				JTS_EVENTS_BLOCK: 'readonly',
				jQuery: 'readonly',
			},
		},
		rules: {
			'no-unused-vars': ['error', { argsIgnorePattern: '^_', caughtErrorsIgnorePattern: '^_' }],
		},
	},
	{
		files: ['tools/**/*.mjs', 'tests/**/*.mjs', '*.mjs'],
		languageOptions: { globals: { ...globals.node, ...globals.browser } },
	},
];
