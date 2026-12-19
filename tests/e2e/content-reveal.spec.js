const { test, expect } = require("./fixtures");

const expectedSections = [
  "np-description",
  "np-installation",
  "np-screenshots",
  "np-changelog",
  "np-links",
];

function expectedStarts(scrUrl, scrExt, hiddenTitle) {
  return [
    "Description",
    "Installation",
    "Screenshots",
    "Changelog",
    "Links",
  ].map((title) => ({
    heading: `<h2>%image% ${title}</h2>`,
    title,
    state: title === hiddenTitle ? "hide" : "show",
    scrUrl,
    scrExt,
  }));
}

test("the readme shortcode integrates with Content Reveal using the exact arguments", async ({
  page,
}) => {
  await page.goto("/readme-content-reveal/");

  const notepads = page.locator(".np-notepad");
  await expect(notepads).toHaveCount(2);

  const expectedPerNotepad = [
    expectedStarts("https://example.com/reveal-a/", "png", "Changelog"),
    expectedStarts("https://example.com/reveal-b/", "gif", "Description"),
  ];

  for (let index = 0; index < expectedPerNotepad.length; index++) {
    const notepad = notepads.nth(index);

    const data = await notepad.evaluate((element) => {
      const sections = Array.from(element.children);
      return {
        sectionClasses: sections.map((section) => section.className),
        headingCount: element.querySelectorAll("h2").length,
        starts: Array.from(element.querySelectorAll(".acr-stub-start")).map(
          (stub) => ({
            heading: stub.getAttribute("data-heading"),
            title: stub.getAttribute("data-title"),
            state: stub.getAttribute("data-state"),
            scrUrl: stub.getAttribute("data-scr-url"),
            scrExt: stub.getAttribute("data-scr-ext"),
          }),
        ),
        ends: element.querySelectorAll(".acr-stub-end").length,
        sectionEdges: sections
          .filter((section) => section.className !== "np-head")
          .map((section) => ({
            className: section.className,
            firstClass: section.firstElementChild
              ? section.firstElementChild.className
              : null,
            lastClass: section.lastElementChild
              ? section.lastElementChild.className
              : null,
          })),
        headStubCount: element.querySelectorAll(
          ".np-head .acr-stub-start, .np-head .acr-stub-end",
        ).length,
      };
    });

    expect(data.sectionClasses).toEqual(["np-head", ...expectedSections]);
    expect(data.headingCount).toBe(0);
    expect(data.starts).toEqual(expectedPerNotepad[index]);
    expect(data.ends).toBe(5);
    expect(data.headStubCount).toBe(0);
    expect(data.sectionEdges).toEqual(
      expectedSections.map((className) => ({
        className,
        firstClass: "acr-stub-start",
        lastClass: "acr-stub-end",
      })),
    );
  }

  await expect(page.locator(".acr-stub-start")).toHaveCount(10);
  await expect(page.locator(".acr-stub-end")).toHaveCount(10);
  await expect(page.locator(".acr-stub-end").first()).toHaveJSProperty(
    "outerHTML",
    '<div class="acr-stub-end"></div>',
  );
});

test("the Content Reveal stub does not affect other pages", async ({
  page,
}) => {
  await page.goto("/readme-smoke/");

  await expect(page.locator(".acr-stub-start")).toHaveCount(0);
  await expect(page.locator(".acr-stub-end")).toHaveCount(0);
  await expect(page.locator(".np-notepad h2")).toHaveCount(5);
  await expect(
    page.getByRole("heading", { level: 2, name: "Description" }),
  ).toBeVisible();
});
