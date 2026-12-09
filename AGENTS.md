# Twee Theme Rules

This repository holds **Twee**, a WordPress theme framework built around Advanced Custom Fields (ACF). The starter theme lives in `theme/`. Each site copies `theme/`, renames it, and builds pages from blocks.

All paths below are relative to `theme/`, unless they start with `tests/` or name the repository root. See [README.md](README.md) for features and libraries.

- **Block**: an independent page section or component with one `.<name>_box` root class. In Twee, a page block combines an ACF layout, a PHP template, and a stylesheet.
- **CSS custom properties** (called **custom properties** below): `--*` properties defined in `assets/styles/includes/properties.scss`.

## Priorities

1. **Reuse first.** Start from an existing block, part, function, or class. Never create a new block for color, spacing, text, image, alignment, or column count alone.
2. **Keep code in its own place.** Put each feature in a subfolder of `includes/` (see "PHP files and functions"). Keep `functions.php` for configuration only.
3. **Keep it fast.** Read data in bulk with Twee functions, not record by record. Load scripts and libraries only on pages that need them.
4. **Keep it simple.** Use plain variables, conditions, and loops. Do not add extra layers or options nobody needs yet.

## Where code goes

| Purpose | Location |
| --- | --- |
| Assets, image sizes, menus, sidebars, widgets, post types, taxonomies | `functions.php` |
| Block PHP template | `blocks/<layout>.php` |
| Shared template part (such as a post card) | `parts/<name>.php` |
| Theme feature (such as breadcrumbs or loader) | `includes/theme/<name>.php` |
| Small site-specific hooks, filters, or permalinks | `includes/theme/custom.php` |
| WooCommerce integration | `includes/woo/<name>.php`, `woocommerce/`, `assets/styles/woo.scss` |
| Widget class | `includes/widgets/<Name>.php` |
| ACF field groups (written by ACF) | `includes/acf/*.json` |
| Block styles | `assets/styles/blocks/<name>.scss` |
| Shared placeholders (`%name`) | `assets/styles/elements/<element>.scss` |
| Global element classes | `assets/styles/base/base.scss` |
| Page layout, schemes, and spacing modifiers | `assets/styles/base/layout.scss` |
| Custom properties, functions, and mixins | `assets/styles/includes/` (`properties.scss`, `mixins.scss`) |
| Global JavaScript modules (loaded on every page) | `assets/scripts/<name>.js` |
| Libraries and page-specific modules | `assets/plugins/<name>/` (with `index.php`) |
| Images and icons | `assets/images/` (`pic_*`, `ico_*`) |
| Block admin previews | `assets/preview/<layout>.webp` |
| Generated output | `assets/build/*` and compiled `assets/plugins/**/*.css` (never edit manually) |

### PHP files and functions

Put all PHP functions, classes, and hooks inside a subfolder of `includes/`. Templates in `blocks/`, `parts/`, `woocommerce/`, and the theme root must only print HTML — never declare functions, classes, or hooks there.

`functions.php` includes `includes/core/app.php` and loads subfolders with `tw_app_include()`:

```php
tw_app_include(TW_INC . 'core');
tw_app_include(TW_INC . 'theme');
tw_app_include(TW_INC . 'widgets');
tw_app_include(TW_INC . 'woo'); // Only in a shop.
```

