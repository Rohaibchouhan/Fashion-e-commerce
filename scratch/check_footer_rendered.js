const { chromium } = require("playwright");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await page.goto("http://localhost:3000", { waitUntil: "networkidle" });
  await page.waitForTimeout(1000);

  const policyCol = await page.locator("footer h5:has-text('Policies')").locator("..").innerHTML();
  console.log("=== POLICY COLUMN HTML ===");
  console.log(policyCol);

  await browser.close();
})();
