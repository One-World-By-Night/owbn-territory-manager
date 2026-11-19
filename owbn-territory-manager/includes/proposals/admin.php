<?php
defined('ABSPATH') || exit;

/**
 * The Territory Changes screens. People who may propose (see access.php) work in three tabs: Propose a change, Import /
 * Export and My proposals. People who may approve work in two: Pending changes and Decided. Every action is an admin-post
 * request with its own nonce and its own permission check.
 */

add_action('admin_menu', 'owbn_tm_changes_menu');

function owbn_tm_changes_menu() {
    if (!owbn_tm_can_use_proposals()) {
        return;
    }
    $count = owbn_tm_can_approve() ? owbn_tm_proposal_pending_count() : 0;
    $label = esc_html__('Territory Changes', 'owbn-territory-manager');
    if ($count > 0) {
        $label .= ' <span class="awaiting-mod">' . (int) $count . '</span>';
    }
    add_menu_page(
        __('Territory Changes', 'owbn-territory-manager'),
        $label,
        'read',
        'owbn-tm-changes',
        'owbn_tm_render_changes_page',
        'dashicons-location-alt',
        32
    );
}

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_owbn-tm-changes') {
        return;
    }
    $assets = OWBN_TM_PLUGIN_URL . 'includes/assets/';
    wp_enqueue_style('select2-css', $assets . 'css/select2.min.css', [], '4.0.13');
    wp_enqueue_script('select2-js', $assets . 'js/select2.min.js', ['jquery'], '4.0.13', true);
    wp_add_inline_script('select2-js', 'jQuery(function($){ $(".owbn-tm-select2").select2({ width: "100%" }); });');
});

/** One message for the next screen this user opens. */
function owbn_tm_flash(string $type, string $text): void {
    set_transient('owbn_tm_flash_' . get_current_user_id(), ['type' => $type, 'text' => $text], 120);
}

function owbn_tm_take_flash(): ?array {
    $key = 'owbn_tm_flash_' . get_current_user_id();
    $msg = get_transient($key);
    if (!$msg) {
        return null;
    }
    delete_transient($key);
    return $msg;
}

function owbn_tm_back(string $tab, array $args = []): void {
    wp_safe_redirect(add_query_arg($args, owbn_tm_changes_url($tab)));
    exit;
}

function owbn_tm_require(string $capability): void {
    $ok = $capability === 'approve' ? owbn_tm_can_approve() : ($capability === 'propose' ? owbn_tm_can_propose() : owbn_tm_can_use_proposals());
    if (!$ok) {
        wp_die(esc_html__('You do not have permission to do that.', 'owbn-territory-manager'), '', ['response' => 403]);
    }
}

/* ------------------------------------------------------------------ the page */

function owbn_tm_render_changes_page() {
    if (!owbn_tm_can_use_proposals()) {
        wp_die(esc_html__('You do not have permission to open this page.', 'owbn-territory-manager'), '', ['response' => 403]);
    }
    $approver = owbn_tm_can_approve();
    $tabs = $approver
        ? ['pending' => __('Pending changes', 'owbn-territory-manager'), 'decided' => __('Decided', 'owbn-territory-manager')]
        : ['propose' => __('Propose a change', 'owbn-territory-manager'), 'import' => __('Import / Export', 'owbn-territory-manager'), 'mine' => __('My proposals', 'owbn-territory-manager')];
    $sub  = $approver ? [] : ['edit' => 'propose', 'add' => 'propose'];
    $tab  = sanitize_key($_GET['tab'] ?? '');
    if (!isset($tabs[$tab]) && !isset($sub[$tab])) {
        $tab = array_key_first($tabs);
    }
    $active = $sub[$tab] ?? $tab;

    echo '<div class="wrap"><h1>' . esc_html__('Territory Changes', 'owbn-territory-manager') . '</h1>';
    $flash = owbn_tm_take_flash();
    if ($flash) {
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr($flash['type']), esc_html($flash['text']));
    }
    echo '<h2 class="nav-tab-wrapper">';
    foreach ($tabs as $slug => $label) {
        $badge = ($slug === 'pending' && ($n = owbn_tm_proposal_pending_count()) > 0) ? ' (' . (int) $n . ')' : '';
        printf('<a href="%s" class="nav-tab%s">%s</a>', esc_url(owbn_tm_changes_url($slug)), $slug === $active ? ' nav-tab-active' : '', esc_html($label . $badge));
    }
    echo '</h2>';

    switch ($tab) {
        case 'pending':
            owbn_tm_render_pending();
            break;
        case 'decided':
            owbn_tm_render_decided();
            break;
        case 'edit':
            owbn_tm_render_edit_form((int) ($_GET['id'] ?? 0));
            break;
        case 'add':
            owbn_tm_render_add_form();
            break;
        case 'import':
            owbn_tm_render_import_tab();
            break;
        case 'mine':
            owbn_tm_render_mine();
            break;
        default:
            owbn_tm_render_propose_tab();
    }
    echo '</div>';
}

