const { chromium } = require("playwright");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  page.on('dialog', dialog => dialog.accept());
  page.on('console', msg => console.log('PAGE LOG:', msg.text()));

  try {
    await page.goto("http://127.0.0.1:8000/admin/login", { waitUntil: "domcontentloaded" });
    await page.fill('input[name="email"]', "admin@wearday.com");
    await page.fill('input[name="password"]', "Admin1234!");
    await page.click('button[type="submit"]');
    await page.waitForTimeout(2000);

    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    console.log("Pages on index:", await page.locator("tbody tr.group").count());
    
    // Find the first edit link
    const firstRow = page.locator("tbody tr.group").first();
    const pageTitle = await firstRow.locator("td").nth(1).locator("a span").innerText();
    console.log("Testing on page:", pageTitle);

    await firstRow.locator("a:has-text('Edit')").click();
    await page.waitForTimeout(1500);

    console.log("Current URL:", page.url());
    
    const unpublishBtn = page.locator('button:has-text("Unpublish to Draft")');
    const count = await unpublishBtn.count();
    console.log("Unpublish to Draft button count:", count);

    const isPublishedInputVal = await page.locator('#is_published_input').getAttribute('value');
    console.log("is_published_input initial value:", isPublishedInputVal);

    if (count > 0) {
      console.log("Clicking Unpublish to Draft...");
      await Promise.all([
        page.waitForNavigation({ waitUntil: "networkidle" }).catch(e => console.log("Navigation timeout/error:", e.message)),
        unpublishBtn.first().click()
      ]);
      console.log("After click URL:", page.url());
    }

    // Check if error messages appeared
    const errors = await page.locator(".bg-red-50").count();
    if (errors > 0) {
      console.log("Errors on page:", await page.locator(".bg-red-50").innerText());
    }

    const success = await page.locator(".bg-emerald-50, .bg-green-50, [class*='success']").count();
    console.log("Success banner count:", success);
    if (success > 0) {
      console.log("Success text:", await page.locator(".bg-emerald-50, .bg-green-50, [class*='success']").first().innerText());
    }

  } catch (err) {
    console.error("Debug error:", err);
  } finally {
    await browser.close();
  }
})();
