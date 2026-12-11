import { readdir, mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { compile } from 'sass';
import { build } from 'esbuild';
const root = fileURLToPath(new URL('../', import.meta.url));
await mkdir(path.join(root, 'assets'), { recursive: true });
for (const file of await readdir(path.join(root, 'src/styles'))) {
	if (!file.endsWith('.scss') || file.startsWith('_')) continue;
	const result = compile(path.join(root, 'src/styles', file), {
		style: 'expanded',
		charset: false,
	});
	await writeFile(path.join(root, 'assets', file.replace(/\.scss$/, '.css')), result.css + '\n');
}
const scripts = (await readdir(path.join(root, 'src/scripts'))).filter((file) =>
	file.endsWith('.js'),
);
await build({
	entryPoints: scripts.map((file) => path.join(root, 'src/scripts', file)),
	outdir: path.join(root, 'assets'),
	bundle: true,
	minify: false,
	target: ['es2020'],
	format: 'iife',
	legalComments: 'eof',
});
console.log(`Built styles and ${scripts.length} JavaScript entry points.`);
