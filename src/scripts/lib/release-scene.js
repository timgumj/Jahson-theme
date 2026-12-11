export function releaseSceneState(progress, width, height, mobile, count = 4) {
	const clamp = (x) => Math.max(0, Math.min(1, x));
	const smooth = (x) => {
		x = clamp(x);
		return x * x * (3 - 2 * x);
	};
	const lerp = (a, b, t) => a + (b - a) * t;
	const cols = mobile ? 3 : 4,
		rows = Math.ceil(count / cols),
		size = mobile ? Math.min(width * 0.26, height * 0.15) : Math.min(width * 0.19, height * 0.21);
	const pull = smooth((progress - 0.3) / 0.43);
	return Array.from({ length: count }, (_, i) => {
		const col = i % cols,
			row = Math.floor(i / cols),
			x = mobile ? (col + 0.5) / cols : 0.14 + col * 0.24,
			y = 0.18 + (row / Math.max(1, rows - 1)) * 0.6;
		const reveal = smooth((progress - (0.35 + i * 0.012)) / 0.25);
		return i === 0
			? {
					x: lerp(width * 0.5, width * x, pull),
					y: lerp(height * 0.5, height * y, pull),
					w: lerp(width, size, pull),
					h: lerp(height, size, pull),
					opacity: smooth((progress - 0.17) / 0.09),
				}
			: {
					x: lerp(width * (i % 2 ? 1.22 : -0.22), width * x, reveal),
					y: lerp(height * (i % 2 ? 0.85 : 0.1), height * y, reveal),
					w: size * lerp(0.65, 1, reveal),
					h: size * lerp(0.65, 1, reveal),
					opacity: reveal,
				};
	});
}