- `tw_app_include()` loads `.php` files directly inside each folder in alphabetical order. It does not load nested folders or files placed directly in `includes/`.
- A new file in an included folder needs no `include`. A new folder needs its own `tw_app_include(TW_INC . '<folder>');` call in `functions.php` after the existing calls.
- Top-level code executed during file load may call only functions loaded earlier. Code inside hooks may call any theme function.
- After `tw_app_include()`, `functions.php` contains only configuration calls: `tw_asset_register()`, `tw_image_sizes()`, `tw_app_features()`, `tw_app_menus()`, `tw_app_type()`, `tw_app_taxonomy()`, `tw_app_sidebar()`, and `tw_app_widget()`. Closures inside configuration arrays (such as `localize`) are allowed; named functions and hooks are not.
- Name each PHP file with one lowercase word (`breadcrumbs.php`, `pagination.php`, `email.php`; never `ajax_email.php` or `email-handler.php`).
- Prefix every function in `<name>.php` with `tw_<name>_` (for example, `tw_breadcrumbs_list()` in `breadcrumbs.php`). The main function may be `tw_<name>()` (such as `tw_breadcrumbs()`).
- Follow the same naming rule for AJAX handlers: `loader.php` uses `add_action('wp_ajax_loader', 'tw_loader_handle')`. Never use `tw_ajax_` or `wp_ajax_` as a function prefix.
- Two folders may share a file name (such as `theme/acf.php` and `woo/acf.php`). Keep function names unique across both files to avoid fatal errors.
- Wrap plugin fallback functions in `if (!function_exists())` and keep the original function name (such as `get_field()` in `includes/theme/acfe.php`).
- Put each widget class in `includes/widgets/<ClassName>.php` extending `\Twee\Widget` (for example, `Posts` in `includes/widgets/Posts.php`).
- `includes/core/` is the framework. Change it only to fix the framework, and add a test in `tests/core/`.
- Translate visible text using the `twee` text domain: `__('Show More', 'twee')`.

## Blocks

Each page renders a list of blocks from the Flexible Content field `blocks` in field group "Content Blocks" (`includes/acf/group_61f667952e55c.json`):

- Render blocks with `echo tw_block_render(get_field('blocks', $object));`.
- `tw_block_render()` loads `blocks/<layout>.php` with the layout data in `$block`.
- The "Block Set" layout (`set`) renders blocks from a `block_set` post so pages can share blocks.

### Common fields

Field group "Common Fields" (`includes/acf/group_61f6630b70b82.json`) stays inactive. Clone its fields into block layouts:

| Field | Subfields | Rendered by |
| --- | --- | --- |
| `contents` | `title`, `tag` (`h1`, `h2`, `h3`), `layout` (`default`, `heading`), `caption`, `text`, `buttons` | `tw_block_contents($block)` |
| `buttons` | Repeater of `type`, `icon`, `link` | `tw_block_buttons($buttons)` |
| `settings` | `background`, `options` (`hidden`, `border`), `top`, `bottom`, `block_id` | `tw_block_attributes($class, $block)` |

`tw_block_attributes()` converts `settings` into `<section>` attributes:

- `background`: adds `is_light` or `is_dark`.
- `top` / `bottom`: adds `has_top` or `has_bottom` (disabling automatic spacing rules) and sets inline `--gap-scale-top` / `--gap-scale-bottom` (`0` = none, `0.5` = half, `1` = normal; legacy values `none`, `half`, `normal` map to the same numbers).
- `options`: adds `has_border`, or skips rendering when `hidden` is checked.
- `block_id`: sets the `id` attribute for anchor links.

### Creating a block

1. **Check existing blocks first.** Inspect `blocks/` and `assets/styles/blocks/`. Add an option or modifier to an existing block when the change is small.
2. **Add the ACF layout.** Open WP Admin -> ACF -> Field Groups -> Content Blocks and add a layout to `blocks`:
   - Match the layout name to the template name (`faq` -> `blocks/faq.php`). Use lowercase letters and underscores, matching "Standard blocks" where possible (singular for one item, plural for collections).
   - Start with a Seamless, unprefixed Clone of `contents` from "Common Fields".
   - Add the block fields (such as an `items` repeater, `image`, or `columns` button group). Use an `options` checkbox or button group (`layout`, `columns`) for visual choices.
   - End with a Seamless, unprefixed Clone of `settings` from "Common Fields".
   - Commit the updated `includes/acf/group_61f667952e55c.json`. Edit JSON manually only when WP Admin is unavailable; copy an existing layout and give every new layout and field a unique `layout_` or `field_` key with 13 hex characters.