/* ------------------------------------------------------------------ small renderers */

function owbn_tm_value_text(string $key, $value): string {
    if (is_array($value)) {
        if ($key === 'countries') {
            $value = owbn_tm_get_country_names($value);
        }
        return $value ? implode(', ', $value) : __('(none)', 'owbn-territory-manager');
    }
    $value = trim(wp_strip_all_tags((string) $value));
    if ($value === '') {
        return __('(empty)', 'owbn-territory-manager');
    }
    return mb_strlen($value) > 400 ? mb_substr($value, 0, 400) . '…' : $value;
}

function owbn_tm_render_fields_table(array $rows, bool $with_now = false, array $current = []): void {
    $labels = owbn_tm_field_labels();
    echo '<table class="widefat striped" style="margin:8px 0;"><thead><tr><th>' . esc_html__('Field', 'owbn-territory-manager') . '</th>';
    if ($with_now) {
        echo '<th>' . esc_html__('Now', 'owbn-territory-manager') . '</th>';
    }
    echo '<th>' . esc_html($with_now ? __('Proposed', 'owbn-territory-manager') : __('Value', 'owbn-territory-manager')) . '</th></tr></thead><tbody>';
    foreach ($rows as $key => $row) {
        echo '<tr><td>' . esc_html($labels[$key] ?? $key) . '</td>';
        if ($with_now) {
            $stale = '';
            $now   = $current[$key] ?? $row['from'];
            $a = (array) ($row['from'] ?? []); $b = (array) $now;
            if (is_array($row['from'] ?? null) || is_array($now)) { sort($a); sort($b); $differs = $a !== $b; } else { $differs = ($row['from'] ?? '') !== $now; }
            if ($differs) {
                $stale = ' <em style="color:#b32d2e;">' . esc_html__('(changed since it was proposed)', 'owbn-territory-manager') . '</em>';
            }
            echo '<td>' . esc_html(owbn_tm_value_text($key, $now)) . $stale . '</td><td><strong>' . esc_html(owbn_tm_value_text($key, $row['to'])) . '</strong></td>';
        } else {
            echo '<td>' . esc_html(owbn_tm_value_text($key, $row)) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}

function owbn_tm_status_label(string $status): string {
    $labels = ['pending' => __('Waiting for approval', 'owbn-territory-manager'), 'approved' => __('Approved', 'owbn-territory-manager'),
               'rejected' => __('Not approved', 'owbn-territory-manager'), 'withdrawn' => __('Withdrawn', 'owbn-territory-manager')];
    return $labels[$status] ?? $status;
}

/* ------------------------------------------------------------------ proposer: propose */

function owbn_tm_render_propose_tab(): void {
    $q = sanitize_text_field(wp_unslash($_GET['q'] ?? ''));
    echo '<p>' . esc_html__('Find a territory to change or remove, or add a new one. Nothing changes until the Membership Coordinator approves it.', 'owbn-territory-manager') . '</p>';
    echo '<form method="get" style="margin:12px 0;"><input type="hidden" name="page" value="owbn-tm-changes"><input type="hidden" name="tab" value="propose">';
    printf('<input type="search" name="q" value="%s" class="regular-text" placeholder="%s"> ', esc_attr($q), esc_attr__('Search by country, region, location or owner', 'owbn-territory-manager'));
    echo '<button class="button">' . esc_html__('Search', 'owbn-territory-manager') . '</button> ';
    printf('<a class="button button-primary" href="%s">%s</a></form>', esc_url(owbn_tm_changes_url('add')), esc_html__('Add a new territory', 'owbn-territory-manager'));
    if ($q === '') {
        return;
    }
    $hits = new WP_Query(['post_type' => 'owbn_territory', 'post_status' => 'publish', 's' => $q, 'posts_per_page' => 20, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => false]);
    if (!$hits->have_posts()) {
        echo '<p>' . esc_html__('No territory matches that search.', 'owbn-territory-manager') . '</p>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Territory', 'owbn-territory-manager') . '</th><th>' . esc_html__('Owner', 'owbn-territory-manager') . '</th><th></th></tr></thead><tbody>';
    foreach ($hits->posts as $post) {
        $edit = add_query_arg(['id' => $post->ID], owbn_tm_changes_url('edit'));
        printf('<tr><td>%s</td><td>%s</td><td><a class="button" href="%s">%s</a></td></tr>',
            esc_html($post->post_title), esc_html((string) get_post_meta($post->ID, '_owbn_tm_owner', true)), esc_url($edit), esc_html__('Propose an edit or removal', 'owbn-territory-manager'));
    }
    echo '</tbody></table>';
    if ($hits->found_posts > 20) {
        echo '<p>' . esc_html(sprintf(__('Showing the first 20 of %d. Narrow the search.', 'owbn-territory-manager'), $hits->found_posts)) . '</p>';
    }
}

function owbn_tm_render_field_inputs(array $f): void {
    $countries = owbn_tm_get_country_list();
    $all_slugs = owbn_tm_get_all_slugs();
    $row = function (string $label, string $html, string $help = '') {
        echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . $html . ($help !== '' ? '<p class="description">' . esc_html($help) . '</p>' : '') . '</td></tr>';
    };
    echo '<table class="form-table" role="presentation">';
    $row(__('Title', 'owbn-territory-manager'), '<input type="text" name="f[title]" class="regular-text" value="' . esc_attr($f['title']) . '">', __('Leave empty on a new territory to build it from the country, region, location and detail.', 'owbn-territory-manager'));
    $opts = '';
    foreach ($countries as $code => $name) {
        $opts .= '<option value="' . esc_attr($code) . '"' . (in_array($code, $f['countries'], true) ? ' selected' : '') . '>' . esc_html($name) . '</option>';
    }
    $row(__('Countries', 'owbn-territory-manager'), '<select name="f[countries][]" class="owbn-tm-select2" multiple="multiple" style="width:100%;">' . $opts . '</select>', __('Select one or more countries. Use Worldwide for global territories.', 'owbn-territory-manager'));
    $row(__('Region', 'owbn-territory-manager'), '<input type="text" name="f[region]" class="regular-text" value="' . esc_attr($f['region']) . '">', __('State, province, or regional area.', 'owbn-territory-manager'));
    $row(__('Location', 'owbn-territory-manager'), '<input type="text" name="f[location]" class="regular-text" value="' . esc_attr($f['location']) . '">', __('City, county, or specific location name.', 'owbn-territory-manager'));
    $row(__('Detail', 'owbn-territory-manager'), '<input type="text" name="f[detail]" class="regular-text" value="' . esc_attr($f['detail']) . '">', __('Additional location detail (building, landmark, etc.).', 'owbn-territory-manager'));
    $row(__('Owner', 'owbn-territory-manager'), '<input type="text" name="f[owner]" class="regular-text" value="' . esc_attr($f['owner']) . '">', __('Display name of the owner (Coordinator or Chronicle name).', 'owbn-territory-manager'));
    $opts = '';
    foreach ($all_slugs as $key => $label) {
        $opts .= '<option value="' . esc_attr($key) . '"' . (in_array($key, $f['slugs'], true) ? ' selected' : '') . '>' . esc_html($label) . '</option>';
    }
    foreach ($f['slugs'] as $slug) {
        if (!isset($all_slugs[$slug])) {
            $opts .= '<option value="' . esc_attr($slug) . '" selected>' . esc_html($slug) . '</option>';
        }
    }
    $row(__('Linked Slugs', 'owbn-territory-manager'), '<select name="f[slugs][]" class="owbn-tm-select2" multiple="multiple" style="width:100%;">' . $opts . '</select>');
    $row(__('Description', 'owbn-territory-manager'), '<textarea name="f[description]" rows="5" class="large-text">' . esc_textarea(wp_strip_all_tags($f['description'])) . '</textarea>');
    echo '</table>';
}

function owbn_tm_render_edit_form(int $id): void {
    $post = $id ? get_post($id) : null;
    if (!$post || $post->post_type !== 'owbn_territory' || $post->post_status === 'trash') {
        echo '<p>' . esc_html__('That territory is not there.', 'owbn-territory-manager') . '</p>';
        return;
    }
    $f = owbn_tm_territory_fields($id);
    echo '<h2>' . esc_html($post->post_title) . '</h2>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('owbn_tm_submit_fields', 'owbn_tm_nonce');
    echo '<input type="hidden" name="action" value="owbn_tm_submit_fields"><input type="hidden" name="kind" value="edit"><input type="hidden" name="id" value="' . (int) $id . '">';
    owbn_tm_render_field_inputs($f);
    echo '<p><label for="owbn_tm_note"><strong>' . esc_html__('Why (optional)', 'owbn-territory-manager') . '</strong></label><br><textarea id="owbn_tm_note" name="note" rows="3" class="large-text"></textarea></p>';
    echo '<p><button class="button button-primary">' . esc_html__('Propose this edit', 'owbn-territory-manager') . '</button> <a class="button" href="' . esc_url(owbn_tm_changes_url('propose')) . '">' . esc_html__('Cancel', 'owbn-territory-manager') . '</a></p></form>';

    echo '<hr><h3 id="remove">' . esc_html__('Propose removing this territory', 'owbn-territory-manager') . '</h3>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('owbn_tm_submit_delete', 'owbn_tm_nonce');
    echo '<input type="hidden" name="action" value="owbn_tm_submit_delete"><input type="hidden" name="id" value="' . (int) $id . '">';
    echo '<p><label for="owbn_tm_note_del"><strong>' . esc_html__('Why (optional)', 'owbn-territory-manager') . '</strong></label><br><textarea id="owbn_tm_note_del" name="note" rows="3" class="large-text"></textarea></p>';
    echo '<p><button class="button">' . esc_html__('Propose removal', 'owbn-territory-manager') . '</button></p></form>';
}

function owbn_tm_render_add_form(): void {
    $f = ['title' => '', 'countries' => [], 'region' => '', 'location' => '', 'detail' => '', 'owner' => '', 'slugs' => [], 'description' => ''];
    echo '<h2>' . esc_html__('Add a new territory', 'owbn-territory-manager') . '</h2>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('owbn_tm_submit_fields', 'owbn_tm_nonce');
    echo '<input type="hidden" name="action" value="owbn_tm_submit_fields"><input type="hidden" name="kind" value="add">';
    owbn_tm_render_field_inputs($f);
    echo '<p><label for="owbn_tm_note"><strong>' . esc_html__('Why (optional)', 'owbn-territory-manager') . '</strong></label><br><textarea id="owbn_tm_note" name="note" rows="3" class="large-text"></textarea></p>';
    echo '<p><button class="button button-primary">' . esc_html__('Propose this territory', 'owbn-territory-manager') . '</button> <a class="button" href="' . esc_url(owbn_tm_changes_url('propose')) . '">' . esc_html__('Cancel', 'owbn-territory-manager') . '</a></p></form>';
}

/** A title built the way an import builds it. */
function owbn_tm_build_title(array $f): string {
    $title = owbn_tm_format_countries($f['countries']);
    if ($f['region'] !== '') {
        $title .= ' - ' . $f['region'];
    }
    if ($f['location'] !== '') {
        $title .= ', ' . $f['location'];
    }
    if ($f['detail'] !== '') {
        $title .= ' - ' . $f['detail'];
    }
    return trim($title);
}

/* ------------------------------------------------------------------ proposer: submit */

add_action('admin_post_owbn_tm_submit_fields', function () {
    owbn_tm_require('propose');
    check_admin_referer('owbn_tm_submit_fields', 'owbn_tm_nonce');
    $kind = ($_POST['kind'] ?? '') === 'add' ? 'add' : 'edit';
    $id   = (int) ($_POST['id'] ?? 0);
    $note = sanitize_textarea_field(wp_unslash($_POST['note'] ?? ''));
    $f    = owbn_tm_clean_fields(wp_unslash($_POST['f'] ?? []));
    $back = $kind === 'add' ? 'add' : 'edit';
    $back_args = $kind === 'edit' ? ['id' => $id] : [];
    $me   = get_current_user_id();

    if ($kind === 'add') {
        if ($f['title'] === '') {
            $f['title'] = owbn_tm_build_title($f);
        }
        if ($f['title'] === '' || (!$f['countries'] && $f['region'] === '' && $f['location'] === '')) {
            owbn_tm_flash('error', __('Give the territory a country, region or location.', 'owbn-territory-manager'));
            owbn_tm_back($back, $back_args);
        }
        $existing = owbn_tm_find_existing_territory($f['countries'], $f['region'], $f['location'], $f['detail']);
        if ($existing) {
            owbn_tm_flash('error', sprintf(__('That territory already exists (“%s”). Propose an edit to it instead.', 'owbn-territory-manager'), get_the_title($existing)));
            owbn_tm_back($back, $back_args);
        }
        $proposal = ['kind' => 'add', 'by' => $me, 'note' => $note, 'fields' => $f, 'base' => [], 'changed' => owbn_tm_field_keys()];
    } else {
        $post = $id ? get_post($id) : null;
        if (!$post || $post->post_type !== 'owbn_territory' || $post->post_status === 'trash') {
            owbn_tm_flash('error', __('That territory is not there.', 'owbn-territory-manager'));
            owbn_tm_back('propose');
        }
        if (owbn_tm_has_pending_for($id, $me)) {
            owbn_tm_flash('error', __('You already have a change waiting on this territory. Withdraw it first, or wait for the decision.', 'owbn-territory-manager'));
            owbn_tm_back('mine');
        }
        $base = owbn_tm_territory_fields($id);
        $diff = owbn_tm_fields_diff($base, $f);
        if (!$diff) {
            owbn_tm_flash('error', __('You did not change anything.', 'owbn-territory-manager'));
            owbn_tm_back($back, $back_args);
        }
        $proposal = ['kind' => 'edit', 'by' => $me, 'note' => $note, 'target' => $id, 'fields' => $f, 'base' => $base, 'changed' => array_keys($diff)];
    }
    $result = owbn_tm_proposal_create($proposal);
    if (is_wp_error($result)) {
        owbn_tm_flash('error', $result->get_error_message());
        owbn_tm_back($back, $back_args);
    }
    owbn_tm_flash('success', __('Sent for approval. You will get an email with the decision.', 'owbn-territory-manager'));
    owbn_tm_back('mine');
});

add_action('admin_post_owbn_tm_submit_delete', function () {
    owbn_tm_require('propose');
    check_admin_referer('owbn_tm_submit_delete', 'owbn_tm_nonce');
    $id   = (int) ($_POST['id'] ?? 0);
    $me   = get_current_user_id();
    if (owbn_tm_has_pending_for($id, $me)) {
        owbn_tm_flash('error', __('You already have a change waiting on this territory. Withdraw it first, or wait for the decision.', 'owbn-territory-manager'));
        owbn_tm_back('mine');
    }
    $result = owbn_tm_proposal_create(['kind' => 'delete', 'by' => $me, 'target' => $id, 'note' => sanitize_textarea_field(wp_unslash($_POST['note'] ?? '')), 'fields' => [], 'base' => $id ? owbn_tm_territory_fields($id) : [], 'changed' => []]);
    if (is_wp_error($result)) {
        owbn_tm_flash('error', $result->get_error_message());
        owbn_tm_back('propose');
    }
    owbn_tm_flash('success', __('Removal sent for approval. You will get an email with the decision.', 'owbn-territory-manager'));
    owbn_tm_back('mine');
});

function owbn_tm_has_pending_for(int $territory_id, int $user_id): bool {
    foreach (owbn_tm_proposal_ids('pending', $user_id, 200) as $pid) {
        if ((int) get_post_meta($pid, '_owbn_tm_p_target', true) === $territory_id) {
            return true;
        }
    }
    return false;
}

/* ------------------------------------------------------------------ proposer: import and export */

function owbn_tm_render_import_tab(): void {
    $stage_token = sanitize_key($_GET['stage'] ?? '');
    $stage = $stage_token ? get_transient('owbn_tm_stage_' . get_current_user_id() . '_' . $stage_token) : null;

    echo '<h2>' . esc_html__('Export', 'owbn-territory-manager') . '</h2>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('owbn_tm_export_changes', 'owbn_tm_nonce');
    echo '<input type="hidden" name="action" value="owbn_tm_export"><p><button class="button">' . esc_html__('Download every territory as CSV', 'owbn-territory-manager') . '</button></p></form>';

    echo '<hr><h2>' . esc_html__('Import', 'owbn-territory-manager') . '</h2>';
    echo '<p>' . esc_html__('Upload a CSV or JSON file. You see what it would create and update first; it only goes live when the Membership Coordinator approves it. Rows are matched by country, region, location and detail.', 'owbn-territory-manager') . '</p>';

    if (is_array($stage)) {
        $d = $stage['dry'];
        $blocked = !empty($d['errors']);
        echo '<div class="notice notice-' . ($blocked ? 'error' : 'info') . ' inline"><p><strong>' . esc_html(sprintf(__('Preview of %s', 'owbn-territory-manager'), $stage['name'])) . '</strong><br>';
        echo esc_html(sprintf(__('Rows: %1$d | would create: %2$d | would update: %3$d | skipped: %4$d | errors: %5$d | warnings: %6$d', 'owbn-territory-manager'),
            $d['total'], $d['imported'], $d['updated'] ?? 0, $d['skipped'], count($d['errors']), count($d['warnings']))) . '</p></div>';
        foreach (['errors', 'warnings'] as $kind) {
            if (!empty($d[$kind])) {
                echo '<details' . ($kind === 'errors' ? ' open' : '') . '><summary><strong>' . esc_html($kind === 'errors' ? __('Errors', 'owbn-territory-manager') : __('Warnings', 'owbn-territory-manager')) . '</strong></summary><ul style="margin-left:20px;">';
                foreach (array_slice($d[$kind], 0, 50) as $line) {
                    echo '<li>' . esc_html($line) . '</li>';
                }
                echo '</ul></details>';
            }
        }
        if (!$blocked) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('owbn_tm_import_submit', 'owbn_tm_nonce');
            echo '<input type="hidden" name="action" value="owbn_tm_import_submit"><input type="hidden" name="stage" value="' . esc_attr($stage_token) . '">';
            echo '<p><label for="owbn_tm_note_imp"><strong>' . esc_html__('Why (optional)', 'owbn-territory-manager') . '</strong></label><br><textarea id="owbn_tm_note_imp" name="note" rows="3" class="large-text"></textarea></p>';
            echo '<p><button class="button button-primary">' . esc_html__('Send for approval', 'owbn-territory-manager') . '</button></p></form>';
        }
        echo '<hr>';
    } elseif ($stage_token) {
        echo '<div class="notice notice-warning inline"><p>' . esc_html__('That preview has expired. Upload the file again.', 'owbn-territory-manager') . '</p></div>';
    }

    echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('owbn_tm_import_preview', 'owbn_tm_nonce');
    echo '<input type="hidden" name="action" value="owbn_tm_import_preview">';
    echo '<p><input type="file" name="import_file" accept=".csv,.json" required></p>';
    echo '<p><label><input type="radio" name="slug_mode" value="merge" checked> ' . esc_html__('Add the file’s slugs to a territory’s existing slugs', 'owbn-territory-manager') . '</label><br>';
    echo '<label><input type="radio" name="slug_mode" value="replace"> ' . esc_html__('Replace a territory’s slugs with the file’s', 'owbn-territory-manager') . '</label></p>';
    echo '<p><button class="button button-primary">' . esc_html__('Preview the import', 'owbn-territory-manager') . '</button></p></form>';
}

add_action('admin_post_owbn_tm_export', function () {
    owbn_tm_require('any');
    check_admin_referer('owbn_tm_export_changes', 'owbn_tm_nonce');
    owbn_tm_stream_export_csv([]);
});

add_action('admin_post_owbn_tm_import_preview', function () {
    owbn_tm_require('propose');
    check_admin_referer('owbn_tm_import_preview', 'owbn_tm_nonce');
    $file = $_FILES['import_file'] ?? null;
    if (!$file || empty($file['tmp_name']) || empty($file['name']) || !is_uploaded_file($file['tmp_name'])) {
        owbn_tm_flash('error', __('Choose a file to upload.', 'owbn-territory-manager'));
        owbn_tm_back('import');
    }
    $name = sanitize_file_name($file['name']);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, ['csv', 'json'], true)) {
        owbn_tm_flash('error', __('Use a CSV or JSON file.', 'owbn-territory-manager'));
        owbn_tm_back('import');
    }
    if ((int) $file['size'] > OWBN_TM_IMPORT_MAX_BYTES) {
        owbn_tm_flash('error', __('That file is too big (5 MB at most).', 'owbn-territory-manager'));
        owbn_tm_back('import');
    }
    $text = (string) file_get_contents($file['tmp_name']);
    $mode = ($_POST['slug_mode'] ?? '') === 'replace' ? 'replace' : 'merge';
    $dry  = owbn_tm_process_import($file['tmp_name'], $name, true, $mode);
    $token = wp_generate_password(12, false, false);
    set_transient('owbn_tm_stage_' . get_current_user_id() . '_' . sanitize_key($token), ['name' => $name, 'text' => $text, 'mode' => $mode, 'dry' => $dry], HOUR_IN_SECONDS);
    owbn_tm_back('import', ['stage' => sanitize_key($token)]);
});

