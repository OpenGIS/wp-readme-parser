const { test, expect } = require("./fixtures");

test("the readme shortcode renders all meta lines with linked values", async ({
  page,
}) => {
  await page.goto("/readme-meta/");

  const head = page.locator(".np-notepad .np-head");
  await expect(head).toBeVisible();

  const contributors = head.locator(
    'a[href="http://profiles.wordpress.org/users/alice"]',
  );
  await expect(contributors).toHaveCount(1);
  await expect(contributors).toHaveText("alice");
  await expect(contributors).toHaveAttribute("target", "_blank");
  await expect(
    head.locator('a[href="http://profiles.wordpress.org/users/bob"]'),
  ).toHaveCount(1);

  const donate = head.locator('a[href="https://example.com/donate"]');
  await expect(donate).toHaveCount(1);
  await expect(donate).toHaveText("https://example.com/donate");
  expect(await donate.getAttribute("target")).toBeNull();
  expect(await donate.getAttribute("rel")).toBeNull();

  await expect(
    head.locator('a[href="http://wordpress.org/extend/plugins/tags/alpha"]'),
  ).toHaveCount(1);
  await expect(
    head.locator('a[href="http://wordpress.org/extend/plugins/tags/beta"]'),
  ).toHaveCount(1);

  const stable = head.locator(
    'a[href="http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip"]',
  );
  await expect(stable).toHaveCount(1);
  await expect(stable).toHaveText("4.2.0");
  await expect(stable).toHaveAttribute("style", "max-width: 100%");

  const licenseUri = head.locator(
    'a[href="https://www.gnu.org/licenses/gpl-3.0.html"]',
  );
  await expect(licenseUri).toHaveCount(1);
  await expect(licenseUri).toHaveText(
    "https://www.gnu.org/licenses/gpl-3.0.html",
  );

  const headText = await head.innerText();

  expect(headText).toContain("Contributors: alice, bob");
  expect(headText).toContain("Donate link: https://example.com/donate");
  expect(headText).toContain("Tags: alpha, beta");
  expect(headText).toContain("Requires at least: 6.1");
  expect(headText).toContain("Tested up to: 6.8");
  expect(headText).toContain("Requires PHP: 8.0");
  expect(headText).toContain("Stable tag: 4.2.0");
  expect(headText).toContain("License: GPLv3");
  expect(headText).toContain(
    "License URI: https://www.gnu.org/licenses/gpl-3.0.html",
  );
  expect(headText).toContain("Meta fixture description.");

  const links = page.locator(".np-notepad .np-links");
  await expect(links).toBeVisible();
  await expect(links.locator("a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip",
  );
  await expect(links.locator("a.np-download-link")).toHaveText(
    "Download the latest version",
  );
  await expect(links).toContainText("(4.2.0)");
  await expect(
    links.locator('a[href="http://wordpress.org/extend/plugins/meta-plugin/"]'),
  ).toHaveAttribute("target", "_blank");
  await expect(
    links.locator('a[href="http://wordpress.org/tags/meta-plugin"]'),
  ).toHaveCount(1);
});

test('the readme shortcode exclude="meta" removes meta lines but keeps the short description and links', async ({
  page,
}) => {
  await page.goto("/readme-exclude-meta/");

  const head = page.locator(".np-notepad .np-head");
  await expect(head).toBeVisible();
  await expect(head.locator("br")).toHaveCount(0);

  const headText = await head.innerText();
  expect(headText).toContain("Meta fixture description.");
  expect(headText).not.toContain("Contributors:");
  expect(headText).not.toContain("Donate link:");
  expect(headText).not.toContain("Tags:");
  expect(headText).not.toContain("Requires at least:");
  expect(headText).not.toContain("Tested up to:");
  expect(headText).not.toContain("Requires PHP:");
  expect(headText).not.toContain("Stable tag:");
  expect(headText).not.toContain("License:");

  await expect(page.locator(".np-description")).toBeVisible();
  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip",
  );
});

