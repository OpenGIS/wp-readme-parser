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

test("the readme_info error escapes the plugin name instead of executing it", async ({
  page,
}) => {
  const dialogs = [];

  page.on("dialog", async (dialog) => {
    dialogs.push(dialog.message());
    await dialog.dismiss();
  });

  await page.goto("/readme-xss/");

  const error = page
    .locator("p")
    .filter({ hasText: "README file could not be found or is malformed" });

  await expect(error).toHaveCount(1);
  await expect(error).toContainText("<script>alert(1)</script>");
  await expect(
    page.locator("script").filter({ hasText: "alert(1)" }),
  ).toHaveCount(0);

  expect(dialogs).toEqual([]);
});

test("the readme shortcode rejects an injected target attribute", async ({
  page,
}) => {
  const dialogs = [];

  page.on("dialog", async (dialog) => {
    dialogs.push(dialog.message());
    await dialog.dismiss();
  });

  await page.goto("/readme-xss-links/");

  await expect(page.locator(".np-notepad")).toBeVisible();
  await expect(
    page.getByRole("heading", { level: 2, name: "Description" }),
  ).toBeVisible();

  const injectedAttributeCount = await page.evaluate(
    () => document.querySelectorAll("[onmouseover]").length,
  );

  expect(injectedAttributeCount).toBe(0);

  const targets = await page.evaluate(() =>
    Array.from(document.querySelectorAll(".np-notepad a[target]")).map(
      (anchor) => anchor.getAttribute("target"),
    ),
  );

  expect(targets.length).toBeGreaterThan(0);

  for (const target of targets) {
    expect(["_blank", "_self", "_parent", "_top"]).toContain(target);
  }

  expect(dialogs).toEqual([]);
});

test("the readme shortcode refuses to fetch private network URLs", async ({
  page,
}) => {
  await page.goto("/readme-ssrf/");

  const output = page.locator(".np-notepad");

  await expect(output).toContainText(
    "README file could not be found or is malformed",
  );

  const outputText = await output.innerText();

  expect(outputText).not.toContain('"routes"');
  expect(outputText).not.toContain('"namespace"');
  expect(outputText).not.toContain("wp/v2");

  for (const diagnostic of ["Warning:", "Deprecated:", "Notice:"]) {
    expect(outputText).not.toContain(diagnostic);
  }
});

test("the readme shortcode sanitises malicious remote README markup", async ({
  page,
}) => {
  await page.goto("/readme-malicious/");

  await expect(
    page.getByRole("heading", { level: 2, name: "Description" }),
  ).toBeVisible();

  await expect(
    page.locator("script").filter({ hasText: "alert(3)" }),
  ).toHaveCount(0);

  const javascriptLinkCount = await page.evaluate(
    () =>
      Array.from(document.querySelectorAll("a")).filter((anchor) =>
        (anchor.getAttribute("href") ?? "")
          .toLowerCase()
          .startsWith("javascript:"),
      ).length,
  );

  expect(javascriptLinkCount).toBe(0);

  const injectedAttributeCount = await page.evaluate(
    () => document.querySelectorAll("[onclick]").length,
  );

  expect(injectedAttributeCount).toBe(0);
  await expect(page.locator(".np-description")).toContainText(
    "Injected attribute",
  );
  await expect(page.locator(".np-description")).toContainText(
    "Injected raw link",
  );
});
