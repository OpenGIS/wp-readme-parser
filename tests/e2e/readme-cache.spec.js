const { test, expect } = require("./fixtures");

test("the readme shortcode includes every shortcode attribute in the cache key", async ({
  page,
}) => {
  await page.goto("/readme-cache-keys/");

  const notepads = page.locator(".np-notepad");
  await expect(notepads).toHaveCount(12);

  const headings = async (index) =>
    notepads.nth(index).locator("h2").allTextContents();

  // 0: base shortcode.
  expect(await headings(0)).toEqual([
    "Description",
    "Installation",
    "Screenshots",
    "Changelog",
    "Links",
  ]);
  await expect(notepads.nth(0).locator(".np-links a").first()).toHaveAttribute(
    "target",
    "_blank",
  );
  expect(
    await notepads.nth(0).locator(".np-links a").first().getAttribute("rel"),
  ).toBeNull();
  await expect(
    notepads.nth(0).locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0.0/assets/screenshot-1.png",
  );

  // 1: exclude="changelog".
  expect(await headings(1)).toEqual([
    "Description",
    "Installation",
    "Screenshots",
    "Links",
  ]);

  // 2: include="description".
  expect(await headings(2)).toEqual(["Description"]);
  await expect(notepads.nth(2).locator(".np-links")).toHaveCount(0);
  await expect(notepads.nth(2).locator("img")).toHaveCount(0);

  // 3: ignore="First feature".
  await expect(notepads.nth(3)).not.toContainText("First feature");
  await expect(notepads.nth(3)).toContainText("Second feature");
  expect(await headings(3)).toContain("Changelog");
  expect(await headings(3)).toContain("Links");

  // 4: links="description".
  await expect(
    notepads.nth(4).locator(".np-description .np-links"),
  ).toHaveCount(1);
  expect(await headings(4)).toEqual([
    "Links",
    "Description",
    "Installation",
    "Screenshots",
    "Changelog",
  ]);

  // 5: target="_self".
  const selfTargets = await notepads
    .nth(5)
    .locator(".np-links a")
    .evaluateAll((anchors) => anchors.map((a) => a.getAttribute("target")));
  expect(selfTargets.length).toBeGreaterThan(0);
  expect(new Set(selfTargets)).toEqual(new Set(["_self"]));
  await expect(
    notepads
      .nth(5)
      .locator('.np-head a[href^="http://profiles.wordpress.org/users/"]'),
  ).toHaveAttribute("target", "_self");

  // 6: nofollow="Yes".
  const nofollowRels = await notepads
    .nth(6)
    .locator(".np-links a")
    .evaluateAll((anchors) => anchors.map((a) => a.getAttribute("rel")));
  expect(nofollowRels.length).toBeGreaterThan(0);
  expect(new Set(nofollowRels)).toEqual(new Set(["nofollow"]));
  await expect(
    notepads
      .nth(6)
      .locator('.np-head a[href^="http://profiles.wordpress.org/users/"]'),
  ).toHaveAttribute("rel", "nofollow");

  // 7: mirror.
  await expect(
    notepads.nth(7).locator(".np-links a.np-download-link"),
  ).toHaveText(["Download the latest version", "Download from mirror 1"]);
  await expect(
    notepads.nth(7).locator('a[href="https://example.com/cache-mirror.zip"]'),
  ).toHaveCount(1);

  // 8: assets="yes".
  await expect(
    notepads.nth(8).locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/fixture-plugin/assets/screenshot-1.png",
  );

  // 9: version="1.0".
  await expect(notepads.nth(9)).toContainText(
    "This is the tagged 1.0 fixture description.",
  );
  await expect(
    notepads.nth(9).locator(".np-links a.np-download-link"),
  ).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.zip",
  );

  // 10: name attribute with URL content.
  await expect(notepads.nth(10)).toContainText(
    "This is the fixture description.",
  );
  await expect(
    notepads
      .nth(10)
      .locator(
        '.np-links a[href="http://wordpress.org/extend/plugins/Cached%20Name/"]',
      ),
  ).toHaveCount(1);
  await expect(
    notepads.nth(10).locator(".np-links a.np-download-link"),
  ).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/Cached%20Name.1.0.0.zip",
  );
  await expect(notepads.nth(10).locator(".np-screenshots")).toContainText(
    "Could not find screenshot-1 image file",
  );

  // 11: different README content (content is part of the cache key).
  await expect(notepads.nth(11)).toContainText("Meta fixture description.");
  await expect(
    notepads
      .nth(11)
      .locator('a[href="http://profiles.wordpress.org/users/alice"]'),
  ).toHaveCount(1);
  await expect(
    notepads.nth(11).locator(".np-links a.np-download-link"),
  ).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip",
  );
});
