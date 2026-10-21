<?php
defined('ABSPATH') || exit;

define('OWBN_TM_DIRECTORY_CACHE', 'owbn_tm_directory');

/** @return string[] The trimmed, non-empty, unique values of a stored list. */
function owbn_tm_clean_list($value): array {
    if (!is_array($value)) {
        return [];
    }
    return array_values(array_unique(array_filter(array_map('trim', array_map('strval', $value)))));
}

/** @return string The text lower-cased, multibyte-safe when mbstring is present. */
function owbn_tm_lower(string $text): string {
    return function_exists('mb_strtolower') ? mb_strtolower($text) : strtolower($text);
}

/** True for a published territory with no password. */
function owbn_tm_is_public(WP_Post $post): bool {
    return $post->post_type === 'owbn_territory' && $post->post_status === 'publish' && $post->post_password === '';
}

/** @return array One compact directory row for a territory. */
function owbn_tm_directory_row(WP_Post $post): array {
    $updated = (string) get_post_meta($post->ID, '_owbn_tm_update_date', true);

    return [
        'id'        => $post->ID,
        'title'     => html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8'),
        'countries' => owbn_tm_clean_list(get_post_meta($post->ID, '_owbn_tm_countries', true)),
        'region'    => trim((string) get_post_meta($post->ID, '_owbn_tm_region', true)),
        'claimants' => owbn_tm_clean_list(get_post_meta($post->ID, '_owbn_tm_slug', true)),
        'owner'     => trim((string) get_post_meta($post->ID, '_owbn_tm_owner', true)),
        'updated'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $updated) ? $updated : '',
        'details'   => trim($post->post_content) !== '',
    ];
}

/** @return array[] Every published territory as a compact row, cached until a territory changes. */
function owbn_tm_directory_rows(): array {
    $cached = get_transient(OWBN_TM_DIRECTORY_CACHE);
    if (is_array($cached)) {
        return $cached;
    }

    $posts = get_posts([
        'post_type'        => 'owbn_territory',
        'post_status'      => 'publish',
        'posts_per_page'   => -1,
        'orderby'          => 'title',
        'order'            => 'ASC',
        'no_found_rows'    => true,
        'suppress_filters' => true,
    ]);

    $rows = array_map('owbn_tm_directory_row', array_values(array_filter($posts, 'owbn_tm_is_public')));

    set_transient(OWBN_TM_DIRECTORY_CACHE, $rows, DAY_IN_SECONDS);
    return $rows;
}

/** Drops the cached rows; the next read rebuilds them. */
function owbn_tm_directory_flush(): void {
    delete_transient(OWBN_TM_DIRECTORY_CACHE);
}

function owbn_tm_directory_flush_for_post($post_id): void {
    if (get_post_type($post_id) === 'owbn_territory') {
        owbn_tm_directory_flush();
    }
}

add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if ($post->post_type === 'owbn_territory') {
        owbn_tm_directory_flush();
    }
}, 10, 3);
add_action('before_delete_post', 'owbn_tm_directory_flush_for_post');
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $hook) {
    add_action($hook, function ($meta_id, $post_id, $meta_key) {
        if (strpos((string) $meta_key, '_owbn_tm_') === 0) {
            owbn_tm_directory_flush_for_post($post_id);
        }
    }, 10, 3);
}

/** The page a chronicle or coordinator is shown on; owbn-core's configured detail page when there is one. */
function owbn_tm_claimant_url(string $type, string $slug): string {
    $option = $type === 'chronicle' ? 'chronicles_detail_page' : 'coordinators_detail_page';
    $page   = function_exists('owc_option_name') ? (int) get_option(owc_option_name($option), 0) : 0;
    $base   = $page ? get_permalink($page) : '';
    if (!$base) {
        $base = home_url($type === 'chronicle' ? '/chronicle-detail/' : '/coordinator-detail/');
    }
    return add_query_arg('slug', $slug, $base);
}

/**
 * @return array[] Every chronicle and coordinator as ['key' => 'chronicle/slug', 'name', 'type', 'url'].
 */
