const { defineConfig, devices } = require("@playwright/test");

const baseURL = process.env.WP_BASE_URL ?? "http://localhost:8889";

if (/:8888\b/.test(baseURL)) {
  throw new Error(
    `Refusing to run end-to-end tests against ${baseURL}. ` +
      "The tests must target the wp-env tests environment (default http://localhost:8889), never the development site on port 8888.",
  );
}

module.exports = defineConfig({
  testDir: "./tests/e2e",
  globalSetup: "./tests/e2e/global.setup.js",
  outputDir: "temp/playwright",
  timeout: 30_000,
  expect: { timeout: 5_000 },
  retries: 0,
  workers: 1,
  fullyParallel: false,
  reporter: [["list"]],
  use: {
    baseURL,
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
    video: "retain-on-failure",
  },
  projects: [
    {
      name: "chromium",
      use: {
        ...devices["Desktop Chrome"],
        viewport: { width: 1600, height: 1000 },
      },
    },
  ],
});
