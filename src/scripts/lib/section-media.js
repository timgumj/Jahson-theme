/** Read and update media in existing section HTML without changing its block schema. */
function parse(markup) {
	const template = document.createElement('template');
	template.innerHTML = markup || '';
	return template;
}
function pathFor(node, root) {
	const path = [];
	while (node && node !== root) {
		path.unshift([...node.parentNode.children].indexOf(node));
		node = node.parentNode;
	}
	return path;
}
function backgroundURL(node) {
	const value = node.style.backgroundImage || node.style.background;
	return value.match(/url\(\s*["']?(.*?)["']?\s*\)/i)?.[1] || '';
}
export function sectionMedia(markup, assets = '') {
	const template = parse(markup),
		root = template.content,
		media = [];
	function add(node, kind, url, label) {
		media.push({ path: pathFor(node, root), kind, url, label });
	}
	for (const [index, img] of [...root.querySelectorAll('img')].entries()) {
		const background =
			img.matches('.hero-poster, .section-media') || img.parentElement?.matches('.hero-video');
		add(
			img,
			'image',
			img.getAttribute('src') || '',
			background
				? 'Section background image'
				: `Image ${index + 1}${img.alt ? ': ' + img.alt : ''}`,
		);
	}
	for (const video of root.querySelectorAll('video')) {
		add(
			video,
			'poster',
			video.getAttribute('poster') || '',
			'Video poster (image shown before playback)',
		);
	}
	const candidates = new Set(root.querySelectorAll('[style], .live-scene, .closing'));
	for (const node of candidates) {
		let url = backgroundURL(node);
		if (!url && node.matches('.live-scene, .closing') && !node.querySelector('.section-media')) {
			url = assets + (node.matches('.live-scene') ? 'feel-it.jpg' : 'stage-band.jpg');
		}
		if (url) add(node, 'background', url, 'Section background image');
	}
	return media;
}
export function replaceSectionMedia(markup, target, attachment) {
	const url = attachment?.url;

	try {
		if (!url || !['http:', 'https:'].includes(new URL(url, 'https://example.invalid').protocol))
			return markup;
	} catch {
		return markup;
	}

	const template = parse(markup);
	let node = template.content;
	for (const index of target.path) node = node?.children[index];
	if (!node) return markup;
	if (target.kind === 'image' && node.tagName === 'IMG') {
		// Refuse to overwrite a different image after a concurrent structural edit.
		if ((node.getAttribute('src') || '') !== target.url) return markup;
		node.setAttribute('src', url);
		node.setAttribute('alt', attachment.alt || '');
		node.removeAttribute('srcset');
		node.removeAttribute('sizes');
		if (node.parentElement?.tagName === 'PICTURE') {
			node.parentElement.querySelectorAll('source').forEach((source) => {
				source.setAttribute('srcset', url);
				source.removeAttribute('sizes');
				source.removeAttribute('type');
			});
		}
	} else if (target.kind === 'poster' && node.tagName === 'VIDEO') {
		node.setAttribute('poster', url);
	} else if (target.kind === 'background') {
		node.style.backgroundImage =
			'url("' + url.replaceAll('\\', '\\\\').replaceAll('"', '\\"') + '")';
	} else return markup;
	return template.innerHTML;
}
