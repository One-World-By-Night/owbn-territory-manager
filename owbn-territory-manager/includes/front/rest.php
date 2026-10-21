<?php
defined('ABSPATH') || exit;

add_action('rest_api_init', 'owbn_tm_register_directory_routes');

function owbn_tm_register_directory_routes() {
    register_rest_route('owbn-tm/v1', '/directory', [
        'methods'             => 'GET',
        'callback'            => 'owbn_tm_rest_directory',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('owbn-tm/v1', '/directory/(?P<id>\d+)', [
        'methods'             => 'GET',
        'callback'            => 'owbn_tm_rest_directory_detail',
        'permission_callback' => '__return_true',
    ]);
}

/** A response that a server-side page cache never stores, so an edit shows at once. */
function owbn_tm_directory_response($data): WP_REST_Response {
    $response = new WP_REST_Response($data);
    $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    return $response;
}

function owbn_tm_rest_directory(): WP_REST_Response {
    return owbn_tm_directory_response(owbn_tm_directory_payload());
}

/** @return WP_REST_Response|WP_Error */
function owbn_tm_rest_directory_detail(WP_REST_Request $request) {
    $post = get_post((int) $request['id']);

    if (!$post || !owbn_tm_is_public($post)) {
        return new WP_Error('owbn_tm_not_found', __('Territory not found.', 'owbn-territory-manager'), ['status' => 404]);
    }

    return owbn_tm_directory_response(owbn_tm_directory_detail($post));
}
