const { test, expect } = require("./fixtures");

const bannerCases = [
  {
    slug: "banner-png-large",
    alt: "Banner Png Large Banner",
    src: "http://plugins.svn.wordpress.org/banner-png-large/assets/banner-1544x500.png",
  },
  {
    slug: "banner-jpg-large",
    alt: "Banner Jpg Large Banner",
    src: "http://plugins.svn.wordpress.org/banner-jpg-large/assets/banner-1544x500.jpg",
  },
  {
    slug: "banner-png-small",
    alt: "Banner Png Small Banner",
    src: "http://plugins.svn.wordpress.org/banner-png-small/assets/banner-772x250.png",
  },
  {
    slug: "banner-jpg-small",
    alt: "Banner Jpg Small Banner",
    src: "http://plugins.svn.wordpress.org/banner-jpg-small/assets/banner-772x250.jpg",
  },
  {
    slug: "banner-both-large",
    alt: "Banner Both Large Banner",
    src: "http://plugins.svn.wordpress.org/banner-both-large/assets/banner-1544x500.png",
  },
  {
    slug: "banner-both-small",
    alt: "Banner Both Small Banner",
    src: "http://plugins.svn.wordpress.org/banner-both-small/assets/banner-772x250.png",
  },
  {
    slug: "banner-jpg-over-small",
    alt: "Banner Jpg Over Small Banner",
    src: "http://plugins.svn.wordpress.org/banner-jpg-over-small/assets/banner-1544x500.jpg",
  },
];

for (const bannerCase of bannerCases) {
  test(`the readme_banner shortcode selects the banner for ${bannerCase.slug}`, async ({
    page,
  }) => {
    await page.goto(`/${bannerCase.slug}/`);

    const images = page.locator(".entry-content img");
    await expect(images).toHaveCount(1);

    const image = images.first();
    await expect(image).toHaveAttribute("src", bannerCase.src);
    await expect(image).toHaveAttribute("alt", bannerCase.alt);
    await expect(image).toHaveAttribute("title", bannerCase.alt);

    const wrapper = await image.evaluate((element) => ({
      tag: element.parentElement.tagName,
      style: element.parentElement.getAttribute("style"),
    }));

    expect(wrapper).toEqual({ tag: "DIV", style: "max-width: 100%;" });
  });
}

test("the readme_banner shortcode outputs nothing when no banner file exists", async ({
  page,
}) => {
  await page.goto("/banner-none/");

  const content = page.locator(".entry-content");
  await expect(content.locator("img")).toHaveCount(0);
  await expect(content).not.toContainText("Plugin README Parser");
  expect((await content.innerText()).trim()).toBe("Before After");
});

test("the readme_banner shortcode reports an error when the plugin name is empty", async ({
  page,
}) => {
  await page.goto("/banner-empty/");

  const content = page.locator(".entry-content");
  await expect(content.locator("img")).toHaveCount(0);

  const error = content.locator("p", {
    hasText: "Plugin README Parser: No plugin name was supplied for banner",
  });

  await expect(error).toHaveCount(1);
  await expect(error).toHaveAttribute(
    "style",
    "color: #f00; font-weight: bold;",
  );

  const text = await content.innerText();
  expect(text).toContain("Before");
  expect(text).toContain("After");
});
