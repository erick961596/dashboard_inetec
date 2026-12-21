// Copia la fuente Inter (variable) a ../assets/dist/fonts para no depender de CDNs.
import { mkdirSync, copyFileSync } from 'node:fs';
const src = 'node_modules/@fontsource-variable/inter/files/';
const out = '../assets/dist/fonts/';
mkdirSync(out, { recursive: true });
for (const f of ['inter-latin-wght-normal.woff2', 'inter-latin-ext-wght-normal.woff2']) copyFileSync(src + f, out + f);
console.log('fuentes copiadas');
