import fs from 'node:fs/promises';
import path from 'node:path';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';
const require = createRequire(import.meta.url);
// Build-time dependency already shipped with the local translation tools; not required by PHP at runtime.
const sharp = require('./local-translation/node_modules/sharp');
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const sourceDir = path.join(root, 'public/assets');
const outputDir = path.join(sourceDir, 'optimized');
await fs.mkdir(outputDir, { recursive: true });
const jobs = [
  { source: 'weather-cloud-template.png', widths: [640], lossless: true },
  { source: 'mall-hero.jpg', widths: [640, 1280, 2111] },
  { source: 'mall-discovery-feature.jpg', widths: [480, 960] },
];
const manifest = { version: 1, quality: 94, images: [] };
for (const job of jobs) {
  const source = path.join(sourceDir, job.source);
  const original = await fs.readFile(source);
  const meta = await sharp(original).metadata();
  const stem = path.parse(job.source).name;
  const record = { source: job.source, sourceSha256: createHash('sha256').update(original).digest('hex'), originalBytes: original.length, originalWidth: meta.width, originalHeight: meta.height, variants: [] };
  for (const width of job.widths) {
    const file = `${stem}-${width}.webp`;
    const buffer = await sharp(original).resize({ width, withoutEnlargement: true }).webp({ quality: 94, alphaQuality: 100, effort: 6, lossless: !!job.lossless }).toBuffer();
    const output = await sharp(buffer).metadata();
    if (output.width !== width || Math.abs(output.width / output.height - meta.width / meta.height) > 0.02) throw Error('Unexpected image geometry: ' + file);
    await fs.writeFile(path.join(outputDir, file), buffer);
    record.variants.push({ file, width: output.width, height: output.height, bytes: buffer.length, sha256: createHash('sha256').update(buffer).digest('hex') });
  }
  manifest.images.push(record);
  console.log(JSON.stringify(record));
}
await fs.writeFile(path.join(outputDir, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
