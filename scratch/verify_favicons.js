const { chromium } = require("playwright");
const fs = require("fs");

(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  const failed404s = [];
  page.on("response", (res) => {
    const url = res.url();
    if ((url.includes("favicon") || url.includes("apple-touch-icon") || url.includes("android-chrome") || url.includes("manifest")) && res.status() >= 400) {
      failed404s.push({ url, status: res.status() });
    }
  });

  const report = {
    pages: {},
    assets: { storefront: {}, admin: {} },
    failed404s,
  };

  async function inspectHead(name, url) {
    await page.goto(url, { waitUntil: "domcontentloaded", timeout: 60000 });
    await page.waitForTimeout(1200);
    const info = await page.evaluate(() => {
      const links = Array.from(document.querySelectorAll('head link')).map((el) => ({
        rel: el.getAttribute("rel"),
        href: el.getAttribute("href"),
        sizes: el.getAttribute("sizes"),
        type: el.getAttribute("type"),
      })).filter((l) => l.rel && (l.rel.includes("icon") || l.rel === "manifest"));
      return {
        title: document.title,
        links,
      };
    });
    report.pages[name] = { url, ...info };
    console.log(`[${name}] ${url} -> title="${info.title}", links=${info.links.length}`);
    for (const l of info.links) {
      console.log(`   - rel="${l.rel}" href="${l.href}" sizes="${l.sizes || ""}" type="${l.type || ""}"`);
    }
  }

  try {
    // 1. Public Homepage + Inner Pages
    await inspectHead("public_home", "http://192.168.100.106:3000/");
    await page.screenshot({ path: "scratch/verify_favicon_storefront.png" });

    await inspectHead("public_shop", "http://192.168.100.106:3000/shop");
    await inspectHead("public_faq", "http://192.168.100.106:3000/faq");

    // 2. Admin Login Page
    await inspectHead("admin_login", "http://192.168.100.106:8000/admin/login");
    await page.screenshot({ path: "scratch/verify_favicon_admin_login.png" });

    // 3. Log in and inspect Admin Dashboard + CMS Pages
    await page.fill('input[name="email"]', "admin@wearday.com");
    await page.fill('input[name="password"]', "Admin1234!");
    await Promise.all([
      page.waitForURL((u) => !u.toString().includes("/admin/login"), { timeout: 15000 }),
      page.locator('button[type="submit"]').click({ noWaitAfter: true }),
    ]);
    await page.waitForLoadState("load");
    await page.waitForTimeout(1000);

    await inspectHead("admin_dashboard", "http://192.168.100.106:8000/admin");
    await page.screenshot({ path: "scratch/verify_favicon_admin_dashboard.png" });

    await inspectHead("admin_cms_pages", "http://192.168.100.106:8000/admin/cms/pages");

    // 4. Verify every required asset returns HTTP 200 on BOTH Next.js (:3000) and Laravel (:8000)
    const assetPaths = [
      "/favicon.ico",
      "/favicon.svg",
      "/favicon-16x16.png",
      "/favicon-32x32.png",
      "/apple-touch-icon.png",
      "/android-chrome-192x192.png",
      "/android-chrome-512x512.png",
    ];

    for (const p of [...assetPaths, "/manifest.webmanifest"]) {
      const res = await page.request.get("http://192.168.100.106:3000" + p);
      const body = await res.body();
      report.assets.storefront[p] = {
        status: res.status(),
        contentType: res.headers()["content-type"],
        bytes: body.length,
      };
    }

    for (const p of [...assetPaths, "/site.webmanifest"]) {
      const res = await page.request.get("http://192.168.100.106:8000" + p);
      const body = await res.body();
      report.assets.admin[p] = {
        status: res.status(),
        contentType: res.headers()["content-type"],
        bytes: body.length,
      };
    }

    fs.writeFileSync("scratch/favicon_verify_report.json", JSON.stringify(report, null, 2));
    console.log("404 failures:", failed404s.length);
    console.log("Verification report written to scratch/favicon_verify_report.json");
  } catch (err) {
    console.error("Verification failed:", err);
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
})();
