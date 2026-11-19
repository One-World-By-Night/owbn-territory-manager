<?php
defined('ABSPATH') || exit;

const OWBN_TM_PROPOSAL = 'owbn_tm_proposal';
const OWBN_TM_IMPORT_MAX_BYTES = 5242880;

/**
 * A proposal is a private record of one change somebody without edit rights wants made: kind edit, add, delete or import.
 * Nobody opens it in the normal editor; the Territory Changes screens read and write it.
 */
add_action('init', function () {
    register_post_type(OWBN_TM_PROPOSAL, [
        'labels'              => ['name' => __('Territory proposals', 'owbn-territory-manager')],
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'show_in_rest'        => false,
        'rewrite'             => false,
        'query_var'           => false,
        'capability_type'     => OWBN_TM_PROPOSAL,
        'map_meta_cap'        => true,
        'supports'            => ['title'],
    ]);
});

/** The territory fields a proposal can carry. */
function owbn_tm_field_keys(): array {
    return ['title', 'countries', 'region', 'location', 'detail', 'owner', 'slugs', 'description'];
}

function owbn_tm_field_labels(): array {
    return [
        'title'       => __('Title', 'owbn-territory-manager'),
        'countries'   => __('Countries', 'owbn-territory-manager'),
        'region'      => __('Region', 'owbn-territory-manager'),
        'location'    => __('Location', 'owbn-territory-manager'),
        'detail'      => __('Detail', 'owbn-territory-manager'),
        'owner'       => __('Owner', 'owbn-territory-manager'),
        'slugs'       => __('Linked Slugs', 'owbn-territory-manager'),
        'description' => __('Description', 'owbn-territory-manager'),
    ];
}

/**
 * Territory fields from form input, cleaned the way the territory editor cleans them. Missing keys come back empty.
 *
 * @param array $in Raw input (already unslashed).
 */
function owbn_tm_clean_fields(array $in): array {
    $valid_countries = array_keys(owbn_tm_get_country_list());
    $countries = [];
    foreach ((array) ($in['countries'] ?? []) as $code) {
        $code = sanitize_text_field((string) $code);
        if (in_array($code, $valid_countries, true)) {
            $countries[] = $code;
        }
    }
    $slugs = $in['slugs'] ?? [];
    if (!is_array($slugs)) {
        $slugs = array_filter(array_map('trim', explode(',', (string) $slugs)));
    }
    $slugs = array_map('sanitize_text_field', $slugs);
    $slugs = owbn_tm_normalize_slugs($slugs, owbn_tm_get_all_slugs());

    return [
        'title'       => sanitize_text_field((string) ($in['title'] ?? '')),
        'countries'   => array_values(array_unique($countries)),
        'region'      => sanitize_text_field((string) ($in['region'] ?? '')),
        'location'    => sanitize_text_field((string) ($in['location'] ?? '')),
        'detail'      => sanitize_text_field((string) ($in['detail'] ?? '')),
        'owner'       => sanitize_text_field((string) ($in['owner'] ?? '')),
        'slugs'       => array_values(array_unique($slugs)),
        'description' => wp_kses_post((string) ($in['description'] ?? '')),
    ];
}

/** The fields of a territory as stored now. */
function owbn_tm_territory_fields(int $post_id): array {
    $post  = get_post($post_id);
    $snap  = owbn_tm_history_snapshot($post_id);
    $slugs = $snap['slugs'];
    return [
        'title'       => $post ? (string) $post->post_title : '',
        'countries'   => is_array($snap['countries']) ? array_values($snap['countries']) : [],
        'region'      => (string) $snap['region'],
        'location'    => (string) $snap['location'],
        'detail'      => (string) $snap['detail'],
        'owner'       => (string) $snap['owner'],
        'slugs'       => is_array($slugs) ? owbn_tm_normalize_slugs(array_values($slugs), owbn_tm_get_all_slugs()) : [],
        'description' => $post ? (string) $post->post_content : '',
    ];
}

/**
 * The fields whose value differs between two field sets, each as ['from' => ..., 'to' => ...].
 */
function owbn_tm_fields_diff(array $from, array $to): array {
    $out = [];
    foreach (owbn_tm_field_keys() as $key) {
        $a = $from[$key] ?? ($key === 'countries' || $key === 'slugs' ? [] : '');
        $b = $to[$key] ?? ($key === 'countries' || $key === 'slugs' ? [] : '');
        if (is_array($a)) {
            sort($a);
        }
        if (is_array($b)) {
            sort($b);
        }
        if ($a !== $b) {
            $out[$key] = ['from' => $from[$key] ?? ($key === 'countries' || $key === 'slugs' ? [] : ''), 'to' => $to[$key] ?? ($key === 'countries' || $key === 'slugs' ? [] : '')];
        }
    }
    return $out;
}

/**
 * Saves a new proposal.
 *
 * @param array $data kind (edit|add|delete|import), by (user id), note, target (territory id), fields, base, import
 *                    (name, slug_mode, text, dry), changed (the fields an edit touches).
 * @return int|WP_Error The proposal id.
 */
