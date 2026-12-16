# Twee 4.4

**Twee** is a WordPress theme framework built around Advanced Custom Fields (ACF) for large, fast sites. It has a visual page builder in WP Admin: the editor shows each block as it looks on the site. It stores ACF data in fewer database rows, reads metadata in bulk from the object cache, and loads only the styles each page uses.

The `theme/` folder is your starting point. Copy it, rename it, and build your site on it. Its HTML, styles, and scripts follow the CSS_BOX approach from the [CSS_BOX Starter Kit](https://github.com/TwistedAndy/starter-kit). Read [AGENTS.md](AGENTS.md) (and the [starter kit AGENTS.md](https://github.com/TwistedAndy/starter-kit/blob/master/AGENTS.md)) for the full rules.

## Documentation

- [Guide](https://twistedandy.github.io/wp-theme/): installation, ACF Pro and ACF Extended, configuration, blocks, styles, scripts, the ACF data storage and the libraries, with examples.
- [AGENTS.md](AGENTS.md): the rules for code in a Twee theme, for people and for AI agents.
- [Better Carousel](https://twistedandy.github.io/better-carousel/) and [Bigger Picture](https://twistedandy.github.io/bigger-picture/): the documentation of the carousel library and the popup library that Twee includes.

## Performance

The bulk functions of Twee read the data of all records in one query, and they keep the result in the object cache. Metadata is kept in batches of 1,024 records, so a read of one value loads only one batch.

| Operation | WordPress, no cache | WordPress, cached | Twee, no cache | Twee, cached |
| --- | --- | --- | --- | --- |
| The price of each product: `get_post_meta()` in a loop, or `tw_meta()` | 1,030 ms, 4,894 queries | 192 ms | 60 ms, 1 query | 9.6 ms |
| The same with `update_meta_cache()` before the loop | 442 ms, 1 query | 56 ms | | |
| The terms of each product: `get_the_terms()` in a loop, or `tw_post_terms()` | 2,795 ms, 10,235 queries | 896 ms | 46 ms, 1 query | 2.1 ms |
| The title of each product: `get_posts()`, or `tw_post_data()` | 329 ms, 2 queries | 80 ms | 49 ms, 1 query | 1.0 ms |
| The names of 967 terms: `get_terms()`, or `tw_term_data()` | 87 ms, 2 queries | 4.8 ms | 3.2 ms, 1 query | 0.5 ms |

- The database is a WooCommerce shop with 4,894 products, 64,872 variations, 1.3 million metadata rows and 137,277 term relations.
- The computer is a local development computer with PHP 8.5, MariaDB, Redis and Twee Cache. Each run is one WP-CLI process.
- "No cache" is a run after the cache entries of the operation were deleted. The number is the slower of two runs.
- "Cached" is a run with a filled object cache. The number is the median of three runs.
- The memory use is also different. For the prices, WordPress used 38 MB with a filled cache, because it loads all metadata of each product. Twee used 9 MB.

Writes for 1,000 products of the same database, with a filled object cache:

| Operation | WordPress | Twee |
| --- | --- | --- |
| Save the same price: `update_post_meta()`, or `tw_meta_update()` | 145 ms, 3 queries | 40 ms, 0 queries |
| Save the same terms: `wp_set_object_terms()`, or `tw_post_set_terms()` | 3,034 ms, 28,804 queries | 1 ms, 0 queries |
| Add one term to each product | 2,451 ms, 7,000 queries | 1,514 ms, 1,003 queries |

## Features

### Block builder with live previews

![The page editor in WP Admin with rendered blocks](docs/assets/pic_builder_blocks.webp)

- Shows each block in WP Admin as it looks on the site, with the styles and scripts of the theme.
- Opens the fields of a block in a modal window, and renders the block again after a change.
- Shows a preview image of each layout in the block selector.
- Makes the preview image of a block with one click on its camera icon, and saves it in `assets/preview/`.
- Lets an editor copy a block to a different page, and share blocks between pages with Block Sets.

| The block selector | The edit window of a block |
| --- | --- |
| ![The Add Block window with a preview image for each layout](docs/assets/pic_builder_selector.webp) | ![The edit window of the Media block](docs/assets/pic_builder_edit.webp) |

### ACF metadata storage

- Stores each Repeater, Group, Flexible Content, or Clone field in one metadata row instead of one row per subfield.
- Lets you read these fields as arrays with `get_post_meta()`.
- Stores all field keys for a record in one row instead of one row per field.
- Works through standard ACF filters, so the ACF API, add-ons, and revisions work as usual.

### Metadata, posts, and terms

- Provides a WordPress-compatible metadata API that preloads metadata into memory and uses the WordPress object cache.
- Writes to the database only when a value changes.
- Sets the terms of a post with `tw_post_set_terms()`: it changes only the rows that are different, and counts the posts of the terms in the background.
- Clears only the cache groups that a change affects.
- Reads metadata for many records in one query, splits it into partitions, and searches with binary search.
- Loads post data, post terms, and term posts in bulk to prevent N+1 queries.
- Builds and caches term trees, flattens them, and finds parent and child terms.

### Assets

- Registers scripts and styles in one place with their dependencies.
- Gives each block (an element with a `.<name>_box` class) its own stylesheet and loads it only on pages that use that class.
- Inlines CSS custom properties and fonts in `<head>` so pages render without extra requests.
- Versions files from their content automatically.

### Images

- **Hidden sizes**: a size with `'hidden' => true` has no file until a template asks for it. WordPress does not make it on upload, so `uploads/` holds only the files that the site shows.
- **Automatic `srcset` and `sizes`**: `tw_image()` calculates the two attributes from the width of the image in the layout at each breakpoint, and makes the missing files.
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
- [Node.js](https://nodejs.org/) 20 or newer to build assets.
- An object cache (recommended): [Twee Cache](https://github.com/TwistedAndy/twee-cache) with Redis, Memcached or APCu.

## Installation

1. Copy only the `theme/` folder into `wp-content/themes/` and rename it. The ZIP file of a [release](https://github.com/TwistedAndy/wp-theme/releases/latest) holds only this folder, with the `twee` name.
2. Update the theme name in `style.css` and add a `screenshot.jpg` to the theme folder.
3. Install and activate ACF Pro (and ACF Extended if you want block previews).
4. Activate the theme.
5. Sync ACF field groups: WP Admin -> ACF -> Field Groups -> Sync available -> Sync. Groups live as JSON in `includes/acf/` (see [Synchronized JSON](https://www.advancedcustomfields.com/resources/synchronized-json/)).
6. Install asset packages inside your theme's `assets/` folder:

   ```bash
   cd assets
   npm install
   ```

## Plugins

### ACF Pro

1. Install ACF Pro from your account on advancedcustomfields.com, and enter the license key in **ACF → Updates**.
2. Open **ACF → Field Groups → Sync available**, and sync all field groups.

Twee keeps three field groups in `includes/acf/` as Local JSON:

| Field group | Use |
| --- | --- |
| Content Blocks | The `blocks` Flexible Content field of pages and posts. |
| Common Fields | The `contents`, `buttons` and `settings` fields that block layouts clone. The group stays inactive. |
| Theme Settings | The fields of the **Theme Settings** options page. Read them with `get_option('options_<name>')`. |

Do the sync again after each `git pull` that changes `includes/acf/`.

### ACF Extended

Install the free [ACF Extended](https://wordpress.org/plugins/acf-extended/) plugin and activate it. The field group JSON holds its settings, so no more steps are necessary.

Twee uses the plugin for the block previews in the editor: **Dynamic Render**, **Dynamic Preview** and **Modal Edit** on the `blocks` field. Twee disables the modules that it does not use, such as forms, post types, taxonomies and options pages. To change this list, edit `tw_acfe_init()` in `includes/theme/acfe.php`.

### Twee Cache

[Twee Cache](https://github.com/TwistedAndy/twee-cache) is the recommended object cache for a Twee site. It keeps the WordPress object cache in Redis, Memcached or APCu.

- Twee keeps its bulk data in cache groups. Twee Cache deletes one group with `wp_cache_flush_group()`, and the other data stays in the cache.
- Without `wp_cache_flush_group()` in the object cache, Twee flushes the full cache each time it clears one of its groups.
- To install it, activate the plugin, and select **Enable Redis**, **Enable Memcached** or **Enable APCu** in the **Object Cache** menu of the Admin Bar.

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
- `display`: `true` loads the asset on every page. If not, load it with `tw_asset_enqueue('<name>')`.
- `footer`: load the asset in the page footer.
- `localize`: an array or callback exposed to scripts as `object`.
- `inline`: CSS string or callback printed inline when the asset loads.

Twee also registers automatically:

- Each folder in `assets/plugins/` as an asset with the folder name (configured by its `index.php`).
- Each stylesheet in `assets/build/blocks/` as `<name>_box` (loaded automatically when that class appears on a page).

### Image sizes

`tw_image_sizes()` adds or updates image sizes. WordPress does not make a size with `'hidden' => true` on upload. Twee makes it on the first request through `tw_image()`, `tw_image_link()`, or `tw_image_attribute()`. Use hidden sizes for layouts needed by only a few blocks.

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

### A block template

`blocks/faq.php` renders the `faq` layout. The values of the layout are in `$block`:

```php
<section <?php echo tw_block_attributes('faq_box', $block); ?>>
	<div class="fixed">
		<?php echo tw_block_contents($block); ?>
		<?php if (!empty($block['items'])) { ?>
			<div class="items">
				<?php foreach ($block['items'] as $item) { ?>
					<div class="item">
						<h3><?php echo $item['title']; ?></h3>
						<div class="content"><?php echo $item['text']; ?></div>
					</div>
				<?php } ?>
			</div>
		<?php } ?>
	</div>
</section>
```

Its styles are in `assets/styles/blocks/faq.scss`. Twee loads the built stylesheet only on the pages that have a `.faq_box` element. The [guide](https://twistedandy.github.io/wp-theme/#create-a-block) shows each step.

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

The build adds the necessary mixin and placeholder imports to each block stylesheet automatically.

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

## ACF data storage

By default, ACF stores each subfield of each row in one metadata row, with one more row for its field key. Twee stores a Repeater, Group, Flexible Content or Clone field as one serialized array, and all field keys of a record in the `_acf_map` row.

| Format | Rows for a Repeater with 2 rows and 2 subfields |
| --- | --- |
| ACF | 10: `items`, `items_0_title`, `items_0_text`, `items_1_title`, `items_1_text`, and a `_` row for each |
| Twee | 2: `items` and the shared `_acf_map` |

- The ACF functions, the ACF add-ons and the revisions work as before.
- `get_post_meta()` and `tw_meta_get()` return the field as an array, without the ACF format step.
- Twee reads the two formats, and it converts a record when you save it.
- `tw_acf_compress_meta()` converts a record in code, and `tw_acf_decompress_meta()` converts it back.
- A meta query cannot find a subfield value. Keep a value that you query in a field at the top level.

```php
$items = get_post_meta($post_id, 'items', true);

foreach ($items as $item) {
	echo $item['title'];
}
```

## Libraries

Each function has the `tw_<library>_` prefix. The [guide](https://twistedandy.github.io/wp-theme/#app) describes the parameters.

### Core libraries (`includes/core/`)

| Library | Functions | Use |
| --- | --- | --- |
| App | `tw_app_include()`, `tw_app_template()`, `tw_app_set()`, `tw_app_get()` | Loads files, renders templates from `parts/`, and keeps values for the request. |
| Asset | `tw_asset_register()`, `tw_asset_enqueue()` | Registers and loads scripts and styles with their dependencies. |
| Content | `tw_content_title()`, `tw_content_text()`, `tw_content_link()`, `tw_content_date()`, `tw_content_video()` | Prepares titles, short text, ACF links, dates and video embeds. |
| Image | `tw_image()`, `tw_image_link()`, `tw_image_attribute()`, `tw_image_sizes()` | Prints images with `srcset` and `sizes`, and makes image sizes on demand. |
| Meta | `tw_meta()`, `tw_meta_get()`, `tw_meta_update()`, `tw_meta_delete()` | Reads metadata in bulk through the object cache, and writes only changes. |
| Post | `tw_post_data()`, `tw_post_terms()`, `tw_post_set_terms()`, `tw_post_query()` | Reads post data and post terms in bulk, and builds the query of a post list. |
| Term | `tw_term_data()`, `tw_term_tree()`, `tw_term_children()`, `tw_term_posts()`, `tw_term_links()` | Reads terms in bulk, and builds term trees. |
| Logger | `tw_logger_info()`, `tw_logger_error()` | Writes log files to `uploads/cache/logs/`. |
| Widget | `\Twee\Widget` | A base class that makes the widget form from a `$fields` array. |

```php
// One query for a list, not one query for each post
$prices = tw_meta('post', 'price');
$terms = tw_post_terms('category');
$names = tw_term_data('term_id', 'name', 'category');

foreach ($posts as $post) {
	echo tw_image($post, 'thumbnail', '', '', ['sizes' => ['ts' => 100, 'ds' => 50, 'dt' => 3]]);
	echo tw_content_title($post);
	echo $prices[$post->ID] ?? '';
}
```

### Theme libraries (`includes/theme/`)

| Library | Use |
| --- | --- |
| ACF | The compact data storage for ACF fields. |
| ACFE | The ACF Extended integration, the **Theme Settings** page and the `get_field()` fallback. |
| Block | `tw_block_render()`, `tw_block_attributes()`, `tw_block_contents()` and `tw_block_buttons()`. |
| Breadcrumbs | `tw_breadcrumbs()` with JSON-LD structured data. |
| Pagination | `tw_pagination()` for the main query or a custom query. |
| Loader | `tw_loader_button()` and `tw_loader_pagination()` load posts without a page load. |
| Microdata | `tw_microdata_add()` adds a JSON-LD schema to the page. |
| Preview | Makes and saves the preview images of the blocks. |
| Images, Gallery, TinyMCE, Filters | SVG uploads, image compression, the gallery shortcode, editor tools and WordPress cleanup. |
| Custom | The hooks and filters of your site. |

### Carousels and popups

Twee includes two libraries from the same author. Load each of them only in the templates that need it.

| Library | Use | Documentation |
| --- | --- | --- |
| [Better Carousel](https://github.com/TwistedAndy/better-carousel) | `tw_asset_enqueue('better')`, and the `carousel` class on `.items`. The `data-carousel` attribute holds the options. | [Options, methods and examples](https://twistedandy.github.io/better-carousel/) |
| [Bigger Picture](https://github.com/TwistedAndy/bigger-picture) | `tw_asset_enqueue('bigger')`. Links to images and videos in the section open in a popup. | [Options and examples](https://twistedandy.github.io/bigger-picture/) |

## Tests

Tests use the WordPress test library and wipe the configured test database on each run. Set database credentials in `tests/config.php` or `phpunit.xml.dist`, then run from the repository root:

```bash
composer install
composer test
```

`composer test` needs the `pcov` extension for code coverage. Without `pcov`, run `vendor/bin/phpunit --no-coverage`.

## Releases

A release is a ZIP file of the `theme/` folder. The commands need the [GitHub CLI](https://cli.github.com).

1. Set the new version in `theme/style.css`, in the `@version` tags of `theme/includes/`, in the title of this file, and in the version label of `index.html`.
2. Commit and push the changes.
3. Run `composer release`.

| Command | Action |
| --- | --- |
| `composer zip` | Builds `build/twee-{version}.zip`, with the changes that are not committed. |
| `composer release` | Builds the ZIP file from `HEAD`, and publishes the `{version}` release. GitHub writes the release notes from the commits. |

The guide page is `index.html`, with its files in `docs/`. A push of these files to `master` publishes the page to GitHub Pages. After a change in `docs/styles/`, build the stylesheet:

```bash
sass --style=compressed --no-source-map --silence-deprecation=import docs/styles/guide.scss:docs/guide.css
```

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