test('the readme shortcode exclude="head" removes the head section but keeps download links', async ({
  page,
}) => {
  await page.goto("/readme-exclude-head/");

  await expect(page.locator(".np-notepad .np-head")).toHaveCount(0);
  await expect(page.locator(".np-description")).toBeVisible();
  await expect(page.locator(".np-screenshots img.np-screenshot1")).toHaveCount(
    1,
  );

  const notepadText = await page.locator(".np-notepad").innerText();
  expect(notepadText).not.toContain("Meta fixture description.");
  expect(notepadText).not.toContain("Contributors:");

  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip",
  );
  await expect(page.locator(".np-links a.np-download-link")).toHaveText(
    "Download the latest version",
  );
});

const metaExclusionCases = [
  {
    slug: "readme-exclude-contributors",
    label: "contributors",
    absent: ["Contributors:", "profiles.wordpress.org/users/alice"],
    present: ["Donate link:", "Tags:", "Requires PHP: 8.0"],
  },
  {
    slug: "readme-exclude-tags",
    label: "tags",
    absent: ["Tags:", "extend/plugins/tags/alpha"],
    present: ["Contributors:", "Donate link:", "License URI:"],
  },
  {
    slug: "readme-exclude-donate",
    label: "donate",
    absent: ["Donate link:", "example.com/donate"],
    present: ["Contributors:", "Tags:", "License URI:"],
  },
  {
    slug: "readme-exclude-requires",
    label: "requires",
    absent: ["Requires at least:", "Requires at least: 6.1"],
    present: ["Requires PHP: 8.0", "Tested up to: 6.8"],
  },
  {
    slug: "readme-exclude-tested",
    label: "tested",
    absent: ["Tested up to:", "Tested up to: 6.8"],
    present: ["Requires at least: 6.1", "Requires PHP: 8.0"],
  },
  {
    slug: "readme-exclude-license-uri",
    label: "license uri",
    absent: ["License URI:", "https://www.gnu.org/licenses/gpl-3.0.html"],
    present: ["License: GPLv3", "Stable tag:"],
  },
  {
    slug: "readme-exclude-stable",
    label: "stable",
    absent: ["Stable tag:", "Stable tag: 4.2.0"],
    present: ["License URI:", "License: GPLv3"],
    downloadHref: "http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip",
  },
];

for (const metaCase of metaExclusionCases) {
  test(`the readme shortcode honours exclude="${metaCase.label}"`, async ({
    page,
  }) => {
    await page.goto(`/${metaCase.slug}/`);

    const head = page.locator(".np-notepad .np-head");
    await expect(head).toBeVisible();

    const headText = await head.innerText();

    for (const phrase of metaCase.absent) {
      expect(headText).not.toContain(phrase);
    }

    for (const phrase of metaCase.present) {
      expect(headText).toContain(phrase);
    }

    if (metaCase.downloadHref) {
      await expect(
        page.locator(".np-links a.np-download-link"),
      ).toHaveAttribute("href", metaCase.downloadHref);
    }
  });
}

test("the readme shortcode exclude removes real sections and the links block", async ({
  page,
}) => {
  await page.goto("/readme-exclude-sections/");

  await expect(page.locator(".np-head")).toBeVisible();
  await expect(page.locator(".np-description")).toBeVisible();
  await expect(page.locator(".np-installation")).toHaveCount(0);
  await expect(page.locator(".np-changelog")).toHaveCount(0);
  await expect(page.locator(".np-links")).toHaveCount(0);

  const text = await page.locator(".np-notepad").innerText();
  expect(text).not.toContain("Install the meta plugin.");
  expect(text).not.toContain("Meta release.");
  expect(text).not.toContain("Download the latest version");
});

test('the readme shortcode exclude="links" removes only the links block', async ({
  page,
}) => {
  await page.goto("/readme-exclude-links/");

  await expect(page.locator(".np-head")).toBeVisible();
  await expect(page.locator(".np-description")).toBeVisible();
  await expect(page.locator(".np-installation")).toBeVisible();
  await expect(page.locator(".np-screenshots")).toBeVisible();
  await expect(page.locator(".np-changelog")).toBeVisible();
  await expect(page.locator(".np-links")).toHaveCount(0);

  const text = await page.locator(".np-notepad").innerText();
  expect(text).toContain("Meta fixture body.");
  expect(text).toContain("Meta release.");
  expect(text).not.toContain("Download the latest version");
});

