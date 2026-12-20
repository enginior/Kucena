# Changelog

All notable changes to KuCena are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions use
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **Inventory**:
  - Inline 1-step Quick Add mode inside the Add to Inventory modal for creating new fresh ingredients or packaged products on the fly.
  - Inline `−` / `+` quick quantity adjustments with movement logging, plus Stock (`All`, `In Stock`, `Out of Stock`), Category (including subcategories), and Storage Location (`Pantry`, `Fridge`, `Freezer`) filters.
  - Product library search across `name`, `brand`, and `barcode`.
- **Recipes**:
  - Optional **Source / Version** label and **Source URL** link on recipes, displayed across recipe cards, detail pages, the Meal Planner picker/slots, and Recently Cooked, with `/recipes` search support.
  - Live servings scaling stepper (`−` / `+`) on recipe pages with scaled inventory deduction when cooking.
  - **Suggested** filter ranking recipes by available ingredients and boosting recipes that use ingredients expiring within 7 days.
  - Case-insensitive ingredient matching with form autocomplete (`datalist`) and visible per-ingredient notes on recipe detail pages.
  - Expanded exact unit conversions (`mg`, `oz`, `lb`/`lbs`, `cup`/`cups`) without density guessing.
- **Meal Planner**:
  - Mobile-responsive weekly grid and searchable recipe picker modal.
  - Optional **Snacks / Merienda** slot toggle, direct **Cook** action on planned meals, and a weekly **Missing for This Week's Meals** summary card.
- **Settings**:
  - Optional parent category selection for subcategories in category management.
- **About & Guide** (`/about`):
  - App overview and interactive 5-step kitchen guide.
- **Recipe Import**:
  - Auto-detect recipe source labels (`og:site_name`, Schema.org `publisher`, or hostname) and warn on preview when a recipe with the same name already exists.
  - **Paste Page HTML** fallback tab on `/recipes/import` (with canonical/`og:url` detection and 403 switch prompt) for sites that block automated HTTP requests.
  - Extract parenthetical, comma, and trailing prep/cut descriptions into ingredient `notes` and match singular/plural ingredient names.
- **Inventory** (defaults):
  - Pre-fill and fall back to each ingredient's Default Unit when adding stock, plus `piece`/`pieces` ↔ `pcs` conversion.

### Fixed

- Conditional `:required` / `:disabled` bindings on Inventory Add/Edit tabs so hidden selects do not block form submission.
- Scoped Meal Planner availability queries to the authenticated user in a single batched query, fixed empty-recipe `ready` status, and added safe fallback on malformed `?week=` parameters.
- Items expiring today on the Inventory list now display **Expires today** instead of **Expired**.

### Changed

- Removed deprecated `imagedestroy()` calls for PHP 8.5 compatibility and dropped unused `@tailwindcss/vite` from `package.json`.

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
