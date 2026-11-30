# Changelog

All notable changes to KuCena are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions use
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] — 2026-11-30

First self-hosted release. Covers phases 1–5 of
[PLANNED_PHASES.md](PLANNED_PHASES.md) plus several planned extras.

### Added

**Foundation**

- Laravel 13 application with Blade, Alpine.js, and Tailwind CSS.
- Dark theme by default, responsive layout with a desktop sidebar and mobile
  bottom navigation.
- Authentication (Breeze-style: login, registration, password reset, email
  verification, profile management).
- Migrations for users, categories, ingredients, products, inventory items,
  inventory movements, recipes, recipe ingredients, meal plans, and cooked
  entries.
- Default category seed data with support for custom categories.

**Inventory**

- Fresh/generic ingredient inventory: name, category, quantity, unit, optional
  expiry date, image, and notes.
- Packaged/branded products with brand, optional barcode, package size, and a
  link to a generic ingredient.
- Quick Add workflow, inline editing, and deletion.
- Expiring-soon dashboard.
- Inventory movement history.

**Recipes**

- Full recipe CRUD with ordered instruction steps, tags, servings, and images.
- Ingredient availability calculation with per-ingredient status and
  `available / total` summary.
- Compatible unit conversion (`kg ↔ g`, `L ↔ ml`, `tsp ↔ ml`, `tbsp ↔ ml`,
  `pcs ↔ pcs`); unsupported conversions are flagged for manual review.
- Ready to Cook and Almost Ready filters.
- Favorite recipes.
- Cook now action with cooked-entry history and optional inventory deduction.
- Recipe import from a URL: JSON-LD parsing, OpenGraph fallback, preview before
  save, SSRF protection, and remote image handling.

**Meal planner**

- Weekly calendar with Breakfast / Lunch / Dinner slots.
- Assign, replace, and remove recipes per day and slot.
- Previous/next week navigation.
- Per-meal ingredient availability display.
- Landing page at `/`.

**Images**

- Upload validation (JPEG, PNG, GIF, WebP; 10 MB maximum).
- Resize to 1600 px, WebP conversion, and thumbnail generation via GD.
- Storage cleanup when images are replaced or records are deleted.

**UI**

- Single in-app confirmation dialog for every destructive or consequential
  action, replacing all native `confirm()` calls. Supports titles, explanatory
  copy, danger/primary tones, Escape and backdrop dismissal, and focuses Cancel
  for destructive actions.

### Changed

- Missing ingredient quantities now report "needs review" instead of assuming a
  match when units cannot be converted.

### Security

- `.env` and `database/*.sqlite*` are ignored by Git.
- Compiled Blade views (`storage/framework/views`) are no longer tracked, so
  absolute build paths cannot leak into version control.
- Recipe import rejects private/reserved network targets (SSRF guard).

### Documentation

- Replaced the default Laravel README with project documentation covering
  features, setup, configuration, deployment, architecture, backups, and
  limitations.
- Added this changelog.
- Added a Privacy & Redaction policy to `AGENTS.md` covering names, emails,
  phone/address/account identifiers, and secrets.

### Known limitations

- No density-based conversions (for example `cloves → g`).
- No recipe suggestions from available ingredients.
- No barcode scanning, receipt OCR, external image search, AI ingredient
  recognition, recipe scaling, or storage-location tracking.