// Existing behaviour: including only "links" writes no section divs,
// so the unconditional closing div leaks out of the wrapper and the links
// block renders after the empty .np-notepad element.
test('the readme shortcode include="links" renders the links block beside an empty notepad', async ({
  page,
}) => {
  await page.goto("/readme-include-links-only/");

  const notepad = page.locator(".np-notepad");
  await expect(notepad).toHaveCount(1);
  expect(await notepad.innerHTML()).toBe("<p></p>");
  expect((await notepad.innerText()).trim()).toBe("");
  await expect(page.locator(".np-notepad .np-links")).toHaveCount(0);

  const links = page.locator(".entry-content .np-links");
  await expect(links).toHaveCount(1);
  await expect(links).toBeVisible();
  await expect(links.locator("a.np-download-link")).toHaveText(
    "Download the latest version",
  );
  await expect(links.locator("a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/meta-plugin.4.2.0.zip",
  );
  await expect(page.locator(".np-head")).toHaveCount(0);
  await expect(page.locator(".np-description")).toHaveCount(0);
  await expect(page.locator(".np-changelog")).toHaveCount(0);
});

const includeCases = [
  {
    slug: "readme-include-sections",
    label: "description,changelog",
    sections: ["np-description", "np-changelog"],
    present: ["Meta fixture body.", "Meta release."],
    absent: [
      "Meta fixture description.",
      "Meta screenshot one.",
      "Download the latest version",
    ],
  },
  {
    slug: "readme-include-links",
    label: "description,links",
    sections: ["np-description", "np-links"],
    present: ["Meta fixture body.", "Download the latest version"],
    absent: [
      "Meta fixture description.",
      "Meta screenshot one.",
      "Meta release.",
    ],
  },
  {
    slug: "readme-include-head",
    label: "head",
    sections: ["np-head"],
    present: [
      "Contributors:",
      "Meta fixture description.",
      "Stable tag: 4.2.0",
    ],
    absent: [
      "Meta fixture body.",
      "Download the latest version",
      "Meta release.",
    ],
  },
];

for (const includeCase of includeCases) {
  test(`the readme shortcode honours include="${includeCase.label}"`, async ({
    page,
  }) => {
    await page.goto(`/${includeCase.slug}/`);

    const sections = await page
      .locator(".np-notepad > div")
      .evaluateAll((elements) => elements.map((element) => element.className));

    expect(sections).toEqual(includeCase.sections);

    const text = await page.locator(".np-notepad").innerText();

    for (const phrase of includeCase.present) {
      expect(text).toContain(phrase);
    }

    for (const phrase of includeCase.absent) {
      expect(text).not.toContain(phrase);
    }
  });
}

// Existing behaviour: "meta" is not a section name, so including only
// "meta" yields an empty notepad with this exact markup.
test('the readme shortcode include="meta" yields an empty notepad', async ({
  page,
}) => {
  await page.goto("/readme-include-meta/");

  const notepad = page.locator(".np-notepad");
  await expect(notepad).toHaveCount(1);
  expect(await notepad.innerHTML()).toBe("<p></p>");
  expect((await notepad.innerText()).trim()).toBe("");
  await expect(notepad.locator("a")).toHaveCount(0);
});

test("the readme shortcode ignore removes matching lines and preserves commas inside entries", async ({
  page,
}) => {
  await page.goto("/readme-ignore/");

  const notepad = page.locator(".np-notepad");
  const headText = await notepad.locator(".np-head").innerText();

  expect(headText).not.toContain("Contributors:");
  expect(headText).toContain("Donate link: https://example.com/donate");
  expect(headText).toContain("Tags: alpha, beta");

  const text = await notepad.innerText();
  expect(text).not.toContain("Meta fixture body.");
  expect(text).not.toContain("Install the meta plugin.");
  expect(text).toContain("Meta screenshot one.");
  expect(text).toContain("Meta release.");
  expect(text).toContain("Download the latest version");

  await expect(page.locator(".np-description h2")).toHaveText("Description");
  await expect(page.locator(".np-installation h2")).toHaveText("Installation");
});

test('the readme shortcode links="description" places the links block above the description heading', async ({
  page,
}) => {
  await page.goto("/readme-links-description/");

  await expect(page.locator(".np-links")).toHaveCount(1);
  await expect(page.locator(".np-notepad > .np-links")).toHaveCount(0);
  await expect(page.locator(".np-description .np-links")).toHaveCount(1);

  const descriptionChildren = await page
    .locator(".np-description")
    .evaluate((element) =>
      Array.from(element.children).map((child) => ({
        tag: child.tagName,
        className: child.className,
        text: child.textContent.trim().slice(0, 40),
      })),
    );

  expect(descriptionChildren[0].className).toBe("np-links");
  expect(descriptionChildren[1].tag).toBe("H2");
  expect(descriptionChildren[1].text).toBe("Description");
});

test("the readme shortcode renders mirror links in order with the link attributes", async ({
  page,
}) => {
  await page.goto("/readme-links-mirror/");

  const links = await page.locator(".np-links a").evaluateAll((anchors) =>
    anchors.map((anchor) => ({
      text: anchor.textContent,
      href: anchor.getAttribute("href"),
      target: anchor.getAttribute("target"),
      rel: anchor.getAttribute("rel"),
    })),
  );

  const expectedPrefix = [
    {
      text: "Download the latest version",
      href: "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip",
    },
    {
      text: "Download from mirror 1",
      href: "https://example.com/mirror-one.zip",
    },
    {
      text: "Download from mirror 2",
      href: "https://example.com/mirror-two.zip",
    },
  ];

  expect(links.slice(0, 3)).toEqual(
    expectedPrefix.map((link) => ({
      ...link,
      target: "_blank",
      rel: null,
    })),
  );
  expect(links.slice(3).map((link) => link.text)).toEqual([
    "Visit the official WordPress plugin page",
    "View for WordPress forum for this plugin",
  ]);

  for (const link of links) {
    expect(link.target).toBe("_blank");
    expect(link.rel).toBeNull();
  }
});

test("the readme shortcode applies target and nofollow to generated links", async ({
  page,
}) => {
  await page.goto("/readme-links-attributes/");

  const generatedSelectors = [
    '.np-head a[href^="http://profiles.wordpress.org/users/"]',
    '.np-head a[href^="http://wordpress.org/extend/plugins/tags/"]',
    ".np-links a",
  ];

  for (const selector of generatedSelectors) {
    const anchors = await page.locator(selector).evaluateAll((elements) =>
      elements.map((element) => ({
        target: element.getAttribute("target"),
        rel: element.getAttribute("rel"),
      })),
    );

    expect(anchors.length).toBeGreaterThan(0);

    for (const anchor of anchors) {
      expect(anchor.target).toBe("_self");
      expect(anchor.rel).toBe("nofollow");
    }
  }

  const untouchedSelectors = [
    '.np-head a[href="https://example.com/donate"]',
    '.np-head a[href="https://www.gnu.org/licenses/gpl-3.0.html"]',
    '.np-head a[href^="http://downloads.wordpress.org/plugin/meta-plugin."]',
  ];

  for (const selector of untouchedSelectors) {
    const anchors = await page.locator(selector).evaluateAll((elements) =>
      elements.map((element) => ({
        target: element.getAttribute("target"),
        rel: element.getAttribute("rel"),
      })),
    );

    expect(anchors.length).toBe(1);
    expect(anchors[0].target).toBeNull();
    expect(anchors[0].rel).toBeNull();
  }

  const mirrorTexts = await page
    .locator(".np-links a.np-download-link")
    .allTextContents();

  expect(mirrorTexts).toEqual([
    "Download the latest version",
    "Download from mirror 1",
    "Download from mirror 2",
  ]);
});

test("the readme shortcode accepts the _top target and trims nofollow values", async ({
  page,
}) => {
  await page.goto("/readme-target-top/");

  const generatedSelectors = [
    '.np-head a[href^="http://profiles.wordpress.org/users/"]',
    '.np-head a[href^="http://wordpress.org/extend/plugins/tags/"]',
    ".np-links a",
  ];

  for (const selector of generatedSelectors) {
    const anchors = await page.locator(selector).evaluateAll((elements) =>
      elements.map((element) => ({
        target: element.getAttribute("target"),
        rel: element.getAttribute("rel"),
      })),
    );

    expect(anchors.length).toBeGreaterThan(0);

    for (const anchor of anchors) {
      expect(anchor.target).toBe("_top");
      expect(anchor.rel).toBe("nofollow");
    }
  }
});

test("the readme shortcode version attribute fetches a numeric tag", async ({
  page,
}) => {
  await page.goto("/readme-version-tag/");

  const notepad = page.locator(".np-notepad");
  await expect(notepad).toContainText(
    "This is the tagged 1.0 fixture description.",
  );
  await expect(notepad).not.toContainText("This is the fixture description.");

  const headText = await page.locator(".np-head").innerText();
  expect(headText).toContain("Stable tag: 1.0");

  await expect(
    page.locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0/assets/screenshot-1.png",
  );
  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.zip",
  );
});

