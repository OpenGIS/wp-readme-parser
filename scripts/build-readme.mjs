#!/usr/bin/env node
import { readFileSync, writeFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const scriptDir = dirname(fileURLToPath(import.meta.url));
const projectRoot = resolve(scriptDir, "..");
const sourcePath = join(projectRoot, "readme.txt");
const outputPath = join(projectRoot, "README.md");

const metadataLabels = new Map([
  ["contributors", "Contributors"],
  ["tags", "Tags"],
  ["donate link", "Donate link"],
  ["requires at least", "Requires at least"],
  ["tested up to", "Tested up to"],
  ["requires php", "Requires PHP"],
  ["stable tag", "Stable tag"],
  ["license", "License"],
  ["license uri", "License URI"],
]);

const TITLE_PATTERN = /^ {0,3}===\s*(.+?)\s*===\s*$/;
const SECTION_PATTERN = /^ {0,3}==\s*(.+?)\s*==\s*$/;
const SUBHEADING_PATTERN = /^ {0,3}=\s*(.+?)\s*=\s*$/;
const METADATA_PATTERN = /^([A-Za-z][A-Za-z0-9 ./-]*):\s*(.*)$/;
const FENCE_START_PATTERN = /^ {0,3}(`{3,}|~{3,})(.*)$/;
const FENCE_END_PATTERN = /^ {0,3}(`{3,}|~{3,})[ \t]*$/;
const INDENTED_CODE_PATTERN = /^(?: {4}|\t)/;
const LIST_START_PATTERN = /^ {0,3}(?:[*+-]|\d+\.)\s+/;
const BLOCKQUOTE_PATTERN = /^ {0,3}>/;

function rtrim(value) {
  return value.replace(/[ \t]+$/, "");
}

function isFenceStart(line) {
  const match = line.match(FENCE_START_PATTERN);
  if (!match) {
    return false;
  }

  if (match[1][0] === "`" && match[2].includes("`")) {
    return false;
  }

  return true;
}

function isHeading(line) {
  return (
    TITLE_PATTERN.test(line) ||
    SECTION_PATTERN.test(line) ||
    SUBHEADING_PATTERN.test(line)
  );
}

function isListStart(line) {
  return LIST_START_PATTERN.test(line);
}

function isBlockquote(line) {
  return BLOCKQUOTE_PATTERN.test(line);
}

function isBlockStart(line) {
  return (
    isFenceStart(line) ||
    INDENTED_CODE_PATTERN.test(line) ||
    isHeading(line) ||
    isListStart(line) ||
    isBlockquote(line)
  );
}

function convertHeading(line) {
  let match = line.match(TITLE_PATTERN);
  if (match) {
    return `# ${match[1].trim()}`;
  }

  match = line.match(SECTION_PATTERN);
  if (match) {
    return `## ${match[1].trim()}`;
  }

  match = line.match(SUBHEADING_PATTERN);
  if (match) {
    return `### ${match[1].trim()}`;
  }

  return null;
}

function readFencedCodeBlock(lines, startIndex) {
  const opening = lines[startIndex].match(FENCE_START_PATTERN);
  const fenceChar = opening[1][0];
  const fenceLength = opening[1].length;
  const blockLines = [lines[startIndex]];
  let index = startIndex + 1;

  while (index < lines.length) {
    const line = lines[index];
    blockLines.push(line);
    index += 1;

    const closing = line.match(FENCE_END_PATTERN);
    if (
      closing &&
      closing[1][0] === fenceChar &&
      closing[1].length >= fenceLength
    ) {
      break;
    }
  }

  return { block: blockLines.join("\n"), index };
}

function readIndentedCodeBlock(lines, startIndex) {
  const blockLines = [lines[startIndex]];
  let index = startIndex + 1;

  while (index < lines.length) {
    const line = lines[index];

    if (INDENTED_CODE_PATTERN.test(line)) {
      blockLines.push(line);
      index += 1;
      continue;
    }

    if (line.trim() === "") {
      let nextIndex = index;
      while (nextIndex < lines.length && lines[nextIndex].trim() === "") {
        nextIndex += 1;
      }

      if (
        nextIndex < lines.length &&
        INDENTED_CODE_PATTERN.test(lines[nextIndex])
      ) {
        while (index < nextIndex) {
          blockLines.push("");
          index += 1;
        }
        continue;
      }
    }

    break;
  }

  return { block: blockLines.join("\n"), index };
}

function readListBlock(lines, startIndex) {
  const blockLines = [rtrim(lines[startIndex])];
  let index = startIndex + 1;

  while (index < lines.length) {
    const line = lines[index];

    if (line.trim() === "") {
      break;
    }

    if (isFenceStart(line) || isHeading(line) || isBlockquote(line)) {
      break;
    }

    if (isListStart(line) || /^[ \t]+/.test(line)) {
      blockLines.push(rtrim(line));
      index += 1;
      continue;
    }

    break;
  }

  return { block: blockLines.join("\n"), index };
}

function readBlockquoteBlock(lines, startIndex) {
  const blockLines = [];
  let index = startIndex;

  while (index < lines.length && isBlockquote(lines[index])) {
    blockLines.push(rtrim(lines[index]));
    index += 1;
  }

  return { block: blockLines.join("\n"), index };
}

function readParagraphBlock(lines, startIndex) {
  const blockLines = [];
  let index = startIndex;

  while (
    index < lines.length &&
    lines[index].trim() !== "" &&
    !isBlockStart(lines[index])
  ) {
    blockLines.push(rtrim(lines[index]));
    index += 1;
  }

  return { block: blockLines.join("\n"), index };
}

function parseBodyBlocks(lines) {
  const blocks = [];
  let index = 0;

  while (index < lines.length) {
    const line = lines[index];

    if (line.trim() === "") {
      index += 1;
      continue;
    }

    if (isFenceStart(line)) {
      const fenced = readFencedCodeBlock(lines, index);
      blocks.push(fenced.block);
      index = fenced.index;
      continue;
    }

    if (INDENTED_CODE_PATTERN.test(line)) {
      const indented = readIndentedCodeBlock(lines, index);
      blocks.push(indented.block);
      index = indented.index;
      continue;
    }

    const heading = convertHeading(line);
    if (heading) {
      blocks.push(heading);
      index += 1;
      continue;
    }

    if (isListStart(line)) {
      const list = readListBlock(lines, index);
      blocks.push(list.block);
      index = list.index;
      continue;
    }

    if (isBlockquote(line)) {
      const blockquote = readBlockquoteBlock(lines, index);
      blocks.push(blockquote.block);
      index = blockquote.index;
      continue;
    }

    const paragraph = readParagraphBlock(lines, index);
    blocks.push(paragraph.block);
    index = paragraph.index;
  }

  return blocks;
}

function buildReadme(source) {
  const lines = source.replace(/\r\n?/g, "\n").split("\n");
  let index = 0;

  while (index < lines.length && lines[index].trim() === "") {
    index += 1;
  }

  const titleMatch = lines[index]?.match(TITLE_PATTERN);
  if (!titleMatch) {
    throw new Error("readme.txt must start with a '=== Title ===' heading.");
  }

  const blocks = [`# ${titleMatch[1].trim()}`];
  index += 1;

  const metadata = [];
  while (index < lines.length) {
    const line = lines[index];
    if (line.trim() === "") {
      break;
    }

    const match = line.match(METADATA_PATTERN);
    if (!match) {
      break;
    }

    const key = match[1].trim().replace(/\s+/g, " ").toLowerCase();
    const label = metadataLabels.get(key);
    if (!label) {
      break;
    }

    metadata.push({ label, value: match[2].trim() });
    index += 1;
  }

  if (metadata.length > 0) {
    blocks.push(
      metadata
        .map(({ label, value }) =>
          value ? `- **${label}:** ${value}` : `- **${label}:**`,
        )
        .join("\n"),
    );
  }

  const bodyBlocks = parseBodyBlocks(lines.slice(index));
  blocks.push(...bodyBlocks);

  return `${blocks.join("\n\n")}\n`;
}

function main() {
  const args = process.argv.slice(2);
  const unknownArgs = args.filter((arg) => arg !== "--check");
  if (unknownArgs.length > 0) {
    throw new Error(`Unknown argument(s): ${unknownArgs.join(" ")}`);
  }

  const checkOnly = args.includes("--check");

  let source;
  try {
    source = readFileSync(sourcePath, "utf8");
  } catch (error) {
    if (error.code === "ENOENT") {
      throw new Error(`readme.txt not found at ${sourcePath}.`);
    }
    throw new Error(`Could not read readme.txt: ${error.message}`);
  }

  const generated = buildReadme(source);

  if (checkOnly) {
    let existing;
    try {
      existing = readFileSync(outputPath);
    } catch (error) {
      if (error.code === "ENOENT") {
        throw new Error(
          `README.md not found at ${outputPath}. Run \`npm run readme\` to generate it.`,
        );
      }
      throw new Error(`Could not read README.md: ${error.message}`);
    }

    if (!existing.equals(Buffer.from(generated, "utf8"))) {
      console.error(
        "README.md is out of date with readme.txt. Run `npm run readme` to regenerate it.",
      );
      process.exitCode = 1;
      return;
    }

    console.log("README.md is up to date with readme.txt.");
    return;
  }

  try {
    writeFileSync(outputPath, generated, "utf8");
  } catch (error) {
    throw new Error(`Could not write README.md: ${error.message}`);
  }

  console.log("Generated README.md from readme.txt.");
}

try {
  main();
} catch (error) {
  console.error(`Error: ${error.message}`);
  process.exitCode = 1;
}