add_action('admin_post_owbn_tm_import_submit', function () {
    owbn_tm_require('propose');
    check_admin_referer('owbn_tm_import_submit', 'owbn_tm_nonce');
    $token = sanitize_key($_POST['stage'] ?? '');
    $key   = 'owbn_tm_stage_' . get_current_user_id() . '_' . $token;
    $stage = $token ? get_transient($key) : null;
    if (!is_array($stage)) {
        owbn_tm_flash('error', __('That preview has expired. Upload the file again.', 'owbn-territory-manager'));
        owbn_tm_back('import');
    }
    if (!empty($stage['dry']['errors'])) {
        owbn_tm_flash('error', __('Fix the errors in the file first.', 'owbn-territory-manager'));
        owbn_tm_back('import');
    }
    $result = owbn_tm_proposal_create([
        'kind' => 'import', 'by' => get_current_user_id(), 'note' => sanitize_textarea_field(wp_unslash($_POST['note'] ?? '')),
        'import' => ['name' => $stage['name'], 'slug_mode' => $stage['mode'], 'text' => $stage['text'], 'dry' => $stage['dry']],
    ]);
    delete_transient($key);
    if (is_wp_error($result)) {
        owbn_tm_flash('error', $result->get_error_message());
        owbn_tm_back('import');
    }
    owbn_tm_flash('success', __('Import sent for approval. You will get an email with the decision.', 'owbn-territory-manager'));
    owbn_tm_back('mine');
});

