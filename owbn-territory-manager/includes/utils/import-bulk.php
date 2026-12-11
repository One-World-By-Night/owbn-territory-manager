<?php
defined('ABSPATH') || exit;
function owbn_tm_map_country_to_iso(string $country): array
{
    $country = trim($country);

    if (empty($country)) {
        return [];
    }

    $direct_map = [
        'Worldwide'      => ['WW'],
        'World'          => ['WW'],
        'Global'         => ['WW'],

        // Fictional/supernatural locations
        'Aetherial Realm' => ['ZZ'],
        'Asia'            => ['ZZ'],
        'Bistritz'        => ['ZZ'],
        'Colonia'         => ['ZZ'],
        'Dreaming'        => ['ZZ'],
        'Lemuria'         => ['ZZ'],
        'Shadowlands'     => ['ZZ'],
        'Southeast Asia'  => ['ZZ'],
        'Stygia'          => ['ZZ'],
        'Umbra'           => ['ZZ'],
        'VM'              => ['ZZ'],

        // US
        'Florida'         => ['US'],
        'Palisades-Kepler State Park' => ['US'],
        'US'              => ['US'],
        'USA'             => ['US'],
        'United States'   => ['US'],
        'U.S.A.'          => ['US'],

        // UK
        'England'         => ['GB'],
        'Scotland'        => ['GB'],
        'UK'              => ['GB'],
        'United Kingdom'  => ['GB'],
        'Wales'           => ['GB'],

        // Standard names
        'Afghanistan'          => ['AF'],
        'Argentina'            => ['AR'],
        'Australia'            => ['AU'],
        'Austria'              => ['AT'],
        'Brazil'               => ['BR'],
        'Canada'               => ['CA'],
        'Cayman Islands'       => ['KY'],
        'Chile'                => ['CL'],
        'China'                => ['CN'],
        'Colombia'             => ['CO'],
        'Commonwealth of The Bahamas (a.k.a. the Bahamas)' => ['BS'],
        'Croatia'              => ['HR'],
        'Cuba'                 => ['CU'],
        'Czech Republic'       => ['CZ'],
        'Denmark'              => ['DK'],
        'Dominican Republic'   => ['DO'],
        'Ecuador'              => ['EC'],
        'Egypt'                => ['EG'],
        'Finland'              => ['FI'],
        'France'               => ['FR'],
        'Germany'              => ['DE'],
        'Greece'               => ['GR'],
        'Haiti'                => ['HT'],
        'Hungary'              => ['HU'],
        'India'                => ['IN'],
        'Indonesia'            => ['ID'],
        'Iran'                 => ['IR'],
        'Iraq'                 => ['IQ'],
        'Ireland'              => ['IE'],
        'Israel'               => ['IL'],
        'Italy'                => ['IT'],
        'Jamaica'              => ['JM'],
        'Japan'                => ['JP'],
        'Kazakhstan'           => ['KZ'],
        'Lebanon'              => ['LB'],
        'Lithuania'            => ['LT'],
        'Macedonia'            => ['MK'],
        'Mexico'               => ['MX'],
        'Mongolia'             => ['MN'],
        'Morocco'              => ['MA'],
        'Netherlands'          => ['NL'],
        'Nigeria'              => ['NG'],
        'North Korea'          => ['KP'],
        'Norway'               => ['NO'],
        'Oman'                 => ['OM'],
        'Pakistan'             => ['PK'],
        'Panama'               => ['PA'],
        'Paraguay'             => ['PY'],
        'Peru'                 => ['PE'],
        'Philippines'          => ['PH'],
        'Poland'               => ['PL'],
        'Portugal'             => ['PT'],
        'Romania'              => ['RO'],
        'Russia'               => ['RU'],
        'Saudi Arabia'         => ['SA'],
        'Singapore'            => ['SG'],
        'South Africa'         => ['ZA'],
        'South Korea'          => ['KR'],
        'Spain'                => ['ES'],
        'Sri Lanka'            => ['LK'],
        'Sweden'               => ['SE'],
        'Switzerland'          => ['CH'],
        'Syria'                => ['SY'],
        'Taiwan'               => ['TW'],
        'The Bahamas'          => ['BS'],
        'The Bermudas or Somers Isles' => ['BM'],
        'Tunisia'              => ['TN'],
        'Turk and Calicos Islands' => ['TC'],
        'Turkey'               => ['TR'],
        'Uganda'               => ['UG'],
        'Ukraine'              => ['UA'],
        'United Arab Emirates' => ['AE'],
        'Uruguay'              => ['UY'],
        'Vatican City'         => ['VA'],
    ];

    if (isset($direct_map[$country])) {
        return $direct_map[$country];
    }

    // Border territories: "X & Y Border"
    if (preg_match('/^(.+?)\s*[&]\s*(.+?)\s+Border$/i', $country, $matches)) {
        $codes = [];
        $codes = array_merge($codes, owbn_tm_map_country_to_iso(trim($matches[1])));
        $codes = array_merge($codes, owbn_tm_map_country_to_iso(trim($matches[2])));
        return array_unique($codes);
    }

    $contains_map = [
        'Canada'   => ['CA'],
        'France'   => ['FR'],
        'Jamaica'  => ['JM'],
        'Arizona'  => ['US'],
        'Iowa'     => ['US'],
        'Lemuria'  => ['ZZ'],
    ];

    foreach ($contains_map as $needle => $codes) {
        if (stripos($country, $needle) !== false) {
            return $codes;
        }
    }

    $countries = owbn_tm_get_country_list();
    $country_lower = strtolower($country);

    foreach ($countries as $code => $name) {
        if (strtolower($name) === $country_lower) {
            return [$code];
        }
    }

    return [get_option('owbn_tm_import_unknown_country', 'ZZ')];
}

