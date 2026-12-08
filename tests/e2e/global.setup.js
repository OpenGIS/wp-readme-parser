const path = require("path");
const { execFileSync } = require("child_process");

const WP_ENV = path.join(
  __dirname,
  "..",
  "..",
  "node_modules",
  ".bin",
  "wp-env",
);
const baseURL = process.env.WP_BASE_URL ?? "http://localhost:8889";

function run(...args) {
  execFileSync(WP_ENV, ["--config=.wp-env.tests.json", ...args], {
    stdio: "inherit",
    timeout: 120_000,
  });
}

function themeIsInstalled(slug) {
  try {
    execFileSync(
      WP_ENV,
      [
        "--config=.wp-env.tests.json",
        "run",
        "cli",
        "wp",
        "theme",
        "is-installed",
        slug,
      ],
      { stdio: "pipe", timeout: 120_000 },
    );
    return true;
  } catch {
    return false;
  }
}

module.exports = async function globalSetup() {
  let response;

  try {
    response = await fetch(baseURL, { signal: AbortSignal.timeout(5000) });
  } catch (error) {
    throw new Error(
      `The wp-env tests environment is not reachable at ${baseURL}. ` +
        `Start it with "npm run env:tests:start" and try again. (${error.message})`,
    );
  }

  if (!response.ok) {
    throw new Error(
      `The wp-env tests environment returned HTTP ${response.status} at ${baseURL}. ` +
        'Start it with "npm run env:tests:start" and try again.',
    );
  }

  run("run", "cli", "wp", "plugin", "activate", "wp-readme-parser");

  let theme = "twentytwentyfive";

  if (themeIsInstalled("twentytwentyfive")) {
    run("run", "cli", "wp", "theme", "activate", theme);
  } else if (themeIsInstalled("twentytwentyfour")) {
    theme = "twentytwentyfour";
    run("run", "cli", "wp", "theme", "activate", theme);
  } else {
    throw new Error(
      "Neither twentytwentyfive nor twentytwentyfour is installed in the tests environment.",
    );
  }

  console.log(`Activated theme: ${theme}`);

  run(
    "run",
    "cli",
    "wp",
    "eval-file",
    "wp-content/plugins/wp-readme-parser/tests/fixtures/seed.php",
  );
};
