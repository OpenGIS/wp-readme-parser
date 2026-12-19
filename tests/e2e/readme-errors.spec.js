const { test, expect } = require("./fixtures");

test("the readme shortcode reports the combined include/exclude error without a wrapper", async ({
  page,
}) => {
  await page.goto("/readme-error/");

  await expect(page.locator(".np-notepad")).toHaveCount(0);

  const error = page.locator(".entry-content p");

  await expect(error).toHaveCount(1);
  await expect(error).toHaveText(
    "Plugin README Parser: INCLUDE and EXCLUDE parameters cannot both be specified",
  );
  await expect(error).toHaveAttribute(
    "style",
    "color: #f00; font-weight: bold;",
  );
});

const malformedCases = [
  { slug: "readme-error-doctype", name: "Doctype Plugin" },
  { slug: "readme-error-nonewline", name: "No Newline Plugin" },
  { slug: "readme-error-empty", name: "Empty Plugin" },
  { slug: "readme-error-http500", name: "Http500 Plugin" },
  { slug: "readme-error-offline", name: "Offline Plugin" },
  { slug: "readme-error-missing", name: "Missing Plugin" },
];

for (const malformedCase of malformedCases) {
  test(`the readme shortcode reports a malformed or missing README for ${malformedCase.slug}`, async ({
    page,
  }) => {
    await page.goto(`/${malformedCase.slug}/`);

    const output = page.locator(".np-notepad");
    await expect(output).toBeVisible();

    const errors = output.locator("p");
    await expect(errors).toHaveCount(1);

    const error = errors.first();
    await expect(error).toContainText(
      "Plugin README Parser: README file could not be found or is malformed",
    );
    await expect(error).toContainText(malformedCase.name);

    const style = await error.getAttribute("style");
    expect(style).toContain("color: #f00");
    expect(style).toContain("font-weight: bold");

    await expect(output.locator(".np-head")).toHaveCount(0);
    await expect(output.locator(".np-description")).toHaveCount(0);
    await expect(output.locator(".np-links")).toHaveCount(0);

    const text = await output.innerText();

    for (const diagnostic of [
      "Warning:",
      "Deprecated:",
      "Notice:",
      "Undefined variable",
      "Undefined array key",
    ]) {
      expect(text).not.toContain(diagnostic);
    }
  });
}

test("the readme shortcode rejects non-HTTP URL schemes as malformed", async ({
  page,
}) => {
  await page.goto("/readme-bad-scheme/");

  const output = page.locator(".np-notepad");

  await expect(output).toContainText(
    "README file could not be found or is malformed",
  );
  await expect(output).toContainText("ftp://example.com/readme.txt");
  await expect(output.locator(".np-description")).toHaveCount(0);
  await expect(output.locator(".np-links")).toHaveCount(0);
});