function owbn_tm_extract_row_fields(array $row): array {
    $country     = $row['country'] ?? $row['Country'] ?? '';
    $region      = $row['region'] ?? $row['Region'] ?? '';
    $location    = $row['location'] ?? $row['Location'] ?? '';
    $detail      = $row['detail'] ?? $row['Detail'] ?? '';
    $description = $row['description'] ?? $row['Description'] ?? '';
    $owner       = $row['owner'] ?? $row['Owner'] ?? '';
    $slug        = $row['slug'] ?? $row['Slug'] ?? '';
    $update_date = $row['update_date'] ?? $row['UpdateDate'] ?? '';
    $update_user = $row['update_user'] ?? $row['UpdateUser'] ?? '';

    // Drupal export field names
    if (empty($region) && isset($row['State/Province'])) {
        $region = $row['State/Province'];
    }
    if (empty($location) && isset($row['County'])) {
        $location = $row['County'];
    }
    if (empty($detail) && isset($row['City'])) {
        $detail = $row['City'];
    }
    if (empty($description) && isset($row['Notes'])) {
        $description = $row['Notes'];
    }
    if (empty($owner) && isset($row['Controlled By'])) {
        $owner = $row['Controlled By'];
    }
    if (empty($update_date) && isset($row['Last Updated'])) {
        $update_date = $row['Last Updated'];
    }
    if (empty($update_user) && isset($row['Updated By'])) {
        $update_user = $row['Updated By'];
    }

    return [
        'country'     => trim($country),
        'region'      => trim($region),
        'location'    => trim($location),
        'detail'      => trim($detail),
        'description' => trim($description),
        'owner'       => trim($owner),
        'slug'        => trim($slug),
        'update_date' => trim($update_date),
        'update_user' => trim($update_user),
    ];
}

/**
 * Find an existing territory matching the natural key (country codes + region + location + detail).
 * Returns the post ID if found, null otherwise. If multiple match, returns the first and the caller should warn.
 */
