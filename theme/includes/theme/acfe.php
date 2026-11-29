<?php
/**
 * Integration with ACF Extended and other customizations:
 * - Process preview for ACF Flexible Content field
 * - Add support for WooCommerce product variations
 * - A fallback for the get_field() function
 * - Create an option page for settings
 * - Disable some ACF Extended modules
 * - Enable the ACF Local JSON sync
 *
 * @author  Andrii Toniievych <toniyevych@gmail.com>
 * @package Twee
 * @version 4.3
 */

/**
 * Save the ACF field groups to JSON files
 */
function tw_acfe_save_json(): string
{
	$path = TW_INC . 'acf';

	if (!is_dir($path)) {
		mkdir($path, 0755);
	}

	return $path;
}

add_filter('acf/settings/save_json', 'tw_acfe_save_json');


/**
 * Load the ACF field groups from JSON files
 */
function tw_acfe_load_json(array $paths): array
{
	unset($paths[0]);

	$path = TW_INC . 'acf';

	if (!is_dir($path)) {
		mkdir($path, 0755);
	}

	$paths[] = $path;

	return $paths;
}

add_filter('acf/settings/load_json', 'tw_acfe_load_json');


/**
 * A few early ACF tweaks
 */
function tw_acfe_init(): void
{
	/**
	 * Disable some ACF Extended fields and modules
	 */
	acf_update_setting('acfe/modules/classic_editor', true);

	acf_update_setting('acfe/dev', false);
	acf_update_setting('acfe/php', false);
	acf_update_setting('acfe/modules/author', false);
	acf_update_setting('acfe/modules/block_types', false);
	acf_update_setting('acfe/modules/categories', false);
	acf_update_setting('acfe/modules/force_sync', false);
	acf_update_setting('acfe/modules/forms', false);
	acf_update_setting('acfe/modules/multilang', false);
	acf_update_setting('acfe/modules/screen_layouts', false);
	acf_update_setting('acfe/modules/options_pages', false);
	acf_update_setting('acfe/modules/post_types', false);
	acf_update_setting('acfe/modules/taxonomies', false);
	acf_update_setting('acfe/modules/scripts', false);
	acf_update_setting('acfe/modules/templates', false);
	acf_update_setting('acfe/modules/performance', '');

	$fields = acf()->fields;

	if ($fields instanceof acf_fields) {

		$types = [
			'acfe_payment',
			'acfe_payment_cart',
			'acfe_payment_selector',
			'acfe_block_types',
			'acfe_field_groups',
			'acfe_field_types',
			'acfe_fields',
			'acfe_forms',
			'acfe_options_pages',
			'acfe_templates',
			'acfe_image_sizes',
			'acfe_menu_locations',
			'acfe_menus',
			'acfe_post_formats',
			'acfe_post_statuses',
			'acfe_post_types',
			'acfe_taxonomies',
			'acfe_user_roles',
			'acfe_advanced_link',
			'acfe_countries',
			'acfe_currencies',
			'acfe_languages',
			'acfe_button',
			'acfe_recaptcha',
			'acfe_post_field',
		];

		foreach ($types as $type) {
			unset($fields->types[$type]);
		}

	}

	/**
	 * Add a new options page for the theme settings
	 */
	acf_add_options_page([
		'page_title'    => __('Theme Settings', 'twee'),
		'menu_title'    => __('Theme Settings', 'twee'),
		'menu_slug'     => 'theme-settings',
		'capability'    => 'manage_options',
		'redirect'      => false,
		'position'      => 90,
		'icon_url'      => 'dashicons-star-filled',
		'update_button' => __('Update', 'twee'),
		'autoload'      => true
	]);
}

add_action('acf/init', 'tw_acfe_init', 5);


/**
 * Disable a few layout settings
 */
function tw_acfe_postinit(): void
{
	remove_all_actions('acfe/flexible/render_layout_settings', 15);
	remove_all_actions('acfe/flexible/render_layout_settings', 19);
}

add_action('acf/init', 'tw_acfe_postinit', 100);


/**
 * Specify the API key for the Google Maps field
 */
function tw_acfe_google_key(): string
{
	return get_option('options_google_api_key', base64_decode('QUl6YVN5QUo1UVRzajRhcFNuVkstNlQ3SE1RZlVXNS1SbGpKVFE0'));
}

