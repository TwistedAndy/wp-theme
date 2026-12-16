<?php
/**
 * Posts Processing Library
 *
 * @author  Andrii Toniievych <toniyevych@gmail.com>
 * @package Twee
 * @version 4.4
 */

/**
 * Get an array with post data
 *
 * @param string                                      $type
 * @param 'ID'|'post_author'|'post_name'|'post_title' $key
 * @param string|string[]                             $fields
 * @param string                                      $status
 * @param string                                      $order
 *
 * @return array
 */
function tw_post_data(string $type, string $key = 'ID', $fields = 'post_title', string $status = '', string $order = 'p.ID ASC'): array
{
	$cache_key = 'posts_' . $key;
	$cache_group = 'twee_posts';

	if ($type) {
		$cache_group .= '_' . $type;
	}

	$select = 'p.*';

	if (is_string($fields) and strpos($fields, ',') > 0) {
		$fields = explode(',', $fields);
	}

	if (is_string($fields)) {
		if ($fields === '') {
			$select = 'p.' . $key;
		} else {
			$cache_key .= '_' . $fields;
			$select = 'p.' . $key . ', p.' . $fields;
		}
	} elseif (is_array($fields)) {
		$fields = array_map('trim', $fields);

		asort($fields);

		$cache_key .= '_' . implode('_', $fields);
		$select = 'p.' . $key . ', p.' . implode(', p.', $fields);
	} else {
		// Full rows, unlike the list of keys for an empty string
		$cache_key .= '_all';
	}

	if ($status) {
		$cache_key .= '_' . $status;
	}

	if (is_string($order) and $order != 'p.ID ASC') {
		$cache_key .= '_' . crc32($order);
	}

	if (!is_string($order) or empty($order)) {
		$order = 'p.ID ASC';
	}

	$data = wp_cache_get($cache_key, $cache_group);

	if (is_array($data)) {
		return $data;
	}

	$data = [];

	$db = tw_app_database();

	$select = $db->_escape($select);

	$where = [];

	if ($type) {
		$where[] = "p.post_type = '" . esc_sql($type) . "'";
	}

	if ($status) {
		if (strpos($status, ',') > 0) {
			$parts = array_map('trim', explode(',', $db->_escape($status)));
			$where[] = "p.post_status IN ('" . implode("','", $parts) . "')";
		} else {
			$where[] = "p.post_status = '" . $db->_escape($status) . "'";
		}
	}

	if ($where) {
		$where = 'WHERE ' . implode(' AND ', $where);
	} else {
		$where = '';
	}

	$rows = $db->get_results("SELECT {$select} FROM {$db->posts} p " . $where . " ORDER BY " . $db->_escape($order), ARRAY_A);

	if ($rows) {
		if (is_array($fields)) {
			foreach ($rows as $row) {
				$array = [];
				foreach ($fields as $field) {
					$array[$field] = $row[$field] ?? '';
				}
				$data[$row[$key]] = $array;

			}
		} elseif (is_string($fields)) {
			if ($fields === '') {
				foreach ($rows as $row) {
					$data[] = $row[$key];
				}
			} else {
				foreach ($rows as $row) {
					$data[$row[$key]] = $row[$fields];
				}
			}
		} else {
			foreach ($rows as $row) {
				$data[$row[$key]] = $row;
			}
		}
	}

	wp_cache_set($cache_key, $data, $cache_group);

	return $data;
}


/**
 * Get the term IDs of each post in a taxonomy, sorted by term ID
 *
 * @param string $taxonomy
 *
 * @return array
 */
