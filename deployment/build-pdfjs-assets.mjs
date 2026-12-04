import { cp, copyFile, mkdir, rm } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const packageRoot = path.join(root, 'node_modules', 'pdfjs-dist');
const output = path.join(root, 'public', 'assets', 'vendor', 'pdfjs');

await mkdir(output, { recursive: true });
await Promise.all([
  copyFile(path.join(packageRoot, 'build', 'pdf.min.mjs'), path.join(output, 'pdf.min.mjs')),
  copyFile(path.join(packageRoot, 'build', 'pdf.worker.min.mjs'), path.join(output, 'pdf.worker.min.mjs')),
  copyFile(path.join(packageRoot, 'LICENSE'), path.join(output, 'LICENSE')),
]);

for (const directory of ['cmaps', 'standard_fonts', 'wasm', 'iccs', 'image_decoders']) {
  const source = path.join(packageRoot, directory);
  const destination = path.join(output, directory);
  await rm(destination, { recursive: true, force: true });
  await cp(source, destination, { recursive: true });
}

console.log(`Copied PDF.js into ${path.relative(root, output).replaceAll(path.sep, '/')}`);