add_filter('acf/settings/google_api_key', 'tw_acfe_google_key');


/**
 * Add a field visibility setting
 */
function tw_acfe_render_visibility_field(array $field): void
{
	acf_render_field_setting($field, [
		'label'         => __('Visibility', 'twee'),
		'instructions'  => '',
		'name'          => 'hide_label',
		'prepend'       => '',
		'append'        => '',
		'type'          => 'select',
		'default_value' => '',
		'allow_null'    => false,
		'choices'       => [
			''      => 'Visible',
			'all'   => 'Hidden',
			'admin' => 'Hidden in WP Admin',
			'front' => 'Hidden on Front',
		],
		'_append'       => 'label'
	], true);
}

add_action('acf/render_field_settings', 'tw_acfe_render_visibility_field');


/**
 * Include scripts to render blocks in separate
 * iframes with the automatic height adjustment
 */
function tw_acfe_render_scripts(): void
{ ?>
	<script>
		function tweePreviewBlock(frame) {

			if (typeof frame !== 'object' || !frame.contentWindow || !frame.contentWindow.document) {
				return;
			}

			var contents = frame.contentWindow.document,
				field = document.createElement('textarea');

			field.innerHTML = frame.previousElementSibling.innerText;

			contents.open();
			contents.write(field.value);
			contents.close();

			window.addEventListener('resize', function() {
				if (contents.body) {
					frame.style.height = Math.ceil(contents.body.scrollHeight) + 'px';
				}
			});

		}

		function tweeResizeField() {
			if (this instanceof HTMLElement) {
				this.style.height = 'auto';
				this.style.minHeight = 'initial';
				this.style.minHeight = (this.scrollHeight + 4) + 'px';
			}
		}

		window.addEventListener('message', function(e) {
			if (e.data && e.data.type === 'resize' && e.data.frame && e.data.height) {
				document.getElementById(e.data.frame).style.height = Math.ceil(e.data.height) + 'px';
			}
		});

		document.addEventListener('DOMContentLoaded', function() {

			if (typeof acf === 'undefined') {
				return;
			}

			const $ = jQuery;

			acf.addAction('acfe/fields/flexible_content/before_preview', function(response, element) {
				var preview = $('.acfe-flexible-placeholder', element);
				if (preview.length > 0) {
					preview.css('height', Math.ceil(preview.height()));
				}
			});

			acf.addAction('acfe/fields/flexible_content/preview', function(response, element) {
				setTimeout(function() {
					$('.acfe-flexible-placeholder', element).removeAttr('style');
				}, 100);
			});

			acf.addAction('show', function(layout) {
				setTimeout(function() {
					$('.acf-field textarea', layout).each(tweeResizeField);
				}, 0);
			});

			$(document.body).on('input change', '.acf-field textarea', tweeResizeField);

			setTimeout(function() {
				jQuery('.acf-field textarea').each(tweeResizeField);
			}, 100);

		});
	</script>
	<style>
		.acf-render-label {
			display: block;
			position: absolute;
			top: 0;
			left: 0;
			padding: 4px 10px;
			border-radius: 0 0 8px 0;
			background-color: #be0000;
			color: #ffffff;
			font-size: 11px;
			font-weight: 600;
			line-height: 18px;
			text-transform: uppercase;
			z-index: 10;
		}

		.acf-render-label-blue {
			background-color: rgba(0, 55, 190, 0.91)
		}

		.acf-render-label-green {
			background-color: #009600
		}

		.select2-search__field {
			min-width: auto !important;
		}

		body:not(.acf-admin-6) .acf-field .select2-container.-acf .select2-selection--multiple .select2-search--inline {
			margin-top: 0;
		}

		body.acfe-wp-7-0:not(.block-editor-page) .acf-input-append,
		body.acfe-wp-7-0:not(.block-editor-page) .acf-input-prepend {
			min-height: 32px;
			line-height: 1 !important;
			padding-top: 8px;
			padding-bottom: 8px;
		}

		/* WordPress sizes the pagination buttons only under .tablenav, which ACF's repeater pagination lacks */
		body.acfe-wp-7-0 .acf-tablenav .button {
			vertical-align: baseline;
			min-width: 32px;
			min-height: 32px;
			padding: 0 4px;
			font-size: 16px;
			line-height: 1.875;
			text-align: center;
		}

		@media screen and (max-width: 782px) {
			body.acfe-wp-7-0 .acf-tablenav .button {
				min-width: 40px;
				min-height: 40px;
				padding: 10px 8px;
				font-size: 18px;
				line-height: 1;
			}
		}

		.acf-admin-7-0 .select2-container.-acf .select2-selection--single {
			height: auto;
		}

		.acf-admin-7-0 .select2-container.-acf .select2-selection--multiple .select2-selection__rendered {
			min-height: 32px;
		}

		.acf-admin-7-0 .select2-container.-acf .select2-selection--multiple .select2-selection__choice {
			padding-top: 0 !important;
			padding-bottom: 0 !important;
			font-size: inherit;
		}

		.acf-admin-7-0 .select2-container.-acf .select2-selection--multiple .select2-search__field {
			min-width: auto;
		}

		div.acfe-fc-layout-thumb {
			background-color: #ffffff;
		}

		div.acfe-fc-layout-thumb > img {
			height: auto;
		}
	</style>
<?php }

