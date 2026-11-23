# Project: KuCena

## Project Overview

Build a self-hosted web application designed for simple household kitchen management, primarily suited to Filipino cooking and lifestyle.

This project is intentionally simpler than Grocy.

The application focuses on three core functions:

1. Kitchen inventory / ingredient management
2. Recipe management
3. Meal planning

Do NOT prioritize:

* Shopping lists
* Purchase tracking
* Cost calculations
* Financial reporting
* Complex warehouse management
* Supplier management
* Advanced stock accounting

The primary user flow is:

Inventory → Recipes → Meal Plan

The application should help answer:

* What ingredients do I currently have?
* What can I cook with my available ingredients?
* What meals am I planning to cook?

---

# Technology Stack

Use:

* Laravel
* PHP
* Blade templates
* Alpine.js for lightweight interactivity
* Tailwind CSS
* SQLite for initial development
* Support easy migration to MySQL/MariaDB later
* Nginx + PHP-FPM for production
* Linux Debian LXC deployment target

Avoid unnecessary frontend complexity.

Do NOT build a separate SPA frontend.

Do NOT use React, Next.js, or a microservice architecture unless explicitly requested.

Prefer:

Server-rendered Laravel + Blade pages with Alpine.js enhancements.

The application should be lightweight, fast, and efficient enough to run comfortably inside a small Proxmox LXC.

---

# UI Requirements

The application must use a dark theme by default.

Design principles:

* Simple
* Minimal
* Modern
* Kitchen-focused
* Easy to navigate
* Mobile responsive
* Low visual clutter

Primary navigation:

* Meal Plan
* Inventory
* Recipes
* Settings

On mobile, prefer bottom navigation.

On desktop, use a sidebar.

The default route `/` must open the Meal Planner.

---

# Core Feature 1: Meal Planner

The Meal Planner is the application's primary landing page.

Default view:

Weekly calendar.

Each day should support:

* Breakfast
* Lunch
* Dinner

Optional future meal types:

* Snack
* Other

Example:

Monday

Breakfast
[ + Add Meal ]

Lunch
Chicken Adobo

Dinner
Sinigang na Baboy

Users must be able to:

* Add a recipe to a meal slot
* Remove a planned meal
* Change a recipe
* Navigate previous/next weeks
* See recipe ingredient availability

Do not implement drag-and-drop initially unless it can be added without unnecessary complexity.

---

# Core Feature 2: Inventory

The inventory system must prioritize fast item creation.

Support two inventory types.

## Fresh / Generic Ingredient

Examples:

* Tomato
* Garlic
* Onion
* Pechay
* Chicken
* Pork Belly
* Tilapia

Required fields:

* Name
* Category
* Quantity
* Unit

Optional fields:

* Expiration date
* Image
* Notes

Example:

Name: Tomato
Category: Vegetables
Quantity: 5
Unit: pcs

---

## Packaged / Branded Product

Examples:

* UFC Banana Ketchup
* Silver Swan Soy Sauce
* Datu Puti Vinegar
* Knorr Chicken Cube

Fields:

* Product name
* Brand
* Barcode
* Category
* Package size
* Quantity
* Unit
* Expiration date
* Image

Barcode support must be optional.

Manual creation must always work even if barcode lookup fails.

---

# Ingredient and Product Relationship

Maintain a separation between generic ingredients and branded products.

Example:

Ingredient:

Soy Sauce

Possible products:

* Silver Swan Soy Sauce
* Marca Piña Soy Sauce
* Datu Puti Soy Sauce

Recipes should reference the generic ingredient where possible.

Example recipe requirement:

Soy Sauce
50 ml

The system should recognize inventory products associated with the Soy Sauce ingredient.

Do not require exact branded product matching for recipes.

---

# Core Feature 3: Categories

Provide default categories:

