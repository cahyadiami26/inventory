#!/usr/bin/env node
/**
 * Lint AST seluruh file PHP (tanpa butuh PHP CLI).
 * Pemakaian: node tests/lint.mjs [folder]
 * Butuh paket: npm install --no-save php-parser
 */
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
let Parser;
try {
  Parser = require('php-parser');
} catch (e) {
  console.error('Paket php-parser belum terpasang. Jalankan: npm install --no-save php-parser');
  process.exit(2);
}

const root = process.argv[2] || '.';
const engine = new Parser({ parser: { extractDoc: false, suppressErrors: false }, ast: { withPositions: true } });

function walk(dir, acc = []) {
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    if (['node_modules', '.git', 'vendor', 'storage'].includes(e.name)) continue;
    const p = path.join(dir, e.name);
    if (e.isDirectory()) walk(p, acc);
    else if (e.name.endsWith('.php') && !e.name.startsWith('.')) acc.push(p);
  }
  return acc;
}

let errors = 0, files = 0;
for (const f of walk(root)) {
  files++;
  try { engine.parseCode(fs.readFileSync(f, 'utf8'), f); }
  catch (e) { errors++; console.error('SYNTAX ERROR', f, '-', e.message); }
}
console.log(`Lint PHP: ${files} file diperiksa, ${errors} error.`);
process.exit(errors ? 1 : 0);
