import fs from 'node:fs';
import path from 'node:path';
import { gzipSync } from 'node:zlib';

const rootDir = process.cwd();
const bundlePath = path.join(rootDir, 'admin', 'dist', 'dashboard.js');
const maxKb = Number(process.env.CIPHERWIZ_MAX_BUNDLE_KB ?? 200);

if (!Number.isFinite(maxKb) || maxKb <= 0) {
	console.error('Invalid CIPHERWIZ_MAX_BUNDLE_KB value.');
	process.exit(1);
}

if (!fs.existsSync(bundlePath)) {
	console.error(`Bundle not found: ${bundlePath}`);
	console.error('Run `npm run build` before checking bundle size.');
	process.exit(1);
}

const source = fs.readFileSync(bundlePath);
const gzipSizeBytes = gzipSync(source).length;
const gzipSizeKb = gzipSizeBytes / 1024;

console.log(`Bundle gzip size: ${gzipSizeKb.toFixed(2)} KB (limit: ${maxKb} KB)`);

if (gzipSizeKb > maxKb) {
	console.error('Bundle size check failed.');
	process.exit(1);
}

console.log('Bundle size check passed.');
