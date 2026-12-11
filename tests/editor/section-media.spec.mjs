import { test, expect } from '@playwright/test';
import { readFile } from 'node:fs/promises';
test.beforeEach(async ({ page }) => {
	await page.setContent('<!doctype html><title>Section media regression</title>');
	const source = await readFile('src/scripts/lib/section-media.js', 'utf8');
	await page.addScriptTag({
		content:
			source.replaceAll('export function ', 'function ') +
			'\nwindow.mediaAPI={sectionMedia,replaceSectionMedia};',
	});
});
test('background images can be replaced without editing HTML or losing section content', async ({
	page,
}) => {
	const result = await page.evaluate(() => {
		const { sectionMedia, replaceSectionMedia } = window.mediaAPI;
		const markup =
			'<section class="live-scene"><img class="section-media" src="old.jpg" srcset="old-small.jpg 500w" sizes="50vw" alt=""><h2>FEEL IT.</h2><a href="/music/">Watch</a></section>';
		const targets = sectionMedia(markup, '/theme/assets/');
		const updated = replaceSectionMedia(markup, targets[0], {
			url: 'https://example.test/new.jpg',
			alt: 'New stage photograph',
		});
		const template = document.createElement('template');
		template.innerHTML = updated;
		return {
			targets,
			src: template.content.querySelector('img').src,
			srcset: template.content.querySelector('img').getAttribute('srcset'),
			alt: template.content.querySelector('img').alt,
			title: template.content.querySelector('h2').textContent,
			link: template.content.querySelector('a').getAttribute('href'),
		};
	});
	expect(result.targets).toHaveLength(1);
	expect(result.targets[0].label).toBe('Section background image');
	expect(result.src).toBe('https://example.test/new.jpg');
	expect(result.srcset).toBeNull();
	expect(result.alt).toBe('New stage photograph');
	expect(result.title).toBe('FEEL IT.');
	expect(result.link).toBe('/music/');
});
test('CSS-only backgrounds become a saved section override', async ({ page }) => {
	const result = await page.evaluate(() => {
		const { sectionMedia, replaceSectionMedia } = window.mediaAPI;
		const markup = '<section class="closing"><h2>STAY IN THE LOOP.</h2></section>';
		const targets = sectionMedia(markup, '/theme/assets/');
		const updated = replaceSectionMedia(markup, targets[0], {
			url: 'https://example.test/closing.jpg',
		});
		return { targets, updated, restored: sectionMedia(updated, '/theme/assets/') };
	});
	expect(result.targets[0].url).toBe('/theme/assets/stage-band.jpg');
	expect(result.updated).toContain('background-image:');
	expect(result.updated).toContain('STAY IN THE LOOP.');
	expect(result.restored[0].url).toBe('https://example.test/closing.jpg');
});
test('poster changes leave the live video source untouched', async ({ page }) => {
	const result = await page.evaluate(() => {
		const { sectionMedia, replaceSectionMedia } = window.mediaAPI;
		const markup =
			'<section><video poster="old.jpg" muted><source src="live.mp4" type="video/mp4"></video></section>';
		return replaceSectionMedia(markup, sectionMedia(markup)[0], {
			url: 'https://example.test/poster.jpg',
		});
	});
	expect(result).toContain('poster="https://example.test/poster.jpg"');
	expect(result).toContain('src="live.mp4"');
});
test('stale image selection and unsafe URLs do not overwrite content', async ({ page }) => {
	const result = await page.evaluate(() => {
		const { sectionMedia, replaceSectionMedia } = window.mediaAPI;
		const markup = '<section><img src="first.jpg"><p>Keep this.</p></section>';
		const target = sectionMedia(markup)[0];
		const changed = markup.replace('first.jpg', 'another.jpg');
		return [
			replaceSectionMedia(changed, target, { url: 'https://example.test/new.jpg' }) === changed,
			replaceSectionMedia(markup, target, { url: 'javascript:alert(1)' }) === markup,
			replaceSectionMedia(markup, target, { url: 'http://[' }) === markup,
		];
	});
	expect(result).toEqual([true, true, true]);
});
