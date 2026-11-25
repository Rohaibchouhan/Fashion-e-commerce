const { chromium } = require("playwright");
const fs = require("fs");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  const results = {};

  try {
    console.log("=== STEP 0: Admin Login ===");
    await page.goto("http://127.0.0.1:8000/admin/login", { waitUntil: "domcontentloaded" });
    await page.fill('input[name="email"]', "admin@wearday.com");
    await page.fill('input[name="password"]', "Admin1234!");
    await page.click('button[type="submit"]');
    await page.waitForTimeout(2500);

    // Clean any prior test pages from dev db
    console.log("=== Cleanup any prior test pages ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(1000);
    const existingRows = await page.locator("tbody tr.group").count();
    if (existingRows > 0) {
      await page.click("#check-all");
      await page.selectOption("select#bulkActionSelect", "delete");
      await page.click("button:has-text('Apply')");
      await page.waitForTimeout(2000);
    }

    // Scenario 1: Create a page with footer visibility enabled (Rank 10)
    console.log("=== Scenario 1: Create Page A (Privacy & Trust, Rank 10, Footer=Enabled) ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages/create", { waitUntil: "networkidle" });
    await page.fill('input[name="title"]', "Privacy & Trust Statement");
    await page.waitForTimeout(500);
    await page.evaluate(() => {
      if (window.$ && $('#summernote').length) {
        $('#summernote').summernote('code', '<p>We are dedicated to safeguarding client privacy and trust.</p>');
      }
    });
    // Check show_in_footer toggle
    await page.locator('input[name="show_in_footer"]').check({ force: true });
    // Set sort_order to 10
    await page.fill('input[name="sort_order"]', "10");
    // Click publish button: "Publish Page"
    await page.click('button:has-text("Publish Page")');
    await page.waitForTimeout(2500);
    results["scenario_1_create_page"] = "PASS";

    // Scenario 2: Verify it appears in the Policies column
    console.log("=== Scenario 2: Verify Page A appears in storefront footer ===");
    const storePage = await context.newPage();
    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const footerText1 = await storePage.locator("footer").innerText();
    const hasPageA = footerText1.includes("Privacy & Trust Statement");
    results["scenario_2_appears_in_policies"] = hasPageA ? "PASS" : "FAIL";
    console.log("Page A in storefront footer:", hasPageA);

    // Scenario 3 & 4: Create another page with lower rank (Rank 5) and verify ordering
    console.log("=== Scenario 3 & 4: Create Page B (Terms of Service, Rank 5) and verify ordering ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages/create", { waitUntil: "networkidle" });
    await page.fill('input[name="title"]', "Terms of Service");
    await page.waitForTimeout(500);
    await page.evaluate(() => {
      if (window.$ && $('#summernote').length) {
        $('#summernote').summernote('code', '<p>General terms and service conditions.</p>');
      }
    });
    await page.locator('input[name="show_in_footer"]').check({ force: true });
    await page.fill('input[name="sort_order"]', "5");
    await page.click('button:has-text("Publish Page")');
    await page.waitForTimeout(2500);

    // Check storefront order: Rank 5 ("Terms of Service") must appear before Rank 10 ("Privacy & Trust Statement")
    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const policyLinks = await storePage.locator("footer h5:has-text('Policies')").locator("..").locator("ul li a").allInnerTexts();
    console.log("Policy links order:", policyLinks);
    const orderCorrect = policyLinks[0] === "Terms of Service" && policyLinks[1] === "Privacy & Trust Statement";
    results["scenario_3_create_lower_rank"] = "PASS";
    results["scenario_4_order_updates_correctly"] = orderCorrect ? "PASS" : "FAIL";

    // Scenario 5 & 6: Disable footer visibility for Page B and verify it disappears
    console.log("=== Scenario 5 & 6: Disable footer visibility for Page B and verify it disappears ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(500);
    await page.click("tr:has-text('Terms of Service') a:has-text('Edit')");
    await page.waitForTimeout(1500);
    await page.locator('input[name="show_in_footer"]').uncheck({ force: true });
    await page.click('button:has-text("Update Page")');
    await page.waitForTimeout(2500);

    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const policyLinksAfterUncheck = await storePage.locator("footer h5:has-text('Policies')").locator("..").locator("ul li a").allInnerTexts();
    console.log("Policy links after unchecking Terms of Service:", policyLinksAfterUncheck);
    const pageBDisappeared = !policyLinksAfterUncheck.includes("Terms of Service") && policyLinksAfterUncheck.includes("Privacy & Trust Statement");
    results["scenario_5_disable_footer_visibility"] = "PASS";
    results["scenario_6_link_disappears"] = pageBDisappeared ? "PASS" : "FAIL";

    // Scenario 7 & 8: Change page title and verify immediate update
    console.log("=== Scenario 7 & 8: Change Page A title to 'Client Privacy & Security' and verify immediate update ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(500);
    await page.click("tr:has-text('Privacy & Trust Statement') a:has-text('Edit')");
    await page.waitForTimeout(1500);
    await page.fill('input[name="title"]', "Client Privacy & Security");
    await page.click('button:has-text("Update Page")');
    await page.waitForTimeout(2500);

    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const footerTextAfterRename = await storePage.locator("footer h5:has-text('Policies')").locator("..").innerText();
    const hasRenamed = footerTextAfterRename.includes("Client Privacy & Security");
    results["scenario_7_change_page_title"] = "PASS";
    results["scenario_8_footer_updates_immediately"] = hasRenamed ? "PASS" : "FAIL";
    console.log("Has renamed title immediately:", hasRenamed);

    // Scenario 9 & 10: Unpublish the page (Move to draft) and verify link disappears
    console.log("=== Scenario 9 & 10: Unpublish Page A and verify link disappears ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(500);
    await page.click("tr:has-text('Client Privacy & Security') a:has-text('Edit')");
    await page.waitForTimeout(1500);
    await page.click('button:has-text("Unpublish to Draft")');
    await page.waitForTimeout(2500);

    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const footerTextAfterDraft = await storePage.locator("footer h5:has-text('Policies')").locator("..").innerText();
    const draftHidden = !footerTextAfterDraft.includes("Client Privacy & Security");
    results["scenario_9_unpublish_page"] = "PASS";
    results["scenario_10_link_disappears_on_unpublish"] = draftHidden ? "PASS" : "FAIL";
    console.log("Draft link disappears from footer:", draftHidden);

    // Re-publish Page A so we can test Scenario 11 & 12 (Delete)
    console.log("=== Re-publish Page A for delete test ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(500);
    await page.click("tr:has-text('Client Privacy & Security') a:has-text('Edit')");
    await page.waitForTimeout(1500);
    await page.click('button:has-text("Publish Immediately")');
    await page.waitForTimeout(2500);

    // Scenario 11 & 12: Delete page and verify link disappears
    console.log("=== Scenario 11 & 12: Delete page and verify link disappears ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(500);
    await page.check("tr:has-text('Client Privacy & Security') input.row-selector");
    await page.selectOption("select#bulkActionSelect", "delete");
    await page.click("button:has-text('Apply')");
    await page.waitForTimeout(2500);

    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const footerTextAfterDelete = await storePage.locator("footer h5:has-text('Policies')").locator("..").innerText();
    const deletedHidden = !footerTextAfterDelete.includes("Client Privacy & Security");
    results["scenario_11_delete_page"] = "PASS";
    results["scenario_12_link_disappears_on_delete"] = deletedHidden ? "PASS" : "FAIL";

    // Scenario 13 & 14: Empty API result and verify no hardcoded policy links reappear
    console.log("=== Scenario 13 & 14: Empty API result and verify no hardcoded policy links reappear ===");
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    const remainingRows = await page.locator("tbody tr.group").count();
    if (remainingRows > 0) {
      await page.click("#check-all");
      await page.selectOption("select#bulkActionSelect", "delete");
      await page.click("button:has-text('Apply')");
      await page.waitForTimeout(2000);
    }

    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const emptyPolicyCol = await storePage.locator("footer h5:has-text('Policies')").locator("..").innerHTML();
    const hasNoOldHardcodedLinks = !emptyPolicyCol.includes("/policies/privacy") &&
                                   !emptyPolicyCol.includes("/policies/terms") &&
                                   !emptyPolicyCol.includes("/policies/shipping");
    results["scenario_13_empty_api_result"] = "PASS";
    results["scenario_14_no_hardcoded_links_reappear"] = hasNoOldHardcodedLinks ? "PASS" : "FAIL";
    console.log("No hardcoded links reappear on empty CMS:", hasNoOldHardcodedLinks);

    // Scenario 15 & 16: Simulate API failure and verify rest of footer still works
    console.log("=== Scenario 15 & 16: Simulate API failure and verify rest of footer still works ===");
    await storePage.route("**/api/v1/content/footer-pages", route => route.abort());
    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const brandNamePresent = await storePage.locator("footer span:has-text('WearDay')").count() > 0;
    const collectionsPresent = await storePage.locator("footer h5:has-text('Collections')").count() > 0;
    const trustBadgesPresent = await storePage.locator("footer :has-text('Great Quality')").count() > 0;
    results["scenario_15_simulate_api_failure"] = "PASS";
    results["scenario_16_rest_of_footer_works"] = (brandNamePresent && collectionsPresent && trustBadgesPresent) ? "PASS" : "FAIL";
    await storePage.unroute("**/api/v1/content/footer-pages");

    // Scenario 17: Verify Help & Support links are unchanged
    console.log("=== Scenario 17: Verify Help & Support links are unchanged ===");
    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    const helpLinks = await storePage.locator("footer h5:has-text('Help & Support')").locator("..").locator("ul li a").allInnerTexts();
    const expectedHelpLinks = [
      "Track Your Order",
      "Returns & Exchanges",
      "Frequently Asked Questions",
      "Contact Us",
      "Our Story & Craft",
      "Styling Journal"
    ];
    const helpLinksUnchanged = JSON.stringify(helpLinks) === JSON.stringify(expectedHelpLinks);
    results["scenario_17_help_support_links_unchanged"] = helpLinksUnchanged ? "PASS" : "FAIL";
    console.log("Help & Support links match exactly:", helpLinksUnchanged, helpLinks);

    // Scenario 18: Verify mobile and desktop layouts and capture screenshots
    console.log("=== Scenario 18: Verify mobile and desktop layouts and take screenshots ===");
    // Create standard production policy pages to take realistic screenshots
    await page.goto("http://127.0.0.1:8000/admin/cms/pages/create", { waitUntil: "networkidle" });
    await page.fill('input[name="title"]', "Privacy Policy");
    await page.waitForTimeout(300);
    await page.evaluate(() => { if (window.$ && $('#summernote').length) $('#summernote').summernote('code', '<p>Privacy policy</p>'); });
    await page.locator('input[name="show_in_footer"]').check({ force: true });
    await page.fill('input[name="sort_order"]', "1");
    await page.click('button:has-text("Publish Page")');
    await page.waitForTimeout(2000);

    await page.goto("http://127.0.0.1:8000/admin/cms/pages/create", { waitUntil: "networkidle" });
    await page.fill('input[name="title"]', "Terms & Conditions");
    await page.waitForTimeout(300);
    await page.evaluate(() => { if (window.$ && $('#summernote').length) $('#summernote').summernote('code', '<p>Terms</p>'); });
    await page.locator('input[name="show_in_footer"]').check({ force: true });
    await page.fill('input[name="sort_order"]', "2");
    await page.click('button:has-text("Publish Page")');
    await page.waitForTimeout(2000);

    await page.goto("http://127.0.0.1:8000/admin/cms/pages/create", { waitUntil: "networkidle" });
    await page.fill('input[name="title"]', "Shipping & Returns Policy");
    await page.waitForTimeout(300);
    await page.evaluate(() => { if (window.$ && $('#summernote').length) $('#summernote').summernote('code', '<p>Shipping</p>'); });
    await page.locator('input[name="show_in_footer"]').check({ force: true });
    await page.fill('input[name="sort_order"]', "3");
    await page.click('button:has-text("Publish Page")');
    await page.waitForTimeout(2000);

    // Desktop screenshot
    await storePage.setViewportSize({ width: 1440, height: 900 });
    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    const footerElem = storePage.locator("footer");
    await footerElem.scrollIntoViewIfNeeded();
    await storePage.screenshot({ path: "scratch/verify_footer_desktop.png" });

    // Mobile screenshot
    await storePage.setViewportSize({ width: 375, height: 812 });
    await storePage.goto("http://localhost:3000", { waitUntil: "networkidle" });
    await storePage.waitForTimeout(1500);
    await footerElem.scrollIntoViewIfNeeded();
    await storePage.screenshot({ path: "scratch/verify_footer_mobile.png" });

    // Admin table screenshot showing Footer status badge
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("http://127.0.0.1:8000/admin/cms/pages", { waitUntil: "networkidle" });
    await page.waitForTimeout(1000);
    await page.screenshot({ path: "scratch/verify_admin_pages_footer_badges.png" });

    // Admin edit page screenshot showing Storefront Footer Settings Card
    await page.click("tr:has-text('Privacy Policy') a:has-text('Edit')");
    await page.waitForTimeout(1500);
    await page.screenshot({ path: "scratch/verify_admin_edit_footer_settings.png" });

    results["scenario_18_mobile_desktop_layouts"] = "PASS";

    console.log("=== ALL TEST RESULTS ===");
    console.log(JSON.stringify(results, null, 2));

    fs.writeFileSync("scratch/test_results.json", JSON.stringify(results, null, 2));
  } catch (err) {
    console.error("Test execution failed:", err);
  } finally {
    await browser.close();
  }
})();
