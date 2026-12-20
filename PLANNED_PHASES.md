# KuCena — Development Plan & Checklist

Self-hosted Filipino kitchen management app: **Inventory → Recipes → Meal Plan**

Stack: Laravel + Blade + Alpine.js + Tailwind CSS + SQLite (dev) → MySQL/MariaDB-ready.

Last updated: 2026-12-21 · 197 tests passing.

See [CHANGELOG.md](CHANGELOG.md) for what shipped, and [README.md](README.md) for
setup, deployment, and architecture notes.

---

## Phase 1: Project Foundation

Status: ✅ Complete

- [x] Create Laravel application
- [x] Configure SQLite for development, MySQL-ready env
- [x] Install authentication (Laravel Breeze / native)
- [x] Apply dark theme by default
- [x] Build main responsive layout
- [x] Desktop sidebar navigation
- [x] Mobile bottom navigation
- [x] Meal Planner as default route `/`
- [x] Create database migrations for all entities
- [x] Seed default categories
- [x] Run tests, fix obvious errors

---

## Phase 2: Inventory MVP

Status: ✅ Complete

- [x] Ingredients model + CRUD
- [x] Categories (default + custom)
- [x] Inventory items
- [x] Fresh / generic ingredient workflow
- [x] Packaged / branded product workflow
- [x] Quick Add workflow (few steps as possible)
- [x] Quantity + units
- [x] Expiration date
- [x] Basic image upload
- [x] Run tests, fix obvious errors

---

## Phase 3: Recipe System

Status: ✅ Complete

- [x] Recipe CRUD
- [x] Recipe ingredients
- [x] Recipe instructions (ordered steps)
- [x] Recipe images
- [x] Recipe tags
- [x] Ingredient availability calculation
- [x] Tests: exact quantity match
- [x] Tests: insufficient quantity
- [x] Tests: compatible unit conversion
- [x] Tests: unsupported unit conversion
- [x] Run tests, fix obvious errors

---

## Phase 4: Meal Planner

Status: ✅ Complete

- [x] Weekly meal planner
- [x] Breakfast / Lunch / Dinner slots
- [x] Assign recipe to a date/slot
- [x] Remove recipe from a slot
- [x] Change a recipe in a slot
- [x] Navigate previous/next weeks
- [x] Display recipe availability
- [x] Keep as default landing page `/`
- [x] Run tests, fix obvious errors

---

## Phase 5: Image Optimization

Status: ✅ Complete

- [x] Image resizing (max dimension 1600px)
- [x] WebP conversion
- [x] Thumbnail generation
- [x] Max upload validation (10 MB)
- [x] Storage cleanup when replaced / deleted
- [x] Ensure manual upload works without external providers
- [x] Run tests, fix obvious errors

---

## Future / Non-blocking Features

Shipped early (completed without blocking the MVP):

- [x] "Ready to Cook" / "Almost Ready" filters
- [x] Expiring soon dashboard
- [x] Recently cooked history
- [x] Cook recipe + deduct ingredients
- [x] Inventory history
- [x] Recipe import from URLs (with Paste Page HTML fallback for 403-protected sites)
- [x] Recipe source / version tracking for multiple versions of a dish
- [x] Favorite recipes
- [x] Recipe suggestions from available ingredients
- [x] Recipe scaling by servings
- [x] Pantry/freezer/fridge location tracking

Still open:

- [ ] Grocery receipt OCR
- [ ] Barcode scanner
- [ ] External image search
- [ ] AI-assisted ingredient recognition

---

## Testing Priorities

- [x] Recipe availability
- [x] Quantity comparison
- [x] Unit conversion
- [x] Inventory aggregation
- [x] Meal plan assignment
