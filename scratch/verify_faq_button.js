const { chromium } = require("playwright");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  // Go to admin login
  await page.goto("http://127.0.0.1:8000/admin/login", { waitUntil: "domcontentloaded" });
  await page.fill('input[name="email"]', "admin@wearday.com");
  await page.fill('input[name="password"]', "Admin1234!");
  await page.click('button[type="submit"]');
  await page.waitForTimeout(2500);

  // Navigate to CMS pages faqs tab
  await page.goto("http://127.0.0.1:8000/admin/cms/pages?tab=faqs", { waitUntil: "networkidle" });
  await page.waitForTimeout(1000);

  await page.screenshot({ path: "scratch/verify_faqs_tab_single_button.png", fullPage: false });
  await browser.close();
  console.log("Screenshot taken successfully");
})();
