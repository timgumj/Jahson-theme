"""Build an installable theme ZIP; development dependencies never ship."""
import argparse
import pathlib
import zipfile

root = pathlib.Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--with-local-font', action='store_true', help='Include the client-supplied licensed display font')
args = parser.parse_args()
output = root / 'dist' / 'jahson-scientist-1.3.1.zip'
output.parent.mkdir(exist_ok=True)
folders = ['assets', 'blocks', 'data', 'inc', 'template-parts', 'templates', 'woocommerce', 'licenses']
files = [*root.glob('*.php'), root / 'style.css', root / 'theme.json', root / 'screenshot.png', root / 'LICENSE', root / 'ASSETS.md', root / 'README.md']
for folder in folders:
    files.extend(p for p in (root / folder).rglob('*') if p.is_file())
with zipfile.ZipFile(output, 'w', zipfile.ZIP_DEFLATED) as archive:
    for file in sorted(set(files)):
        relative = file.relative_to(root)
        if 'local' in relative.parts and not args.with_local_font:
            continue
        archive.write(file, pathlib.PurePosixPath('jahson-scientist') / relative.as_posix())
print(output)
