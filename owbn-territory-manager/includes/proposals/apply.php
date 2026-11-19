<?php
defined('ABSPATH') || exit;

/**
 * Writes the fields of a territory: the post (title, description) and its meta, the same fields the territory editor saves.
 * Only the keys present in $fields are written.
 */
function owbn_tm_write_territory_fields(int $post_id, array $fields): void {
    $post = ['ID' => $post_id];
    if (array_key_exists('title', $fields)) {
        $post['post_title'] = $fields['title'];
    }
    if (array_key_exists('description', $fields)) {
        $post['post_content'] = $fields['description'];
    }
    if (count($post) > 1) {
        wp_update_post($post);
    }
    $meta = ['countries' => '_owbn_tm_countries', 'region' => '_owbn_tm_region', 'location' => '_owbn_tm_location',
             'detail' => '_owbn_tm_detail', 'owner' => '_owbn_tm_owner', 'slugs' => '_owbn_tm_slug'];
    foreach ($meta as $key => $meta_key) {
        if (array_key_exists($key, $fields)) {
            update_post_meta($post_id, $meta_key, $fields[$key]);
        }
    }
    $user = wp_get_current_user();
    update_post_meta($post_id, '_owbn_tm_update_date', current_time('Y-m-d'));
    update_post_meta($post_id, '_owbn_tm_update_user', $user->display_name ?: $user->user_login);
}

/**
 * Makes a pending proposal real. The change is written as the person who proposed it, so the territory's update user and
 * Change History name them, and Change History also records who approved it.
 *
 * @return array|WP_Error What was done: a summary line and, for an import, the import counts.
 */
function owbn_tm_proposal_apply(int $proposal_id, int $approver_id) {
    $p = owbn_tm_proposal_get($proposal_id);
    if (!$p) {
        return new WP_Error('owbn_tm_missing', __('That proposal is not there.', 'owbn-territory-manager'));
    }
    if ($p['status'] !== 'pending') {
        return new WP_Error('owbn_tm_decided', __('That proposal has already been decided.', 'owbn-territory-manager'));
    }
    $approver = get_userdata($approver_id);
    $proposer = get_userdata($p['by']);
    $previous = get_current_user_id();
    if ($proposer) {
        wp_set_current_user($proposer->ID);
    }
    $approver_name = $approver ? ($approver->display_name ?: $approver->user_login) : '';
    $stamp = function ($entry) use ($approver_name) {
        $entry['approved_by'] = $approver_name;
        return $entry;
    };
    add_filter('owbn_tm_history_entry', $stamp);

    $result = null;
    try {
        $result = owbn_tm_proposal_apply_kind($p);
    } finally {
        remove_filter('owbn_tm_history_entry', $stamp);
        wp_set_current_user($previous);
    }
    if (is_wp_error($result)) {
        return $result;
    }

    update_post_meta($proposal_id, '_owbn_tm_p_status', 'approved');
    update_post_meta($proposal_id, '_owbn_tm_p_decided_by', $approver_id);
    update_post_meta($proposal_id, '_owbn_tm_p_decided_by_name', $approver_name);
    update_post_meta($proposal_id, '_owbn_tm_p_decided_at', current_time('mysql'));
    update_post_meta($proposal_id, '_owbn_tm_p_result', wp_json_encode($result));
    owbn_tm_proposal_notify_decided($proposal_id);
    return $result;
}

