# Twee theme: instructions for agents

This repository holds Twee, a WordPress theme framework built around Advanced Custom Fields (ACF). The theme is in `theme`. A site copies that folder, renames it, and builds its pages from blocks.

All paths below are relative to the theme folder, `theme`, unless they start with `tests/` or name the repository root. [README.md](README.md) describes the features and the libraries.

## Priorities

1. **Reuse first.** Start from an existing block, part, function or class. A different color, spacing, text or item count is not a reason for a new block.
2. **Put code where its subject is.** A block is a template, a stylesheet and an ACF layout. A feature is a file in a subfolder of `includes`, as "PHP files and functions" says. `functions.php` holds only the configuration.
3. **Keep it fast.** Read data in bulk with the theme's functions, not record by record. Load a script or a library only on the pages that need it.
4. **Keep it simple.** Write the plain form: a variable, an `if`, a loop. Do not add a function, an option or a layer for a use nobody has yet.

## Where code goes

| You write | Where |
| --- | --- |
| Assets, image sizes, menus, sidebars, post types and taxonomies | `functions.php` |
| The template of a block | `blocks/<layout>.php` |
| A part that several templates share, such as a post card | `parts/<name>.php` |
| A feature of the theme, such as breadcrumbs or the loader | `includes/theme/<name>.php` |
| Small changes of one site that have no subject of their own: hooks, filters, permalinks | `includes/theme/custom.php` |
| WooCommerce code, in a shop | `includes/woo/<name>.php`, templates in `woocommerce/`, styles in `assets/styles/woo.scss` |
| A widget | `includes/widgets/<Name>.php` |
| The ACF field groups | `includes/acf/*.json`, written by ACF |
| The styles of a block | `assets/styles/blocks/<name>.scss` |
| Custom properties, functions and mixins | `assets/styles/includes/` (properties in `properties.scss`) |
| Global element classes | `assets/styles/base/base.scss` |
| Section layout, color schemes and spacing modifiers | `assets/styles/base/layout.scss` |
| Placeholders (`%name`) | `assets/styles/elements/<element>.scss` |
| A module that every page loads | `assets/scripts/<key>.js` |
| A library, or a module that only some blocks need | `assets/plugins/<name>/`, with an `index.php` |
| Images and icons | `assets/images/`, as `pic_*` and `ico_*` |
| The previews of blocks in the admin | `assets/preview/<layout>.webp` |

### PHP files and functions

All PHP code that declares a function or a class, or adds a hook, is in a file in a subfolder of `includes`. Templates in `blocks/`, `parts/`, `woocommerce/` and the theme root only print markup. They do not declare PHP functions or classes, and do not add hooks.

`functions.php` includes `includes/core/app.php`, and then loads each subfolder with `tw_app_include()`:

```php
tw_app_include(TW_INC . 'core');
tw_app_include(TW_INC . 'theme');
tw_app_include(TW_INC . 'widgets');
tw_app_include(TW_INC . 'woo'); // Only in a shop.
```

- `tw_app_include()` loads each `.php` file directly in the folder, in alphabetical order. It does not load the files of a nested folder, or the files directly in `includes`.
- A new file in a loaded folder needs no `include`. A new folder needs its own `tw_app_include(TW_INC . '<folder>');` line in `functions.php`, after the other `tw_app_include()` lines.
- Code that runs when its file loads can call only the theme functions that loaded before it: the earlier folders, and the earlier files of its own folder. Code in a hook can call all theme functions.
- After the `tw_app_include()` lines, `functions.php` holds only configuration calls: `tw_asset_register()`, `tw_image_sizes()`, `tw_app_features()`, `tw_app_menus()`, `tw_app_type()`, `tw_app_taxonomy()` and `tw_app_sidebar()`. It declares no named functions and adds no hooks. A closure inside a configuration array, such as `localize` of the `scripts` asset, is part of the configuration.
- The name of a file is one lowercase word: `breadcrumbs.php`, `pagination.php`, `email.php`. Do not use `ajax_email.php` or `email-handler.php`.
- The name of each function in a file starts with `tw_<name>_`, where `<name>` is the file name: `tw_breadcrumbs_list()` in `breadcrumbs.php`. The main function of the file can be `tw_<name>()`, such as `tw_breadcrumbs()`.
- AJAX handlers obey the same rule: `loader.php` adds `add_action('wp_ajax_loader', 'tw_loader_handle')`. Do not use `tw_ajax_` or `wp_ajax_` as a function prefix.
- Two folders can have files with the same name, such as `theme/acf.php` and `woo/acf.php`. Their functions have the same prefix, so make sure that no function name occurs two times. A duplicate function name stops the site with a fatal error.
- A fallback of a plugin function keeps the name of that function, inside `if (!function_exists())`, such as `get_field()` in `includes/theme/acfe.php`.
- A widget is a class: `includes/widgets/Posts.php` holds the class `Posts`, which extends `\Twee\Widget`. The file name is the class name.
- `includes/core` is the framework. Change it only to fix the framework, and cover the change with a test in `tests/core`.
- Translate text in the `twee` text domain: `__('Show More', 'twee')`.