function tw_post_terms(string $taxonomy): array
{
	$cache_key = 'post_terms';
	$cache_group = 'twee_post_terms_' . $taxonomy;

	$terms = wp_cache_get($cache_key, $cache_group);

	if (is_array($terms)) {
		return $terms;
	}

	$terms = [];

	$db = tw_app_database();

	$rows = $db->get_results($db->prepare("
		SELECT tr.object_id, tt.term_id
		FROM {$db->term_relationships} tr 
		JOIN {$db->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		WHERE tt.taxonomy = %s
		ORDER BY tt.term_id", $taxonomy), ARRAY_A);

	if ($rows) {
		foreach ($rows as $row) {
			if (empty($row['object_id']) or empty($row['term_id'])) {
				continue;
			}
			$terms[(int) $row['object_id']][] = (int) $row['term_id'];
		}
	}

	wp_cache_set($cache_key, $terms, $cache_group);

	return $terms;
}


/**
 * Get post terms with ancestors
 *
 * @param int    $post_id
 * @param string $taxonomy
 * @param bool   $single
 *
 * @return array
 */
function tw_post_term_thread(int $post_id, string $taxonomy, $single = true): array
{
	$cache_key = 'post_term_thread_' . $post_id;
	$cache_group = 'twee_post_terms_' . $taxonomy;

	if ($single) {
		$cache_key .= '_single';
	}

	$thread = wp_cache_get($cache_key, $cache_group);

	if (is_array($thread)) {
		return $thread;
	}

	$thread = [];
	$threads = [];

	$terms = tw_post_get_terms($post_id, $taxonomy);

	if (empty($terms)) {
		wp_cache_set($cache_key, $thread, $cache_group);

		return $thread;
	}

	foreach ($terms as $term) {

		$ancestors = tw_term_ancestors($term, $taxonomy);

		if ($ancestors) {
			$ancestors = array_reverse($ancestors);
		}

		$ancestors[] = $term;

		$threads[] = $ancestors;

	}

	$result = [];

	$labels = tw_term_data('term_id', 'name', $taxonomy);

	if ($single) {

		foreach ($threads as $data) {
			if (count($data) > count($thread)) {
				$thread = $data;
			}
		}

		if ($thread) {

			$thread = array_reverse($thread);

			foreach ($thread as $term) {
				if (!empty($labels[$term])) {
					$result[$term] = $labels[$term];
				}
			}

		}

	} else {

		foreach ($threads as $index => $thread) {

			if (empty($result[$index])) {
				$result[$index] = [];
			}

			$thread = array_reverse($thread);

			foreach ($thread as $term) {
				if (!empty($labels[$term])) {
					$result[$index][$term] = $labels[$term];
				}
			}

		}

	}

	wp_cache_set($cache_key, $result, $cache_group);

	return $result;

}


/**
 * Get the IDs of the terms attached to a post, sorted by ID
 *
 * WordPress caches the terms of a post sorted by name. The sort gives the same order as tw_post_terms().
 */
function tw_post_get_terms(int $post_id, string $taxonomy): array
{
	/**
	 * @see get_object_term_cache()
	 */
	$term_cache = wp_cache_get($post_id, $taxonomy . '_relationships');

	if (is_array($term_cache)) {
		$term_ids = [];

		foreach ($term_cache as $term_id) {
			if (is_numeric($term_id)) {
				$term_ids[] = (int) $term_id;
			} elseif (is_object($term_id) and isset($term_id->term_id)) {
				$term_ids[] = (int) $term_id->term_id;
			}
		}

		sort($term_ids);

		return $term_ids;
	}

	$term_map = tw_post_terms($taxonomy);

	if (isset($term_map[$post_id])) {
		$term_ids = $term_map[$post_id];
	} else {
		$term_ids = [];
	}

	wp_cache_set($post_id, $term_ids, $taxonomy . '_relationships');

	return $term_ids;
}


/**
 * Sync the post terms directly in the database
 *
 * @param int    $post_id
 * @param int[]  $term_ids
 * @param string $taxonomy
 * @param bool   $append
 *
 * @return bool True if the terms were changed
 */
function tw_post_set_terms(int $post_id, array $term_ids, string $taxonomy, bool $append = false): bool
{
	// Without group flushes, each change empties the cache, so read only this post's terms
	if (function_exists('wp_cache_supports') and wp_cache_supports('flush_group')) {
		$term_map = tw_post_terms($taxonomy);
		$old_ids = $term_map[$post_id] ?? [];
	} else {
		$term_map = null;
		$db = tw_app_database();

		$old_ids = array_map('intval', $db->get_col($db->prepare("
			SELECT tt.term_id
			FROM {$db->term_relationships} tr
			INNER JOIN {$db->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			WHERE tr.object_id = %d AND tt.taxonomy = %s", $post_id, $taxonomy)));
	}

	if ($term_ids !== []) {
		$term_ids = array_map('intval', $term_ids);
	}

	if ($append and $old_ids) {
		$new_ids = array_values(array_unique(array_merge($term_ids, $old_ids)));
	} else {
		$new_ids = $term_ids;
	}

	$count_old = count($old_ids);
	$count_new = count($new_ids);

	if ($count_old !== $count_new) {
		$update_terms = true;
	} elseif ($count_old === 0) {
		$update_terms = false;
	} else {
		sort($new_ids);
		sort($old_ids);

		$update_terms = ($new_ids !== $old_ids);
	}

	if (!$update_terms or !taxonomy_exists($taxonomy)) {
		return false;
	}

	// The term_taxonomy_id can differ from the term_id
	$tt_ids = tw_term_data('term_id', 'term_taxonomy_id', $taxonomy);

	// Skip the terms which do not belong to the taxonomy
	$new_ids = array_values(array_intersect($new_ids, array_keys($tt_ids)));

	$added_ids = array_diff($new_ids, $old_ids);
	$removed_ids = array_diff($old_ids, $new_ids);

	if (!$added_ids and !$removed_ids) {
		return false;
	}

	$db = tw_app_database();

	$removed_tt_ids = array_intersect_key($tt_ids, array_flip($removed_ids));

	if ($removed_tt_ids) {
		$db->query("DELETE FROM {$db->term_relationships} WHERE object_id = {$post_id} AND term_taxonomy_id IN (" . implode(',', array_map('intval', $removed_tt_ids)) . ")");
	}

	if ($added_ids) {
		$values = [];

		foreach ($added_ids as $term_id) {
			$values[] = "({$post_id}," . (int) $tt_ids[$term_id] . ",0)";
		}

		$db->query("INSERT IGNORE INTO {$db->term_relationships} (object_id, term_taxonomy_id, term_order) VALUES " . implode(',', $values));
	}

	tw_post_recount_terms($taxonomy, array_merge($added_ids, $removed_ids), true);

	wp_cache_set('last_changed', microtime(), 'terms');
	wp_cache_set($post_id, $new_ids, $taxonomy . '_relationships');

	do_action('set_object_terms', $post_id, $term_ids, array_values(array_intersect_key($tt_ids, array_flip($new_ids))), $taxonomy, $append, array_values(array_intersect_key($tt_ids, array_flip($old_ids))));

	// Skip, if the terms were changed by a hook, e.g. the default product category
	if ($term_map !== null and wp_cache_get($post_id, $taxonomy . '_relationships') === $new_ids) {
		$term_map[$post_id] = $new_ids;

		$cache_key = 'post_terms';
		$cache_group = 'twee_post_terms_' . $taxonomy;

		wp_cache_set($cache_key, $term_map, $cache_group);
	}

	return true;
}


/**
 * Recount the published posts attached to the taxonomy terms
 *
 * @param string $taxonomy
 * @param int[]  $term_ids Term IDs to recount, all terms if empty
 * @param bool   $defer    Recount all terms in the background if the Action Scheduler is available
 *
 * @return void
 */
function tw_post_recount_terms(string $taxonomy, array $term_ids = [], bool $defer = false): void
{
	$object = get_taxonomy($taxonomy);

	if (!$object instanceof WP_Taxonomy) {
		return;
	}

	if ($defer and tw_app_get($taxonomy, 'twee_post_recount')) {
		return;
	}

	// Recount the changed terms right away if the Action Scheduler is unavailable
	if ($defer and function_exists('as_schedule_single_action') and ActionScheduler::is_initialized()) {
		$task = 'twee_post_recount_terms_event';
		$args = ['taxonomy' => $taxonomy];

		// Returns a timestamp only for a pending action, as a running one may have already read the counts
		if (is_int(as_next_scheduled_action($task, $args)) or as_schedule_single_action(time() + 2 * MINUTE_IN_SECONDS, $task, $args)) {
			tw_app_set($taxonomy, true, 'twee_post_recount');

			return;
		}
	}

	// The full recount covers all changes scheduled in this request
	if (!$term_ids) {
		tw_app_set($taxonomy, null, 'twee_post_recount');
	}

	$db = tw_app_database();

	$where = $db->prepare('tt.taxonomy = %s', $taxonomy);

	// The term_taxonomy_id can differ from the term_id
	if ($term_ids) {
		$where .= ' AND tt.term_id IN (' . implode(',', array_map('intval', $term_ids)) . ')';
	}

	$types = array_filter((array) $object->object_type, 'post_type_exists');
	$callback = $object->update_count_callback;

	// Use the built-in counting for the custom callbacks, e.g. _wc_term_recount(), and for the attachments
	if (($callback and $callback !== '_update_post_term_count') or !$types or $types !== (array) $object->object_type or in_array('attachment', $types)) {
		$tt_ids = $db->get_col("SELECT tt.term_taxonomy_id FROM {$db->term_taxonomy} tt WHERE {$where}");

		if ($tt_ids) {
			wp_update_term_count_now($tt_ids, $taxonomy);
		}
	} else {
		// The same statuses as in _update_post_term_count()
		$statuses = (array) apply_filters('update_post_term_count_statuses', ['publish'], $object) ? : ['publish'];

		$join = "p.ID = tr.object_id AND p.post_status IN ('" . implode("','", esc_sql($statuses)) . "') AND p.post_type IN ('" . implode("','", esc_sql($types)) . "')";

		// Read the actual counts in one query and update only the changed terms
		$counts = $db->get_results("
			SELECT tt.term_taxonomy_id, tt.term_id, COUNT(p.ID) AS total
			FROM {$db->term_taxonomy} tt
			LEFT JOIN {$db->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
			LEFT JOIN {$db->posts} p ON {$join}
			WHERE {$where}
			GROUP BY tt.term_taxonomy_id, tt.term_id, tt.count
			HAVING tt.count <> total", ARRAY_A);

		if (!$counts) {
			return;
		}

		$cases = [];

		foreach ($counts as $row) {
			$cases[(int) $row['term_taxonomy_id']] = 'WHEN ' . (int) $row['term_taxonomy_id'] . ' THEN ' . (int) $row['total'];
		}

		$db->query("UPDATE {$db->term_taxonomy} SET count = CASE term_taxonomy_id " . implode(' ', $cases) . " END WHERE term_taxonomy_id IN (" . implode(',', array_keys($cases)) . ")");

		clean_term_cache(array_column($counts, 'term_id'), $taxonomy, false);
	}

	// The term counts are cached by tw_term_data() and tw_term_taxonomies()
	tw_app_clear('twee_terms');
	tw_app_clear('twee_terms_' . $taxonomy);
}

add_action('twee_post_recount_terms_event', 'tw_post_recount_terms');


/**
 * Build the post query
 *
 * @param string|array $type
 * @param array        $block
 *
 * @return array
 */
function tw_post_query(string|array $type, array $block = []): array
{
	$taxonomies = get_object_taxonomies($type);

	$args = [
		'post_type'      => $type,
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'offset'         => 0
	];

	if (!empty($block['exclude'])) {
		$args['post__not_in'] = $block['exclude'];
	}

	if (!empty($block['number'])) {
		$args['posts_per_page'] = (int) $block['number'];
	}

	if (!empty($block['offset'])) {
		$args['offset'] = (int) $block['offset'];
	}

	$tax_query = [];
	$meta_query = [];

	if ($taxonomies) {
		foreach ($taxonomies as $taxonomy) {
			if (!empty($block[$taxonomy]) and is_array($block[$taxonomy])) {
				$tax_query[] = [
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => $block[$taxonomy],
				];
			}
		}
	}

	$order = 'date';

	if (!empty($block['order'])) {
		$order = $block['order'];
	}

	if ($order == 'custom' and !empty($block['items'])) {
		$args['post__in'] = $block['items'];
		$args['orderby'] = 'post__in';
		$args['order'] = 'ASC';
	} elseif ($order == 'related') {

		$object = get_queried_object();

		if ($object instanceof WP_Post) {

			if (!isset($args['post__not_in'])) {
				$args['post__not_in'] = [$object->ID];
			} else {
				$args['post__not_in'][] = $object->ID;
			}

			$taxonomy = tw_post_taxonomy($object);

			if ($taxonomy and empty($block[$taxonomy])) {
				$terms = tw_post_get_terms($object->ID, $taxonomy);

				if ($terms) {
					$tax_query[] = [
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => $terms,
					];
				}
			}

		}

	} else {

		$args['orderby'] = $order;

		if ($order == 'date') {
			$args['order'] = 'DESC';
		} else {
			$args['order'] = 'ASC';
		}

		if ($order == 'views') {
			$meta_query['views'] = [
				'key'     => 'views_total',
				'compare' => 'EXISTS',
				'type'    => 'NUMERIC'
			];

			$args['orderby'] = [
				'views' => 'DESC',
				'date'  => 'DESC'
			];
		}

	}

	if ($tax_query) {
		$tax_query['relation'] = 'AND';
		$args['tax_query'] = $tax_query;
	}

	if ($meta_query) {
		$args['meta_query'] = $meta_query;
	}

	return $args;
}


/**
 * Get the primary post taxonomy
 *
 * @param WP_Post $item
 *
 * @return string
 */
function tw_post_taxonomy(WP_Post $item): string
{
	if ($item->post_type === 'post') {
		$taxonomy = 'category';
	} elseif ($item->post_type === 'product') {
		$taxonomy = 'product_cat';
	} else {
		$taxonomy = '';

		// Use the first public hierarchical taxonomy, or else the first public one. Skip the private ones, such as the languages.
		foreach (get_object_taxonomies($item, 'objects') as $name => $object) {
			if (!$object->public) {
				continue;
			}

			if ($object->hierarchical) {
				$taxonomy = $name;
				break;
			}

			if ($taxonomy === '') {
				$taxonomy = $name;
			}
		}
	}

	return $taxonomy;
}


/**
 * Clear the post caches
 *
 * @param int     $post_id
 * @param WP_Post $post
 *
 * @return void
 */
function tw_post_clear_cache(int $post_id, WP_Post $post): void
{
	tw_app_clear('twee_posts');
	tw_app_clear('twee_posts_' . $post->post_type);
}

add_action('save_post', 'tw_post_clear_cache', 10, 2);
add_action('delete_post', 'tw_post_clear_cache', 10, 2);
add_action('attachment_updated', 'tw_post_clear_cache', 10, 2);


/**
 * Invalidate the filtered tw_term_posts() results when a post status or type changes
 */
add_action('transition_post_status', function(string $new_status, string $old_status) {
	// New posts get their terms later, which clears the cache via set_object_terms
	if ($new_status !== $old_status and $old_status !== 'new') {
		wp_cache_set_last_changed('twee_post_status');
	}
}, 10, 2);

add_action('post_updated', function(int $post_id, WP_Post $post_after, WP_Post $post_before) {
	if ($post_after->post_type !== $post_before->post_type) {
		wp_cache_set_last_changed('twee_post_status');
	}
}, 10, 3);


/**
 * Clear post terms cache
 *
 * The taxonomy is the 3rd argument of the deleted_term_relationships action
 */
function tw_post_clear_terms(int $object_id, array $terms, array|string $ids, string $taxonomy = ''): void
{
	if (is_string($ids)) {
		$taxonomy = $ids;
	}

	tw_app_clear('twee_post_terms_' . $taxonomy);
}

add_action('set_object_terms', 'tw_post_clear_terms', 10, 4);
add_action('deleted_term_relationships', 'tw_post_clear_terms', 10, 3);


/**
 * Disable the legacy WooCommerce term cache clearing
 */
remove_action('set_object_terms', 'wc_clear_term_product_ids', 10);