add_action('acf/input/admin_enqueue_scripts', 'tw_acfe_render_scripts', 20);

/**
 * Render an ACF layout preview with required scripts
 */
function tw_acfe_render_layout(array $field, array $layout): void
{
	if (empty($layout['name'])) {
		return;
	}

	$block = get_row(true);

	if (!is_array($block)) {
		return;
	}

	$preview_id = 'tw_' . rand(0, 100000);

	if (!empty($_REQUEST['post']) and $layout['name'] == 'catalog') {
		$post_id = (int) $_REQUEST['post'];
		$_REQUEST['post'] = get_option('woocommerce_shop_page_id', 0);
	} else {
		$post_id = 0;
	}

	tw_acfe_render_setup();

	$block['acf_preview_id'] = $preview_id;

	$content = tw_app_template('layout', ['preview_id' => $preview_id, 'block' => $block]);

	$content = tw_asset_inject($content);

	tw_acfe_render_reset();

	if ($post_id > 0) {
		$_REQUEST['post'] = $post_id;
	}

	if (strpos($content, 'gform_wrapper') > 0 and class_exists('GFForms')) {
		$content = GFForms::ensure_hook_js_output($content);
	}

	$content = str_replace(["\n", "\r", "\t"], '', $content);

	if (!empty($block['settings']) and is_array($block['settings'])) {
		$settings = $block['settings'];
	} else {
		$settings = [];
	}

	$block_message = '';

	if (!empty($settings['options']) and in_array('hidden', $settings['options'])) {
		$block_message = '<div class="acf-render-label">HIDDEN</div>';
	}

	echo '<div style="display: none;">' . htmlspecialchars($content) . '</div>';
	echo '<iframe style="display: block; width: 100%; position: relative; z-index: 1;" id="' . $preview_id . '" onload="tweePreviewBlock(this);"></iframe>' . $block_message;
}

add_action('acfe/flexible/render/before_template', 'tw_acfe_render_layout', 10, 2);


/**
 * Setup the global variables for rendering
 *
 * @return void
 */
