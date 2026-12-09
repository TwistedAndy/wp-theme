# Twee 4.3

**Twee** is a WordPress theme framework built around Advanced Custom Fields (ACF) for large, fast sites. It stores ACF data in fewer database rows, reads metadata in bulk from the object cache, and loads only the styles each page uses.

The `theme/` folder is your starting point. Copy it, rename it, and build your site on it. Its HTML, styles, and scripts follow the CSS_BOX approach from the [CSS_BOX Starter Kit](https://github.com/TwistedAndy/starter-kit). Read [AGENTS.md](AGENTS.md) (and the [starter kit AGENTS.md](https://github.com/TwistedAndy/starter-kit/blob/master/AGENTS.md)) for the full rules.

## Features

### ACF metadata storage

- Stores each Repeater, Group, Flexible Content, or Clone field in one metadata row instead of one row per subfield.
- Lets you read these fields as arrays with `get_post_meta()`.
- Stores all field keys for a record in one row instead of one row per field.
- Works through standard ACF filters, so the ACF API, add-ons, and revisions work as usual.

### Metadata, posts, and terms

- Provides a WordPress-compatible metadata API that preloads metadata into memory and uses the WordPress object cache.
- Writes to the database only when a value changes.
- Reads metadata for many records in one query, splits it into partitions, and searches with binary search.
- Loads post data, post terms, and term posts in bulk to prevent N+1 queries.
- Builds and caches term trees, flattens them, and finds parent and child terms.

### Assets

- Registers scripts and styles in one place with their dependencies.
- Gives each block (an element with a `.<name>_box` class) its own stylesheet and loads it only on pages that use that class.
- Inlines CSS custom properties and fonts in `<head>` so pages render without extra requests.
- Versions files from their content automatically.

### Images

- Generates hidden image sizes on the first request so `uploads/` stores only sizes the site uses.
- Builds `srcset` and `sizes` from the layout.
- Generates valid metadata for SVG uploads.
- Includes WebP conversion and supports popular image optimization plugins.

### Other tools

- Page blocks built with ACF Flexible Content and admin previews.
- Pagination for custom queries.
- Breadcrumbs with JSON-LD structured data.
- A Load More button for post lists.
- Accessibility improvements for menus.
- A base class for widgets.
- A WooCommerce-compatible logger.
- Unit tests for core libraries.

## Requirements

- WordPress with PHP 8.0 or newer.
- [Advanced Custom Fields Pro](https://www.advancedcustomfields.com/pro/).
- [Advanced Custom Fields: Extended](https://wordpress.org/plugins/acf-extended/) for block admin previews.
- [Node.js](https://nodejs.org/) 16 or newer to build assets.
- An object cache such as Redis (recommended).

## Installation

1. Copy `theme/` into `wp-content/themes/` and rename it.
2. Update the theme name in `style.css` and add a `screenshot.jpg` to the theme folder.
3. Install and activate ACF Pro (and ACF Extended if you want block previews).
4. Activate the theme.
5. Sync ACF field groups: WP Admin -> ACF -> Field Groups -> Sync available -> Sync. Groups live as JSON in `includes/acf/` (see [Synchronized JSON](https://www.advancedcustomfields.com/resources/synchronized-json/)).
6. Install asset packages inside your theme's `assets/` folder:

   ```bash
   cd assets
   npm install
   ```

## Folders

All paths below live inside `theme/`:

| Path | Contents |
| --- | --- |
| `functions.php` | Theme configuration: assets, image sizes, menus, sidebars, widgets, post types, and taxonomies. |
| `includes/core/` | Core libraries: app, asset, content, image, logger, meta, post, term, and widget. |
| `includes/theme/` | Theme features: ACF, blocks, breadcrumbs, gallery, loader, pagination, previews, and custom hooks. |
| `includes/acf/` | ACF field groups stored as JSON. |
| `includes/widgets/` | Theme widget classes. |
| `blocks/` | One PHP template per Flexible Content layout (such as `media.php`). |
| `parts/` | Shared template parts: header, footer, buttons, contents, and posts. |
| `assets/styles/` | CSS custom properties, base styles, placeholders, and one stylesheet per block in `blocks/`. |
| `assets/scripts/` | Global JavaScript modules loaded on every page. |
| `assets/plugins/` | Third-party libraries and page-specific modules, each with an `index.php`. |
| `assets/build/` | Generated styles and scripts. Do not edit manually. |
| `assets/preview/` | Block admin previews (`<layout>.webp`). |

## Configuration

Configure the theme in `functions.php`.

### Scripts and styles

`tw_asset_register()` registers one or more assets (scripts, styles, and localized data):

```php
tw_asset_register([
	'base' => [
		'style' => 'base.css',
		'footer' => false,
		'display' => true,
		'directory' => 'build'
	],
	'scripts' => [
		'footer' => true,
		'display' => true,
		'deps' => ['jquery', 'app'],
		'script' => 'scripts.js',
		'object' => 'tw_template',
		'directory' => 'build',
		'localize' => function() {
			return [
				'ajaxurl' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('ajax-nonce')
			];
		}
	]
]);
```

Asset options:

- `script` and `style`: one file or a list of files in `directory`.
- `deps`: assets or WordPress scripts that load first.
- `display`: set `true` to load on every page; otherwise load with `tw_asset_enqueue('<name>')`.
- `footer`: load the asset in the page footer.
- `localize`: an array or callback exposed to scripts as `object`.
- `inline`: CSS string or callback printed inline when the asset loads.

Twee also registers automatically:

- Each folder in `assets/plugins/` as an asset with the folder name (configured by its `index.php`).
- Each stylesheet in `assets/build/blocks/` as `<name>_box` (loaded automatically when that class appears on a page).

### Image sizes

`tw_image_sizes()` adds or updates image sizes. Sizes with `'hidden' => true` are not registered globally in WordPress; Twee generates and caches them on first request via `tw_image()`, `tw_image_link()`, or `tw_image_attribute()`. Use hidden sizes for layouts needed by only a few blocks.

### Post types, taxonomies, menus, and widgets

- `tw_app_type()` and `tw_app_taxonomy()` register post types and taxonomies using the same arguments as [register_post_type()](https://developer.wordpress.org/reference/functions/register_post_type/) and [register_taxonomy()](https://developer.wordpress.org/reference/functions/register_taxonomy/).
- `tw_app_menus()` registers menus and `tw_app_sidebar()` registers sidebars.
- `tw_app_widget()` registers a widget by class name (see `includes/widgets/Posts.php`).

## Blocks

Pages consist of blocks built from an ACF Flexible Content field:

- `tw_block_render($blocks)` renders each layout using `blocks/<layout>.php`.
- `tw_block_attributes('<name>_box', $block)` outputs `<section>` attributes from block settings:
  - Background: `is_light` or `is_dark`.
  - Top spacing: `has_top` and inline `--gap-scale-top`.
  - Bottom spacing: `has_bottom` and inline `--gap-scale-bottom`.
  - Border: `has_border`.
- `tw_block_contents()` renders a block's heading, text, and buttons. `tw_block_buttons()` renders buttons alone.
- Blocks marked as hidden are skipped on the front end.

### Previews

ACF Extended shows a preview image (`assets/preview/<layout>.webp`) for each layout. To generate one, place the block on a local page and click the camera icon (**Generate a preview**) on the layout in the editor. The browser creates a 1280px-wide WebP image and saves it in `assets/preview/`.

## Building assets

Run these commands inside `theme/assets/` (or `assets/` in your copied theme):

| Command | Action |
| --- | --- |
| `npm run watch` | Rebuild styles and scripts automatically on file changes. |
| `npm run build` | Build all styles, scripts, and `build/properties.css`. |
| `npm run theme` | Build `build/base.css` and `build/other.css`. |
| `npm run blocks` | Build one stylesheet per block in `build/blocks/`. |
| `npm run woo` | Build WooCommerce styles (`build/woo.css`). |
| `npm run plugins` | Build `.scss` files inside `plugins/`. |
| `npm run scripts` | Bundle `scripts/*.js` into `build/scripts.js`. |
| `npm run imagemin` | Compress images in `images/`. Needs `imagemin-cli` installed globally. |
| `npm run svgo` | Minify SVG icons in `images/`. Needs `svgo` installed globally. |

Block stylesheet builds add required mixin and placeholder imports automatically.

## Scripts

Register JavaScript behavior with `Twee.addModule()` (loader lives in `assets/plugins/app/`):

```js
Twee.addModule('faq', '.faq_box', function($, wrapper) {

	wrapper.on('click', '.title', function() {
		$(this).closest('.item').toggleClass('opened');
	});

});
```

Each module runs once per matching element, including markup added later with `Twee.runModules()`. See [AGENTS.md](AGENTS.md) and the [starter kit AGENTS.md](https://github.com/TwistedAndy/starter-kit/blob/master/AGENTS.md) for the complete rules.

## Libraries

Functions are grouped by topic in `includes/core/` and `includes/theme/`. Key libraries:

- **Asset**: registers and enqueues assets, resolves dependencies, and prints inline styles (`tw_asset_enqueue()`).
- **Content**: formats titles, text, links, and dates.
- **Image**:
  - `tw_image()` prints responsive `<img>` markup with `srcset`, supporting hidden sizes faster than core WordPress helpers.
  - `tw_image_link()` returns an image URL.
  - `tw_image_attribute()` returns an image as an inline custom property (such as `--mask-image`).
- **ACF**: stores Repeater, Group, and Flexible Content fields in one row each, and field keys in one row.
- **ACFE**: customizes ACF and integrates ACF Extended.
- **Block**: renders Flexible Content blocks and their common fields.
- **Meta**: reads, updates, and deletes metadata through the cache and loads metadata in bulk.
- **Post**: loads post data, post terms, and term threads in bulk.
- **Term**: builds and flattens term trees, and resolves parent and child terms, term posts, and term links.

## Tests

Tests use the WordPress test library and wipe the configured test database on each run. Set database credentials in `tests/config.php` or `phpunit.xml.dist`, then run from the repository root:

```bash
composer install
composer test
```

`composer test` requires the `pcov` extension for code coverage. Without `pcov`, run `vendor/bin/phpunit --no-coverage`.

## About

Author: Andrii Toniievych

Contact: [toniyevych@gmail.com](mailto:toniyevych@gmail.com)

Feel free to contact me if you have any questions.

## Contribution

* Fork this repository
* Commit your changes
* Push it to the branch
* Create the new pull request

## License

**Twee** is released under the MIT Public License.

Note: The "About" section in `README.md` and the author (`@author`) notice in the file-headers shall not be edited or deleted without permission. Thank you!