function owbn_tm_claimant_entities(): array {
    $sources = [
        'chronicle'   => owbn_tm_get_chronicles(),
        'coordinator' => owbn_tm_get_coordinators(),
    ];

    $entities = [];
    foreach ($sources as $type => $list) {
        if (!is_array($list)) {
            continue;
        }
        foreach ($list as $entity) {
            $slug = $entity['slug'] ?? '';
            if ($slug === '') {
                continue;
            }
            $entities[] = [
                'key'  => $type . '/' . $slug,
                'name' => $entity['title'] ?? $entity['name'] ?? $slug,
                'type' => $type,
                'url'  => owbn_tm_claimant_url($type, $slug),
            ];
        }
    }
    return $entities;
}

/**
 * Names a row's claimants. A row with no claimant slug that holds an owner name equal to a chronicle's or
 * coordinator's own name is attributed to that chronicle or coordinator.
 *
 * @param array[] $rows
 * @param array[] $entities From owbn_tm_claimant_entities().
 * @return array ['rows' => rows with claimants resolved, 'claimants' => key => ['name', 'type', 'url']]
 */
function owbn_tm_resolve_claimants(array $rows, array $entities): array {
    $by_key  = [];
    $by_name = [];
    foreach ($entities as $entity) {
        $by_key[$entity['key']] = $entity;
        $by_name[owbn_tm_lower($entity['name'])] = $entity['key'];
        if ($entity['type'] === 'coordinator') {
            $by_name[owbn_tm_lower(preg_replace('/ Coordinator$/', '', $entity['name']))] = $entity['key'];
        }
    }

    $used = [];
    foreach ($rows as &$row) {
        $row['claimants'] = array_values(array_filter($row['claimants'], function ($key) use ($by_key) {
            return isset($by_key[$key]);
        }));
        if (!$row['claimants'] && $row['owner'] !== '') {
            $match = $by_name[owbn_tm_lower($row['owner'])] ?? '';
            if ($match !== '') {
                $row['claimants'] = [$match];
            }
        }
        foreach ($row['claimants'] as $key) {
            $used[$key] = ['name' => $by_key[$key]['name'], 'type' => $by_key[$key]['type'], 'url' => $by_key[$key]['url']];
        }
    }
    unset($row);

    return ['rows' => $rows, 'claimants' => $used];
}

/** @return array The whole directory: territories, the claimants they name, and the country names they use. */
function owbn_tm_directory_payload(): array {
    $resolved = owbn_tm_resolve_claimants(owbn_tm_directory_rows(), owbn_tm_claimant_entities());

    $countries = [];
    foreach ($resolved['rows'] as $row) {
        foreach ($row['countries'] as $code) {
            $countries[$code] = owbn_tm_get_country_name($code);
        }
    }
    ksort($countries);

    return [
        'territories' => $resolved['rows'],
        'claimants'   => (object) $resolved['claimants'],
        'countries'   => (object) $countries,
    ];
}

/** @return array One territory's full public detail. */
function owbn_tm_directory_detail(WP_Post $post): array {
    $row      = owbn_tm_directory_row($post);
    $resolved = owbn_tm_resolve_claimants([$row], owbn_tm_claimant_entities());
    $row      = $resolved['rows'][0];

    $claimants = [];
    foreach ($row['claimants'] as $key) {
        $claimants[] = ['key' => $key] + $resolved['claimants'][$key];
    }

    return [
        'id'        => $row['id'],
        'title'     => $row['title'],
        'countries' => owbn_tm_get_country_names($row['countries']),
        'region'    => $row['region'],
        'location'  => trim((string) get_post_meta($post->ID, '_owbn_tm_location', true)),
        'detail'    => trim((string) get_post_meta($post->ID, '_owbn_tm_detail', true)),
        'claimants' => $claimants,
        'owner'     => $row['owner'],
        'updated'   => $row['updated'],
        'content'   => wpautop(wp_kses_post($post->post_content)),
    ];
}