function tw_acfe_render_setup(): void
{
	global $wp_query, $wp_the_query, $post;

	if (is_admin() and function_exists('WC') and $wc_query = WC()->query) {
		add_filter('query_vars', [$wc_query, 'add_query_vars'], 0);
		add_action('parse_request', [$wc_query, 'parse_request'], 0);
		add_action('pre_get_posts', [$wc_query, 'pre_get_posts']);
	} else {
		$wc_query = false;
	}

	if (tw_app_get('new_query', 'layouts')) {

		$wp_query = tw_app_get('new_query', 'layouts');
		$wp_the_query = $wp_query;

	} else {

		$old_query = $wp_query;
		$old_the_query = $wp_the_query;
		$query_args = [];

		if (!empty($_REQUEST['post_id'])) {
			$entity = tw_acf_decode_post_id($_REQUEST['post_id']);
		} elseif (!empty($_REQUEST['post']) and is_numeric($_REQUEST['post'])) {
			$entity = [
				'id'   => (int) $_REQUEST['post'],
				'type' => 'post'
			];
		} elseif (!empty($_REQUEST['tag_ID']) and is_numeric($_REQUEST['tag_ID'])) {
			$entity = [
				'id'   => (int) $_REQUEST['tag_ID'],
				'type' => 'term'
			];
		} else {
			$entity = [];
		}

		if (!empty($entity['type']) and !empty($entity['id']) and is_numeric($entity['id'])) {

			if ($entity['type'] == 'post' and $item = get_post($entity['id'])) {

				if ($entity['id'] == get_option('woocommerce_shop_page_id', 0) and function_exists('WC')) {

					if ($query = WC()->query and !has_action('pre_get_posts', [$query, 'pre_get_posts'])) {
						add_filter('query_vars', [WC()->query, 'add_query_vars'], 0);
						add_action('parse_request', [WC()->query, 'parse_request'], 0);
						add_action('pre_get_posts', [WC()->query, 'pre_get_posts']);
					}

					$query_args = [
						'post_type' => 'product'
					];

				} elseif ($entity['id'] == get_option('page_for_posts')) {
					$query_args = [
						'post_type' => 'post'
					];
				} else {
					$query_args = [
						'p'         => $item->ID,
						'post_type' => $item->post_type
					];
				}

			} elseif ($entity['type'] == 'term' and $term = get_term($entity['id'])) {

				$query_args = [
					'tax_query' => [
						[
							'taxonomy' => $term->taxonomy,
							'terms'    => [$term->slug],
							'field'    => 'slug'
						]
					]
				];

			} elseif ($entity['type'] == 'user') {

				$query_args = [
					'author' => $entity['id']
				];

			}
		}

		if ($query_args) {
			$wp_query = new WP_Query();
			$wp_the_query = $wp_query;
			$wp_query->query($query_args);
		}

		tw_app_set('new_query', $wp_query, 'layouts');
		tw_app_set('old_query', $old_query, 'layouts');
		tw_app_set('old_the_query', $old_the_query, 'layouts');
		tw_app_set('old_post', $post, 'layouts');

	}

	if ($wc_query) {
		$wc_query->init_query_vars();
	}

	/**
	 * Set the post and the product of a single post query,
	 * because templates such as the product block read them
	 */
	tw_app_set('old_product', $GLOBALS['product'] ?? null, 'layouts');

	if ($wp_query->is_singular() and $wp_query->post instanceof WP_Post) {
		$post = $wp_query->post;
		setup_postdata($post);

		if ($post->post_type === 'product' and function_exists('wc_get_product')) {
			$GLOBALS['product'] = wc_get_product($post);
		}
	}

	/**
	 * Reset the currently enqueued scripts
	 * to include them again in an iframe
	 */
	$assets_printed = tw_app_get('printed', 'assets', []);
	$assets_enqueued = tw_app_get('enqueued', 'assets', []);
	$object_scripts = wp_scripts();
	$object_styles = wp_styles();
	$done_scripts = $object_scripts->done;
	$done_styles = $object_styles->done;

	$object_scripts->done = [];
	$object_styles->done = [];

	tw_app_set('printed', [], 'assets');
	tw_app_set('enqueued', [], 'assets');
	tw_app_set('assets_printed', $assets_printed, 'layouts');
	tw_app_set('assets_enqueued', $assets_enqueued, 'layouts');
	tw_app_set('done_scripts', $done_scripts, 'layouts');
	tw_app_set('done_styles', $done_styles, 'layouts');
}


/**
 * Reset the global variables
 *
 * @return void
 */
function tw_acfe_render_reset(): void
{
	global $wp_query, $wp_the_query, $post;

	if (is_admin() and function_exists('WC') and $wc_query = WC()->query) {
		remove_filter('query_vars', [$wc_query, 'add_query_vars'], 0);
		remove_action('parse_request', [$wc_query, 'parse_request'], 0);
		remove_action('pre_get_posts', [$wc_query, 'pre_get_posts']);
	}

	$object_scripts = wp_scripts();
	$object_styles = wp_styles();

	$assets_printed = tw_app_get('assets_printed', 'layouts', []);
	$assets_enqueued = tw_app_get('assets_enqueued', 'layouts', []);
	$done_scripts = tw_app_get('done_scripts', 'layouts', []);
	$done_styles = tw_app_get('done_styles', 'layouts', []);

	if (is_array($assets_printed)) {
		tw_app_set('printed', $assets_printed, 'assets');
	}

	if (is_array($assets_enqueued)) {
		tw_app_set('enqueued', $assets_enqueued, 'assets');
	}

	$object_scripts->done = $done_scripts;
	$object_styles->done = $done_styles;

	if (tw_app_get('old_query', 'layouts')) {
		$wp_query = tw_app_get('old_query', 'layouts');
		$wp_the_query = tw_app_get('old_the_query', 'layouts');
		$post = tw_app_get('old_post', 'layouts');
		wp_reset_postdata();
	}

	$GLOBALS['product'] = tw_app_get('old_product', 'layouts');
}


