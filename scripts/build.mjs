import { mkdir, copyFile, rm, readFile, appendFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { join } from 'node:path';
const files = ['index.html','robots.txt','sitemap.xml','_headers','assets/favicon.png','assets/favicon.ico','assets/apple-touch-icon.png','assets/social-card.png'];
const html = await readFile('index.html','utf8');
const headers = await readFile('_headers','utf8');
const scripts = [...html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)].filter(m => !/application\/ld\+json/i.test(m[1]));
for (const [, , source] of scripts) {
  execFileSync(process.execPath,['--check','--input-type=commonjs'],{input:source});
  const hash = createHash('sha256').update(source).digest('base64');
  if (!headers.includes(`'sha256-${hash}'`)) throw new Error('Missing CSP script hash: '+hash);
}
await rm('public',{recursive:true,force:true});
await mkdir('public/assets',{recursive:true});
for (const file of files) await copyFile(file,join('public',file));
if (process.env.ZUITZERO_PREVIEW === '1') await appendFile('public/_headers','\n/*\n  X-Robots-Tag: noindex\n');
console.log(`Static output: public/ (${files.length} files, ${scripts.length} scripts checked)`);