function owbn_tm_proposal_apply_kind(array $p) {
    $id = (int) $p['target'];
    switch ($p['kind']) {
        case 'edit':
            $post = $id ? get_post($id) : null;
            if (!$post || $post->post_type !== 'owbn_territory' || $post->post_status === 'trash') {
                return new WP_Error('owbn_tm_target', __('That territory is no longer there.', 'owbn-territory-manager'));
            }
            $write = [];
            foreach ((array) $p['changed'] as $key) {
                if (array_key_exists($key, $p['fields'])) {
                    $write[$key] = $p['fields'][$key];
                }
            }
            if (!$write) {
                return new WP_Error('owbn_tm_nothing', __('This proposal changes nothing.', 'owbn-territory-manager'));
            }
            $before = owbn_tm_history_snapshot($id);
            owbn_tm_write_territory_fields($id, $write);
            owbn_tm_record_history($id, $before);
            return ['summary' => sprintf(__('Updated “%s”.', 'owbn-territory-manager'), get_the_title($id)), 'territory' => $id];

        case 'add':
            $f = $p['fields'];
            $existing = owbn_tm_find_existing_territory((array) ($f['countries'] ?? []), (string) ($f['region'] ?? ''), (string) ($f['location'] ?? ''), (string) ($f['detail'] ?? ''));
            if ($existing) {
                return new WP_Error('owbn_tm_exists', sprintf(__('A territory with that country, region, location and detail already exists (“%s”).', 'owbn-territory-manager'), get_the_title($existing)));
            }
            $new = wp_insert_post([
                'post_type'    => 'owbn_territory',
                'post_status'  => 'publish',
                'post_title'   => (string) ($f['title'] ?? ''),
                'post_content' => (string) ($f['description'] ?? ''),
            ], true);
            if (is_wp_error($new)) {
                return $new;
            }
            owbn_tm_write_territory_fields((int) $new, $f);
            return ['summary' => sprintf(__('Added “%s”.', 'owbn-territory-manager'), get_the_title($new)), 'territory' => (int) $new];

        case 'delete':
            $post = $id ? get_post($id) : null;
            if (!$post || $post->post_type !== 'owbn_territory' || $post->post_status === 'trash') {
                return new WP_Error('owbn_tm_target', __('That territory is no longer there.', 'owbn-territory-manager'));
            }
            $title = $post->post_title;
            wp_trash_post($id);
            return ['summary' => sprintf(__('Moved “%s” to the trash.', 'owbn-territory-manager'), $title), 'territory' => $id];

        case 'import':
            $text = owbn_tm_proposal_import_text($p['id']);
            $name = $p['import_name'] ?: 'import.csv';
            if ($text === '') {
                return new WP_Error('owbn_tm_import', __('The uploaded file is no longer stored.', 'owbn-territory-manager'));
            }
            $tmp = wp_tempnam($name);
            if (!$tmp || false === file_put_contents($tmp, $text)) {
                return new WP_Error('owbn_tm_import', __('Could not stage the file for import.', 'owbn-territory-manager'));
            }
            try {
                $res = owbn_tm_process_import($tmp, $name, false, $p['import_mode'] === 'replace' ? 'replace' : 'merge');
            } finally {
                @unlink($tmp);
            }
            $res['summary'] = sprintf(
                __('Imported %1$s: %2$d created, %3$d updated, %4$d skipped, %5$d errors.', 'owbn-territory-manager'),
                $name, (int) $res['imported'], (int) ($res['updated'] ?? 0), (int) $res['skipped'], count($res['errors'])
            );
            return $res;
    }
    return new WP_Error('owbn_tm_kind', __('Unknown kind of change.', 'owbn-territory-manager'));
}

function owbn_tm_proposal_reject(int $proposal_id, int $approver_id, string $note = '') {
    $p = owbn_tm_proposal_get($proposal_id);
    if (!$p || $p['status'] !== 'pending') {
        return new WP_Error('owbn_tm_decided', __('That proposal is not pending.', 'owbn-territory-manager'));
    }
    $approver = get_userdata($approver_id);
    update_post_meta($proposal_id, '_owbn_tm_p_status', 'rejected');
    update_post_meta($proposal_id, '_owbn_tm_p_decided_by', $approver_id);
    update_post_meta($proposal_id, '_owbn_tm_p_decided_by_name', $approver ? ($approver->display_name ?: $approver->user_login) : '');
    update_post_meta($proposal_id, '_owbn_tm_p_decided_at', current_time('mysql'));
    update_post_meta($proposal_id, '_owbn_tm_p_decision_note', sanitize_textarea_field($note));
    owbn_tm_proposal_notify_decided($proposal_id);
    return true;
}

function owbn_tm_proposal_withdraw(int $proposal_id, int $user_id) {
    $p = owbn_tm_proposal_get($proposal_id);
    if (!$p || $p['status'] !== 'pending' || $p['by'] !== $user_id) {
        return new WP_Error('owbn_tm_withdraw', __('Only the person who proposed a pending change can withdraw it.', 'owbn-territory-manager'));
    }
    update_post_meta($proposal_id, '_owbn_tm_p_status', 'withdrawn');
    update_post_meta($proposal_id, '_owbn_tm_p_decided_at', current_time('mysql'));
    return true;
}
