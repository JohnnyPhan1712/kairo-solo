// Chuyển SVG sang PNG sắc nét (2x) bằng Playwright. Dùng: node tools/so-do/render_png.mjs <tệp.svg> [...]
import fs from 'node:fs';
import { chromium } from 'playwright';

const browser = await chromium.launch();
try {
  for (const svgPath of process.argv.slice(2)) {
    const svg = fs.readFileSync(svgPath, 'utf8');
    const w = Number(svg.match(/\bwidth="(\d+(?:\.\d+)?)"/)?.[1] ?? 2000);
    const h = Number(svg.match(/\bheight="(\d+(?:\.\d+)?)"/)?.[1] ?? 1200);
    const ctx = await browser.newContext({ viewport: { width: Math.ceil(w), height: Math.ceil(h) }, deviceScaleFactor: 2 });
    const page = await ctx.newPage();
    await page.setContent(`<!DOCTYPE html><html><body style="margin:0;background:#fff">${svg}</body></html>`);
    await page.locator('svg').first().screenshot({ path: svgPath.replace(/\.svg$/, '.png') });
    await ctx.close();
  }
} finally {
  await browser.close();
}