function owbn_tm_find_existing_territory(array $country_codes, string $region, string $location, string $detail): ?int {
    $query = new WP_Query([
        'post_type'      => 'owbn_territory',
        'post_status'    => 'any',
        'posts_per_page' => 2,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'meta_query'     => [
            'relation' => 'AND',
            [ 'key' => '_owbn_tm_region',   'value' => $region,   'compare' => '=' ],
            [ 'key' => '_owbn_tm_location', 'value' => $location, 'compare' => '=' ],
            [ 'key' => '_owbn_tm_detail',   'value' => $detail,   'compare' => '=' ],
        ],
    ]);

    if (empty($query->posts)) {
        return null;
    }

    // Country codes are stored as a serialized array — meta_query can't compare arrays reliably,
    // so we filter the candidates in PHP.
    sort($country_codes);
    foreach ($query->posts as $post_id) {
        $stored = get_post_meta($post_id, '_owbn_tm_countries', true) ?: [];
        if (!is_array($stored)) {
            continue;
        }
        sort($stored);
        if ($stored === $country_codes) {
            return (int) $post_id;
        }
    }

    return null;
}

function owbn_tm_process_import(string $file_path, string $original_name, bool $dry_run = false, string $slug_mode = 'merge'): array {
    $slug_mode = in_array($slug_mode, ['merge', 'replace'], true) ? $slug_mode : 'merge';

    $results = [
        'total'    => 0,
        'imported' => 0,
        'updated'  => 0,
        'skipped'  => 0,
        'errors'   => [],
        'warnings' => [],
        'dry_run'  => $dry_run,
    ];

    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

    if (!in_array($ext, ['csv', 'json'], true)) {
        $results['errors'][] = sprintf(
            __('Unsupported file type: %s. Use CSV or JSON.', 'owbn-territory-manager'),
            $ext ?: 'unknown'
        );
        return $results;
    }

    $rows = ($ext === 'json')
        ? owbn_tm_parse_json($file_path)
        : owbn_tm_parse_csv($file_path);

    if (empty($rows)) {
        $results['errors'][] = __('No data found in file.', 'owbn-territory-manager');
        return $results;
    }

    $results['total'] = count($rows);

    foreach ($rows as $index => $row) {
        $row_num = $index + 1;
        $row_issues = [];

        $fields = owbn_tm_extract_row_fields($row);

        $country     = $fields['country'];
        $region      = $fields['region'];
        $location    = $fields['location'];
        $detail      = $fields['detail'];
        $description = $fields['description'];
        $owner       = $fields['owner'];
        $slug        = $fields['slug'];
        $update_date = $fields['update_date'];
        $update_user = $fields['update_user'];

        if (empty($country) && empty($region) && empty($location)) {
            $results['skipped']++;
            $results['warnings'][] = sprintf(
                __('Row %d: Skipped - no country, region, or location data', 'owbn-territory-manager'),
                $row_num
            );
            continue;
        }

        if (empty($country)) {
            $country_codes = [get_option('owbn_tm_import_default_country', 'US')];
        } else {
            $country_codes = owbn_tm_map_country_to_iso($country);

            if ($country_codes === ['ZZ']) {
                $row_issues[] = sprintf(
                    __('Unknown country "%s" mapped to Custom/Other (ZZ)', 'owbn-territory-manager'),
                    $country
                );
            }
        }

        // ZZ: preserve original country name in title
        if ($country_codes === ['ZZ'] && !empty($country)) {
            $title = $country;
        } else {
            $title = owbn_tm_format_countries($country_codes);
        }

        if (!empty($region)) {
            $title .= ' - ' . $region;
        }
        if (!empty($location)) {
            $title .= ', ' . $location;
        }
        if (!empty($detail)) {
            $title .= ' - ' . $detail;
        }
        if (empty($title)) {
            $title = "Territory Row {$row_num}";
        }

        $slugs = [];
        if (!empty($slug)) {
            $slugs = array_filter(array_map('trim', explode(',', $slug)));
        }

        // Auto-populate UpdateDate/UpdateUser when blank.
        if (empty($update_date)) {
            $update_date = current_time('Y-m-d');
        }
        if (empty($update_user)) {
            $current_user = wp_get_current_user();
            $update_user  = $current_user->display_name ?: $current_user->user_login;
        }

        if (!empty($row_issues)) {
            $results['warnings'][] = sprintf(
                __('Row %d: %s', 'owbn-territory-manager'),
                $row_num,
                implode('; ', $row_issues)
            );
        }

        $existing_id = owbn_tm_find_existing_territory($country_codes, $region, $location, $detail);

        if ($dry_run) {
            if ($existing_id) {
                $results['updated']++;
            } else {
                $results['imported']++;
            }
            continue;
        }

        if ($existing_id) {
            $update_result = wp_update_post([
                'ID'           => $existing_id,
                'post_title'   => sanitize_text_field($title),
                'post_content' => wp_kses_post($description),
            ], true);

            if (is_wp_error($update_result)) {
                $results['errors'][] = sprintf(
                    __('Row %d: Failed to update post %d - %s', 'owbn-territory-manager'),
                    $row_num,
                    $existing_id,
                    $update_result->get_error_message()
                );
                continue;
            }

            $post_id = $existing_id;

            // Slug merge/replace
            if ($slug_mode === 'merge') {
                $existing_slugs = get_post_meta($post_id, '_owbn_tm_slug', true) ?: [];
                if (!is_array($existing_slugs)) {
                    $existing_slugs = [];
                }
                $slugs = array_values(array_unique(array_merge($existing_slugs, $slugs)));
            }

            $is_update = true;
        } else {
            $post_id = wp_insert_post([
                'post_type'    => 'owbn_territory',
                'post_status'  => 'publish',
                'post_title'   => sanitize_text_field($title),
                'post_content' => wp_kses_post($description),
            ], true);

            if (is_wp_error($post_id)) {
                $results['errors'][] = sprintf(
                    __('Row %d: Failed to create post - %s', 'owbn-territory-manager'),
                    $row_num,
                    $post_id->get_error_message()
                );
                continue;
            }

            $is_update = false;
        }

        $history_before = $is_update ? owbn_tm_history_snapshot($post_id) : null;

        update_post_meta($post_id, '_owbn_tm_countries', $country_codes);
        update_post_meta($post_id, '_owbn_tm_region', sanitize_text_field($region));
        update_post_meta($post_id, '_owbn_tm_location', sanitize_text_field($location));
        update_post_meta($post_id, '_owbn_tm_detail', sanitize_text_field($detail));
        update_post_meta($post_id, '_owbn_tm_owner', sanitize_text_field($owner));
        update_post_meta($post_id, '_owbn_tm_slug', $slugs);
        update_post_meta($post_id, '_owbn_tm_update_date', sanitize_text_field($update_date));
        update_post_meta($post_id, '_owbn_tm_update_user', sanitize_text_field($update_user));

        if (null !== $history_before) {
            owbn_tm_record_history($post_id, $history_before);
        }

        if ($is_update) {
            $results['updated']++;
        } else {
            $results['imported']++;
        }
    }

    return $results;
}

