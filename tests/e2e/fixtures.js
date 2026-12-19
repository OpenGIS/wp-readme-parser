const { test: base, expect } = require("@playwright/test");

const PNG_1X1 =
  "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=";

const test = base.extend({
  page: async ({ page, baseURL }, use) => {
    const errors = [];

    page.on("console", (message) => {
      if (message.type() === "error") {
        errors.push(message.text());
      }
    });

    page.on("pageerror", (error) => {
      errors.push(error.message);
    });

    await page.route("**/*", (route) => {
      const url = route.request().url();

      if (url.startsWith(baseURL)) {
        return route.continue();
      }

      if (
        url.includes("/fixture-plugin/") ||
        /\/screenshot-\d+\.(png|gif|jpg|jpeg)(\?.*)?$/i.test(url) ||
        /\/banner-\d+x\d+\.(png|jpg)(\?.*)?$/i.test(url)
      ) {
        return route.fulfill({
          status: 200,
          contentType: "image/png",
          body: Buffer.from(PNG_1X1, "base64"),
        });
      }

      return route.fulfill({
        status: 200,
        contentType: "text/plain",
        body: "",
      });
    });

    await use(page);

    const relevantErrors = errors.filter(
      (message) => !/favicon\.ico/i.test(message),
    );

    expect(
      relevantErrors,
      `Unexpected browser console errors:\n${relevantErrors.join("\n")}`,
    ).toEqual([]);
  },
});

async function login(page) {
  await page.goto("/wp-login.php");
  await expect(page.locator("#user_login")).toBeVisible();

  // WordPress clears, focuses and selects the username field on a 200 ms timer
  // after load. Wait for that timer to fire so a later fill is not overwritten.
  await page.waitForFunction(
    () => document.activeElement === document.getElementById("user_login"),
  );

  await page.fill("#user_login", "admin");
  await page.fill("#user_pass", "password");
  await Promise.all([
    page.waitForURL("**/wp-admin/**"),
    page.click("#wp-submit"),
  ]);
}

module.exports = { test, expect, login };