function owbn_tm_proposal_create(array $data) {
    $kind = $data['kind'] ?? '';
    if (!in_array($kind, ['edit', 'add', 'delete', 'import'], true)) {
        return new WP_Error('owbn_tm_kind', __('Unknown kind of change.', 'owbn-territory-manager'));
    }
    $by = (int) ($data['by'] ?? 0);
    $user = $by ? get_userdata($by) : false;
    if (!$user) {
        return new WP_Error('owbn_tm_user', __('Nobody is signed in.', 'owbn-territory-manager'));
    }
    $target = (int) ($data['target'] ?? 0);
    if (in_array($kind, ['edit', 'delete'], true)) {
        $post = $target ? get_post($target) : null;
        if (!$post || $post->post_type !== 'owbn_territory' || $post->post_status === 'trash') {
            return new WP_Error('owbn_tm_target', __('That territory is not there.', 'owbn-territory-manager'));
        }
    }
    $label = $kind === 'import'
        ? sprintf(__('Import %s', 'owbn-territory-manager'), (string) ($data['import']['name'] ?? ''))
        : ($kind === 'add' ? (string) ($data['fields']['title'] ?? '') : (string) get_the_title($target));
    $id = wp_insert_post([
        'post_type'   => OWBN_TM_PROPOSAL,
        'post_status' => 'publish',
        'post_title'  => sprintf('[%s] %s', $kind, $label),
        'post_author' => $by,
    ], true);
    if (is_wp_error($id)) {
        return $id;
    }
    update_post_meta($id, '_owbn_tm_p_kind', $kind);
    update_post_meta($id, '_owbn_tm_p_status', 'pending');
    update_post_meta($id, '_owbn_tm_p_by', $by);
    update_post_meta($id, '_owbn_tm_p_by_name', $user->display_name ?: $user->user_login);
    update_post_meta($id, '_owbn_tm_p_note', sanitize_textarea_field((string) ($data['note'] ?? '')));
    update_post_meta($id, '_owbn_tm_p_target', $target);
    update_post_meta($id, '_owbn_tm_p_fields', wp_json_encode($data['fields'] ?? []));
    update_post_meta($id, '_owbn_tm_p_base', wp_json_encode($data['base'] ?? []));
    update_post_meta($id, '_owbn_tm_p_changed', wp_json_encode(array_values($data['changed'] ?? [])));
    if ($kind === 'import') {
        $imp = $data['import'];
        update_post_meta($id, '_owbn_tm_p_import_name', sanitize_file_name((string) $imp['name']));
        update_post_meta($id, '_owbn_tm_p_import_mode', ($imp['slug_mode'] ?? 'merge') === 'replace' ? 'replace' : 'merge');
        update_post_meta($id, '_owbn_tm_p_import_text', wp_slash((string) $imp['text']));
        update_post_meta($id, '_owbn_tm_p_import_dry', wp_json_encode($imp['dry'] ?? []));
    }
    owbn_tm_proposal_notify_submitted($id);
    return (int) $id;
}

/**
 * A proposal as an array, or null. The import file text is read separately (owbn_tm_proposal_import_text()).
 */
function owbn_tm_proposal_get(int $id): ?array {
    $post = get_post($id);
    if (!$post || $post->post_type !== OWBN_TM_PROPOSAL) {
        return null;
    }
    $json = function (string $key) use ($id) {
        $v = json_decode((string) get_post_meta($id, $key, true), true);
        return is_array($v) ? $v : [];
    };
    return [
        'id'            => (int) $id,
        'kind'          => (string) get_post_meta($id, '_owbn_tm_p_kind', true),
        'status'        => (string) get_post_meta($id, '_owbn_tm_p_status', true),
        'by'            => (int) get_post_meta($id, '_owbn_tm_p_by', true),
        'by_name'       => (string) get_post_meta($id, '_owbn_tm_p_by_name', true),
        'note'          => (string) get_post_meta($id, '_owbn_tm_p_note', true),
        'target'        => (int) get_post_meta($id, '_owbn_tm_p_target', true),
        'fields'        => $json('_owbn_tm_p_fields'),
        'base'          => $json('_owbn_tm_p_base'),
        'changed'       => $json('_owbn_tm_p_changed'),
        'import_name'   => (string) get_post_meta($id, '_owbn_tm_p_import_name', true),
        'import_mode'   => (string) get_post_meta($id, '_owbn_tm_p_import_mode', true),
        'import_dry'    => $json('_owbn_tm_p_import_dry'),
        'created'       => (string) $post->post_date,
        'decided_by'    => (string) get_post_meta($id, '_owbn_tm_p_decided_by_name', true),
        'decided_at'    => (string) get_post_meta($id, '_owbn_tm_p_decided_at', true),
        'decision_note' => (string) get_post_meta($id, '_owbn_tm_p_decision_note', true),
        'result'        => $json('_owbn_tm_p_result'),
    ];
}

function owbn_tm_proposal_import_text(int $id): string {
    return (string) get_post_meta($id, '_owbn_tm_p_import_text', true);
}

/**
 * Proposal ids, newest first.
 *
 * @param string $status pending, decided (approved, rejected or withdrawn) or '' for all.
 * @param int    $by     Only this proposer's, when given.
 * @return int[]
 */
function owbn_tm_proposal_ids(string $status = '', int $by = 0, int $limit = 100): array {
    $meta = [];
    if ($status === 'pending') {
        $meta[] = ['key' => '_owbn_tm_p_status', 'value' => 'pending'];
    } elseif ($status === 'decided') {
        $meta[] = ['key' => '_owbn_tm_p_status', 'value' => ['approved', 'rejected', 'withdrawn'], 'compare' => 'IN'];
    }
    if ($by) {
        $meta[] = ['key' => '_owbn_tm_p_by', 'value' => $by];
    }
    $q = new WP_Query([
        'post_type'      => OWBN_TM_PROPOSAL,
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'meta_query'     => $meta,
    ]);
    return array_map('intval', $q->posts);
}

function owbn_tm_proposal_pending_count(): int {
    return count(owbn_tm_proposal_ids('pending', 0, 500));
}
