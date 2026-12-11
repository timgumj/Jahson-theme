import test from 'node:test';
import assert from 'node:assert/strict';
import { releaseSceneState } from '../../src/scripts/lib/release-scene.js';
test('all catalog cards settle into a finite, visible grid on desktop and mobile', () => {
	for (const [w, h, mobile] of [
		[1440, 900, false],
		[390, 844, true],
	]) {
		const cards = releaseSceneState(1, w, h, mobile, 11);
		assert.equal(cards.length, 11);
		for (const card of cards) {
			assert.equal(card.opacity, 1);
			for (const key of ['x', 'y', 'w', 'h']) assert(Number.isFinite(card[key]));
			assert(card.x > 0 && card.x < w);
			assert(card.y > 0 && card.y < h);
			assert(card.w > 0);
		}
	}
});
test('an empty catalog produces no phantom animation cards', () => {
	assert.deepEqual(releaseSceneState(0.5, 1000, 800, false, 0), []);
});