* Vegetables
* Fruits
* Meat
* Seafood
* Eggs & Dairy
* Rice & Grains
* Noodles & Pasta
* Condiments & Sauces
* Herbs & Spices
* Canned & Preserved
* Bakery
* Drinks
* Snacks
* Packaged Products
* Frozen Foods
* Household

Support optional subcategories.

Users must be able to create custom categories.

---

# Core Feature 4: Recipes

A recipe contains:

* Name
* Description
* Image
* Servings
* Ingredients
* Instructions
* Optional tags

Recipe ingredients contain:

* Ingredient reference
* Required quantity
* Unit

Example:

Chicken Adobo

Ingredients:

Chicken - 1 kg
Soy Sauce - 50 ml
Vinegar - 40 ml
Garlic - 6 cloves
Bay Leaves - 3 pcs

Instructions must support ordered steps.

---

# Recipe Availability

Each recipe should calculate ingredient availability.

Example:

Chicken Adobo

Available:

✓ Chicken
✓ Soy Sauce
✓ Vinegar
✓ Garlic

Missing:

✗ Bay Leaves

Availability:

4 / 5 ingredients available

Use simple quantity comparison.

Initial unit conversions should support:

* kg ↔ g
* L ↔ ml
* tsp ↔ ml
* tbsp ↔ ml
* pcs ↔ pcs

Do not implement ingredient-density conversions in the MVP.

If units cannot safely be converted, mark the ingredient as requiring manual review rather than guessing.

All quantity calculations should use dedicated service classes.

---

# Images

Users must be able to add images through:

1. Image upload
2. Optional web image search

Image upload requirements:

* Validate file type
* Limit maximum upload size
* Automatically resize large images
* Convert uploaded images to WebP when practical
* Preserve acceptable visual quality
* Generate smaller thumbnails if needed

Suggested limits:

Maximum original upload: 10 MB

Maximum image dimension:

1600px

Store optimized images locally.

Do not store unnecessarily large original images unless explicitly configured.

Web image search should be implemented through an appropriate image API or provider.

Do not scrape Google Images.

Manual image upload must remain fully functional without any external image provider.

External image search must be configurable and optional.

---

# Database Architecture

Start with the following main entities:

users

categories

ingredients

products

inventory_items

recipes

recipe_ingredients

meal_plans

Suggested relationships:

Category
hasMany Ingredients

Ingredient
belongsTo Category
hasMany Products
hasMany InventoryItems
belongsToMany Recipes through RecipeIngredient

Product
belongsTo Ingredient
hasMany InventoryItems

Recipe
hasMany RecipeIngredients
hasMany MealPlans

MealPlan
belongsTo Recipe

InventoryItem may reference:

* Generic ingredient
* Optional branded product

Use nullable relationships where appropriate.

---

# Code Architecture

Controllers must remain thin.

Business logic should be placed into services.

Suggested services:

InventoryService

Responsibilities:

* Add inventory
* Update quantities
* Remove inventory
* Aggregate available ingredients

RecipeAvailabilityService

Responsibilities:

* Compare recipe requirements with inventory
* Handle quantity comparison
* Return availability status

UnitConversionService

Responsibilities:

* Convert compatible units
* Reject unsupported conversions

ImageService

Responsibilities:

* Validate images
* Resize images
* Convert images
* Generate thumbnails

Do not duplicate business logic across controllers.

---

# Development Process

IMPORTANT:

Do not attempt to build the entire application at once.

Build in phases.

After each phase:

1. Review the existing codebase.
2. Check migrations and database relationships.
3. Run tests.
4. Fix obvious errors.
5. Do not unnecessarily rewrite working code.
6. Summarize what was changed.

---

# Development Phases

## Phase 1: Project Foundation

Build:

* Laravel application setup
* Authentication
* Dark theme
* Main responsive layout
* Desktop sidebar
* Mobile navigation
* Meal Planner as default route
* Database migrations
* Default categories

Do not build advanced functionality yet.

---

## Phase 2: Inventory MVP

