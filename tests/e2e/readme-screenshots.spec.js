const { test, expect } = require("./fixtures");

test("the readme shortcode resolves screenshot extensions in priority order and spaces screenshots", async ({
  page,
}) => {
  await page.goto("/readme-screenshots/");

  const data = await page.evaluate(() => {
    const container = document.querySelector(".np-screenshots");
    const images = Array.from(container.querySelectorAll("img"));

    return {
      images: images.map((image) => ({
        src: image.getAttribute("src"),
        alt: image.getAttribute("alt"),
        title: image.getAttribute("title"),
        className: image.className,
        breaksBefore: (() => {
          let count = 0;
          let sibling = image.previousElementSibling;

          while (sibling && sibling.tagName === "BR") {
            count++;
            sibling = sibling.previousElementSibling;
          }

          return count;
        })(),
      })),
      errors: Array.from(container.querySelectorAll("p"))
        .filter((paragraph) => paragraph.textContent.includes("Could not find"))
        .map((paragraph) => ({
          text: paragraph.textContent,
          style: paragraph.getAttribute("style"),
        })),
    };
  });

  expect(data.images).toEqual([
    {
      src: "http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-1.png",
      alt: "Screens Plugin Screenshot 1",
      title: "Screens Plugin Screenshot 1",
      className: "np-screenshot1",
      breaksBefore: 0,
    },
    {
      src: "http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-2.gif",
      alt: "Screens Plugin Screenshot 2",
      title: "Screens Plugin Screenshot 2",
      className: "np-screenshot2",
      breaksBefore: 2,
    },
    {
      src: "http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-3.jpg",
      alt: "Screens Plugin Screenshot 3",
      title: "Screens Plugin Screenshot 3",
      className: "np-screenshot3",
      breaksBefore: 2,
    },
    {
      src: "http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-4.jpeg",
      alt: "Screens Plugin Screenshot 4",
      title: "Screens Plugin Screenshot 4",
      className: "np-screenshot4",
      breaksBefore: 2,
    },
    {
      src: "http://plugins.svn.wordpress.org/screens-plugin/tags/3.0.0/assets/screenshot-6.png",
      alt: "Screens Plugin Screenshot 6",
      title: "Screens Plugin Screenshot 6",
      className: "np-screenshot6",
      breaksBefore: 2,
    },
  ]);

  expect(data.errors).toHaveLength(1);
  expect(data.errors[0].text).toBe(
    "Plugin README Parser: Could not find screenshot-5 image file",
  );
  expect(data.errors[0].style).toContain("color: #f00");
  expect(data.errors[0].style).toContain("font-weight: bold");
  await expect(page.locator(".np-screenshots img.np-screenshot5")).toHaveCount(
    0,
  );
});

test("the readme shortcode uses the trunk assets folder when the stable tag is trunk", async ({
  page,
}) => {
  await page.goto("/readme-trunk/");

  await expect(
    page.locator(".np-screenshots img.np-screenshot1"),
  ).toHaveAttribute(
    "src",
    "http://plugins.svn.wordpress.org/trunk-plugin/trunk/assets/screenshot-1.png",
  );
  await expect(page.locator(".np-head")).toContainText("Stable tag: trunk");
  await expect(page.locator(".np-links a.np-download-link")).toHaveAttribute(
    "href",
    "http://downloads.wordpress.org/plugin/trunk-plugin.trunk.zip",
  );
});
