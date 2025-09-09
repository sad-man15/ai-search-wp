# Repository Guidelines

## Project Structure & Module Organization
- `src/` — Core plugin code (PHP in `src/php/`, JS/TS in `src/js/`).
- `includes/` — Small PHP helpers and service classes (autoloaded via Composer).
- `assets/` — Built JS/CSS, images, and fonts. Do not edit generated files.
- `templates/` — PHP view fragments loaded from the plugin.
- `tests/` — Unit and integration tests (`tests/phpunit/`, `tests/js/`).
- `scripts/` — Local tooling (build/test/dev helpers).
- Example: `src/php/Search/Indexer.php`, `src/js/components/SearchBox.tsx`, `templates/results.php`.

## Build, Test, and Development Commands
- `composer install` — Install PHP dependencies (and autoloader).
- `npm ci` — Install Node dependencies reproducibly.
- `npm run dev` — Start asset watch/build for local development.
- `npm run build` — Produce minified production assets to `assets/`.
- `npm test` — Run JS/TS tests (Jest/Vitest).
- `vendor/bin/phpunit` — Run PHP tests.
- WordPress local: `wp-env start` or use `wp-cli` to activate the plugin: `wp plugin activate ai-search-wp`.

## Coding Style & Naming Conventions
- PHP: PSR-12, 4-space indent, strict types where possible. Classes `PascalCase` with `AIS_` namespace/prefix. Functions `snake_case` when global.
- JS/TS: 2-space indent, `camelCase` for variables/functions, `PascalCase` for React components.
- Run formatters: `composer run lint` (PHP_CodeSniffer) and `npm run lint` + `npm run format` (ESLint/Prettier) before commits.
- Internationalization: Text domain `ai-search-wp`; escape output (`esc_html`, `wp_kses`) and use nonces for actions.

## Testing Guidelines
- Frameworks: PHPUnit for PHP; Jest/Vitest for JS/TS.
- Structure: `tests/phpunit/Unit/...Test.php`, `tests/phpunit/Integration/...Test.php`, `tests/js/**/*.test.ts`.
- Coverage: Target ≥80% for core search/index modules.
- Run: `vendor/bin/phpunit --testsuite Unit`, `npm test -- --watch`.

## Commit & Pull Request Guidelines
- Commits: Follow Conventional Commits: `feat:`, `fix:`, `docs:`, `chore:`, `refactor:`, `test:`. Example: `feat(search): add fuzzy matching to query parser`.
- Branches: `type/short-topic` (e.g., `fix/indexer-timeouts`).
- PRs: Include purpose, linked issues (`Closes #123`), implementation notes, test coverage summary, and screenshots/GIFs for UI changes. Keep PRs focused and under ~300 lines when possible.

## Security & Configuration
- Never commit secrets; use `.env` and `wp-config.php` constants. Add `.env` to `.gitignore`.
- Validate and sanitize all inputs; escape all outputs; verify nonces and capabilities for admin actions.
- Review third-party deps with `npm audit` and `composer audit`.