test("the readme shortcode version attribute falls back to trunk for non-numeric versions", async ({
  page,
}) => {
  await page.goto("/readme-version-nonnumeric/");

  const notepad = page.locator(".np-notepad");
  await expect(notepad).toContainText("This is the fixture description.");
  await expect(notepad).not.toContainText("tagged 1.0 fixture description.");

  await expect(
    page.locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0.0/assets/screenshot-1.png",
  );
  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip",
  );
});

test("the readme shortcode reports a missing tag when the version attribute cannot be fetched", async ({
  page,
}) => {
  await page.goto("/readme-version-missing/");

  const notepad = page.locator(".np-notepad");
  await expect(notepad).toBeVisible();
  await expect(notepad).toContainText(
    "README file could not be found or is malformed",
  );
  await expect(notepad).toContainText("Fixture Plugin");
  await expect(notepad.locator(".np-description")).toHaveCount(0);
});

test("the readme shortcode name attribute overrides the plugin name for URL content", async ({
  page,
}) => {
  await page.goto("/readme-url-name/");

  const notepad = page.locator(".np-notepad");
  await expect(notepad).toContainText("This is the fixture description.");

  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/Fixture%20Plugin.1.0.0.zip",
  );
  await expect(
    page.locator(
      '.np-links a[href="http://wordpress.org/extend/plugins/Fixture%20Plugin/"]',
    ),
  ).toHaveCount(1);
  await expect(
    page.locator(
      '.np-links a[href="http://wordpress.org/tags/Fixture%20Plugin"]',
    ),
  ).toHaveCount(1);
  await expect(
    page.locator(
      '.np-head a[href="http://downloads.wordpress.org/plugin/Fixture%20Plugin.1.0.0.zip"]',
    ),
  ).toHaveText("1.0.0");

  await expect(page.locator(".np-screenshots")).toContainText(
    "Could not find screenshot-1 image file",
  );
  await expect(page.locator(".np-screenshots img")).toHaveCount(0);
});

test("the readme shortcode derives the plugin name from the title for URL content without a name attribute", async ({
  page,
}) => {
  await page.goto("/readme-url/");

  await expect(
    page.locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/fixture-plugin/tags/1.0.0/assets/screenshot-1.png",
  );
  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/fixture-plugin.1.0.0.zip",
  );
  await expect(
    page.locator(
      'a[href="http://wordpress.org/extend/plugins/fixture-plugin/"]',
    ),
  ).toHaveCount(1);
});

test('the readme shortcode assets="yes" reads screenshots from the assets folder', async ({
  page,
}) => {
  await page.goto("/readme-assets/");

  await expect(
    page.locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/fixture-plugin/assets/screenshot-1.png",
  );
});

test("the readme shortcode shows the no-download message when the README has no stable tag", async ({
  page,
}) => {
  await page.goto("/readme-nostable/");

  const message = page.locator(".np-links span.np-download-link");
  await expect(message).toHaveText(
    "No download link is available as the version number could not be found",
  );
  await expect(message).toHaveAttribute("style", "color: #f00");
  await expect(page.locator(".np-links a.np-download-link")).toHaveCount(0);
  await expect(page.locator(".np-links a")).toHaveCount(2);
});
