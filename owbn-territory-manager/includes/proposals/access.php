<?php
defined('ABSPATH') || exit;

/**
 * Who may propose territory changes and who may approve them. Both are lists of AccessSchema role paths, one per line,
 * lower case, with * as a wildcard. Site administrators approve whatever the lists say. Approvers also hold the territory
 * capabilities: the Territories list and editor, Settings and Import / Export.
 */

function owbn_tm_default_role_patterns(string $kind): array {
    return $kind === 'approve'
        ? ['exec/membership/coordinator', 'exec/membership/sub-coordinator', 'exec/membership/staff']
        : ['exec/membership/staff', 'exec/membership/sub-coordinator'];
}

/**
 * The role patterns for 'approve' or 'propose': the saved setting, else the defaults.
 *
 * @return string[]
 */
function owbn_tm_role_patterns(string $kind): array {
    $raw = get_option($kind === 'approve' ? 'owbn_tm_approver_roles' : 'owbn_tm_proposer_roles', '');
    $lines = array_filter(array_map(function ($line) {
        return strtolower(trim($line));
    }, preg_split('/\r\n|\r|\n/', (string) $raw)));
    return $lines ? array_values($lines) : owbn_tm_default_role_patterns($kind);
}

/**
 * The AccessSchema role paths a user holds, lower case. Empty when owbn-core is not there or the user has none.
 *
 * @return string[]
 */
function owbn_tm_user_roles(WP_User $user): array {
    static $cache = [];
    if (isset($cache[$user->ID])) {
        return $cache[$user->ID];
    }
    $roles = [];
    if ($user->ID && function_exists('owc_asc_get_user_roles') && is_email($user->user_email)) {
        $response = owc_asc_get_user_roles('territory', $user->user_email);
        if (is_array($response) && isset($response['roles'])) {
            $response = $response['roles'];
        }
        if (is_array($response)) {
            foreach ($response as $role) {
                $path = is_array($role) ? ($role['role_path'] ?? '') : (is_object($role) ? ($role->role_path ?? '') : (string) $role);
                if ($path !== '') {
                    $roles[] = strtolower(trim($path, '/'));
                }
            }
        }
    }
    return $cache[$user->ID] = array_values(array_unique($roles));
}

function owbn_tm_user_matches(WP_User $user, array $patterns): bool {
    foreach (owbn_tm_user_roles($user) as $role) {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $role)) {
                return true;
            }
        }
    }
    return false;
}

function owbn_tm_can_approve(?WP_User $user = null): bool {
    $user = $user ?: wp_get_current_user();
    if (!$user || !$user->ID) {
        return false;
    }
    return user_can($user, 'manage_options') || owbn_tm_user_matches($user, owbn_tm_role_patterns('approve'));
}

/** A proposer works through proposals. Approvers change territories directly, so they are not proposers. */
function owbn_tm_can_propose(?WP_User $user = null): bool {
    $user = $user ?: wp_get_current_user();
    if (!$user || !$user->ID || owbn_tm_can_approve($user)) {
        return false;
    }
    return owbn_tm_user_matches($user, owbn_tm_role_patterns('propose'));
}

function owbn_tm_can_use_proposals(?WP_User $user = null): bool {
    return owbn_tm_can_approve($user) || owbn_tm_can_propose($user);
}

/** The primitive capabilities of the owbn_territory post type, plus owbn_tm_manage for the Territory Manager pages. */
function owbn_tm_territory_caps(): array {
    return [
        'edit_owbn_territories', 'edit_others_owbn_territories', 'edit_private_owbn_territories',
        'edit_published_owbn_territories', 'publish_owbn_territories', 'read_private_owbn_territories',
        'delete_owbn_territories', 'delete_others_owbn_territories', 'delete_private_owbn_territories',
        'delete_published_owbn_territories', 'owbn_tm_manage',
    ];
}

add_filter('user_has_cap', 'owbn_tm_grant_territory_caps', 10, 4);

/** Site administrators and approvers hold every territory capability; nobody else holds any. */
function owbn_tm_grant_territory_caps($allcaps, $caps, $args, $user) {
    if (!is_array($allcaps) || !array_intersect((array) $caps, owbn_tm_territory_caps())) {
        return $allcaps;
    }
    if (!empty($allcaps['manage_options'])
        || ($user instanceof WP_User && owbn_tm_user_matches($user, owbn_tm_role_patterns('approve')))) {
        foreach (owbn_tm_territory_caps() as $cap) {
            $allcaps[$cap] = true;
        }
    }
    return $allcaps;
}
