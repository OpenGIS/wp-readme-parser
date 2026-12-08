const { test, expect } = require("./fixtures");

test("the readme shortcode renders the full README", async ({ page }) => {
  await page.goto("/readme-smoke/");

  await expect(page.locator(".np-notepad")).toBeVisible();
  await expect(
    page.getByRole("heading", { level: 2, name: "Description" }),
  ).toBeVisible();
  await expect(page.locator("img.np-screenshot1")).toHaveAttribute(
    "src",
    /screenshot-1\.png/,
  );
  await expect(page.locator("body")).toContainText(
    "This is the fixture description.",
  );

  const linksSection = page.locator(".np-links");
  await expect(linksSection).toBeVisible();
  await expect(
    linksSection.locator(
      'a[href="http://wordpress.org/extend/plugins/fixture-plugin/"]',
    ),
  ).toHaveCount(1);
});

test("the readme_info shortcode renders the version", async ({ page }) => {
  await page.goto("/readme-info/");

  await expect(page.locator("body")).toContainText("1.0.0");
});

test("the readme_banner shortcode renders the banner image", async ({
  page,
}) => {
  await page.goto("/readme-banner/");

  await expect(page.locator('img[src*="banner-1544x500.png"]')).toHaveCount(1);
});

test("the readme shortcode reports the combined include/exclude error", async ({
  page,
}) => {
  await page.goto("/readme-error/");

  await expect(page.locator("body")).toContainText(
    "INCLUDE and EXCLUDE parameters cannot both be specified",
  );
});
