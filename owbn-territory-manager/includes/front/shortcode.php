<?php
defined('ABSPATH') || exit;

add_shortcode('owbn_territories', 'owbn_tm_shortcode_territories');

/**
 * [owbn_territories per_page="25"]: the public territory directory. The markup is the page's skeleton;
 * assets/js/directory.js fills it from the directory REST route.
 */
function owbn_tm_shortcode_territories($atts = []): string {
    $atts     = shortcode_atts(['per_page' => 25], $atts, 'owbn_territories');
    $per_page = max(5, min(100, (int) $atts['per_page']));

    wp_enqueue_style('owbn-tm-directory', OWBN_TM_PLUGIN_URL . 'includes/assets/css/directory.css', [], OWBN_TM_VERSION);
    wp_enqueue_script('owbn-tm-directory', OWBN_TM_PLUGIN_URL . 'includes/assets/js/directory.js', [], OWBN_TM_VERSION, [
        'in_footer' => true,
        'strategy'  => 'defer',
    ]);

    $strings = [
        'loading'        => __('Loading territories…', 'owbn-territory-manager'),
        'loadFailed'     => __('The territories could not be loaded. Reload the page to try again.', 'owbn-territory-manager'),
        'detailFailed'   => __('The details could not be loaded. Close this and try again.', 'owbn-territory-manager'),
        'none'           => __('No territories match.', 'owbn-territory-manager'),
        /* translators: 1: first row shown, 2: last row shown, 3: rows that match */
        'showing'        => __('Showing %1$s–%2$s of %3$s territories', 'owbn-territory-manager'),
        /* translators: 1: current page, 2: number of pages */
        'pageOf'         => __('Page %1$s of %2$s', 'owbn-territory-manager'),
        'unclaimed'      => __('Not assigned', 'owbn-territory-manager'),
        'noDetails'      => __('No approval details are recorded for this territory.', 'owbn-territory-manager'),
        'chronicles'     => __('Chronicles', 'owbn-territory-manager'),
        'coordinators'   => __('Coordinators', 'owbn-territory-manager'),
        'allCountries'   => __('All countries', 'owbn-territory-manager'),
        'allRegions'     => __('All regions', 'owbn-territory-manager'),
        'allClaimants'   => __('Anyone', 'owbn-territory-manager'),
        'country'        => __('Country', 'owbn-territory-manager'),
        'region'         => __('Region', 'owbn-territory-manager'),
        'location'       => __('Location', 'owbn-territory-manager'),
        'detail'         => __('Detail', 'owbn-territory-manager'),
        'claimedBy'      => __('Claimed by', 'owbn-territory-manager'),
        'updated'        => __('Last updated', 'owbn-territory-manager'),
        'approvalDetail' => __('Approval details', 'owbn-territory-manager'),
        'titleAsc'       => __('Territory (A–Z)', 'owbn-territory-manager'),
        'titleDesc'      => __('Territory (Z–A)', 'owbn-territory-manager'),
        'claimantAsc'    => __('Claimed by (A–Z)', 'owbn-territory-manager'),
        'claimantDesc'   => __('Claimed by (Z–A)', 'owbn-territory-manager'),
        'copyLink'       => __('Copy link to this territory', 'owbn-territory-manager'),
        'copied'         => __('Link copied', 'owbn-territory-manager'),
    ];

    $uid = 'owbn-tm-' . wp_unique_id();

    ob_start();
    ?>
    <div class="owbn-tm-directory" data-endpoint="<?php echo esc_url(rest_url('owbn-tm/v1/directory')); ?>" data-per-page="<?php echo esc_attr($per_page); ?>" data-strings="<?php echo esc_attr(wp_json_encode($strings)); ?>">
        <div class="owbn-tm-controls" role="search">
            <div class="owbn-tm-field owbn-tm-field--search">
                <label for="<?php echo esc_attr($uid); ?>-search"><?php esc_html_e('Search', 'owbn-territory-manager'); ?></label>
                <input type="search" id="<?php echo esc_attr($uid); ?>-search" class="owbn-tm-search" placeholder="<?php esc_attr_e('A place or who holds it', 'owbn-territory-manager'); ?>" autocomplete="off">
            </div>
            <div class="owbn-tm-field">
                <label for="<?php echo esc_attr($uid); ?>-country"><?php esc_html_e('Country', 'owbn-territory-manager'); ?></label>
                <select id="<?php echo esc_attr($uid); ?>-country" class="owbn-tm-country"></select>
            </div>
            <div class="owbn-tm-field">
                <label for="<?php echo esc_attr($uid); ?>-region"><?php esc_html_e('Region', 'owbn-territory-manager'); ?></label>
                <select id="<?php echo esc_attr($uid); ?>-region" class="owbn-tm-region"></select>
            </div>
            <div class="owbn-tm-field">
                <label for="<?php echo esc_attr($uid); ?>-claimant"><?php esc_html_e('Claimed by', 'owbn-territory-manager'); ?></label>
                <select id="<?php echo esc_attr($uid); ?>-claimant" class="owbn-tm-claimant"></select>
            </div>
            <div class="owbn-tm-field owbn-tm-field--sort">
                <label for="<?php echo esc_attr($uid); ?>-sort"><?php esc_html_e('Sort by', 'owbn-territory-manager'); ?></label>
                <select id="<?php echo esc_attr($uid); ?>-sort" class="owbn-tm-sort-select"></select>
            </div>
            <button type="button" class="owbn-tm-clear owbn-tm-button" hidden><?php esc_html_e('Clear filters', 'owbn-territory-manager'); ?></button>
        </div>

        <p class="owbn-tm-status" role="status" aria-live="polite"><?php esc_html_e('Loading territories…', 'owbn-territory-manager'); ?></p>

        <div class="owbn-tm-list" hidden>
            <table class="owbn-tm-table">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="ascending"><button type="button" class="owbn-tm-sort" data-sort="title"><?php esc_html_e('Territory', 'owbn-territory-manager'); ?></button></th>
                        <th scope="col"><button type="button" class="owbn-tm-sort" data-sort="claimant"><?php esc_html_e('Claimed by', 'owbn-territory-manager'); ?></button></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>

            <nav class="owbn-tm-pager" aria-label="<?php esc_attr_e('Territory pages', 'owbn-territory-manager'); ?>">
                <button type="button" class="owbn-tm-prev owbn-tm-button">&laquo; <?php esc_html_e('Previous', 'owbn-territory-manager'); ?></button>
                <span class="owbn-tm-page"></span>
                <button type="button" class="owbn-tm-next owbn-tm-button"><?php esc_html_e('Next', 'owbn-territory-manager'); ?> &raquo;</button>
            </nav>
        </div>

        <noscript><p><?php esc_html_e('This directory needs JavaScript.', 'owbn-territory-manager'); ?></p></noscript>

        <div class="owbn-tm-modal" hidden>
            <div class="owbn-tm-modal__backdrop"></div>
            <div class="owbn-tm-modal__panel" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr($uid); ?>-title" tabindex="-1">
                <button type="button" class="owbn-tm-modal__close" aria-label="<?php esc_attr_e('Close', 'owbn-territory-manager'); ?>">&times;</button>
                <h3 class="owbn-tm-modal__title" id="<?php echo esc_attr($uid); ?>-title"></h3>
                <div class="owbn-tm-modal__body"></div>
            </div>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