/* ------------------------------------------------------------------ proposer: my proposals */

function owbn_tm_render_mine(): void {
    $ids = owbn_tm_proposal_ids('', get_current_user_id(), 100);
    if (!$ids) {
        echo '<p>' . esc_html__('You have not proposed anything yet.', 'owbn-territory-manager') . '</p>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Change', 'owbn-territory-manager') . '</th><th>' . esc_html__('Sent', 'owbn-territory-manager') . '</th><th>' . esc_html__('Status', 'owbn-territory-manager') . '</th><th></th></tr></thead><tbody>';
    foreach ($ids as $pid) {
        $p = owbn_tm_proposal_get($pid);
        if (!$p) {
            continue;
        }
        $status = esc_html(owbn_tm_status_label($p['status']));
        if ($p['status'] === 'rejected' && $p['decision_note'] !== '') {
            $status .= '<br><em>' . esc_html($p['decision_note']) . '</em>';
        }
        echo '<tr><td>' . esc_html(ucfirst(owbn_tm_proposal_describe($p))) . '</td><td>' . esc_html($p['created']) . '</td><td>' . $status . '</td><td>';
        if ($p['status'] === 'pending') {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('owbn_tm_withdraw_' . $pid, 'owbn_tm_nonce');
            echo '<input type="hidden" name="action" value="owbn_tm_withdraw"><input type="hidden" name="id" value="' . (int) $pid . '"><button class="button">' . esc_html__('Withdraw', 'owbn-territory-manager') . '</button></form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

add_action('admin_post_owbn_tm_withdraw', function () {
    owbn_tm_require('propose');
    $id = (int) ($_POST['id'] ?? 0);
    check_admin_referer('owbn_tm_withdraw_' . $id, 'owbn_tm_nonce');
    $r = owbn_tm_proposal_withdraw($id, get_current_user_id());
    owbn_tm_flash(is_wp_error($r) ? 'error' : 'success', is_wp_error($r) ? $r->get_error_message() : __('Withdrawn.', 'owbn-territory-manager'));
    owbn_tm_back('mine');
});

/* ------------------------------------------------------------------ approver */

function owbn_tm_render_pending(): void {
    $ids = owbn_tm_proposal_ids('pending', 0, 100);
    if (!$ids) {
        echo '<p>' . esc_html__('No changes are waiting. Nothing to review.', 'owbn-territory-manager') . '</p>';
        return;
    }
    printf('<p>%s</p>', esc_html(sprintf(_n('%d change is waiting for approval.', '%d changes are waiting for approval.', count($ids), 'owbn-territory-manager'), count($ids))));
    foreach ($ids as $pid) {
        $p = owbn_tm_proposal_get($pid);
        if (!$p) {
            continue;
        }
        echo '<div class="card" style="max-width:none;margin:12px 0;padding:12px 16px;">';
        echo '<h2 style="margin-top:0;">' . esc_html(ucfirst(owbn_tm_proposal_describe($p))) . '</h2>';
        echo '<p>' . esc_html(sprintf(__('Proposed by %1$s on %2$s.', 'owbn-territory-manager'), $p['by_name'], $p['created'])) . '</p>';
        if ($p['note'] !== '') {
            echo '<p><strong>' . esc_html__('Their note:', 'owbn-territory-manager') . '</strong> ' . esc_html($p['note']) . '</p>';
        }
        owbn_tm_render_pending_body($p);
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-top:8px;">';
        wp_nonce_field('owbn_tm_decide_' . $pid, 'owbn_tm_nonce');
        echo '<input type="hidden" name="action" value="owbn_tm_decide"><input type="hidden" name="id" value="' . (int) $pid . '">';
        echo '<input type="text" name="note" class="regular-text" placeholder="' . esc_attr__('Note (optional, sent to them if you do not approve)', 'owbn-territory-manager') . '"> ';
        echo '<button name="decision" value="approve" class="button button-primary">' . esc_html__('Approve', 'owbn-territory-manager') . '</button> ';
        echo '<button name="decision" value="reject" class="button">' . esc_html__('Reject', 'owbn-territory-manager') . '</button></form>';
        echo '</div>';
    }
}

function owbn_tm_render_pending_body(array $p): void {
    switch ($p['kind']) {
        case 'edit':
            $rows = [];
            foreach ($p['changed'] as $key) {
                $rows[$key] = ['from' => $p['base'][$key] ?? '', 'to' => $p['fields'][$key] ?? ''];
            }
            $post = $p['target'] ? get_post($p['target']) : null;
            if (!$post || $post->post_status === 'trash') {
                echo '<p style="color:#b32d2e;">' . esc_html__('That territory is no longer there; approving will fail.', 'owbn-territory-manager') . '</p>';
                return;
            }
            owbn_tm_render_fields_table($rows, true, owbn_tm_territory_fields($p['target']));
            break;
        case 'add':
            owbn_tm_render_fields_table($p['fields']);
            break;
        case 'delete':
            $post = $p['target'] ? get_post($p['target']) : null;
            if (!$post || $post->post_status === 'trash') {
                echo '<p>' . esc_html__('That territory is already gone.', 'owbn-territory-manager') . '</p>';
                return;
            }
            echo '<p>' . esc_html__('It would be moved to the trash. This is what it holds now:', 'owbn-territory-manager') . '</p>';
            owbn_tm_render_fields_table(owbn_tm_territory_fields($p['target']));
            break;
        case 'import':
            $d = $p['import_dry'];
            echo '<p>' . esc_html(sprintf(__('File: %1$s. Slugs: %2$s.', 'owbn-territory-manager'), $p['import_name'], $p['import_mode'] === 'replace' ? __('replace', 'owbn-territory-manager') : __('merge', 'owbn-territory-manager'))) . '</p>';
            if ($d) {
                echo '<p>' . esc_html(sprintf(__('When it was proposed: rows %1$d, would create %2$d, would update %3$d, skipped %4$d, warnings %5$d.', 'owbn-territory-manager'),
                    $d['total'] ?? 0, $d['imported'] ?? 0, $d['updated'] ?? 0, $d['skipped'] ?? 0, count($d['warnings'] ?? []))) . '</p>';
            }
            break;
    }
}

add_action('admin_post_owbn_tm_decide', function () {
    owbn_tm_require('approve');
    $id = (int) ($_POST['id'] ?? 0);
    check_admin_referer('owbn_tm_decide_' . $id, 'owbn_tm_nonce');
    $note = sanitize_textarea_field(wp_unslash($_POST['note'] ?? ''));
    if (($_POST['decision'] ?? '') === 'approve') {
        $r = owbn_tm_proposal_apply($id, get_current_user_id());
        if (is_wp_error($r)) {
            owbn_tm_flash('error', $r->get_error_message());
        } else {
            owbn_tm_flash(!empty($r['errors']) ? 'warning' : 'success', (string) ($r['summary'] ?? __('Approved.', 'owbn-territory-manager')));
        }
    } else {
        $r = owbn_tm_proposal_reject($id, get_current_user_id(), $note);
        owbn_tm_flash(is_wp_error($r) ? 'error' : 'success', is_wp_error($r) ? $r->get_error_message() : __('Not approved. They will be told.', 'owbn-territory-manager'));
    }
    owbn_tm_back('pending');
});

function owbn_tm_render_decided(): void {
    $ids = owbn_tm_proposal_ids('decided', 0, 50);
    if (!$ids) {
        echo '<p>' . esc_html__('Nothing has been decided yet.', 'owbn-territory-manager') . '</p>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Change', 'owbn-territory-manager') . '</th><th>' . esc_html__('Proposed by', 'owbn-territory-manager') . '</th><th>' . esc_html__('Decision', 'owbn-territory-manager') . '</th></tr></thead><tbody>';
    foreach ($ids as $pid) {
        $p = owbn_tm_proposal_get($pid);
        if (!$p) {
            continue;
        }
        $decision = esc_html(owbn_tm_status_label($p['status']));
        if ($p['decided_by'] !== '') {
            $decision .= ' ' . esc_html(sprintf(__('by %1$s, %2$s', 'owbn-territory-manager'), $p['decided_by'], $p['decided_at']));
        }
        if (!empty($p['result']['summary'])) {
            $decision .= '<br>' . esc_html($p['result']['summary']);
        }
        if ($p['decision_note'] !== '') {
            $decision .= '<br><em>' . esc_html($p['decision_note']) . '</em>';
        }
        echo '<tr><td>' . esc_html(ucfirst(owbn_tm_proposal_describe($p))) . '</td><td>' . esc_html($p['by_name']) . '</td><td>' . $decision . '</td></tr>';
    }
    echo '</tbody></table>';
}