/** Expects {"nodes":[{"node":{...}}]} Drupal export format. */
function owbn_tm_parse_json(string $file_path): array {
    $rows = [];

    $content = file_get_contents($file_path);
    if ($content === false) {
        return $rows;
    }

    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

    $data = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        return $rows;
    }
    if (isset($data['nodes']) && is_array($data['nodes'])) {
        foreach ($data['nodes'] as $item) {
            if (isset($item['node']) && is_array($item['node'])) {
                $rows[] = $item['node'];
            }
        }
    }

    return $rows;
}

function owbn_tm_parse_csv(string $file_path): array {
    $rows = [];

    $content = file_get_contents($file_path);
    if ($content === false) {
        return $rows;
    }

    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $content = str_replace("\r\n", "\n", $content);
    $content = str_replace("\r", "\n", $content);
    $temp = tmpfile();
    if ($temp === false) {
        return $rows;
    }

    fwrite($temp, $content);
    rewind($temp);

    $headers = fgetcsv($temp);
    if (!$headers) {
        fclose($temp);
        return $rows;
    }

    $headers = array_map('trim', $headers);

    while (($data = fgetcsv($temp)) !== false) {
        if (count($data) === count($headers)) {
            $rows[] = array_combine($headers, $data);
        }
    }

    fclose($temp);
    return $rows;
}