3. **Create `blocks/<layout>.php`:**

   ```php
   <?php

   if (!empty($block['contents']) and !empty($block['contents']['buttons'])) {
   	$buttons = $block['contents']['buttons'];
   	unset($block['contents']['buttons']);
   } else {
   	$buttons = [];
   }

   $contents = tw_block_contents($block);
   $buttons = tw_block_buttons($buttons);

   ?>
   <section <?php echo tw_block_attributes('faq_box', $block); ?>>

   	<div class="fixed">

   		<?php echo $contents; ?>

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

   		<?php echo $buttons; ?>

   	</div>

   </section>
   ```

   - Put one `_box` class on `<section>`: `<layout>_box` (for example, `faq_box`). The `set` layout outputs no wrapper section of its own.
   - Keep `.contents`, `.items`, then `.buttons` inside `.fixed`. Extract `$block['contents']['buttons']` as shown so buttons appear below `.items`. Keep buttons inside `contents` only when they sit beside the heading (`layout` = `heading`, which adds `.contents_heading` in `parts/contents.php`).
   - Pass block modifiers (`is_reversed`) to `tw_block_attributes()`, and put element modifiers (`items_3`) on the inner element.
   - Load block-specific assets inside the template (`tw_asset_enqueue('better')` for a carousel).
   - Reuse shared templates with `tw_app_template('post', ['item' => $item])` (renders `parts/post.php`).
   - Check every field with `!empty()` before printing it.
4. **Add `assets/styles/blocks/<name>.scss`** under `.<name>_box`, then run `npm run blocks` in `assets/`. Twee loads `assets/build/blocks/<name>.css` automatically whenever `<name>_box` appears on a page (the first four load synchronously and the rest preload asynchronously). Keep each block stylesheet self-contained without depending on sibling cascade order.
5. **Add a script** only if the block needs JavaScript behavior (see "Scripts").
6. **Generate a preview.** Place the block on a local page and click the camera icon (**Generate a preview**) on the layout in the editor. It saves a WebP image (1280px wide, up to 1280px tall) at `assets/preview/<layout>.webp`.

## Styles (CSS_BOX)