Build:

* Ingredients
* Categories
* Inventory items
* Fresh ingredient workflow
* Packaged product workflow
* Quick Add workflow
* Quantity and units
* Expiration date
* Basic image upload

Priority:

Adding an ingredient should require as few actions as possible.

---

## Phase 3: Recipe System

Build:

* Recipe CRUD
* Recipe ingredients
* Recipe instructions
* Recipe images
* Recipe tags
* Ingredient availability calculation

Add tests for:

* Exact quantity match
* Insufficient quantity
* Compatible unit conversion
* Unsupported unit conversion

---

## Phase 4: Meal Planner

Build:

* Weekly meal planner
* Breakfast
* Lunch
* Dinner
* Assign recipe to date
* Remove recipe from date
* Navigate weeks
* Display recipe availability

The Meal Planner must remain the default landing page.

---

## Phase 5: Image Optimization

Build:

* Image resizing
* WebP conversion
* Thumbnail generation
* Storage cleanup when images are replaced or deleted

---

# Future Features

These features must NOT block the MVP.

Possible future modules:

* Recipe suggestions based on available ingredients
* "Ready to Cook" recipe filter
* "Almost Ready" recipe filter
* Expiring soon dashboard
* Recently cooked history
* Cook recipe and optionally deduct ingredients
* Inventory history
* Grocery receipt OCR
* Barcode scanner
* External image search
* AI-assisted ingredient recognition
* Recipe import from URLs
* Recipe scaling based on servings
* Pantry/freezer/fridge location tracking
* Favorite recipes

Do not implement these unless explicitly requested.

---

# Testing

Write tests for important business logic.

Prioritize:

* Recipe availability
* Quantity comparison
* Unit conversion
* Inventory aggregation
* Meal plan assignment

Avoid excessive testing of trivial UI code during the MVP.

---

# Performance Requirements

Optimize for a small self-hosted LXC.

Avoid:

* Heavy JavaScript frameworks
* Unnecessary background services
* Microservices
* Redis unless required later
* Docker dependency unless explicitly requested

The application should work with:

* Nginx
* PHP-FPM
* SQLite for small deployments

Database access should avoid obvious N+1 query problems.

Use eager loading where appropriate.

---

# General Agent Rules

Before implementing a new major feature:

1. Inspect the current project structure.
2. Check existing migrations and models.
3. Reuse existing patterns.
4. Avoid unnecessary dependencies.
5. Prefer Laravel native features.
6. Keep the architecture simple.
7. Do not refactor unrelated working code.

When requirements are ambiguous:

Choose the simplest implementation that supports the project's core goal.

Core goal:

A fast, simple self-hosted Filipino kitchen inventory, recipe, and meal planning application.

---

# Privacy & Redaction

Redact personal data and secrets in anything written for this project: chat responses, code comments, documentation, commit messages, test fixtures, example configs, screenshots, and logs.

Always redact:

* Personal names → `[name]` or a role ("the user", "the admin")
* Email addresses → `[email]` or `user@example.com`
* Phone numbers, street addresses, account and order IDs → `[redacted]`
* Secrets → `[redacted]`: API keys, tokens, passwords, `APP_KEY`, session cookies, OAuth credentials, private keys, and connection strings with credentials

Rules:

1. Never echo values from `.env`, `auth.json`, credentials files, browser storage, or request headers (`Cookie`, `Authorization`) into output.
2. When debugging a secret is unavoidable, show only its shape (e.g. `sk-…a1b2`, first/last four characters) or a hash, never the full value.
3. If a real value is found in tracked files or history, replace it with a placeholder, report it, and do not copy it into new content.
4. Examples and fixtures must use fake data only — never real user data, even for "just an example".
5. Commit messages, screenshots, and previews follow the same rule; crop or blur anything identifying before sharing.
6. Do not weaken this rule unless the user explicitly asks for a specific value to be shown.

