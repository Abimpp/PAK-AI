import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const repoRoot = path.resolve(__dirname, '..', '..', '..');
const sourceDir = path.join(repoRoot, 'gambar', 'source');
const outputDir = path.join(repoRoot, 'gambar');

const chromeCandidates = [
  process.env.CHROME_PATH,
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
].filter(Boolean);

const chromePath = chromeCandidates.find((p) => fs.existsSync(p));
if (!chromePath) {
  throw new Error('Tidak menemukan browser Chrome/Edge untuk merender diagram PNG.');
}

const diagrams = [
  { name: '01-arsitektur-sistem', width: 1200, height: 760, scale: 3 },
  { name: '02-user-agent-workflow', width: 1200, height: 860, scale: 3 },
  { name: '03-erd-18-tabel', width: 1200, height: 980, scale: 3 },
  { name: '04-flowchart-pos-qris-void', width: 1200, height: 1420, scale: 3 },
];

fs.mkdirSync(outputDir, { recursive: true });

for (const item of diagrams) {
  const htmlPath = path.join(sourceDir, `${item.name}.html`);
  const svgOutPath = path.join(outputDir, `${item.name}.svg`);
  const pngOutPath = path.join(outputDir, `${item.name}.png`);

  if (!fs.existsSync(htmlPath)) {
    throw new Error(`Berkas sumber tidak ditemukan: ${htmlPath}`);
  }

  const html = fs.readFileSync(htmlPath, 'utf8');
  const svgMatch = html.match(/<svg\b[^>]*id=["']diagram["'][\s\S]*?<\/svg>/i);
  if (!svgMatch) {
    throw new Error(`Elemen <svg id="diagram"> tidak ditemukan di ${htmlPath}`);
  }

  const standaloneSvg = `<?xml version="1.0" encoding="UTF-8"?>\n${svgMatch[0]}\n`;
  fs.writeFileSync(svgOutPath, standaloneSvg, 'utf8');

  const fileUrl = pathToFileURL(htmlPath).href;
  const winSize = `${item.width},${item.height}`;
  execFileSync(
    chromePath,
    [
      '--headless=new',
      '--disable-gpu',
      '--disable-dev-shm-usage',
      '--hide-scrollbars',
      '--no-sandbox',
      `--force-device-scale-factor=${item.scale}`,
      `--window-size=${winSize}`,
      '--default-background-color=ffffffff',
      `--screenshot=${pngOutPath}`,
      fileUrl,
    ],
    { stdio: 'pipe', timeout: 60000 }
  );

  const svgSize = fs.statSync(svgOutPath).size;
  const pngSize = fs.statSync(pngOutPath).size;
  console.log(
    `OK ${item.name} -> SVG ${(svgSize / 1024).toFixed(1)} KB, PNG ${(pngSize / 1024).toFixed(1)} KB (${item.width * item.scale}x${item.height * item.scale} px)`
  );
}