## Blocks

A page is a list of blocks. A block is a layout of the Flexible Content field `blocks`, in the field group "Content Blocks", `includes/acf/group_61f667952e55c.json`.

- A page template reads the field and renders it: `echo tw_block_render(get_field('blocks', $object));`.
- `tw_block_render()` includes `blocks/<layout>.php` for each block. The values of the block are in `$block`.
- The "Block Set" layout, `set`, renders the blocks of a `block_set` post. It lets several pages share the same blocks.

### The common fields

The field group "Common Fields", `includes/acf/group_61f6630b70b82.json`, is inactive. Its fields exist only to be cloned into the layouts:

| Field | Subfields | Rendered by |
| --- | --- | --- |
| `contents` | `title`, `tag` (`h1`, `h2` or `h3`), `layout` (`default` or `heading`), `caption`, `text`, `buttons` | `tw_block_contents($block)` |
| `buttons` | A repeater of `type`, `icon` and `link` | `tw_block_buttons($buttons)` |
| `settings` | `background`, `options` (`hidden`, `border`), `top`, `bottom`, `block_id` | `tw_block_attributes($class, $block)` |

`tw_block_attributes()` turns the settings into the attributes of the section:

- `background`: `is_light` or `is_dark`;
- `top`: `has_top` (marks explicitly defined top spacing, overriding automatic spacing rules), and `--gap-scale-top` in the `style` attribute. The select stores 0 (None), 0.5 (Half) or 1 (Normal). Older blocks store `none`, `half` or `normal`, and the function changes them to the same numbers. The top padding is this number multiplied by `--gap-section`, plus `--offset-section-top`;
- `bottom`: `has_bottom` (marks explicitly defined bottom spacing), and `--gap-scale-bottom` in the `style` attribute, with the same values;
- `options`: `has_border`;
- `block_id`: the `id` of the section, for a link to it.

A block with the `hidden` option is not shown on the site.

### Creating a block

1. **Look for a block to reuse.** Read `blocks/` and `assets/styles/blocks/` first. Add an option or a modifier to an existing block when the difference is small.
2. **Add the layout in ACF.** Open WP Admin → ACF → Field Groups → Content Blocks, and add a layout to `blocks`:
   - The name of the layout is the name of its template: `faq` renders `blocks/faq.php`. Use lowercase letters and underscores. Use a name from "Canonical blocks" when one fits, singular for one entity and plural for a collection.
   - The first field is a Clone of `contents` from "Common Fields": display Seamless, no prefix.
   - Then the fields of the block, such as an `items` repeater, an `image` or a `columns` button group.
   - A choice that changes the look of the block is an `options` checkbox, or a button group such as `layout` or `columns`.
   - The last field is a Clone of `settings` from "Common Fields": display Seamless, no prefix.

   ACF saves the group to `includes/acf/group_61f667952e55c.json`. Keep that file with the change. Edit the JSON by hand only when the admin is not available. In that case, copy an existing layout, and give every new field and layout a key of its own: `field_` or `layout_` and 13 hexadecimal characters.
3. **Write the template**, `blocks/<layout>.php`:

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

   - The section has one `_box` class, `<layout>_box`: `faq_box` for the `faq` layout. Below, `<name>` is the box name without `_box`. The `set` layout has no section of its own.
   - The order inside `.fixed` is the contents, the items, then the buttons. By default, extract `$block['contents']['buttons']` as shown above, so that the buttons show below `.items`. Leave the buttons in `contents` only when they show beside the title. The editor gets this when the `layout` subfield of `contents` is `heading` ("Balanced"), and `parts/contents.php` adds the class `contents_heading`.
   - Turn the options into classes: a box modifier goes to the class list of `tw_block_attributes()`, such as `is_reversed`. A modifier of an element goes to that element, such as `items_3`.
   - Load what the block needs, where it renders: `tw_asset_enqueue('better')` for a carousel.
   - Use the shared parts for repeated markup: `tw_app_template('post', ['item' => $item])` renders `parts/post.php`, with the keys of the array as its variables.
   - Check a field with `!empty()` before you print it. Every field of a block may be empty.
