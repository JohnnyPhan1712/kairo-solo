// Render SVG Crow's Foot tổng thể (39 bảng) ra PNG sắc nét 2x bằng Playwright
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const ROOT = path.resolve(import.meta.dirname, '..', '..', '..');
const BASE = path.join(ROOT, 'docs', 'bao-cao', 'tai-nguyen', 'erd');

const TARGETS = [
  { rel: 'kairo-erd-crows-foot', scale: 2.0 },
];

const browser = await chromium.launch();
try {
  for (const item of TARGETS) {
    const svgPath = path.join(BASE, `${item.rel}.svg`);
    const pngPath = path.join(BASE, `${item.rel}.png`);
    const svgText = fs.readFileSync(svgPath, 'utf8');
    const width = Number(svgText.match(/\bwidth="(\d+)"/)?.[1] ?? 2400);
    const height = Number(svgText.match(/\bheight="(\d+)"/)?.[1] ?? 1600);

    const context = await browser.newContext({
      viewport: { width: Math.min(width, 16000), height: Math.min(height, 16000) },
      deviceScaleFactor: item.scale,
    });
    const page = await context.newPage();
    await page.setContent(
      `<!DOCTYPE html><html><body style="margin:0;padding:0;background:#fff;overflow:hidden">${svgText}</body></html>`,
      { waitUntil: 'load' }
    );
    await page.locator('svg').first().screenshot({ path: pngPath, type: 'png' });
    await context.close();
    const kb = Math.round(fs.statSync(pngPath).size / 1024);
    console.log(`Rendered ${item.rel}.png (${width}x${height} @ ${item.scale}x -> ${kb} KB)`);
  }
} finally {
  await browser.close();
}
