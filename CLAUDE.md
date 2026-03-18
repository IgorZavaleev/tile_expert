# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

PHP MVC web application that scrapes images from a given URL, filters them by minimum dimensions, resizes/crops them to 200×200px squares, overlays custom text, saves them to disk, and displays them via AJAX without page reload.

## Setup

```bash
composer install
```

The web root is `public/`. Point your web server (Apache/Nginx) or PHP built-in server to that directory:

```bash
php -S localhost:8000 -t public_html/
```

## Architecture

**MVC structure:**

- `public/index.php` — entry point; routes `/api/images` (GET/POST) to the controller, otherwise renders the view
- `src/Controller/ImageController.php` — handles HTTP requests; delegates to `ImageService`; returns JSON responses
- `src/Model/ImageService.php` — all business logic: fetching page HTML, parsing `<img>` tags, filtering by size, resizing/cropping with GD, overlaying text, saving to `public/images/`
- `src/View/index.php` — HTML form + vanilla JS (Fetch API); POST on submit, GET on page load to show already-saved images

**Data flow:**
1. User submits form → JS sends POST to `/api/images` with `url`, `min_width`, `min_height`, `text`
2. `ImageController` → `ImageService::fetchImages()` parses the page with `DOMDocument`, calls `getimagesize()` on each `<img>` src, filters below minimum dimensions
3. `ImageService::processAndSave()` downloads each image, resizes height to 200px (proportional), center-crops width to 200px, overlays text via GD, saves to `storage/images/` with a unique filename
4. Controller returns JSON array of saved image paths → JS renders them in the grid
5. On page load, GET `/api/images` → controller calls `ImageService::getSavedImages()` → returns existing files from `storage/images/`

## Composer / Autoload

Namespace `App\` maps to `src/` via PSR-4. Dependencies: `guzzlehttp/guzzle` for HTTP, GD (built-in PHP extension) for image processing.

```json
{
  "autoload": {
    "psr-4": { "App\\": "src/" }
  },
  "require": {
    "guzzlehttp/guzzle": "^7.0"
  }
}
```

After modifying `composer.json`: `composer dump-autoload`

## Key Constraints

- Images with width **or** height below the user-specified minimums must be skipped entirely
- Output images are always exactly **200×200px** squares (resize height to 200px proportionally, then center-crop width to 200px)
- `public/images/` must be writable by the web server — images are served directly from there
- All form processing is via AJAX — no full page reloads