/**
 * Add support for WooCommerce product variations
 */
if (class_exists('WooCommerce')) {

	/**
	 * Include a few UI components for variable products
	 */
	function tw_acfe_variation_scripts(): void
	{
		global $post_type;

		if ($post_type == 'product') {
			wp_enqueue_script('jquery-core');
			wp_enqueue_script('jquery-ui-core');
		} elseif ($post_type == 'shop_order' or $post_type == 'shop_subscription') { ?>
			<style>
				.display_meta td, .display_meta th {
					vertical-align: baseline !important;
				}
			</style>
		<?php } ?>
		<script>
			jQuery(function($) {
				$('#woocommerce-product-data').on('woocommerce_variations_loaded', function() {
					acf.doAction('ready');
				});
				$('.acf-fields').on('mousewheel', 'input[type="number"]', function() {
					$(this).blur();
				});
			});
		</script>
		<?php
	}

	add_action('admin_head', 'tw_acfe_variation_scripts');


	/**
	 * Save custom fields for a variation
	 */
	function tw_acfe_variation_save(int $variation_id, int $i = -1): void
	{
		if (!function_exists('update_field') or empty($_POST['acf_variations']) or !is_array($_POST['acf_variations']) or !isset($_POST['acf_variations'][$i])) {
			return;
		}

		$fields = $_POST['acf_variations'][$i];

		foreach ($fields as $key => $value) {
			update_field($key, $value, $variation_id);
		}
	}

	add_action('woocommerce_save_product_variation', 'tw_acfe_variation_save', 10, 2);


	/**
	 * Render fields on the variation section
	 */
	function tw_acfe_variation_options(int $loop, array $variation_data, WP_Post $variation): void
	{
		if (!function_exists('acf_get_field_groups')) {
			return;
		}

		tw_app_set('tw_acf_index', $loop);

		add_filter('acf/prepare_field', 'tw_acfe_variation_field_name');

		$acf_field_groups = acf_get_field_groups();

		foreach ($acf_field_groups as $acf_field_group) {
			foreach ($acf_field_group['location'] as $group_locations) {
				foreach ($group_locations as $rule) {
					if ($rule['param'] == 'post_type' and $rule['operator'] == '==' and $rule['value'] == 'product_variation') {
						echo '<div class="acf-fields acf-variable-fields">';
						acf_render_fields(acf_get_fields($acf_field_group), $variation->ID);
						echo '</div>';
						break 2;
					}
				}
			}
		}

		remove_filter('acf/prepare_field', 'tw_acfe_variation_field_name');
	}

	add_action('woocommerce_variation_options', 'tw_acfe_variation_options', 5, 3);


	/**
	 * Add a new rule for product variations
	 */
	function tw_acfe_variation_field_rule(array $choices): array
	{
		$choices['product_variation'] = __('Product Variation', 'twee');

		return $choices;
	}

	add_filter('acf/location/rule_values/post_type', 'tw_acfe_variation_field_rule');


	/**
	 * Adjust the field name
	 *
	 * @param array $field
	 *
	 * @return array
	 */
	function tw_acfe_variation_field_name(array $field): array
	{
		$field['name'] = str_replace('acf[field_', 'acf_variations[' . tw_app_get('tw_acf_index') . '][field_', $field['name']);

		return $field;
	}

}

/**
 * ACF 5 Compatibility for WooCommerce HPOS Orders
 * Backports the ACF 6 HPOS rendering logic to ACF 5.
 */
