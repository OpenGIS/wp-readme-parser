# HELP KEEP THIS PLUGIN ALIVE!

Your input is needed:

- [Via GitHub](https://github.com/OpenGIS/wp-readme-parser/issues/34)
- [Via WordPress](https://wordpress.org/support/topic/cve-2025-8720-flagged-by-jetpack-and-wordfence)

Thanks!

---

# Plugin README Parser

<img src="https://ps.w.org/wp-readme-parser/assets/icon.svg" width=128px align="left" style="padding-right: 20px">WordPress README files are formatted using a version of the Markdown language. This plugin can be used to convert these to XHTML and display on a post or page of your site.

It's ideal for plugin developers who wish to add instructions to their own site without having to duplicate effort.

Features include...

- Convert your markdown README to XHTML and display in any post or page
- Use shortcodes or a direct PHP function call
- Responsive output of screenshots
- Output is cached for maximum performance
- Links automatically added to author and tag information
- Download links added
- Ability to specify which sections of the readme to exclude
- Can also omit specific lines of text
- Extra shortcodes available to display plugin banners and to return specific plugin data (download link, version number, etc)
- Google Translation suppressed on code output

Plugin README Parser uses [PHP Markdown Extra](http://michelf.com/projects/php-markdown/extra/ "PHP Markdown Extra") by Michel Fortin.

Iconography is courtesy of [Flatart](https://www.freepik.com/flatart) ♥️

### Reviews & Mentions

[WPCandy](http://wpcandy.com/reports/wp-readme-parser-plugin-converts-plugins-readme-into-blog-ready-xhtml?utm_source=feedburner&utm_medium=feed&utm_campaign=Feed%3A+wpcandy+%28WPCandy+-+The+Best+of+WordPress%29 "WPCandy") - WP README Parser Plugin converts Plugin's readme into blog-ready XHTML

<p align="right"><a href="https://wordpress.org/plugins/wp-readme-parser/"><img src="https://img.shields.io/wordpress/plugin/dt/wp-readme-parser?label=wp.org%20downloads&style=for-the-badge">&nbsp;<img src="https://img.shields.io/wordpress/plugin/stars/wp-readme-parser?color=orange&style=for-the-badge"></a></p>

## Development

### Requirements

- Node.js 22+
- npm
- Docker

### Setup

```sh
npm install
npm run test:e2e:install
```

The second command downloads Chromium for Playwright and only needs running once.

### Local environment

```sh
npm run dev
```

This starts the development environment defined in `.wp-env.json` at <http://localhost:8888> (admin / password). Stop it with `npm run env:stop`. The environment installs Plugin Check alongside the plugin, so `npm run check:plugin` is available.

### Testing

```sh
npm run env:tests:start
npm run test:e2e
npm run env:tests:stop
```

The end-to-end suite runs against a dedicated wp-env tests environment (`.wp-env.tests.json`) at <http://localhost:8889> — never the development site. It mocks WordPress.org HTTP, so it runs offline.

Other useful commands:

- `npm run seed:tests` — seed the fixture pages into the tests environment
- `npm run test:e2e:ui` — run the suite in Playwright's interactive UI
- `npm run format` / `npm run format:check` — format or verify the harness files
- `npm run check:plugin` — run WordPress Plugin Check against the plugin in the development environment

### Plugin Check

> [!NOTE]
> Plugin Check reports `trademarked_term` warnings for the plugin name because it contains the restricted term "plugin". These warnings are accepted and expected; the plugin should still report no errors.

The scan's file exclusions are configured by `.pcpignore`, which keeps development-only files out of the report. See [Plugin Check and code quality](docs/2.plugin-check.md) for the ignore-file semantics and the accepted findings.

## Further Reading

- [Getting started](docs/1.start.md)
- [Plugin Check and code quality](docs/2.plugin-check.md)
- [Full docs index](docs/README.md)
