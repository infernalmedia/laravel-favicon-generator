---
name: favicon-generation
description: Generate and manage Laravel favicons with infernalmedia/laravel-favicon-generator — run favicon:generate from a PNG or SVG source image, configure favicon-generator output path, filenames and web manifest, regenerate or overwrite existing favicons, and render favicon meta tags with the <x-favicon-meta /> Blade component.
---

# Favicon Generation

This project has `infernalmedia/laravel-favicon-generator` installed. It generates a complete favicon set from one source image and renders the matching meta tags.

## Generate favicons

Run the Artisan command with a source image (PNG, JPG, or SVG — SVG sources require the Imagick extension):

```bash
php artisan favicon:generate path/to/source.png
```

The command prompts for web manifest values unless they are passed as options, and asks before overwriting existing files unless `--force` is given:

```bash
php artisan favicon:generate path/to/source.png --force \
    --name="App Name" --short-name="App" \
    --theme-color="#ffffff" --background-color="#ffffff"
```

Generated files land in `public/<output_path>` (default `public/favicon`): `favicon.ico` (16/32/48), `favicon-96x96.png`, `favicon.svg`, `apple-touch-icon.png` (180), `web-app-manifest-192x192.png`, `web-app-manifest-512x512.png`, `site.webmanifest`.

## Render the meta tags

Add the Blade component inside `<head>` of the layout:

```blade
<x-favicon-meta />
```

The component resolves every path and filename from `config('favicon-generator...')` — never hardcode `/favicon/` paths in views.

## Configuration

All options live in `config/favicon-generator.php` (publish with `php artisan vendor:publish --tag="favicon-generator-config"`):

- `output_path` — directory under `public/` that receives generated files.
- `favicon_types.*` — filename, size and quality per icon: `ico.sizes`, `png.size`, `apple_touch_icon.size`, `web_app_manifest_icons.sizes` with `filename_pattern` (`{size}` placeholder).
- `web_manifest` — manifest filename and default content (`name`, `short_name`, `theme_color`, `background_color`, `display`).

An SVG source is copied through as a true vector `favicon.svg`; a raster source produces a `favicon.svg` wrapping a PNG data URI.

## Programmatic use

```php
use InfernalMedia\LaravelFaviconGenerator\LaravelFaviconGenerator;

$generatedFiles = (new LaravelFaviconGenerator)->generate($sourcePath, [
    'name' => 'App Name',
    'short_name' => 'App',
    'theme_color' => '#ffffff',
    'background_color' => '#ffffff',
]);
```

Throws `InvalidArgumentException` when the source file is missing, or when an SVG source is given without Imagick.
