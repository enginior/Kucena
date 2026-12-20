# KuCena

A self-hosted kitchen manager for Filipino home cooking. It answers three
questions:

- What ingredients do I have?
- What can I cook with them?
- What am I planning to cook this week?

The main flow is **Inventory → Recipes → Meal Plan**. KuCena is intentionally
smaller than tools like Grocy: no purchase tracking, supplier management, cost
accounting, or warehouse logic.

---

## Features

### Meal planner (default page)

- Weekly calendar with Breakfast / Lunch / Dinner slots for each day, plus an optional Snack / Merienda toggle.
- Assign, change, or remove a recipe in any slot (with a searchable recipe picker).
- Previous / next week navigation.
- Each planned meal shows its ingredient availability at a glance and supports cooking directly from the planner.
- Read-only weekly summary of missing or short ingredients across planned meals.
- Landing page at `/`.

### Inventory

- **Fresh / generic ingredients** — name, category, quantity, unit, optional storage location (`Pantry`, `Fridge`, `Freezer`), expiry date, image, and notes.
- **Packaged / branded products** — product name, brand, barcode, package size, quantity, unit, category, optional storage location, expiry date, and image. Barcode entry is optional and never blocks manual creation.
- **Quick Add** modal supporting inline creation of a new ingredient or product in one step, plus inline `−` / `+` quantity adjustments and stock/location/category filters.
- Branded products link to a generic ingredient (e.g. *Silver Swan Soy Sauce* → *Soy Sauce*), so recipes match ingredients rather than specific brands.
- Expiring-soon view and full inventory movement history.

### Recipes

- Name, description, image, servings (with live servings scaling and scaled stock deduction), tags, ordered instruction steps, and optional **Source / Version** labels + **Source URL** links to distinguish multiple versions of the same dish across Recipes, the Meal Planner picker, and Recently Cooked (searchable on `/recipes`).
- Ingredient lines with a generic ingredient reference (case-insensitive matching + autocomplete suggestions), quantity, unit, and notes.
- Availability summary per recipe (`4 / 5 ingredients available`) with a per-ingredient checklist.
- **Suggested** (expiring-first), **Ready to Cook**, **Almost Ready**, and **Favorites** filters.
- **Cook now** logs a cooked entry and can optionally deduct the used (and scaled) quantities from inventory.
- **Import from URL** — reads a recipe page's JSON-LD (with an OpenGraph
  fallback), auto-detects the source label (`og:site_name`, Schema.org
  `publisher`, or hostname), warns on preview when a same-named recipe already
  exists, and saves only after confirmation. Includes a **Paste Page HTML**
  fallback tab for sites that block automated fetches (`HTTP 403`). Remote
  requests are guarded against SSRF, and images are pulled through the same
  optimization pipeline.
- Recently cooked history.

### Categories

Default categories: Vegetables, Fruits, Meat, Seafood, Eggs & Dairy, Rice &
Grains, Noodles & Pasta, Condiments & Sauces, Herbs & Spices, Canned &
Preserved, Bakery, Drinks, Snacks, Packaged Products, Frozen Foods, Household.
Custom categories can be added, renamed, and deleted from Settings.

### Images

- Upload or reuse a recipe image; manual upload always works without any
  external provider.
- Validated MIME types (JPEG, PNG, GIF, WebP) and a 10 MB upload limit.
- Resized to a 1600 px maximum dimension, converted to WebP, and stored with a
  generated thumbnail.
- Files are cleaned up when an image is replaced or the record is deleted.

---

## Stack

| Layer     | Choice                                              |
| --------- | --------------------------------------------------- |
| Backend   | Laravel 13, PHP 8.3+                                |
| Views     | Blade + Alpine.js (no SPA)                          |
| Styling   | Tailwind CSS 3 (dark theme by default)              |
| Database  | SQLite for development; MySQL/MariaDB-ready         |
| Assets    | Vite                                                |
| Server    | Nginx + PHP-FPM (Debian LXC friendly)               |

---

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `gd` (WebP support), `mbstring`, `xml`,
  `curl`, and `fileinfo`
- Composer 2
- Node.js 20+ and npm (only to build assets)
- SQLite 3

---

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

`php artisan migrate --seed` creates the default categories and a local-only
starter account (`test@example.com` / `password`). To also load sample Filipino
ingredients, products, recipes, and a weekly meal plan, run:

```bash
php artisan db:seed --class=DemoDataSeeder
```