4. **Write the styles**, `assets/styles/blocks/<name>.scss`, under `.<name>_box`, as "Styles" says. Run `npm run blocks` in `assets`. The theme loads `build/blocks/<name>.css` automatically on every page that has the class `<name>_box` (the first four load synchronously and later blocks preload asynchronously) - keep each block's styles self-contained and do not rely on cascade order between sibling blocks. You do not enqueue it.
5. **Write a script** only if the block has behavior, as "Scripts" says.
6. **Make the preview.** Put the block on a page, and click the camera icon (**Generate a preview**) on the layout in the editor. The browser makes a WebP image of the block preview, 1280 pixels wide and not more than 1280 pixels high, and saves it as `assets/preview/<layout>.webp`. ACF Extended shows it in the list of layouts. The icon shows only on a local site.

## Styles

The styles follow CSS_BOX. The base rules are in the `AGENTS.md` of the [CSS_BOX Starter Kit](https://github.com/TwistedAndy/starter-kit). This section gives the same rules with the paths of the theme. If the two files differ, follow the base rules and report the difference.

### Blocks

- Every independent section or component is a box: one element with a lowercase `.<name>_box` class. The class matches the stylesheet and its root selector: `.faq_box` → `assets/styles/blocks/faq.scss` → `.faq_box { … }`.
- An element has at most one class that ends in `_box`. Never write `class="media_box heading_box"`. Never use `_box` for an inner wrapper.
- Use a singular name for one entity or a detail view (`.post_box`, `.product_box`), and a plural name for a collection (`.posts_box`, `.products_box`, `.cards_box`).
- Blocks are siblings. Nest a block only inside a wrapper block: `.wrapper_box`, `.tabs_box` or `.modal_box`. A nested block stays a separate element.
- Make a new box only when its DOM structure, its responsibility or its interaction is very different. A different color, spacing, image, text, alignment or item count is not a reason.

### Canonical blocks

Search for these boxes and reuse them before you add a box. Do not add a synonym: use `.posts_box` with `.items_featured`, not `.featured_posts_box`, and `.media_box` with `.is_reversed`, not `.reverse_media_box`.

| Block | Purpose |
| --- | --- |
| `.header_box` | Site or page header. |
| `.footer_box` | Site or page footer. |
| `.heading_box` | Normal page or section heading. |
| `.hero_box` | Large heading or intro, usually with a background image. |
| `.media_box` | Image or media on one side and text on the other. |
| `.content_box` | Simple text section. |
| `.posts_box` | Collection of posts or articles. |
| `.products_box` | Collection of products. |
| `.cards_box` | Generic cards or feature tiles. |
| `.terms_box` | Collection of taxonomy terms. |
| `.category_box` | Section or page of one category. |
| `.comments_box` | Comments or reviews. |
| `.faq_box` | Frequently asked questions. |
| `.message_box` | Centered message with an optional logo or image above it. |
| `.contact_box` | Contact information. |
| `.breadcrumbs_box` | Breadcrumb navigation. |
| `.subscribe_box` | Subscription call to action. |
| `.form_box` | Form wrapper. |
| `.modal_box` | Modal wrapper that can hold blocks, such as `.form_box`. |
| `.wrapper_box` | Wrapper block that holds blocks beside a sidebar, filters or widgets. |
| `.tabs_box` | Wrapper block that holds blocks in tab panels. |
| `.post_box` / `.article_box` | Single post or article with more formatting. Use the name that the site already uses. |
| `.product_box` | Single product, or the top section of a product page. |

### Inner elements

- Inner elements have short one-word classes that do not repeat the block name: `.faq_box .title`, never `.faq_title`, `.faq__title` or `.faq-box__title`. A collection wrapper is plural, and each item is singular: `.items` and `.item`. The approved classes are:
  - text: `.title`, `.subtitle`, `.heading`, `.caption`, `.label`, `.text`, `.content`, `.contents`, `.details`;
  - collections: `.items`, `.item`, `.list`, `.sections`, `.section`, `.tabs`, `.tab`;
  - media: `.image`, `.images`, `.media`, `.video`, `.icon`, `.background`;
  - actions: `.buttons`, `.button`, `.links`, `.link`;
  - forms: `.field` (the wrapper of a control), `.options`, `.option`;
  - layout: `.wrapper`, `.container`, `.fixed`, `.sidebar`.
- A tag that tells what it is takes no class: `h1` to `h6`, `p`, `em`, `strong`, `ul`, `ol`, `li`, `a`, `blockquote`, `table`. Style it under its parent: `.details h3`, `.content p`. Headings never take a class.
- Add a class to such a tag only when other tags share its styles: `<label class="label">` when captions that are not `<label>` also use `.label`.
- The roles in a card:
  - the title is `<a class="title">` when it is a link, or a bare `<h3>`, never `.card_title`;
  - short plain text is `.text`, and formatted or WYSIWYG text is `.content`;
  - a small supporting label is `.caption` or `.label`, and a form keeps its real `<label>` tags;
  - a "read more" link is `<a class="link">`.
- The order inside `.fixed` is `.contents`, `.items`, then `.buttons`, as "Creating a block" shows. Leave out the parts that the block does not need.

### Modifiers and states

Each class that changes a box or an element is in one of four kinds:

| Kind | Allowed on | Form | Use it for |
| --- | --- | --- | --- |
| Block modifier | `_box` root, and `body.is_locked` | `is_<word>` | A color scheme, a layout or size variant, or a state of the block |
| Block modifier | `_box` root only | `has_<word>` | Explicit spacing, a section border or an optional feature of the block |
| Element modifier | Inner element only | `<element>_<word>` | A static layout, visual, column, icon or responsive variant |
| Element state | Inner element only | `<word>` | A state that a script or the server sets |

Reuse these classes before you add a modifier to a block:

| Group | Classes | Purpose |
| --- | --- | --- |
| Global schemes (`base/layout.scss`) | `.is_dark`, `.is_light` | Change the section background and the `--color-*` palette. |
| Global spacing and borders (`base/layout.scss`) | `.has_top`, `.has_bottom`, `.has_border` | Mark explicit spacing (scale `1`, or the inline `--gap-scale-*` value), and add a bottom border. |
| Common block variants and states | `.is_reversed`, `.is_full`, `.is_card`, `.is_compact`, `.is_sticky`, `.is_fixed`, `.is_visible`, `.is_hidden`, `.is_collapsed`, `.is_menu`, `.is_search`, `.has_overlay` | Variants and states in the scope of one block: `.modal_box.is_visible`, `.media_box.is_reversed`, `.header_box.is_sticky`. |
| Page scroll lock (`base/layout.scss`) | `body.is_locked` | Locks the page scroll while a modal or the mobile menu is open, through `Twee.lockScroll()`. |
| Global element modifiers (`base/base.scss`) | `.contents_heading`, `.content_compact`, `.items_1` to `.items_6`, `.button_outline`, `.button_secondary`, `.button_tertiary`, `.button_white`, `.button_black`, `.background_desktop`, `.background_mobile` | Heading beside buttons, clamped content, grid columns, button variants, and desktop or mobile background media. |
| Block-local element modifiers | `.media_video`, `.items_<word>`, `.item_<word>`, `.button_<icon>` | Variants in the scope of one `.<name>_box`. |
| Element states | `.active`, `.disabled`, `.selected`, `.loading`, `.opened`, `.collapsed`, `.expanded`, `.hidden`, `.carousel` | States of inner elements: `.item.active`, `.button.loading`, `.content.expanded`, `li.submenu.opened`. `.items.carousel` makes the items a slider, and the `carousel` module binds to it. |

- Keep the base class beside each modifier and state: `class="button button_outline"`, never `class="button_outline"`.
- Write one word after `is_`, `has_` or `<element>_`. Split two concepts into two modifiers: `class="items items_featured items_large"`, not `items_featured_large`.
- Add a modifier only when two or more variants exist and it changes the layout, the styles or the behavior. Never add a label that only names the content, such as `.items_services`. When most elements share a style, make it the default and put the modifier only on the exceptions.
- When all children of a collection share a modifier, put it on the wrapper (`class="items items_cards"`), not on each `.item`.
- Never put a plain state class on a `_box`, and never use the prefix `box_`.
- Keep the classes and script hooks of WordPress, WooCommerce, plugins and libraries, such as `.sub-menu`, `.gform_wrapper` and `.better_container`. Their selectors can stay at the top level of a stylesheet, outside a box.

### Section themes and spacing

- Define a new global color scheme one time, as `.is_<scheme>` in `assets/styles/base/layout.scss`. It changes only `--color-*` properties.
- `.has_top` and `.has_bottom` mark explicit spacing and stop the automatic spacing rules, such as the top spacing of the first section or of a section after `.is_dark`, `.is_light` or `.has_border`. Alone, they give full spacing (`--gap-scale-*: 1`). For a different scale (`0` for none, `0.5` for half), the section also gets an inline `--gap-scale-top` or `--gap-scale-bottom`: `<section class="posts_box has_top" style="--gap-scale-top: 0.5">`. `tw_block_attributes()` writes these classes and styles from the block settings.
- Use `.has_border` for a divider between sections. Do not make a divider in a block.

### Custom properties

The custom properties are in `assets/styles/includes/properties.scss`. Search there before you write a literal value.

- A property of the theme has a lowercase kebab-case name, with the type first: `--<type>-<role>[-<qualifier>]`. Write `--width-gallery`, never `--gallery-width` or camelCase. The qualifiers come after the role, in this order: variant, state, axis (`--theme-primary-alt`, `--button-border-disabled`, `--gap-grid-x`).

| Type | Purpose | Examples |
| --- | --- | --- |
| `font` | Font families | `--font-main`, `--font-heading` |
| `size` / `line` | Font size and line height, not layout dimensions | `--size-content`, `--line-content` |
| `theme` | Global source colors, in `:root` only | `--theme-primary`, `--theme-secondary`, `--theme-tertiary` |
| `color` | Colors that styles use and that a section can change | `--color-background`, `--color-heading`, `--color-primary` |
| `button` / `field` | Colors, borders and text of controls and their states. The sizes and gaps use `--height-*`, `--gap-*`, `--size-*` and `--line-*` | `--button-border-active`, `--field-text-disabled` |
| `shadow` | Shadow scale | `--shadow-small`, `--shadow-regular`, `--shadow-large` |
| `gap` | Spacing, an axis or a position, and the section gap scale (`--gap-scale-*`) | `--gap-grid-x`, `--gap-section-side`, `--gap-field-y`, `--gap-scale-top` |
| `offset` | Position offsets | `--offset-top`, `--offset-section-top` |
| `height` / `width` / `radius` | Dimensions and radii | `--height-image`, `--width-item`, `--radius-regular` |
| `columns` | Grid column count | `--columns-count` |
| `mask` | Mask image source | `--mask-image` |

- **Colors.** Set the `--theme-*` properties only in `:root`, and never set them again. `properties.scss` maps them to `--color-*`. Styles use `--color-*`, and a section or a block changes its colors through `--color-*`. A block with its own fixed scheme, such as a dark footer, sets its `--color-*` properties to `--theme-*` values on its root. Use a `--theme-*` property directly only for an element that must ignore the section scheme. For accents, use `primary`, `secondary` and `tertiary`, with their `-alt` and `-text` variants.
- **Derived properties.** These properties get their values in `:root`: `--gap-grid-x`, `--gap-grid-y`, `--gap-buttons-x`, `--gap-buttons-y`, `--gap-table-x`, `--gap-table-y`, `--height-field`, `--width-icon`, `--button-*`, `--field-*` and `--shadow-*`. If a block sets the base property, such as `--gap-grid` or a `--color-*` property, the derived property does not change. Set the derived property on the block or the scheme.
- **Reuse and literals.** Reuse a property when its role matches, and accept small differences from the design. Write a value that only one place uses as a literal. Add a property in a block only when several rules or breakpoints of that block use it. Do not start its name with the block name, and do not make a `--margin-*`, `--padding-*` or `--space-*` system. Do not set a value again that the element already inherits.
- **Order.** In `properties.scss`, group the properties by type in the order of the table, the base properties before the derived ones, with a comment and a blank line between the groups. In each selector and breakpoint, put the custom properties before the other declarations. Keep the properties of other libraries as they are.

Each spacing property has an owner:

| Spacing | Owner | Properties and modifiers |
| --- | --- | --- |
| Section top and bottom padding | Section root | `--gap-section`, `--gap-scale-top`, `--gap-scale-bottom`, `--gap-section-top` and `--gap-section-bottom` (calculated, do not set), `--offset-section-top`, `--offset-section-bottom`, `.has_top`, `.has_bottom` |
| Section side padding | Section root | `--gap-section-side`. Do not set it again on `.fixed`. |
| Content width | `.fixed` | `--width-fixed`, or a `max-width` in the block |
| Main parts of a section | `.contents`, `.items`, `.buttons` | `--gap-contents` |
| Children of rich text | `.content` | `--gap-content`, `--gap-heading`, `--gap-list`, `--gap-table` |
| Gutters of a collection | `.items` | `--gap-grid-x`, `--gap-grid-y` |
| Width of an item | `.<name>_box` for the default, `.items` for an override | `.items_1` to `.items_6` on `.items`, the default `--columns-count` on `.<name>_box`, or `--columns-count` and `--width-item` on `.items` to override `.items_*` |
| Card or item padding | `.item` | `--gap-card` |
| Columns of a split layout | The inner layout element | `--gap-section-inner` |
| Button spacing and padding | `.buttons`, `.button` | `--gap-buttons-x`, `--gap-buttons-y`, `--gap-button` |
| Form fields | The field or its group | `--gap-field`, `--gap-field-x`, `--gap-field-y` |

### Units

- Use `rem()` for font sizes, line heights and the sizes of controls, such as buttons and fields. Use the typography properties when they exist.
- Media queries are in `rem`. The media query mixins change the breakpoint to `rem` themselves, so do not wrap it in `rem()`.
- Use `px` for all other values.

### Components

- **`.contents`** holds the section heading (`h1` to `h3`) and an optional `.content`.
  - `.contents_heading` puts the title and the intro on one side and `.buttons` (inside `.contents`) on the other side. On small screens, they stack.
  - When the buttons show below `.items`, put them in a separate `.buttons` after `.items`. In a template, extract `$block['contents']['buttons']` and print them with `tw_block_buttons()`.
- **`.content`** holds body text and WYSIWYG output. `.content_compact` limits its height and adds a toggle. `assets/scripts/content.js` toggles `.collapsed` and `.expanded`.
- **`.items` and `.item`.** `.items` sets `--width-item: calc(100% / var(--columns-count))`.
  - `.items_1` is one column on all screens. `.items_2` applies above `tablet_small`. `.items_3` to `.items_6` apply above `desktop_small`, and `.items_5` and `.items_6` show four columns below `desktop_large`.
  - Put the `.items_*` modifiers on `.items`, never on the box or on `.item`. For a slider, add `.carousel` on `.items`: `class="items items_3 carousel"`.
  - If a block replaces the flex layout of `.items` with a CSS grid, reset the width, the margins and the flex rules that the items inherit.
  - Use a block-local `.card` only for a card or menu tile that is not standard on purpose.
- **Buttons.** Put the actions in `.buttons`, and put `.button` on each button or action link, beside its variant: `.button_outline`, `.button_secondary`, `.button_tertiary`, `.button_white` or `.button_black`. To change the buttons of a block, set the button properties under the block. Never copy the global button styles.
- **Forms.** In an authored `.form_box`, the fields are in `.items` (with `.items_*` or `--columns-count` for columns), and each field is in `.item`, with `<label class="label">` and the control in `.field`. Keep the classes and hooks of form plugins.
- **Images.** Print images with the theme functions, as "PHP" says. Each image has `alt`, `width` and `height`, and only a decorative image has an empty `alt`. An ordinary image is in `.image`. For a fixed aspect ratio, write `.image { @extend %image; }` in the block and set `--height-image` as a percentage.
- **Backgrounds.** A full-width background image or video of a section uses the global `.background`, with `.background_desktop` and `.background_mobile` when the desktop and mobile files differ.
- **Inline icons** in buttons, links and text are drawn on `::before` or `::after` with `--mask-image` in `currentColor`, and have no empty element. Buttons use `%button_icon_before` and `%button_icon_after`. A class sets `--mask-image`, or the template sets it inline with `tw_image_attribute()`.
- **Icon tiles** use `<div class="icon" style="--mask-image: ..."></div>`, printed with `tw_image_attribute()`, and draw the mask on `.icon::before`. Use an `<img>` for an icon with more than one color.
- **Menus.** Keep the menu markup of WordPress: `.navigation` > `ul.menu` > `li.submenu` > `ul.sub-menu`. `assets/scripts/header.js` toggles `.opened` on an open `li` and `.parent` on its ancestors. The menu styles are under `.header_box`, in `assets/styles/blocks/header.scss`. Keep the IDs, the `aria-controls` attributes and the script hooks.
- **Modals.** Each modal is a `.modal_box` with a unique `id="modal_<name>"`, and it toggles `.is_visible`. Put all modals at the end of the page, after the main content and the footer.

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

- A stylesheet in `assets/styles/blocks/` declares exactly one `.<name>_box`. All the selectors, properties, states and responsive rules of the block are under it. Never put a block selector without its box (`.title`, `.item`, `.image`) in a block file or a global file. Never extend another `_box`, and never import one block file into another.
- A wrapper block can change the layout, the visibility or the inherited properties of a nested box root. It never styles the inner elements of the nested block.
- Nest selectors two or three levels deep below the box root. An `@include` does not count as a level. Use four levels only for a good reason.
- A child selector names its parent: `& > .caption`, not `> .caption`. Nest child elements and states inside their parent: `.link { .title {} }`, `&.opened { .item {} }`. `&:hover > .buttons` is correct.
- Use the global classes of `assets/styles/base/base.scss` (`.fixed`, `.contents`, `.content`, `.items`, `.item`, `.buttons`, `.button`, `.background`) as they are. Do not `@extend` their placeholders (`%contents`, `%content`, `%items`, `%button*`) in a block.
- Use `@extend` only for the opt-in placeholders in `assets/styles/elements/`, such as `%image`, `%loader`, `%play`, `%toggle` and `%video_iframe`. When a pattern repeats in more than two blocks, move it to `assets/styles/elements/` as a placeholder. Add a global class to `base.scss` only when the user confirms it. The build adds the imports that a block stylesheet needs.
- Use the mixins for media queries and hover: `desktop_large`, `desktop_small`, `tablet_large`, `tablet_small`, `phone_large`, `phone_small`, `media_min($breakpoint)` (it starts 1px above the breakpoint, so that the queries do not overlap), `hover` and `hoverless`. Do not write a breakpoint as a pixel number, except `782` and `600` for the WordPress admin bar.
- A comment has at most two lines, and it goes above the code that it explains.
- Never use `!important`, except to override an inline style of WordPress or a plugin.
- An inline style only sets a custom property of one instance: `--mask-image`, `--gap-scale-top` or `--gap-scale-bottom`.
- The styles of an integration stay in its own stylesheet: WordPress in `assets/styles/base/other.scss` and `assets/styles/elements/content.scss`, WooCommerce in `assets/styles/woo.scss`, Gravity Forms in `assets/plugins/gravity`.

## Scripts

Behavior is written in modules with `Twee.addModule(key, selector, callback, deps, multiple)`. The loader is the plugin `assets/plugins/app`.

```js
Twee.addModule('faq', '.faq_box', function($, wrapper) {

	wrapper.on('click', '.title', function() {
		var item = $(this).closest('.item');
		item.toggleClass('opened').siblings().removeClass('opened');
	});

});
```

- The arguments:
  - `key` is a unique name of the behavior, such as `faq` or `carousel`;
  - `selector` is a `_box` root, a shared selector, or `html` for a behavior of the whole page;
  - `callback($, wrapper)` runs once for each element that matches the selector, with `this` as the element;
  - `deps` lists the module keys or the global library variables that the module needs, such as `['sticky']` or `['BetterCarousel']`. The loader checks them on `DOMContentLoaded` and `load`, and runs the module only when all of them exist;
  - `multiple` lets the module run again on the same element. It is `false` by default.
- After a module runs, the loader triggers `twee_init_<key>` on the element.
- Write one behavior in a module, and one module in a file.
- Scope the queries and the delegated events to `wrapper`: `$('.item', wrapper)`, `wrapper.on('click', '.title', …)`. A module bound to `html` also delegates to specific targets: `wrapper.on('click', '[data-modal]', …)`.
- Set a state of the box with an `is_*` class on the box (`wrapper.addClass('is_menu')`), and a state of an inner element with a plain word (`button.addClass('loading')`).
- Use classes for the module roots and the structural targets (`.faq_box`, `.title`, `.carousel`). Read the options of a behavior and the targets in other elements from `data-*` attributes (`data-modal`, `data-loader`), never from modifier classes.
- Values from PHP are in `tw_template`: `tw_template.ajaxurl`, `tw_template.nonce` and the strings. The `localize` function of the `scripts` asset in `functions.php` sets them. Add a new value there. Never write a URL or a visible text in a script.
- Use the helpers of `Twee`: `debounce()`, `throttle()`, `lockScroll()`, `unlockScroll()`, `runOnce()`, `setCookie()` and `getCookie()`. After a script adds markup, run `Twee.runModules(wrapper)`.
- Modules talk to each other through jQuery events on shared elements: `open` and `close` on `.modal_box`, `reset` and `loaded` on loader sections, `form_success` and `form_error` on forms. Listen to the events of WordPress and WooCommerce where they occur: `$(document.body).on('updated_cart_totals', …)`.
- A module that every page needs goes in `assets/scripts/<key>.js`. `npm run scripts` joins these files into `build/scripts.js`.
- A library, or a module that only some blocks need, is a plugin. `assets/plugins/<name>/index.php` returns its files and its dependencies:

  ```php
  return [
      'script' => [
          'better-carousel.min.js',
          'carousel.js',
      ],
      'deps' => ['app']
  ];
  ```

  The template that needs it loads it with `tw_asset_enqueue('<name>')`. Do not change the files of a library. Put the module code in a separate file beside them.

### Libraries

The theme uses its own libraries for carousels and popups. Do not add another carousel or lightbox library.

- **Carousels** use [Better Carousel](https://github.com/TwistedAndy/better-carousel), the plugin `better`. The template loads it with `tw_asset_enqueue('better')` and adds `.carousel` to `.items`: `class="items items_3 carousel"`. The `carousel` module in `assets/plugins/better/carousel.js` starts a carousel on each `.carousel`. The CSS of the items sets the axis and the alignment. A `data-carousel` attribute changes the options, as the library documentation says.
- **Popup images and videos** use [Bigger Picture](https://github.com/TwistedAndy/bigger-picture), the plugin `bigger`. The template loads it with `tw_asset_enqueue('bigger')`, as `blocks/content.php` and `blocks/media.php` do. The `bigger` module in `assets/plugins/bigger/picture.js` opens a link to an image, a video file, or a YouTube or Vimeo video in a popup. The other visible media links of the same section become a gallery. A link with the `download` attribute stays a link.
- To update a library, copy its new release files into the plugin folder. Do not edit `better-carousel.min.js`, `bigger-picture.min.js` or `bigger-picture.css`.

## PHP

- Indent with tabs. Write `and` and `or`, as the rest of the theme does.
- In a template, write PHP blocks with braces: `<?php if (!empty($item['title'])) { ?> … <?php } ?>`.
- Read data in bulk:
  - `tw_meta_get($type, $id, $key)` reads one value from the preloaded metadata;
  - `tw_meta($type, $key)` returns the values of a key for all records, for a list;
  - the post and term functions of `includes/core` fetch posts, terms and their relations at once.
- A Repeater, Group or Flexible Content field is stored in one row. `get_field()` and `get_post_meta()` both return it as an array.
- Print images with `tw_image()`, `tw_image_link()` or `tw_image_attribute()`. Use an image size from `tw_image_sizes()` in `functions.php`. For a size that only a few blocks need, add a size with `'hidden' => true`.
- Print links with `tw_content_link($link, $class)`. It takes the array of an ACF link field.
- Add structured data with `tw_microdata_add()`, as `blocks/faq.php` does.

## Building and testing

Run these in `assets`:

| Command | Does |
| --- | --- |
| `npm run build` | Builds all the styles and scripts, and `build/properties.css`. |
| `npm run blocks` | Builds the stylesheets of the blocks, `build/blocks/*.css`. |
| `npm run theme` | Builds `build/base.css` and `build/other.css`. |
| `npm run woo` | Builds `build/woo.css`. |
| `npm run plugins` | Builds a `.css` file beside each `.scss` file in `plugins/`. |
| `npm run scripts` | Builds `build/scripts.js`. |
| `npm run watch` | Builds again on each change. |

The built files are kept in git: all of `assets/build`, and each `.css` file in `assets/plugins` that has a `.scss` file with the same name. Never edit them by hand. Edit the source and build again. The other files in `assets/plugins`, such as `index.php` and the scripts, are sources.

The tests are in `tests/core` for the framework and in `tests/theme` for the theme. Run them in the repository root:

```bash
vendor/bin/phpunit --no-coverage
```

They need the database that `tests/config.php` names, and they wipe it.

## Before you finish

- A new block has a layout in ACF, a template, a stylesheet named after its box, and a preview in `assets/preview`.
- If the ACF fields changed, the ACF JSON in `includes/acf` is part of the change.
- No element has two `_box` classes, and no class starts with `box_`.
- Modifiers and states follow "Modifiers and states": `is_*` and `has_*` only on a box root (and `body.is_locked`), `<element>_<word>` beside its base class on an inner element, and a plain word for a state of an inner element.
- PHP functions, classes and hooks are only in `includes/<folder>/<name>.php`. Each file name is one word, and each function in it is `tw_<name>()` or starts with `tw_<name>_`.
- A new folder in `includes` has its own `tw_app_include()` line in `functions.php`.
- Buttons below `.items` are extracted with `unset($block['contents']['buttons'])` and rendered with `tw_block_buttons()`.
- The styles are scoped under the box and use the custom properties. They set no `--theme-*` property, use `rem()` only for type and control sizes, use the media query mixins, and do not `@extend` a placeholder that has a global class in `assets/styles/base/base.scss`.
- Every field is checked before it is printed.
- A script or library loads only where it is needed.
- The HTML is semantic, the heading levels are correct, and each image has `alt`, `width` and `height`. The ARIA attributes, IDs, `data-*` attributes and the hooks of WordPress, WooCommerce and the scripts are kept.
- You examined the desktop, tablet and phone layouts with realistic content, the keyboard navigation and the interactive states.
- `npm run build` succeeds, the built files are part of the change, and `git diff --check` shows no errors.
