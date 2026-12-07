const { chromium } = require("playwright");
const fs = require("fs");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  page.on("dialog", (d) => d.accept());

  const consoleErrors = [];
  const results = {};

  try {
    console.log("=== 1. Admin Login ===");
    await page.goto("http://192.168.100.106:8000/admin/login", { waitUntil: "load" });
    await page.fill('input[name="email"]', "admin@wearday.com");
    await page.fill('input[name="password"]', "Admin1234!");
    await Promise.all([
      page.waitForURL((u) => !u.toString().includes("/admin/login"), { timeout: 15000 }),
      page.locator('button[type="submit"]').click({ noWaitAfter: true }),
    ]);
    await page.waitForLoadState("load");

    // 2. Open CMS Pages & Edit Shipping & Returns Policy
    console.log("=== 2. Verify Shipping & Returns Policy Placement & Persistence ===");
    await page.goto("http://192.168.100.106:8000/admin/cms/pages", { waitUntil: "load" });
    await page.click("tr:has-text('Shipping & Returns Policy') a:has-text('Edit')");
    await page.waitForLoadState("load");

    const initialPlacement = await page.locator("#placement_select").inputValue();
    results.shipping_initial_placement = initialPlacement;
    console.log("Initial placement:", initialPlacement);

    // Change placement to help_support & save
    await page.selectOption("#placement_select", "help_support");
    await Promise.all([
      page.waitForURL((u) => u.pathname === "/admin/cms/pages", { timeout: 15000 }),
      page.locator('button:has-text("Update Page")').first().click({ noWaitAfter: true }),
    ]);

    // Reopen and confirm help_support persisted
    await page.click("tr:has-text('Shipping & Returns Policy') a:has-text('Edit')");
    await page.waitForLoadState("load");
    const changedPlacement = await page.locator("#placement_select").inputValue();
    results.shipping_changed_placement_persisted = changedPlacement === "help_support" ? "PASS" : `FAIL (${changedPlacement})`;

    // Restore to policies & save
    await page.selectOption("#placement_select", "policies");
    await Promise.all([
      page.waitForURL((u) => u.pathname === "/admin/cms/pages", { timeout: 15000 }),
      page.locator('button:has-text("Update Page")').first().click({ noWaitAfter: true }),
    ]);

    // 3. Verify View Live Page & Preview on Shipping & Returns Policy, Terms & Conditions, Privacy Policy
    console.log("=== 3. Verify View Live Page & Preview Actions ===");
    await page.goto("http://192.168.100.106:8000/admin/cms/pages", { waitUntil: "load" });
    for (const title of ["Shipping & Returns Policy", "Terms & Conditions", "Privacy Policy"]) {
      const row = page.locator(`tr:has-text("${title}")`).first();
      const liveHref = await row.locator('a[title="View Live Page"]').getAttribute("href");
      const previewHref = await row.locator('a[title="Quick Preview"]').getAttribute("href");
      const liveRes = await page.request.get(liveHref);
      const previewRes = await page.request.get(previewHref);
      console.log(`  [${title}] live=${liveHref} (${liveRes.status()}), preview=${previewHref} (${previewRes.status()})`);
      results[`live_${title}`] = liveHref.includes("192.168.100.106:3000/pages/") && liveRes.status() === 200 ? "PASS" : "FAIL";
      results[`preview_${title}`] = previewRes.status() === 200 ? "PASS" : "FAIL";
    }

    // 4. Verify Draft Page + Hidden-from-Nav Page Behavior
    console.log("=== 4. Verify Draft & Do-Not-Display-in-Nav Pages ===");
    // Create Draft Page assigned to Policies
    await page.goto("http://192.168.100.106:8000/admin/cms/pages/create", { waitUntil: "load" });
    await page.fill('input[name="title"]', "Temp Draft Policy");
    await page.evaluate(() => { if (window.$ && $("#summernote").length) $("#summernote").summernote("code", "<p>Draft only content</p>"); });
    await page.selectOption("#placement_select", "policies");
    await Promise.all([
      page.waitForURL((u) => u.pathname === "/admin/cms/pages", { timeout: 15000 }),
      page.locator('button:has-text("Save Draft")').first().click({ noWaitAfter: true }),
    ]);

    // Draft row should NOT have View Live Page, should have Preview Draft
    const draftRow = page.locator('tr:has-text("Temp Draft Policy")').first();
    const draftHasLiveBtn = (await draftRow.locator('a[title="View Live Page"]').count()) > 0;
    const draftPreviewHref = await draftRow.locator('a[title="Quick Preview"]').getAttribute("href");
    const draftPreviewRes = await page.request.get(draftPreviewHref);
    const draftPublicRes = await page.request.get("http://192.168.100.106:3000/pages/temp-draft-policy");
    results.draft_no_live_button = !draftHasLiveBtn ? "PASS" : "FAIL";
    results.draft_preview_accessible = draftPreviewRes.status() === 200 ? "PASS" : "FAIL";
    results.draft_public_returns_404 = draftPublicRes.status() === 404 ? "PASS" : `FAIL (${draftPublicRes.status()})`;

    // Create Published Hidden-from-Nav Page
    await page.goto("http://192.168.100.106:8000/admin/cms/pages/create", { waitUntil: "load" });
    await page.fill('input[name="title"]', "Temp Hidden Info");
    await page.evaluate(() => { if (window.$ && $("#summernote").length) $("#summernote").summernote("code", "<p>Hidden nav accessible content</p>"); });
    await page.selectOption("#placement_select", "none");
    await Promise.all([
      page.waitForURL((u) => u.pathname === "/admin/cms/pages", { timeout: 15000 }),
      page.locator('button:has-text("Publish Page")').first().click({ noWaitAfter: true }),
    ]);
    const hiddenPublicRes = await page.request.get("http://192.168.100.106:3000/pages/temp-hidden-info");
    results.hidden_nav_public_accessible = hiddenPublicRes.status() === 200 ? "PASS" : `FAIL (${hiddenPublicRes.status()})`;

    // 5. Verify Footer Menu Tab + Screenshot
    console.log("=== 5. Verify Footer Menu Tab ===");
    await page.goto("http://192.168.100.106:8000/admin/cms/pages?tab=footer", { waitUntil: "load" });
    await page.waitForTimeout(800);
    await page.screenshot({ path: "scratch/verify_cms_footer_menu_tab.png" });
    const footerTabText = await page.locator("body").innerText();
    results.footer_menu_tab_shows_all_columns =
      footerTabText.includes("Men's Wardrobe") &&
      footerTabText.includes("Track Your Order") &&
      footerTabText.includes("Shipping & Returns Policy")
        ? "PASS"
        : "FAIL";

    // 6. Verify Public Storefront Footer (Desktop & Mobile) & Live /pages/shipping-returns-policy
    console.log("=== 6. Verify Public Storefront & Responsive Footer ===");
    const storePage = await context.newPage();
    storePage.on("console", (msg) => {
      if (msg.type() === "error") consoleErrors.push(msg.text());
    });

    await storePage.setViewportSize({ width: 1440, height: 900 });
    await storePage.goto("http://192.168.100.106:3000/", { waitUntil: "load" });
    await storePage.locator("footer").scrollIntoViewIfNeeded();
    await storePage.waitForTimeout(800);
    await storePage.screenshot({ path: "scratch/verify_cms_storefront_desktop.png" });

    const footerText = await storePage.locator("footer").innerText();
    results.storefront_collection_links = footerText.includes("Men's Wardrobe") && footerText.includes("Sale & Archive") ? "PASS" : "FAIL";
    results.storefront_help_links = footerText.includes("Track Your Order") && footerText.includes("Frequently Asked Questions") ? "PASS" : "FAIL";
    results.storefront_policies_links = footerText.includes("Shipping & Returns Policy") && footerText.includes("Privacy Policy") ? "PASS" : "FAIL";
    results.draft_excluded_from_footer = !footerText.includes("Temp Draft Policy") ? "PASS" : "FAIL";
    results.hidden_excluded_from_footer = !footerText.includes("Temp Hidden Info") ? "PASS" : "FAIL";

    // Open /pages/shipping-returns-policy in browser and verify content
    await storePage.goto("http://192.168.100.106:3000/pages/shipping-returns-policy", { waitUntil: "load" });
    const shippingBody = await storePage.locator("main").innerText();
    results.live_shipping_page_renders_content = shippingBody.includes("Shipping & Returns Policy") ? "PASS" : "FAIL";

    // Mobile screenshot
    await storePage.setViewportSize({ width: 375, height: 812 });
    await storePage.goto("http://192.168.100.106:3000/", { waitUntil: "load" });
    await storePage.locator("footer").scrollIntoViewIfNeeded();
    await storePage.waitForTimeout(800);
    await storePage.screenshot({ path: "scratch/verify_cms_storefront_mobile.png" });

    // 7. Cleanup temporary test pages
    console.log("=== 7. Cleanup Temporary Pages ===");
    await page.goto("http://192.168.100.106:8000/admin/cms/pages", { waitUntil: "load" });
    for (const tmp of ["Temp Draft Policy", "Temp Hidden Info"]) {
      const r = page.locator(`tr:has-text("${tmp}")`).first();
      if ((await r.count()) > 0) {
        await Promise.all([
          page.waitForLoadState("load"),
          r.locator('button[title="Delete Page"]').click({ noWaitAfter: true }),
        ]);
        await page.waitForTimeout(800);
      }
    }

    results.console_errors = consoleErrors;
    fs.writeFileSync("scratch/cms_placement_verify.json", JSON.stringify(results, null, 2));
    console.log("=== VERIFICATION RESULTS ===");
    console.log(JSON.stringify(results, null, 2));
  } catch (err) {
    console.error("Verification failed:", err);
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
})();