Twee follows the CSS_BOX approach defined in the [CSS_BOX Starter Kit](https://github.com/TwistedAndy/starter-kit) ([starter kit AGENTS.md](https://github.com/TwistedAndy/starter-kit/blob/master/AGENTS.md)). This section applies those rules to Twee theme paths. If the two guides differ, follow the starter kit rules and report the difference.

### Core style rules

1. **Reuse blocks first.** Adapt the closest standard block with modifiers and custom properties. Create a new block only when HTML structure, role, or behavior differs.
2. **One `_box` class per element and per file.** Never put two `_box` classes on one element (`class="media_box heading_box"`). Declare one `.<name>_box` root per file in `assets/styles/blocks/<name>.scss`. Nest blocks only inside `.wrapper_box`, `.tabs_box`, or `.modal_box`, always on separate elements.
3. **Follow the three modifier and state groups.** Put `is_*` and `has_*` only on `_box` roots (plus `body.is_locked`). Put `<element>_<modifier>` and single-word states only on inner elements. Never use `box_*`.
4. **Use global classes first; `@extend` only non-global placeholders.** Use global classes from `layout.scss` and `base.scss` (`.fixed`, `.contents`, `.content`, `.items`, `.item`, `.buttons`, `.button`, `.background`) directly in HTML. Do not `@extend` their placeholders in blocks. Use `@extend` only for placeholders without a global class in `assets/styles/elements/` (such as `%image`, `%loader`, `%play`, `%toggle`, `%video_iframe`, `%button_icon_before`, `%button_icon_after`).
5. **Reuse custom properties and inherit defaults.** Check `assets/styles/includes/properties.scss` before writing a raw value. Define `--theme-*` only in `:root`, change block colors with `--color-*`, and override derived `:root` custom properties directly.

### Standard blocks

Reuse these before inventing a new name (for example, `.posts_box` with `.items_featured` instead of `.featured_posts_box`, or `.media_box` with `.is_reversed` instead of `.reverse_media_box`). Use singular names for one item (`.post_box`, `.product_box`) and plural for collections (`.posts_box`, `.products_box`, `.cards_box`). Never use `_box` on an ordinary inner wrapper.

| Block | Purpose |
| --- | --- |
| `.header_box` | Site or page header |
| `.footer_box` | Site or page footer |
| `.heading_box` | Standard page or section heading |
| `.hero_box` | Large intro section, usually with background media |
| `.media_box` | Media on one side, text on the other |
| `.content_box` | Simple text section |
| `.posts_box` | Post or article list |
| `.products_box` | Product list |
| `.cards_box` | Generic cards or feature tiles |
| `.terms_box` | Category, tag, or term list |
| `.category_box` | Category section or page |
| `.comments_box` | Comments or reviews |
| `.faq_box` | Frequently asked questions |
| `.message_box` | Centered message with optional image or logo |
| `.contact_box` | Contact details |
| `.breadcrumbs_box` | Breadcrumb navigation |
| `.pagination_box` | Page number links |
| `.subscribe_box` | Subscription call to action |
| `.form_box` | Form wrapper |
| `.widget_box` | Sidebar or filter widget |
| `.modal_box` | Modal dialog wrapping content or blocks |
| `.wrapper_box` | Wrapper beside a sidebar, filters, or widgets |
| `.tabs_box` | Wrapper holding blocks in tabbed panels |
| `.post_box` / `.article_box` | Single post or article (match site name) |
| `.product_box` | Single product or product-detail header |

### Inner elements

- Use short, one-word classes without the block name (`.faq_box .title`, never `.faq_title` or `.faq__title`).
- Use plural for wrappers and singular for items (`.items` / `.item`):
  - **Text**: `.title`, `.subtitle`, `.heading`, `.caption`, `.label`, `.text`, `.content`, `.contents`, `.details`
  - **Collections**: `.items`, `.item`, `.list`, `.sections`, `.section`, `.tabs`, `.tab`
  - **Media**: `.image`, `.images`, `.media`, `.video`, `.icon`, `.background`
  - **Actions**: `.buttons`, `.button`, `.links`, `.link`
  - **Forms**: `.field` (control wrapper), `.options`, `.option`
  - **Layout**: `.wrapper`, `.container`, `.fixed`, `.sidebar`
- Leave plain semantic tags unclassed (`h1`–`h6`, `p`, `em`, `strong`, `ul`, `ol`, `li`, `a`, `blockquote`, `table`) and style them under their parent (`.details h3`, `.content p`). Keep `h1`–`h6` unclassed.
- Add a class to a semantic tag only when different tags share the style (such as `<label class="label">`).
- **Card roles**: `<a class="title">` for linked titles; bare `<h3>` for unlinked titles (never `.card_title`); `.text` for short plain text; `.content` for rich text; `.caption` or `.label` for supporting labels; `.link` on an `<a>` for read-more links.

### Modifiers and states

| Group | Target | Format | Built-in classes |
| --- | --- | --- | --- |
| Block `is_*` | `_box` root (and `body.is_locked`) | `is_<word>` | Schemes (`layout.scss`): `.is_dark`, `.is_light`. Variants and states: `.is_reversed`, `.is_full`, `.is_card`, `.is_compact`, `.is_sticky`, `.is_stuck`, `.is_fixed`, `.is_visible`, `.is_hidden`, `.is_collapsed`, `.is_menu`, `.is_search`. Scroll lock: `body.is_locked`. |
| Block `has_*` | `_box` root only | `has_<word>` | Spacing and divider (`layout.scss`): `.has_top`, `.has_bottom`, `.has_border`. Feature: `.has_overlay`. |
| Element modifier | Inner element only | `<element>_<modifier>` | Global (`base.scss`): `.contents_heading`, `.content_compact`, `.items_1`–`.items_6`, `.button_outline`, `.button_secondary`, `.button_tertiary`, `.button_white`, `.button_black`, `.background_desktop`, `.background_mobile`. Local examples: `.media_video`, `.items_<mode>`, `.item_<variant>`, `.button_<icon>`. |
| Element state or JS hook | Inner element only | `<word>` | Runtime states: `.active`, `.disabled`, `.selected`, `.loading`, `.opened`, `.collapsed`, `.expanded`, `.hidden`. JS hook: `.carousel`. |

- Always keep the base class with every modifier or state (`class="button button_outline"`, not `class="button_outline"`).
- Use one word after `is_`, `has_`, or `<element>_`. Split combined ideas into two classes (`class="items items_featured items_large"`, not `.items_featured_large`).
- Add a modifier only when two or more variants exist and it changes layout, style, or behavior. Never add label-only classes such as `.items_services`. Make the common look the default.
- Put a shared item modifier on the wrapper (`class="items items_cards"`), not on each `.item`.
- Keep WordPress, WooCommerce, plugin, and library classes (`.sub-menu`, `.gform_wrapper`, `.better_container`) and JS hooks unchanged. Put their top-level styles in `assets/styles/base/` or an integration stylesheet (`assets/styles/woo.scss`, `assets/plugins/gravity/`), not in `assets/styles/blocks/`.
- Define any new global color scheme once as `.is_<scheme>` in `assets/styles/base/layout.scss` by overriding `--color-*` custom properties.
- `.has_top` and `.has_bottom` set explicit spacing and turn off automatic spacing rules. Alone, they apply full spacing (`--gap-scale-*: 1`); for `0` (none) or `0.5` (half), set `--gap-scale-top` or `--gap-scale-bottom` inline (`tw_block_attributes()` outputs these automatically).
- Use `.has_border` for section dividers. Do not write custom dividers inside blocks.

### Custom properties and units

Use lowercase kebab-case with the type first: `--<type>-<role>[-<part>]` (such as `--width-gallery`, `--height-logo`, `--gap-features`; never `--gallery-width` or camelCase). Order extra parts as role, then variant, state, or axis (`--theme-primary-alt`, `--button-border-disabled`, `--gap-grid-x`).

In `assets/styles/includes/properties.scss`, group custom properties in this exact order (base before derived), separated by comments and blank lines:

| Type | Purpose | Examples |
| --- | --- | --- |
| `font` | Font families | `--font-main`, `--font-heading` |
| `size`, `line` | Font size and line height (not layout dimensions) | `--size-content`, `--line-content` |
| `theme` | Global color constants (`:root` only) | `--theme-primary`, `--theme-secondary`, `--theme-tertiary` |
| `color` | Contextual colors overridden per block or scheme | `--color-background`, `--color-heading`, `--color-primary` |
| `button`, `field` | Control colors, borders, and states (sizes use `--height-*`, `--gap-*`, `--size-*`, `--line-*`) | `--button-border-active`, `--field-text-disabled` |
| `shadow` | Shadow presets | `--shadow-small`, `--shadow-regular`, `--shadow-large` |
| `gap` | Spacing, axis gaps, and scale multipliers (`--gap-scale-*`) | `--gap-grid-x`, `--gap-section-side`, `--gap-field-y`, `--gap-scale-top` |
| `offset` | Positional offsets | `--offset-top`, `--offset-section-top` |
| `height`, `width` | Physical heights and widths | `--height-image`, `--width-item` |
| `columns` | Grid column count | `--columns-count` |
| `radius` | Border radii | `--radius-small`, `--radius-regular`, `--radius-large` |
| `mask` | Mask image source | `--mask-image` |

- **Colors**: Define `--theme-*` only in `:root`. Map them to `--color-*` in `properties.scss`, then read and override `--color-*` in blocks and schemes. A block with a fixed palette (such as a dark footer) sets its `--color-*` to `--theme-*` on its root (`--color-text: var(--theme-white)`). Read `--theme-*` directly only when an element must ignore section schemes. Use `primary`, `secondary`, and `tertiary` (with `-alt` and `-text`) for accents.
- **Derived `:root` properties**: Properties resolved at `:root` (`--gap-grid-x`, `--gap-grid-y`, `--gap-buttons-x`, `--gap-buttons-y`, `--gap-table-x`, `--gap-table-y`, `--height-field`, `--width-icon`, `--button-*`, `--field-*`, `--shadow-*`) do not update if you change their base property on a block. Override the derived property directly.
- **Reuse and literals**: Reuse a matching custom property even if the design differs slightly. Keep single-use values as plain literals and do not repeat inherited defaults. Add a block-local custom property only when reused across rules or breakpoints in that block; omit the block name prefix, and never invent `--margin-*`, `--padding-*`, or `--space-*` names.
- **Placement**: Put custom properties before regular CSS rules inside any selector or breakpoint. Keep third-party custom properties unchanged.
- **Units**: Use `rem()` for font sizes, line heights, and control sizes (buttons, inputs). Pass Sass breakpoint variables directly to mixins (`@include media_min($tablet_small)`), never `rem()`. Use `px` for all other lengths.

#### Spacing ownership

| Space | Owner | Custom properties or modifiers |
| --- | --- | --- |
| Section top and bottom | Section root | `--gap-section`, `--gap-scale-*`, `--gap-section-top` / `--gap-section-bottom` (read-only), `--offset-section-*`, `.has_top`, `.has_bottom` |
| Section sides | Section root | `--gap-section-side` (do not duplicate on `.fixed`) |
| Content width | `.fixed` | `--width-fixed` or scoped `max-width` |
| Major section parts | `.contents`, `.items`, `.buttons` | `--gap-contents` |
| Rich-text children | `.content` | `--gap-content`, `--gap-heading`, `--gap-list`, `--gap-table` |
| Grid gutters | `.items` | `--gap-grid-x`, `--gap-grid-y` |
| Item width | `.<name>_box` or `.items` | `.items_1`–`.items_6` on `.items`, default `--columns-count` on `.<name>_box`, or `--columns-count` / `--width-item` on `.items` |
| Card padding | `.item` | `--gap-card` |
| Split-layout gap | Inner layout | `--gap-section-inner` |
| Buttons | `.buttons`, `.button` | `--gap-buttons-x`, `--gap-buttons-y`, `--gap-button` |
| Form fields | Field or group | `--gap-field`, `--gap-field-x`, `--gap-field-y` |

### Components

- **`.contents`**: Wraps heading (`h1`–`h3`) and optional `.content`. `.contents_heading` places heading and text beside `.buttons` (inside `.contents`), stacking on small screens. Put section-end buttons in a separate `.buttons` after `.items`.
- **`.content`**: Body or WYSIWYG text. `.content_compact` limits height with a toggle (`assets/scripts/content.js` toggles `.collapsed` and `.expanded`).
- **`.items` and `.item`**: `.items` sets `--width-item: calc(100% / var(--columns-count))`. Put `.items_1`–`.items_6` on `.items` only (`.items_1` is always 1 column; `.items_2` applies above `$tablet_small`; `.items_3`–`.items_6` apply above `$desktop_small`, with `.items_5` and `.items_6` using 4 columns below `$desktop_large`). Reset inherited width, margins, and flex rules if a block switches `.items` to CSS Grid. Use block-local `.card` only for non-standard cards or menu tiles.
- **Buttons**: Wrap actions in `.buttons` and put `.button` on every button or action link with any variant class. Customize block buttons via `--button-*` custom properties; never copy global button styles.
- **Forms**: In custom `.form_box` markup, use `.items` (with `.items_*` or `--columns-count`), `.item` per field, `<label class="label">`, and `.field` around the control. Keep form plugin classes and hooks unchanged.
- **Images and backgrounds**: Print images with `tw_image()`, `tw_image_link()`, or `tw_image_attribute()`. Every `<img>` needs `alt`, `width`, and `height` (empty `alt=""` only for decorative images). Wrap regular images in `.image`; for fixed aspect ratios, add `.image { @extend %image; }` and set percentage `--height-image`. Use global `.background` (with `.background_desktop` and `.background_mobile`) for full-bleed background media.
- **Icons**: Draw inline icons (buttons, links, text) on `::before` or `::after` with `--mask-image` in `currentColor` (no empty element; extend `%button_icon_before` or `%button_icon_after` on buttons). For standalone icon tiles, output `<div class="icon" style="--mask-image: ..."></div>` via `tw_image_attribute()` and draw on `.icon::before`. Use `<img>` for multi-color icons.
- **Menus and modals**: Keep WordPress menu markup (`.navigation` > `ul.menu` > `li.submenu` > `ul.sub-menu`), styles in `assets/styles/blocks/header.scss`, IDs, `aria-controls`, and JS hooks (`assets/scripts/header.js` toggles `.opened` and `.parent`). Give each `.modal_box` a unique `id="modal_<name>"`, toggle `.is_visible`, and place all modals at the end of the page.

### SCSS rules

```scss
.cards_box {
	--height-image: 62.5%;
	--columns-count: 3;

	.image {
		@extend %image;
	}

	.item {
		padding: var(--gap-card);
	}

	@include desktop_small {
		--columns-count: 2;
	}

	@include tablet_small {
		--columns-count: 1;
	}
}
```

- Declare one `.<name>_box` root per file in `assets/styles/blocks/<name>.scss`. Never write unscoped element selectors (`.title`, `.item`, `.image`), `@extend` another `_box`, or import one block file into another. The Gulp build adds needed mixin and element imports automatically.
- Move a repeated pattern to `assets/styles/elements/` when more than two blocks use it. Add a new global class to `assets/styles/base/base.scss` only after user approval.
- A wrapper block may style a nested block root's layout, visibility, or custom properties, but must not target its inner elements.
- Nest 2–3 levels inside a block (excluding `@include`); use 4 only with a clear reason.
- Name the parent in direct-child selectors (`& > .caption`, not `> .caption`). Nest child elements and states inside their parent (`.link { .title {} }`, `&.opened { .item {} }`; `&:hover > .buttons` is allowed).
- Keep comments to 2 lines maximum, placed above the code.
- Never use `!important`, except to override WordPress or plugin inline styles.
- Limit inline `style` attributes to per-instance custom properties (`--mask-image`, `--gap-scale-top`, `--gap-scale-bottom`).
- Use mixins from `assets/styles/includes/mixins.scss`: `desktop_large`, `desktop_small`, `tablet_large`, `tablet_small`, `phone_large`, `phone_small`, `media_min($breakpoint)` (starts 1px above `$breakpoint`), `media_max($breakpoint)`, `hover`, and `hoverless`. Never write raw pixel breakpoints (except WordPress admin bar `782` and `600`).
- Keep integration styles in their own files: WordPress in `assets/styles/base/other.scss` and `assets/styles/elements/content.scss`, WooCommerce in `assets/styles/woo.scss`, Gravity Forms in `assets/plugins/gravity/`.

## Scripts

Register behavior with `Twee.addModule(key, selector, callback, deps, multiple)` (loader lives in `assets/plugins/app/`):

```js
Twee.addModule('faq', '.faq_box', function($, wrapper) {

	wrapper.on('click', '.title', function() {
		var item = $(this).closest('.item');
		item.toggleClass('opened').siblings().removeClass('opened');
	});

});
```

- **Parameters**: `key` (unique name), `selector` (`_box` root, shared selector, or `html`), `callback($, wrapper)` (`this` is the DOM element), `deps` (module keys or window globals, checked on `DOMContentLoaded` and `load`), `multiple` (re-run on same element; default `false`). Each run triggers `twee_init_<key>`.
- **One behavior per file**: Put global modules in `assets/scripts/<name>.js` (`npm run scripts` bundles them into `assets/build/scripts.js`).
- **Scope to `wrapper`**: Run queries and delegated events inside `wrapper` (`$('.item', wrapper)`, `wrapper.on('click', '.title', ...)`). Delegate `html` modules to specific targets (`wrapper.on('click', '[data-modal]', ...)`).
- **Classes and `data-*`**: Toggle `is_*` on `_box` roots (`wrapper.addClass('is_menu')`) and plain words on inner elements (`button.addClass('loading')`). Use classes for structural targets (`.faq_box`, `.title`, `.carousel`), and read options or cross-element targets from `data-*` attributes (`data-modal`, `data-loader`).
- **Config and helpers**: Read URLs and UI text from `tw_template` (configured via `localize` in `functions.php`); never hardcode them. Use `Twee` helpers (`debounce()`, `throttle()`, `lockScroll()`, `unlockScroll()`, `runOnce()`, `setCookie()`, `getCookie()`). Call `Twee.runModules(wrapper)` after adding HTML.
- **Events**: Communicate across modules with jQuery events on shared elements (`open` / `close` on `.modal_box`; `reset` / `loaded` on loader sections; `form_success` / `form_error` on forms). Listen for WordPress and WooCommerce events where needed (such as `updated_cart_totals` on `document.body`).
- **Plugins**: Put third-party libraries and page-specific modules in `assets/plugins/<name>/` with an `index.php` returning its files and dependencies:

  ```php
  return [
  	'script' => [
  		'better-carousel.min.js',
  		'carousel.js',
  	],
  	'deps' => ['app']
  ];
  ```

  Load the plugin where needed with `tw_asset_enqueue('<name>')`. Never edit library files; put your module code in a separate file beside them.

### Libraries

Use these two libraries only. Never add another carousel or lightbox library.

- **Carousels**: [Better Carousel](https://github.com/TwistedAndy/better-carousel) (`better` plugin). Enqueue with `tw_asset_enqueue('better')` and add `.carousel` to `.items` (`class="items items_3 carousel"`). `assets/plugins/better/carousel.js` starts each slider; item CSS sets axis and alignment, and `data-carousel` sets options.
- **Popup images and videos**: [Bigger Picture](https://github.com/TwistedAndy/bigger-picture) (`bigger` plugin). Enqueue with `tw_asset_enqueue('bigger')` (as `blocks/content.php` and `blocks/media.php` do). The `bigger` module in `assets/plugins/bigger/picture.js` opens image, video, YouTube, and Vimeo links in a popup gallery grouped by section; links with `download` stay normal links.
- Update libraries by replacing release files (`better-carousel.min.js`, `bigger-picture.min.js`, `bigger-picture.css`) from their repository. Never edit them manually.

## PHP

- Indent with tabs. Write `and` and `or` to match the rest of the theme.
- Use brace syntax in templates: `<?php if (!empty($item['title'])) { ?> ... <?php } ?>`.
- Read data in bulk:
  - `tw_meta_get($type, $id, $key)` reads one value from preloaded metadata.
  - `tw_meta($type, $key)` returns all values of a key for lists.
  - Post and term functions in `includes/core/` fetch posts, terms, and their relations in bulk.
- Repeater, Group, and Flexible Content fields are stored in one metadata row; `get_field()` and `get_post_meta()` both return arrays.
- Print images with `tw_image()`, `tw_image_link()`, or `tw_image_attribute()` using sizes from `tw_image_sizes()` in `functions.php`. Set `'hidden' => true` for sizes needed by only a few blocks.
- Print ACF links with `tw_content_link($link, $class)`.
- Add JSON-LD structured data with `tw_microdata_add()` (see `blocks/faq.php`).

## Building and testing

Run these commands inside `theme/assets/` (or `assets/` in a copied theme):

| Command | Action |
| --- | --- |
| `npm run build` | Build all styles, scripts, and `build/properties.css` |
| `npm run blocks` | Build block stylesheets (`build/blocks/*.css`) |
| `npm run theme` | Build `build/base.css` and `build/other.css` |
| `npm run woo` | Build `build/woo.css` |
| `npm run plugins` | Build a `.css` file beside each `.scss` file in `plugins/` |
| `npm run scripts` | Build `build/scripts.js` |
| `npm run watch` | Rebuild automatically on file changes |
| `npm run imagemin` | Compress images in `images/` (needs global `imagemin-cli`) |
| `npm run svgo` | Minify SVG icons in `images/` (needs global `svgo`) |

Commit generated files (`assets/build/*` and compiled `assets/plugins/**/*.css`). Never edit them manually — edit the source and rebuild. Other files in `assets/plugins/` (such as `index.php` and scripts) are source files.

Run PHPUnit tests from the repository root (`tests/core/` for the framework, `tests/theme/` for the theme):

```bash
vendor/bin/phpunit --no-coverage
```

Tests require the database configured in `tests/config.php` and wipe it on each run.

## Pre-handoff checklist

1. Every new block has an ACF layout (with updated `includes/acf/*.json`), a PHP template, a block stylesheet, and a preview in `assets/preview/`.
2. PHP functions, classes, and hooks live only in `includes/<folder>/<name>.php` (one-word file name, `tw_<name>()` or `tw_<name>_*` prefix), and any new folder has a `tw_app_include()` call in `functions.php`.
3. Every template checks fields with `!empty()`, extracts section-end buttons with `unset($block['contents']['buttons'])` and `tw_block_buttons()`, and loads scripts or libraries only where needed.
4. Markup and styles follow all five core style rules, modifier groups, `rem()` / `px` units, custom property rules, and semantic HTML (`alt`, `width`, `height`, ARIA, IDs, `data-*`, and WP/Woo/JS hooks).
5. Desktop, tablet, and phone layouts, realistic text lengths, keyboard navigation, and interactive states are verified.
6. `npm run build` succeeds in `theme/assets/` (or `assets/` in a copied theme), generated files are included in the commit, and `git diff --check` is clean.
