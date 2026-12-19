const { test, expect } = require("./fixtures");

test("the readme_info shortcode renders the version without markup", async ({
  page,
}) => {
  await page.goto("/readme-info/");

  const content = page.locator(".entry-content");
  await expect(content).toHaveText("1.0.0");
  await expect(content.locator("a")).toHaveCount(0);
});

const infoModes = [
  {
    slug: "readme-info-download",
    text: "Download Fixture Plugin",
    href: "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip",
  },
  {
    slug: "readme-info-forum",
    text: "Fixture Forum",
    href: "http://wordpress.org/tags/fixture-plugin",
  },
  {
    slug: "readme-info-wordpress",
    text: "Fixture on WordPress",
    href: "http://wordpress.org/extend/plugins/fixture-plugin/",
  },
];

for (const mode of infoModes) {
  test(`the readme_info shortcode renders the ${mode.slug.replace("readme-info-", "")} link`, async ({
    page,
  }) => {
    await page.goto(`/${mode.slug}/`);

    const link = page.locator(".entry-content a");

    await expect(link).toHaveCount(1);
    await expect(link).toHaveText(mode.text);
    await expect(link).toHaveAttribute("href", mode.href);
    await expect(link).toHaveAttribute("target", "_blank");
    expect(await link.getAttribute("rel")).toBeNull();
  });
}

test("the readme_info shortcode applies target and nofollow attributes", async ({
  page,
}) => {
  await page.goto("/readme-info-attributes/");

  const anchors = await page
    .locator(".entry-content a")
    .evaluateAll((elements) =>
      elements.map((element) => ({
        text: element.textContent,
        href: element.getAttribute("href"),
        target: element.getAttribute("target"),
        rel: element.getAttribute("rel"),
      })),
    );

  expect(anchors).toEqual([
    {
      text: "Download Self",
      href: "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip",
      target: "_self",
      rel: "nofollow",
    },
    {
      text: "Forum Bogus",
      href: "http://wordpress.org/tags/fixture-plugin",
      target: "_blank",
      rel: null,
    },
    {
      text: "WordPress Trim",
      href: "http://wordpress.org/extend/plugins/fixture-plugin/",
      target: "_top",
      rel: "nofollow",
    },
    {
      text: "Download Default",
      href: "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip",
      target: "_blank",
      rel: null,
    },
  ]);
});

const infoErrors = [
  {
    slug: "readme-info-invalid-data",
    message: "The data parameter was invalid or missing",
  },
  {
    slug: "readme-info-missing-data",
    message: "The data parameter was invalid or missing",
  },
  {
    slug: "readme-info-missing-version",
    message: "Version number not found in the README",
  },
  {
    slug: "readme-info-missing-download",
    message: "The name and/or version number could not be found in the README",
  },
  {
    slug: "readme-info-nameless-forum",
    message: "Plugin name not supplied",
  },
  {
    slug: "readme-info-nameless-download",
    message: "The name and/or version number could not be found in the README",
  },
];

for (const errorCase of infoErrors) {
  test(`the readme_info shortcode reports "${errorCase.message}" on ${errorCase.slug}`, async ({
    page,
  }) => {
    await page.goto(`/${errorCase.slug}/`);

    const error = page.locator(".entry-content p");

    await expect(error).toHaveCount(1);
    await expect(error).toHaveText(
      `Plugin README Parser: ${errorCase.message}`,
    );
    await expect(error).toHaveAttribute(
      "style",
      "color: #f00; font-weight: bold;",
    );
    await expect(page.locator(".entry-content a")).toHaveCount(0);
  });
}

test("the readme_info shortcode reports a missing README file", async ({
  page,
}) => {
  await page.goto("/readme-info-missing-file/");

  const error = page.locator(".entry-content p");

  await expect(error).toHaveCount(1);
  await expect(error).toContainText(
    "Plugin README Parser: README file could not be found or is malformed",
  );
  await expect(error).toContainText("Missing Plugin");
  await expect(error).toHaveAttribute(
    "style",
    "color: #f00; font-weight: bold;",
  );
});