function owbn_tm_render_import_page() {
    if (!current_user_can('owbn_tm_manage')) {
        return;
    }
    $results = null;

    if (isset($_POST['owbn_tm_import']) && check_admin_referer('owbn_tm_import_nonce')) {
        if (!empty($_FILES['import_file']['tmp_name']) && !empty($_FILES['import_file']['name'])) {
            $dry_run = isset($_POST['dry_run']);
            $slug_mode = isset($_POST['slug_mode']) && $_POST['slug_mode'] === 'replace' ? 'replace' : 'merge';
            $original_name = sanitize_file_name($_FILES['import_file']['name']);
            $results = owbn_tm_process_import($_FILES['import_file']['tmp_name'], $original_name, $dry_run, $slug_mode);
        }
    }

?>
    <div class="wrap">
        <h1><?php esc_html_e('Import / Export Territories', 'owbn-territory-manager'); ?></h1>

        <?php if ($results) : ?>
            <?php
            $has_errors   = !empty($results['errors']);
            $has_warnings = !empty($results['warnings']);
            $notice_class = $has_errors ? 'error' : ($has_warnings ? 'warning' : 'success');
            ?>
            <div class="notice notice-<?php echo $notice_class; ?>">
                <p>
                    <?php if ($results['dry_run']) : ?>
                        <strong><?php esc_html_e('Dry Run Results:', 'owbn-territory-manager'); ?></strong><br>
                    <?php else : ?>
                        <strong><?php esc_html_e('Import Complete:', 'owbn-territory-manager'); ?></strong><br>
                    <?php endif; ?>
                    <?php printf(
                        esc_html__('Total: %d | Created: %d | Updated: %d | Skipped: %d | Errors: %d | Warnings: %d', 'owbn-territory-manager'),
                        $results['total'],
                        $results['imported'],
                        $results['updated'] ?? 0,
                        $results['skipped'],
                        count($results['errors']),
                        count($results['warnings'])
                    ); ?>
                </p>
            </div>

            <?php if ($has_errors) : ?>
                <div class="notice notice-error">
                    <details open>
                        <summary><strong><?php esc_html_e('Errors (import failed for these rows)', 'owbn-territory-manager'); ?></strong></summary>
                        <ul style="margin-left:20px;">
                            <?php foreach ($results['errors'] as $error) : ?>
                                <li><?php echo esc_html($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                </div>
            <?php endif; ?>

            <?php if ($has_warnings) : ?>
                <div class="notice notice-warning">
                    <details>
                        <summary><strong><?php esc_html_e('Warnings (imported with issues)', 'owbn-territory-manager'); ?></strong></summary>
                        <ul style="margin-left:20px;">
                            <?php foreach ($results['warnings'] as $warning) : ?>
                                <li><?php echo esc_html($warning); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('owbn_tm_import_nonce'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="import_file"><?php esc_html_e('File', 'owbn-territory-manager'); ?></label>
                    </th>
                    <td>
                        <input type="file" name="import_file" id="import_file" accept=".csv,.json" required />
                        <p class="description">
                            <?php esc_html_e('CSV columns: Country, Region, Location, Detail, Description, Owner, Slug, UpdateDate, UpdateUser', 'owbn-territory-manager'); ?><br>
                            <?php esc_html_e('JSON format: {"nodes":[{"node":{...}}]} with Drupal export fields', 'owbn-territory-manager'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Slug behavior on update', 'owbn-territory-manager'); ?></th>
                    <td>
                        <label style="display:block;margin-bottom:4px;">
                            <input type="radio" name="slug_mode" value="merge" checked />
                            <?php esc_html_e('Merge slugs with existing (default)', 'owbn-territory-manager'); ?>
                        </label>
                        <label style="display:block;">
                            <input type="radio" name="slug_mode" value="replace" />
                            <?php esc_html_e('Replace slugs entirely', 'owbn-territory-manager'); ?>
                        </label>
                        <p class="description">
                            <?php esc_html_e('When a row matches an existing territory (same country, region, location, detail), this controls how slugs are handled. Only applies to updates, not new rows.', 'owbn-territory-manager'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Options', 'owbn-territory-manager'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="dry_run" value="1" checked />
                            <?php esc_html_e('Dry run (validate without importing)', 'owbn-territory-manager'); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" name="owbn_tm_import" class="button button-primary">
                    <?php esc_html_e('Import Territories', 'owbn-territory-manager'); ?>
                </button>
            </p>
        </form>

        <hr>

        <h2><?php esc_html_e('Expected Formats', 'owbn-territory-manager'); ?></h2>

        <h3><?php esc_html_e('CSV Format', 'owbn-territory-manager'); ?></h3>
        <table class="widefat" style="max-width:900px;">
            <thead>
                <tr>
                    <th>Country</th>
                    <th>Region</th>
                    <th>Location</th>
                    <th>Detail</th>
                    <th>Description</th>
                    <th>Owner</th>
                    <th>Slug</th>
                    <th>UpdateDate</th>
                    <th>UpdateUser</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>USA</td>
                    <td>Wisconsin</td>
                    <td>Wood County</td>
                    <td></td>
                    <td>Shared territory...</td>
                    <td>Green Bay, WI</td>
                    <td>green-bay-wi</td>
                    <td>2024-01-15</td>
                    <td>admin</td>
                </tr>
            </tbody>
        </table>

        <h3><?php esc_html_e('JSON Format (Drupal Export)', 'owbn-territory-manager'); ?></h3>
        <table class="widefat" style="max-width:600px;">
            <thead>
                <tr>
                    <th><?php esc_html_e('JSON Field', 'owbn-territory-manager'); ?></th>
                    <th><?php esc_html_e('Maps To', 'owbn-territory-manager'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Country</td>
                    <td>Country</td>
                </tr>
                <tr>
                    <td>State/Province</td>
                    <td>Region</td>
                </tr>
                <tr>
                    <td>County</td>
                    <td>Location</td>
                </tr>
                <tr>
                    <td>City</td>
                    <td>Detail</td>
                </tr>
                <tr>
                    <td>Notes</td>
                    <td>Description</td>
                </tr>
                <tr>
                    <td>Controlled By</td>
                    <td>Owner</td>
                </tr>
                <tr>
                    <td>Last Updated</td>
                    <td>UpdateDate</td>
                </tr>
                <tr>
                    <td>Updated By</td>
                    <td>UpdateUser</td>
                </tr>
            </tbody>
        </table>

        <hr>

        <h2><?php esc_html_e('Export Territories', 'owbn-territory-manager'); ?></h2>

        <form method="post">
            <?php wp_nonce_field('owbn_tm_export_nonce'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="export_slugs"><?php esc_html_e('Filter by Slug(s)', 'owbn-territory-manager'); ?></label>
                    </th>
                    <td>
                        <input type="text" name="export_slugs" id="export_slugs" class="regular-text"
                            placeholder="coordinator/**,chronicle/mckn" />
                        <p class="description">
                            <?php esc_html_e('Comma-separated slugs. Use /** for wildcards (e.g. coordinator/**). Leave empty and click Export All for everything.', 'owbn-territory-manager'); ?>
                        </p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" name="owbn_tm_export_all" class="button button-primary">
                    <?php esc_html_e('Export All', 'owbn-territory-manager'); ?>
                </button>
                <button type="submit" name="owbn_tm_export_slugs" class="button button-secondary">
                    <?php esc_html_e('Export Slug(s)', 'owbn-territory-manager'); ?>
                </button>
            </p>
        </form>
    </div>
<?php
}

/**
 * Handle CSV export via admin_init (before headers are sent).
 */
add_action('admin_init', 'owbn_tm_handle_export');
function owbn_tm_handle_export() {
    if (!isset($_POST['owbn_tm_export_all']) && !isset($_POST['owbn_tm_export_slugs'])) {
        return;
    }
    if (!check_admin_referer('owbn_tm_export_nonce')) {
        return;
    }
    if (!current_user_can('owbn_tm_manage')) {
        return;
    }

    $filter_slugs = [];
    if (isset($_POST['owbn_tm_export_slugs'])) {
        $raw = sanitize_text_field(wp_unslash($_POST['export_slugs'] ?? ''));
        $filter_slugs = array_filter(array_map('trim', explode(',', $raw)));
        if (empty($filter_slugs)) {
            return; // No slugs entered with slug button
        }
    }

    owbn_tm_stream_export_csv($filter_slugs);
}

/**
 * Sends the territories as a CSV download, all of them or only those linked to the given slugs, and ends the request.
 * The caller checks who may export.
 *
 * @param string[] $filter_slugs Slugs to keep (a trailing /** matches a whole type); empty keeps every territory.
 */
function owbn_tm_stream_export_csv(array $filter_slugs = []): void {
    $args = [
        'post_type'      => 'owbn_territory',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ];

    $posts = get_posts($args);

    $countries_list = owbn_tm_get_country_list();

    $rows = [];
    foreach ($posts as $post) {
        $country_codes = get_post_meta($post->ID, '_owbn_tm_countries', true) ?: [];
        $region        = get_post_meta($post->ID, '_owbn_tm_region', true) ?: '';
        $location      = get_post_meta($post->ID, '_owbn_tm_location', true) ?: '';
        $detail        = get_post_meta($post->ID, '_owbn_tm_detail', true) ?: '';
        $description   = $post->post_content;
        $owner         = get_post_meta($post->ID, '_owbn_tm_owner', true) ?: '';
        $slugs         = get_post_meta($post->ID, '_owbn_tm_slug', true) ?: [];
        $update_date   = get_post_meta($post->ID, '_owbn_tm_update_date', true) ?: '';
        $update_user   = get_post_meta($post->ID, '_owbn_tm_update_user', true) ?: '';

        if (!is_array($slugs)) $slugs = [];
        $slug_str = implode(',', $slugs);

        // Filter by slugs if specified (supports wildcards like coordinator/**)
        if (!empty($filter_slugs)) {
            $matched = false;
            foreach ($filter_slugs as $fs) {
                foreach ($slugs as $s) {
                    if ($s === $fs) {
                        $matched = true;
                        break 2;
                    }
                    // Wildcard: coordinator/** matches coordinator/assamite, etc.
                    if (str_ends_with($fs, '/**')) {
                        $prefix = substr($fs, 0, -2); // "coordinator/"
                        if (strpos($s, $prefix) === 0) {
                            $matched = true;
                            break 2;
                        }
                    }
                }
            }
            if (!$matched) continue;
        }

        // Resolve country codes to names
        $country_names = [];
        foreach ($country_codes as $code) {
            $country_names[] = $countries_list[$code] ?? $code;
        }
        $country = implode(', ', $country_names);

        $rows[] = [
            'Country'    => $country,
            'Region'     => $region,
            'Location'   => $location,
            'Detail'     => $detail,
            'Description'=> wp_strip_all_tags($description),
            'Owner'      => $owner,
            'Slug'       => $slug_str,
            'UpdateDate' => $update_date,
            'UpdateUser' => $update_user,
        ];
    }

    // Generate CSV with all fields quoted
    $filename = 'territories-export-' . gmdate('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // BOM for Excel UTF-8
    fwrite($output, "\xEF\xBB\xBF");

    // Header row
    $headers = ['Country', 'Region', 'Location', 'Detail', 'Description', 'Owner', 'Slug', 'UpdateDate', 'UpdateUser'];
    owbn_tm_fputcsv_quoted($output, $headers);

    foreach ($rows as $row) {
        owbn_tm_fputcsv_quoted($output, array_values($row));
    }

    fclose($output);
    exit;
}

/**
 * Write a CSV row with all fields quoted.
 */
function owbn_tm_fputcsv_quoted($handle, array $fields) {
    $line = implode(',', array_map(function ($field) {
        $escaped = str_replace('"', '""', $field);
        return '"' . $escaped . '"';
    }, $fields));
    fwrite($handle, $line . "\n");
}