if (defined('ACF_VERSION') and version_compare(ACF_VERSION, '6.4.2', '<') and class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') and \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {

	/**
	 * Add new rules for orders and subscriptions
	 */
	add_filter('acf/location/rule_values/post_type', function(array $choices): array {
		$choices['shop_order'] = __('Order', 'twee');
		$choices['shop_subscription'] = __('Subscription', 'twee');

		return $choices;
	});

	/**
	 * Render the ACF fields
	 */
	function tw_acfe_hpos_init(): void
	{
		acf_enqueue_scripts(['uploader' => true]);
		add_action('add_meta_boxes', 'tw_acfe_hpos_add_meta_boxes', 10, 2);
		add_action('woocommerce_update_order', 'tw_acfe_hpos_save_order', 10, 1);
	}

	add_action('load-woocommerce_page_wc-orders', 'tw_acfe_hpos_init');
	add_action('load-woocommerce_page_wc-orders--shop_subscription', 'tw_acfe_hpos_init');

	/**
	 * Queries the field groups and registers the metaboxes on the HPOS screen.
	 */
	function tw_acfe_hpos_add_meta_boxes($post_type, $order): void
	{
		if ($order instanceof WP_Post) {
			$order = wc_get_order($order->ID);
		}

		if (class_exists('WC_Subscription') and $order instanceof WC_Subscription) {
			$order_id = $order->get_id();
			$location = 'shop_subscription';
		} elseif (is_object($order) and method_exists($order, 'get_id')) {
			$order_id = $order->get_id();
			$location = 'shop_order';
		} else {
			return;
		}

		$screen = wc_get_page_screen_id('shop-order');

		// Force ACF to fetch field groups assigned to 'shop_order'
		$field_groups = acf_get_field_groups([
			'post_id'   => $order_id,
			'post_type' => $location,
		]);

		if ($field_groups) {
			$postboxes = [];

			foreach ($field_groups as $field_group) {
				$id = 'acf-' . $field_group['key'];
				$context = $field_group['position'];
				$priority = 'core';

				$postboxes[] = [
					'id'    => $id,
					'key'   => $field_group['key'],
					'style' => $field_group['style'],
					'label' => $field_group['label_placement'],
					'edit'  => acf_get_field_group_edit_link($field_group['ID']),
				];

				$priority = apply_filters('acf/input/meta_box_priority', $priority, $field_group);

				add_meta_box(
					$id,
					$field_group['title'],
					'tw_acfe_hpos_render_meta_box',
					$screen,
					$context,
					$priority,
					[
						'field_group' => $field_group,
						'order'       => $order
					]
				);
			}

			acf_localize_data([
				'postboxes' => $postboxes
			]);
		}

		if (acf_get_setting('remove_wp_meta_box')) {
			remove_meta_box('order_custom', $screen, 'normal');
		}

		// Print hidden input fields needed for ACF to process the save
		add_action('order_edit_form_top', function($order): void {
			acf_form_data([
				'screen'  => 'post',
				'post_id' => 'woo_order_' . $order->get_id(),
			]);
		});

		do_action('acf/add_meta_boxes', $post_type, $order, $field_groups);
	}

	/**
	 * Renders the actual fields inside the metabox.
	 */
	function tw_acfe_hpos_render_meta_box($post, $metabox): void
	{
		if ($post instanceof WP_Post) {
			$order_id = $post->ID;
		} elseif ($post instanceof WC_Order) {
			$order_id = $post->get_id();
		} else {
			return;
		}

		$field_group = $metabox['args']['field_group'];

		$fields = acf_get_fields($field_group);

		acf_render_fields($fields, 'woo_order_' . $order_id, 'div', $field_group['instruction_placement']);
	}

	/**
	 * Intercepts the HPOS order save and routes it to ACF.
	 */
	function tw_acfe_hpos_save_order(int $order_id): void
	{
		if (empty($_POST['acf'])) {
			return;
		}

		remove_action('woocommerce_update_order', 'tw_acfe_hpos_save_order', 10);

		acf_save_post('woo_order_' . $order_id);
	}

}

/*
 * A fallback for the get field function
 */
if (!is_admin() and !function_exists('get_field')) {
	function get_field(string $field, $post_id = false, bool $format = true)
	{
		$entity = tw_acf_decode_post_id($post_id);

		if (empty($entity['id']) or empty($entity['type'])) {
			return null;
		}

		if ($entity['type'] === 'option') {
			$value = get_option($entity['id'] . '_' . $field, null);
		} else {
			$value = tw_meta_get($entity['type'], $entity['id'], $field);
		}

		return $value;
	}
}