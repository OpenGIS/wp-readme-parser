const { test, expect, login } = require("./fixtures");

test("the plugin is active and exposes a support link", async ({ page }) => {
  await login(page);
  await page.goto("/wp-admin/plugins.php");

  let row = page.locator(
    'tr[data-plugin="wp-readme-parser/wp-readme-parser.php"]',
  );

  if ((await row.count()) === 0) {
    row = page.locator("tr", { hasText: "Plugin README Parser" });
  }

  await expect(row).toHaveCount(1);
  await expect(row).toHaveClass(/active/);
  await expect(row).toContainText("Plugin README Parser");

  const support = row.getByRole("link", { name: "Support" });
  await expect(support).toHaveAttribute(
    "href",
    "https://wordpress.org/support/plugin/wp-readme-parser",
  );
});
