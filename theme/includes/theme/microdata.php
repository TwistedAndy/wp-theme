<?php
/**
 * Structured data in the JSON-LD format
 *
 * @author  Andrii Toniievych <toniyevych@gmail.com>
 * @package Twee
 * @version 4.4
 */

/**
 * Include the microdata
 */
function tw_microdata_print(): void
{
	$schemas = tw_app_get('microdata');

	if ($schemas) {
		foreach ($schemas as $schema) {
			echo "<script type=\"application/ld+json\">\n" . json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n</script>\n";
		}
	}
}

add_action('wp_footer', 'tw_microdata_print', 20);


/**
 * Add the microdata
 *
 * @param array $schema
 *
 * @return void
 */
function tw_microdata_add(array $schema): void
{
	$schemas = tw_app_get('microdata');

	if (!is_array($schemas)) {
		$schemas = [];
	}

	if (empty($schema['@type'])) {
		return;
	}

	$type = $schema['@type'];

	if (!empty($schemas[$type])) {

		if ($type == 'FAQPage' and !empty($schema['mainEntity'])) {
			$schema['mainEntity'] = array_merge($schemas[$type]['mainEntity'], $schema['mainEntity']);
		}

	}

	$schemas[$type] = $schema;

	tw_app_set('microdata', $schemas);
}