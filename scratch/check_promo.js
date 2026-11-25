const { chromium } = require("playwright");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await page.goto("http://localhost:3000", { waitUntil: "networkidle" });
  await page.waitForTimeout(1000);
  const promoSection = page.locator("section:has-text('Summer Collection')");
  await promoSection.screenshot({ path: "scratch/promo_section_current.png" });
  await browser.close();
  console.log("Screenshot taken successfully with Chrome");
})();
