---
git_hash: "39fa9b09323b1c4592d9f5da8753d8a4afa887c2"
modified: "2026-12-19"
---

# Project Documentation

Developer-focused documentation for the [Plugin README Parser](../README.md) codebase.

## Reading Order

1. [Getting started](1.start.md) — setup, local development, PHP unit tests and linting, the end-to-end harness, the generated README workflow, release packaging, and CI
2. [Plugin Check and code quality](2.plugin-check.md) — scan commands, ignore-file rules, namespaced architecture, remediation, and accepted findings

## Quick Links

- [Main README](../README.md) — generated from `readme.txt`
- [README source](../readme.txt)
- [README generator](../scripts/build-readme.mjs)
- [Plugin bootstrap](../wp-readme-parser.php)
- [Legacy compatibility shim](../includes/compat.php)
- [Namespaced source](../src/)
- [Unit tests](../tests/Unit/)
- [End-to-end tests](../tests/e2e/)
- [Composer configuration](../composer.json)
- [Coding standards ruleset](../phpcs.xml.dist)
- [Test workflow](../.github/workflows/tests.yml)
- [Deploy and release workflow](../.github/workflows/main.yml)

## Documentation Coverage

This documentation covers:

- Local development with Composer, wp-env, and the Playwright end-to-end harness
- PHP unit tests with Pest, PHPCS coding standards, and the Markdown parity fixtures
- The generated README workflow: `readme.txt` as the single source of truth, the Node generator, and the CI check
- Continuous integration, version checks, dry runs, release packaging and archive verification, and the deploy and release workflow
- WordPress Plugin Check tooling and the `.pcpignore` exclusions
- The namespaced architecture introduced in 2.0.0, source-level security remediation, and accepted findings

For the shortcode API and feature details, see [readme.txt](../readme.txt) — the source of the generated [README.md](../README.md) — and the source code.
