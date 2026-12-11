import { test, expect } from '@playwright/test';
import path from 'node:path';
test.beforeEach(async ({ page }) => {
	await page.route('**/*', (route) => {
		const url = new URL(route.request().url());
		return ['127.0.0.1', 'localhost'].includes(url.hostname) ||
			['data:', 'blob:'].includes(url.protocol)
			? route.continue()
			: route.abort();
	});
});
test('menu traps focus, closes with Escape, and restores the trigger', async ({ page }) => {
	await page.goto('/', { waitUntil: 'domcontentloaded' });
	const trigger = page.locator('.menu-toggle');
	await trigger.click();
	await expect(trigger).toHaveAttribute('aria-expanded', 'true');
	await expect(page.locator('.menu-close')).toBeFocused();
	await page.locator('#menu a').first().focus();
	await page.keyboard.press('Shift+Tab');
	await expect(page.locator('#menu a').last()).toBeFocused();
	await page.keyboard.press('Escape');
	await expect(trigger).toBeFocused();
	await expect(trigger).toHaveAttribute('aria-expanded', 'false');
});
test('product prose is one full-width flow with an unbroken price', async ({ page }) => {
	await page.goto('/?post_type=product&name=description-regression-fixture', {
		waitUntil: 'domcontentloaded',
	});
	const prose = page.locator('.jts-product-description');
	await expect(prose).toBeVisible();
	const metrics = await prose.evaluate((el) => {
		const p = el.querySelector('p');
		const s = getComputedStyle(p);
		const box = el.getBoundingClientRect();
		const rect = p.getBoundingClientRect();
		return {
			display: s.display,
			columns: s.columnCount,
			overflow: el.scrollWidth > el.clientWidth + 2,
			width: rect.width / containerWidth(el),
			boxWidth: box.width,
		};
		function containerWidth(node) {
			return (
				node.clientWidth -
				parseFloat(getComputedStyle(node).paddingLeft) -
				parseFloat(getComputedStyle(node).paddingRight)
			);
		}
	});
	expect(metrics.display).toBe('block');
	expect(metrics.columns).toBe('auto');
	expect(metrics.overflow).toBe(false);
	expect(metrics.width).toBeGreaterThan(0.94);
	const price = page.locator('.summary .price .woocommerce-Price-amount').first();
	await expect(price).toBeVisible();
	const alignment = await price.evaluate((el) => {
		const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
		let currency, number, node;
		while ((node = walker.nextNode())) {
			const sign = node.textContent.indexOf('€');
			const digit = node.textContent.search(/\d/);
			for (const [offset, kind] of [
				[sign, 'currency'],
				[digit, 'number'],
			]) {
				if (offset < 0) continue;
				const range = document.createRange();
				range.setStart(node, offset);
				range.setEnd(node, offset + 1);
				if (kind === 'currency') currency = range.getBoundingClientRect().top;
				else if (number === undefined) number = range.getBoundingClientRect().top;
			}
		}
		return { currency, number };
	});
	expect(Number.isFinite(alignment.currency)).toBe(true);
	expect(Number.isFinite(alignment.number)).toBe(true);
	expect(Math.abs(alignment.currency - alignment.number)).toBeLessThan(2);
});
test('reduced motion keeps release links available to keyboard users', async ({ page }) => {
	await page.emulateMedia({ reducedMotion: 'reduce' });
	await page.goto('/', { waitUntil: 'domcontentloaded' });
	const cards = page.locator('.release-card');
	expect(await cards.count()).toBeGreaterThan(0);
	for (const card of await cards.all()) await expect(card).toHaveAttribute('tabindex', '0');
});
test('navigation has no serious or critical axe violations', async ({ page }) => {
	await page.goto('/', { waitUntil: 'domcontentloaded' });
	await page.locator('.menu-toggle').click();
	await page.addScriptTag({ path: path.resolve('node_modules/axe-core/axe.min.js') });
	const violations = await page.evaluate(async () =>
		(await window.axe.run('#menu')).violations.filter((v) =>
			['serious', 'critical'].includes(v.impact),
		),
	);
	expect(violations).toEqual([]);
});

test('add-to-basket feedback stays below the fixed header', async ({ page }) => {
	await page.goto('/?post_type=product&name=description-regression-fixture', {
		waitUntil: 'domcontentloaded',
	});
	await page.locator('button.single_add_to_cart_button').click();
	const notice = page.locator('.woocommerce-message').first();
	await expect(notice).toBeVisible();
	const header = await page.locator('.unified-header').boundingBox();
	const box = await notice.boundingBox();
	expect(box.y).toBeGreaterThanOrEqual(header.y + header.height + 8);
	await expect(notice.locator('a')).toBeVisible();
});
test('the display font loads as a webfont', async ({ page }) => {
	await page.goto('/', { waitUntil: 'domcontentloaded' });
	const faces = await page.evaluate(async () =>
		(await document.fonts.load('900 80px "GT CB"')).map((face) => face.status),
	);
	expect(faces).toEqual(['loaded']);
});
