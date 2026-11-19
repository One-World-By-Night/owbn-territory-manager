<?php
defined('ABSPATH') || exit;

/**
 * Metadata versioning for territory fields.
 * Tracks changes to: countries, region, location, detail, owner, linked_slugs
 */

define('OWBN_TM_HISTORY_KEY', '_owbn_tm_history');
define('OWBN_TM_HISTORY_MAX', 50);

$_owbn_tm_before = [];

/**
 * The tracked territory fields as they are now.
 *
 * @param int $post_id Territory post ID.
 * @return array<string,mixed>
 */
function owbn_tm_history_snapshot(int $post_id): array {
    return [
        'countries' => get_post_meta($post_id, '_owbn_tm_countries', true) ?: [],
        'region'    => get_post_meta($post_id, '_owbn_tm_region',    true) ?: '',
        'location'  => get_post_meta($post_id, '_owbn_tm_location',  true) ?: '',
        'detail'    => get_post_meta($post_id, '_owbn_tm_detail',    true) ?: '',
        'owner'     => get_post_meta($post_id, '_owbn_tm_owner',     true) ?: '',
        'slugs'     => get_post_meta($post_id, '_owbn_tm_slug',      true) ?: [],
    ];
}

/**
 * Adds one Change History entry, by the current user, for every tracked field that differs from $before.
 *
 * @param int                  $post_id Territory post ID.
 * @param array<string,mixed>  $before  Snapshot from owbn_tm_history_snapshot() taken before the change.
 */
function owbn_tm_record_history(int $post_id, array $before): void {
    $after   = owbn_tm_history_snapshot($post_id);
    $changes = [];
    foreach ($before as $field => $old_val) {
        $new_val = $after[$field] ?? null;
        $a       = $old_val;
        $b       = $new_val;
        if (is_array($a)) sort($a);
        if (is_array($b)) sort($b);
        if ($a !== $b) {
            $changes[$field] = ['from' => $old_val, 'to' => $new_val];
        }
    }
    if (empty($changes)) return;

    $user  = wp_get_current_user();
    $entry = [
        'timestamp' => current_time('mysql'),
        'user_id'   => $user->ID,
        'user_name' => $user->display_name ?: $user->user_login,
        'changes'   => $changes,
    ];

    $entry = apply_filters('owbn_tm_history_entry', $entry, $post_id);

    $history = get_post_meta($post_id, OWBN_TM_HISTORY_KEY, true);
    if (!is_array($history)) $history = [];
    array_unshift($history, $entry);
    $history = array_slice($history, 0, OWBN_TM_HISTORY_MAX);
    update_post_meta($post_id, OWBN_TM_HISTORY_KEY, $history);
}

/**
 * Capture field values before the save fires (priority 5, before metabox save at 10).
 */
add_action('save_post_owbn_territory', function ($post_id) {
    global $_owbn_tm_before;

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $_owbn_tm_before[$post_id] = owbn_tm_history_snapshot($post_id);
}, 5);

/**
 * After the save fires (priority 15), diff before vs after and record if anything changed.
 */
add_action('save_post_owbn_territory', function ($post_id) {
    global $_owbn_tm_before;

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    if (!isset($_owbn_tm_before[$post_id])) return;

    $before = $_owbn_tm_before[$post_id];
    unset($_owbn_tm_before[$post_id]);

    owbn_tm_record_history($post_id, $before);
}, 15);

/**
 * Register the history meta field.
 */
add_action('init', function () {
    register_post_meta('owbn_territory', OWBN_TM_HISTORY_KEY, [
        'type'         => 'array',
        'description'  => 'Territory field change history',
        'single'       => true,
        'default'      => [],
        'show_in_rest' => false,
    ]);
});

/**
 * History metabox — sidebar, read-only.
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'owbn_tm_history',
        __('Change History', 'owbn-territory-manager'),
        'owbn_tm_render_history_metabox',
        'owbn_territory',
        'side',
        'low'
    );
});

function owbn_tm_render_history_metabox($post) {
    $history = get_post_meta($post->ID, OWBN_TM_HISTORY_KEY, true);

    if (empty($history) || !is_array($history)) {
        echo '<p style="color:#888;">' . esc_html__('No changes recorded yet.', 'owbn-territory-manager') . '</p>';
        return;
    }

    $field_labels = [
        'countries' => __('Countries', 'owbn-territory-manager'),
        'region'    => __('Region', 'owbn-territory-manager'),
        'location'  => __('Location', 'owbn-territory-manager'),
        'detail'    => __('Detail', 'owbn-territory-manager'),
        'owner'     => __('Owner', 'owbn-territory-manager'),
        'slugs'     => __('Linked Slugs', 'owbn-territory-manager'),
    ];

    echo '<div style="max-height:400px;overflow-y:auto;font-size:12px;">';
    foreach ($history as $entry) {
        $ts   = esc_html($entry['timestamp'] ?? '');
        $user = esc_html($entry['user_name'] ?? '—');
        echo '<div style="border-bottom:1px solid #ddd;padding:6px 0;">';
        $approved = !empty($entry['approved_by']) ? ' <span style="color:#555;">(' . esc_html(sprintf(__('approved by %s', 'owbn-territory-manager'), $entry['approved_by'])) . ')</span>' : '';
        echo '<strong>' . $ts . '</strong> &mdash; ' . $user . $approved . '<br>';
        foreach ($entry['changes'] as $field => $diff) {
            $label = esc_html($field_labels[$field] ?? $field);
            $from  = owbn_tm_history_format_value($diff['from']);
            $to    = owbn_tm_history_format_value($diff['to']);
            echo '<span style="color:#555;">' . $label . ':</span> ';
            echo '<span style="color:#a00;">' . esc_html($from) . '</span>';
            echo ' &rarr; ';
            echo '<span style="color:#080;">' . esc_html($to) . '</span><br>';
        }
        echo '</div>';
    }
    echo '</div>';
}

function owbn_tm_history_format_value($val) {
    if (is_array($val)) {
        return empty($val) ? '(none)' : implode(', ', $val);
    }
    return $val === '' ? '(empty)' : $val;
}
