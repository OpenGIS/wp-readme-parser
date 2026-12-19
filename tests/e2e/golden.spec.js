const fs = require("fs");
const path = require("path");
const { test, expect } = require("./fixtures");

const GOLDEN_DIR = path.join(__dirname, "..", "fixtures", "golden");
const UPDATE_GOLDENS = process.env.UPDATE_GOLDENS === "1";

const GOLDEN_PAGES = [
  "golden-rich",
  "golden-links-description",
  "golden-exclude",
  "golden-include",
  "golden-attributes",
  "readme-meta",
  "readme-assets",
  "readme-url-name",
  "readme-trunk",
  "readme-screenshots",
];

function normaliseVersionComment(comment) {
  if (typeof comment !== "string") {
    return comment;
  }

  return comment.replace(
    /v\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?/,
    "v{{VERSION}}",
  );
}

function extractPluginOutput(page) {
  return page.evaluate(() => {
    const notepad = document.querySelector(".np-notepad");

    if (!notepad) {
      return null;
    }

    const previousMeaningfulSibling = (node) => {
      let sibling = node.previousSibling;

      while (
        sibling &&
        sibling.nodeType === Node.TEXT_NODE &&
        sibling.nodeValue.trim() === ""
      ) {
        sibling = sibling.previousSibling;
      }

      return sibling;
    };

    const nextMeaningfulSibling = (node) => {
      let sibling = node.nextSibling;

      while (
        sibling &&
        sibling.nodeType === Node.TEXT_NODE &&
        sibling.nodeValue.trim() === ""
      ) {
        sibling = sibling.nextSibling;
      }

      return sibling;
    };

    const previous = previousMeaningfulSibling(notepad);
    const next = nextMeaningfulSibling(notepad);

    return {
      innerHTML: notepad.innerHTML,
      openingComment:
        previous && previous.nodeType === Node.COMMENT_NODE
          ? previous.nodeValue
          : null,
      closingComment:
        next && next.nodeType === Node.COMMENT_NODE ? next.nodeValue : null,
    };
  });
}

for (const slug of GOLDEN_PAGES) {
  test(`golden output matches the committed fixture for ${slug}`, async ({
    page,
  }) => {
    await page.goto(`/${slug}/`);

    const actual = await extractPluginOutput(page);

    expect(actual, `No .np-notepad element found on /${slug}/`).not.toBeNull();

    // The wrapper version comment is normalised so a later version bump does
    // not require regenerating the committed golden markup.
    expect(normaliseVersionComment(actual.openingComment)).toBe(
      " Plugin README Parser v{{VERSION}} ",
    );
    expect(actual.closingComment).toBe(" End of Plugin README Parser code ");

    const goldenPath = path.join(GOLDEN_DIR, `${slug}.html`);

    if (UPDATE_GOLDENS) {
      fs.mkdirSync(GOLDEN_DIR, { recursive: true });
      fs.writeFileSync(goldenPath, actual.innerHTML, "utf8");
    }

    const expected = fs.readFileSync(goldenPath, "utf8");

    expect(actual.innerHTML).toBe(expected);
  });
}