Change or delete the starter account before exposing the instance.

For asset hot reloading:

```bash
npm run dev
```

### Configuration

Only the standard Laravel variables are required. Notable ones:

```dotenv
APP_NAME=KuCena
APP_URL=https://kucena.example.com

DB_CONNECTION=sqlite        # keep DB_DATABASE unset to use database/database.sqlite
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_DATABASE=kucena
# DB_USERNAME=kucena
# DB_PASSWORD=

FILESYSTEM_DISK=local
```

Uploaded images are written to `storage/app/public/{recipes,inventory,...}` and
served through the `public/storage` symlink:

```bash
php artisan storage:link
```

KuCena has no external API dependency. Recipe import fetches the page you give
it directly; there is no image search or AI service to configure.

---

## Production deployment (Nginx + PHP-FPM)

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Minimal Nginx site:

```nginx
server {
    listen 80;
    server_name kucena.example.com;
    root /var/www/kucena/public;

    index index.php;
    client_max_body_size 12M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Give the web server user write access to `storage/` and `bootstrap/cache/`, and
keep `.env`, `database/*.sqlite`, and `storage/` out of any public web root.

SQLite is a good fit for a single-household LXC. Switch `DB_CONNECTION` to MySQL
or MariaDB if several users write heavily at the same time.

---

## Testing

```bash
php artisan test
```

Coverage focuses on business logic: recipe availability, quantity comparison,
unit conversion, inventory aggregation, and meal plan assignment. The suite
currently runs **197 tests / 662 assertions**.

---

## Architecture

Controllers stay thin; business rules live in services:

| Service                     | Responsibility                                          |
| --------------------------- | ------------------------------------------------------- |
| `InventoryService`          | Add/update/remove stock, aggregate available quantities |
| `RecipeAvailabilityService` | Compare recipe lines with inventory, report status      |
| `UnitConversionService`     | Convert compatible units, reject the rest               |
| `ImageService`              | Validate, resize, convert, thumbnail, delete images     |
| `RecipeService`             | Recipe CRUD, ingredient sync, favorites, cooking        |
| `CookService`               | Log cooked entries and optional stock deduction         |
| `RecipeImportService`       | Fetch a URL or parse pasted HTML (JSON-LD/OpenGraph) into a draft |
| `IngredientLineParser`      | Split imported ingredient text into qty/unit/name       |

Supported unit conversions: `kg ↔ g ↔ mg ↔ oz ↔ lb`, `L ↔ ml ↔ tsp ↔ tbsp ↔ cup`,
`pcs ↔ pc ↔ piece ↔ pieces`. Anything else (e.g. `cloves → g`) is reported as needing manual
review rather than guessed — no density conversions in this version.

Key models: `User`, `Category`, `Ingredient`, `Product`, `InventoryItem`,
`InventoryMovement`, `Recipe`, `RecipeIngredient`, `MealPlan`, `CookedEntry`.

---

## Project layout

```
app/
  Http/Controllers/     thin request handlers
  Models/               Eloquent models
  Services/             business logic
resources/
  js/app.js             Alpine stores (confirm dialog)
  views/                Blade pages and components
  css/app.css           Tailwind entrypoint
database/
  migrations/           schema
  seeders/              default categories + demo data
tests/                  feature and unit tests
```

---

## Backup & restore

The application data lives in two places:

- `database/database.sqlite` (the database)
- `storage/app/public/` (uploaded images)

Stop writes (or briefly put the app in maintenance) and copy both. To restore,
drop them back in place and run `php artisan migrate --force`.

A source archive can be produced without secrets or regenerated files:

```bash
tar czf kucena-source.tar.gz \
  --exclude=vendor --exclude=node_modules --exclude=.git \
  --exclude=.env --exclude='database/*.sqlite*' \
  --exclude=storage/app/public --exclude=public/build \
  .
```

---

## Not implemented (by design)

Grocery receipt OCR, barcode scanning, external image search, and AI ingredient
recognition. See [PLANNED_PHASES.md](PLANNED_PHASES.md) for the phase checklist
and [CHANGELOG.md](CHANGELOG.md) for release notes.

---

## Privacy

This is a local, single-household tool: no telemetry and no third-party
services. Do not commit `.env` files, database dumps, or uploaded photos that
contain identifying information. `.env` and `database/*.sqlite*` are already
ignored by Git.

## License

MIT.
