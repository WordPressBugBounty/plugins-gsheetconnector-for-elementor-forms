<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Elementor Feed Edit Page
 */
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals
$gsc_elementor_integration = new GSC_Elementor_Integration();

// -----------------------------------------------------------------------------
// Request vars
// -----------------------------------------------------------------------------
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page parameters for routing only.
$feed_id = isset($_GET['feed_id']) ? absint(wp_unslash($_GET['feed_id'])) : 0;
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page parameters for routing only.
$form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0;
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page parameters for routing only.
$met_form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0;

// -----------------------------------------------------------------------------
// Safe defaults for variables used later
// -----------------------------------------------------------------------------
$class                       = isset($class) ? $class : '';
$success_message             = isset($success_message) ? $success_message : '';
$saved_header                = isset($saved_header) && is_array($saved_header) ? $saved_header : array();
$saved_header_names          = isset($saved_header_names) && is_array($saved_header_names) ? $saved_header_names : array();
$saved_headers_metfrom       = isset($saved_headers_metfrom) && is_array($saved_headers_metfrom) ? $saved_headers_metfrom : array();
$sheet_header_names_metfrom  = isset($sheet_header_names_metfrom) && is_array($sheet_header_names_metfrom) ? $sheet_header_names_metfrom : array();
$fields_feed                 = isset($fields_feed) && is_array($fields_feed) ? $fields_feed : array();

// -----------------------------------------------------------------------------
// Get saved feed data
// -----------------------------------------------------------------------------
$feed_data = get_post_meta($feed_id, 'gscele_form_feeds', true);
// $feed_data = is_array($feed_data) ? $feed_data : array();



$sheet_name = isset($feed_data['sheet-name']) ? esc_attr($feed_data['sheet-name']) : '';
$sheet_id   = isset($feed_data['sheet-id']) ? esc_attr($feed_data['sheet-id']) : '';
$tab_name   = isset($feed_data['sheet-tab-name']) ? esc_attr($feed_data['sheet-tab-name']) : '';
$tab_id     = isset($feed_data['tab-id']) ? esc_attr($feed_data['tab-id']) : '';

// -----------------------------------------------------------------------------
// Sync date range for Elementor submissions
// -----------------------------------------------------------------------------
global $wpdb;

if ($form_id) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $from_date = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT MIN(`created_at`) FROM {$wpdb->prefix}e_submissions WHERE `post_id` = %d",
            $form_id
        )
    );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $to_date = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT MAX(`created_at`) FROM {$wpdb->prefix}e_submissions WHERE `post_id` = %d",
            $form_id
        )
    );
} else {
    $from_date = current_time('Y-m-d');
    $to_date   = current_time('Y-m-d');
}
$from_date = $from_date
? gmdate('Y-m-d', strtotime($from_date))
: current_time('Y-m-d');

$to_date = $to_date
? gmdate('Y-m-d', strtotime($to_date))
: current_time('Y-m-d');



// -----------------------------------------------------------------------------
// Get current feed meta row
// -----------------------------------------------------------------------------
global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$feed_row = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->postmeta} WHERE meta_id = %d",
        $feed_id
    )
);

// Safe defaults
$feed_name  = '';
$page_name  = '';
$form_title = 'Unnamed Form';
$element_id = '';

// -----------------------------------------------------------------------------
// Feed Name
// -----------------------------------------------------------------------------
if ($feed_row) {
    $feed_name = $feed_row->meta_key;
}

// -----------------------------------------------------------------------------
// Feed Data
// Old users  : meta_value = 'gscele_form_feeds'
// New users  : meta_value = serialized array
// -----------------------------------------------------------------------------
$feed_data = get_post_meta($form_id, $feed_name, true);

if (is_array($feed_data) && isset($feed_data['element_id'])) {
    $element_id = $feed_data['element_id'];
}

// -----------------------------------------------------------------------------
// Page Name
// -----------------------------------------------------------------------------
if ($form_id) {

    $form_post = get_post($form_id);

    if ($form_post) {
        $page_name = $form_post->post_title;
    }
}

// -----------------------------------------------------------------------------
// Form Name
// Handle BOTH old + new users
// -----------------------------------------------------------------------------
$elementor_data = get_post_meta($form_id, '_elementor_data', true);

if ($elementor_data) {

    $data = is_array($elementor_data)
    ? $elementor_data
    : json_decode($elementor_data, true);

    if (is_array($data)) {

        /**
         * Find form name recursively
         */
        function gsc_find_form_name_by_element_id($elements, $saved_element_id = '')
        {

            foreach ($elements as $element) {

                if (!is_array($element)) {
                    continue;
                }

                /*
                 * Recognise BOTH form representations Elementor can persist:
                 *
                 *  - Classic Elementor Pro Form widget:
                 *      elType 'widget' + widgetType 'form',
                 *      name in settings['form_name'] (plain string)
                 *
                 *  - Elementor 4 atomic form (<form data-element_type="e-form">):
                 *      elType 'e-form' (NO widgetType key),
                 *      name in settings['form-name'] as a transformable prop
                 *      [ '$$type' => 'string', 'value' => '...' ]
                 *
                 * This mirrors the detection already used by the Form Feeds
                 * dropdown (gscelef_form_node_info / get_form_by_element_id) so
                 * the edit page resolves the same name.
                 */
                $gsc_el_type     = isset($element['elType']) ? $element['elType'] : '';
                $gsc_widget_type = isset($element['widgetType']) ? $element['widgetType'] : '';

                $gsc_is_classic_form = ('form' === $gsc_widget_type);
                $gsc_is_atomic_form  = ('e-form' === $gsc_el_type || 'e-form' === $gsc_widget_type);

                if ($gsc_is_classic_form || $gsc_is_atomic_form) {

                    $current_element_id = isset($element['id'])
                    ? $element['id']
                    : '';

                    // NEW USERS: match the saved Elementor element id.
                    // OLD USERS (no saved id): first form found (unchanged).
                    if (empty($saved_element_id) || $saved_element_id === $current_element_id) {

                        if ($gsc_is_atomic_form) {

                            $gsc_atomic_name = isset($element['settings']['form-name'])
                            ? $element['settings']['form-name']
                            : '';

                            if (is_array($gsc_atomic_name)) {
                                $gsc_atomic_name = isset($gsc_atomic_name['value'])
                                ? $gsc_atomic_name['value']
                                : '';
                            }

                            $gsc_atomic_name = is_string($gsc_atomic_name)
                            ? trim($gsc_atomic_name)
                            : '';

                            $gsc_form_name = ('' !== $gsc_atomic_name)
                            ? $gsc_atomic_name
                            : 'Unnamed Form';

                        } else {

                            // Classic — unchanged from the original behaviour.
                            $gsc_form_name = isset($element['settings']['form_name'])
                            ? $element['settings']['form_name']
                            : 'Unnamed Form';
                        }

                        return array(
                            'form_name'  => $gsc_form_name,
                            'element_id' => $current_element_id,
                            'is_atomic'  => $gsc_is_atomic_form,
                        );
                    }
                }

                // Recursive children
                if (
                    isset($element['elements']) &&
                    is_array($element['elements'])
                ) {

                    $result = gsc_find_form_name_by_element_id(
                        $element['elements'],
                        $saved_element_id
                    );

                    if (!empty($result)) {
                        return $result;
                    }
                }
            }

            return false;
        }

        // ---------------------------------------------------------------------
        // Get matched form
        // ---------------------------------------------------------------------
        $form_result = gsc_find_form_name_by_element_id(
            $data,
            $element_id
        );

        if (!empty($form_result['form_name'])) {

            // Display-only: prefix atomic forms so the Edit Feed page matches the
            // Form Feeds list ("Atomic Form : {name}"). Uses the is_atomic flag
            // already returned by gsc_find_form_name_by_element_id(). Classic
            // forms are shown exactly as before.
            $form_title = !empty($form_result['is_atomic'])
            ? 'Atomic Form : ' . $form_result['form_name']
            : $form_result['form_name'];

           // Show Elementor ID for new users only
            if (!empty($element_id)) {
                $form_title .= ' (' . $element_id . ')';
            }
        }
    }
}

// -----------------------------------------------------------------------------
// MetForm forms have no `_elementor_data` at all, so the block above never
// runs for them and $form_title keeps its 'Unnamed Form' default. The feed's
// form_id IS the metform-form CPT post id, so that post's own title (already
// resolved above as $page_name) is the form name - matching the "MetForm: "
// convention already used by the New Feed form-picker dropdown.
// -----------------------------------------------------------------------------
if ('Unnamed Form' === $form_title && 'metform-form' === get_post_type($form_id)) {
    $form_title = 'MetForm: ' . $page_name;
}



// -----------------------------------------------------------------------------
// Timezone
// -----------------------------------------------------------------------------
$timezone_string = get_option('timezone_string');

if (!empty($timezone_string)) {

    $display_timezone = $timezone_string;

} else {

    $offset = get_option('gmt_offset');

    $hours   = (int) $offset;
    $minutes = abs(($offset - $hours) * 60);

    $sign = ($offset < 0) ? '-' : '+';

    $display_timezone = 'UTC' . $sign . abs($hours);

    if ($minutes > 0) {
        $display_timezone .= ':' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
    }
}


// -----------------------------------------------------------------------------
// Get Saved Elementor ID
// -----------------------------------------------------------------------------
$feed_meta_data = get_post_meta($form_id, $feed_name, true);

$saved_element_id = '';

if (is_array($feed_meta_data) && !empty($feed_meta_data['element_id'])) {
    $saved_element_id = $feed_meta_data['element_id'];
}

// -----------------------------------------------------------------------------
// Fetch Elementor form data
// -----------------------------------------------------------------------------
$form_data = get_post_meta($form_id, '_elementor_data', true);

// -----------------------------------------------------------------------------
// Build Elementor field labels
// -----------------------------------------------------------------------------
$field_labels = array();
$field_labels['Entry ID'] = 'Entry ID';

if (!empty($form_data)) {
    $decoded_form_data = json_decode($form_data, true);

    if (!empty($decoded_form_data)) {
        $elements = get_specific_form_fields(
    $decoded_form_data,
    $saved_element_id
);

        if (!empty($elements) && is_array($elements)) {

            foreach ($elements as $field) {

                if (isset($field['field_label']) && !empty($field['field_label'])) {

                    $field_label = htmlspecialchars_decode(
                        wp_strip_all_tags($field['field_label'])
                    );

                    $field_labels[$field_label] = $field_label;
                } elseif (isset($field['placeholder']) && !empty($field['placeholder'])) {

                    $field_label = htmlspecialchars_decode(
                        wp_strip_all_tags($field['placeholder'])
                    );

                    $field_labels[$field_label] = $field_label;
                } elseif (isset($field['custom_id']) && !empty($field['custom_id'])) {

                    $field_label = htmlspecialchars_decode(
                        wp_strip_all_tags($field['custom_id'])
                    );

                    $field_labels[$field_label] = $field_label;
                }
            }
        }
    }
}

// -----------------------------------------------------------------------------
// Default mail tags / special fields
// -----------------------------------------------------------------------------
$default_mail_tags = array(
    'Entry Date' => 'Entry Date',
    'Post ID'    => 'Post ID',
    'User Name'  => 'User Name',
    'User IP'    => 'User IP',
    'User Agent' => 'User Agent',
    'User ID'    => 'User ID',
    'Referrer'   => 'Referrer',
    'Form Name'  => 'Form Name',
);

// Merge standard fields + special mail tags
$merged_fields = array_merge($field_labels, $default_mail_tags);

// Keep saved header order if available
$final_array = array();
if (!empty($saved_header_names)) {
    foreach ($saved_header_names as $key => $value) {
        if (isset($merged_fields[$key])) {
            $final_array[$key] = $saved_header_names[$key];
        }
    }

    foreach ($merged_fields as $key => $value) {
        if (!isset($final_array[$key])) {
            $final_array[$key] = $merged_fields[$key];
        }
    }
}

if (!empty($final_array)) {
    $merged_fields = $final_array;
}

// -----------------------------------------------------------------------------
// MetForm support - keep original logic
// -----------------------------------------------------------------------------
if (is_plugin_active('metform/metform.php')) {
    if ($form_id === $met_form_id) {
        $met_form_post_type = 'metform-form';

        if (get_post_type($form_id) === $met_form_post_type) {
            // MetForm's own reader covers forms made with the form builder (_metform_builder_document)
            // as well as older Elementor-widget forms (_elementor_data).
            $fieldDetails_feed = GsEl_Connector_Utility::get_metform_fields($met_form_id);
            $fields_feed = array();

            foreach ($fieldDetails_feed as $key => $field) {
                $widgetType_feed = $field->widgetType;
                $type_feed       = substr($widgetType_feed, 3);

                $withoutText_feed = array(
                    'radio',
                    'checkbox',
                    'select',
                    'date',
                    'time',
                    'attachment',
                    'email',
                    'poll',
                    'signature',
                    'file',
                    'file-upload',
                    'multi-select'
                );

                if ($type_feed === 'file-upload') {
                    $type_feed = 'file';
                } elseif (!in_array($type_feed, $withoutText_feed, true)) {
                    $type_feed = 'text';
                }

                $fields_feed[$key] = array(
                    'name'  => $key,
                    'type'  => $type_feed,
                    'label' => $field->mf_input_label,
                );
            }
        }
    }
}


// Build MetForm header list
$gsc_elementor_all_header_list_feed = array();
if (!empty($fields_feed)) {
    foreach ($fields_feed as $ff => $fs) {
        $gsc_elementor_all_header_list_feed[$ff] = $fs['name'];
    }
}

// Final MetForm output
$metformOutput = array();
if (!empty($sheet_header_names_metfrom)) {
    foreach ($sheet_header_names_metfrom as $key => $value) {
        $metformOutput[$key] = $value;
    }

    foreach ($gsc_elementor_all_header_list_feed as $key => $value) {
        if (!isset($metformOutput[$key])) {
            $metformOutput[$key] = $value;
        }
    }
} else {
    $metformOutput = $gsc_elementor_all_header_list_feed;
}
?>




<div class="gsc-elementor-main-div">

    <!-- Global messages -->
    <div class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10"></div>
    <div class="gsc-msg gsc-error d-none fw-400 text-dark text-center pt-10 pb-10"></div>

    <!-- Main form start -->
    <form id="edit-feed-form" method="post" action="">

        <?php wp_nonce_field('gsc_edit_feed_action', 'gsc_edit_feed_nonce'); ?>

        <?php 
       // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified earlier in the request.
        if (isset($_POST['execute-edit-feed-elementor']) && !empty($success_message)) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($success_message); ?></p>
        </div>
    <?php endif; ?>

    <!-- Hidden IDs -->
    <input type="hidden" id="feed-id" name="feed_id" value="<?php echo esc_attr($feed_id); ?>">
    <input type="hidden" id="form-id" name="form_id" value="<?php echo esc_attr($form_id); ?>">

    <!-- ========================================================================= -->
    <!-- Breadcrumb -->
    <!-- ========================================================================= -->
    <div class="gscfff-bread-crumb">
        <a href="?page=gsheetconnector-elementor-config&tab=form_feed_settings" class="back-btn btn-spacer btn btn-primary text-decoration-none d-inline-flex align-center gap-10">
            <svg width="10" height="10" viewBox="0 0 6 8" fill="#fff" xmlns="http://www.w3.org/2000/svg" class="back-icon">
                <path d="M5.27203 0.94L4.33203 0L0.332031 4L4.33203 8L5.27203 7.06L2.2187 4L5.27203 0.94Z" fill="#fff"></path>
            </svg>
            <?php esc_html_e('Back to Feeds List', 'gsheetconnector-for-elementor-forms'); ?>
        </a>
    </div>



    <div class="feed-informtion-inner shadow-box mt-40 p-30">

        <div class="heading mt-0">
            <?php esc_html_e('Feed Details', 'gsheetconnector-for-elementor-forms'); ?>
        </div>

        <p>
            <?php esc_html_e('Displays the form and feed information used for Google Sheets synchronization.', 'gsheetconnector-for-elementor-forms'); ?>
        </p>

        <div class="gsc-info-grid mt-20">

            <!-- Form ID -->
            <div>
                <div class="feed-info-heading mt-20">
                    <?php esc_html_e('Form ID', 'gsheetconnector-for-elementor-forms'); ?>
                </div>

                <div class="feed-info-sub-head fw-700">
                    <?php echo esc_html($form_id); ?>
                </div>
            </div>

            <!-- Feed Name -->
            <div>
                <div class="feed-info-heading mt-20">
                    <?php esc_html_e('Feed Name', 'gsheetconnector-for-elementor-forms'); ?>
                </div>

                <div class="feed-info-sub-head fw-700">
                    <?php echo esc_html($feed_name); ?>
                </div>
            </div>
            <!-- Form Name -->
            <div>

                <div class="feed-info-heading mt-20">
                    <?php esc_html_e('Form Name', 'gsheetconnector-for-elementor-forms'); ?>
                </div>

                <div class="form-name-value feed-info-sub-head fw-700">
                    <?php echo esc_html($form_title); ?>
                </div>

            </div>

            <!-- Page Name -->
            <div>

                <div class="feed-info-heading mt-20">
                    <?php esc_html_e('Page Name', 'gsheetconnector-for-elementor-forms'); ?>
                </div>

                <div class="form-name-value feed-info-sub-head fw-700">
                    <?php echo esc_html($page_name); ?>
                </div>

            </div>



            <!-- Timestamp -->
            <div>

                <div class="feed-info-heading mt-20">
                    <?php esc_html_e('Timestamp', 'gsheetconnector-for-elementor-forms'); ?>
                </div>

                <div class="form-name-value feed-info-sub-head fw-700">
                    <?php

                    echo ' (' . esc_html($display_timezone) . ')';
                    ?>
                </div>

            </div>

        </div>

    </div> <!-- feed information #end -->



    <!-- ========================================================================= -->
    <!-- Manual Google Sheets Configuration -->
    <!-- ========================================================================= -->
    <div class="shadow-box mt-40 p-30 manual-section-elementorgsc">
        <div class="heading mt-0">
            <?php esc_html_e('Manual Google Sheets Configuration', 'gsheetconnector-for-elementor-forms'); ?>
        </div>

        <p>
            <?php esc_html_e('Manual connect your Elementor Form with Google Sheets by entering the Sheet Name, Sheet ID, Tab Name, and Tab ID. This ensures that form submissions are stored directly in your chosen Google Sheet.', 'gsheetconnector-for-elementor-forms'); ?>
        </p>

        <div class="row">
            <!-- Sheet Name -->
            <div class="col-6 res-top-20">
                <div class="form-group field-row mr-10">
                    <label for="edit-sheet-name">
                        <?php esc_html_e('Google Spreadsheet Name', 'gsheetconnector-for-elementor-forms'); ?>
                        <span class="tooltip"
                        data-tooltip="<?php echo esc_attr__('Go to your Google account, open Google Sheets, and select or create the sheet you want to connect.', 'gsheetconnector-for-elementor-forms'); ?>"
                        data-tooltip-pos="right"
                        data-tooltip-length="medium">
                        <i class="fa-solid fa-circle-question help-icon"></i>
                    </span>
                </label>

                <input type="text"
                class="form-control"
                id="edit-sheet-name"
                name="elementor-gs[sheet-name-custom]"
                value="<?php echo esc_attr($sheet_name); ?>">
            </div>
        </div>

        <!-- Sheet ID -->
        <div class="col-6 res-top-20">
            <div class="form-group field-row mr-10">
                <label for="edit-sheet-id">
                    <?php esc_html_e('Google Spreadsheet ID', 'gsheetconnector-for-elementor-forms'); ?>
                    <span class="tooltip"
                    data-tooltip="<?php echo esc_attr__('You can get the Sheet ID from your Google Sheet URL.', 'gsheetconnector-for-elementor-forms'); ?>"
                    data-tooltip-pos="right"
                    data-tooltip-length="medium">
                    <i class="fa-solid fa-circle-question help-icon"></i>
                </span>
            </label>

            <input type="text"
            class="form-control"
            id="edit-sheet-id"
            name="elementor-gs[sheet-id-custom]"
            value="<?php echo esc_attr($sheet_id); ?>">
        </div>
    </div>

    <!-- Tab Name -->
    <div class="col-6 mt-20">
        <div class="form-group field-row mr-10">
            <label for="edit-tab-name">
                <?php esc_html_e('Google Spreadsheet Tab Name', 'gsheetconnector-for-elementor-forms'); ?>
                <span class="tooltip"
                data-tooltip="<?php echo esc_attr__('Open your Google Sheet and copy the tab name shown at the bottom where you want entries stored.', 'gsheetconnector-for-elementor-forms'); ?>"
                data-tooltip-pos="right"
                data-tooltip-length="medium">
                <i class="fa-solid fa-circle-question help-icon"></i>
            </span>
        </label>

        <input type="text"
        class="form-control"
        id="edit-tab-name"
        name="elementor-gs[sheet-tab-name-custom]"
        value="<?php echo esc_attr($tab_name); ?>">
    </div>
</div>

<!-- Tab ID -->
<div class="col-6 mt-20">
    <div class="form-group field-row mr-10">
        <label for="edit-tab-id">
            <?php esc_html_e('Google Spreadsheet Tab ID', 'gsheetconnector-for-elementor-forms'); ?>
            <span class="tooltip"
            data-tooltip="<?php echo esc_attr__('You can get the Tab ID from your Google Sheet URL after gid=.', 'gsheetconnector-for-elementor-forms'); ?>"
            data-tooltip-pos="right"
            data-tooltip-length="medium">
            <i class="fa-solid fa-circle-question help-icon"></i>
        </span>
    </label>

    <input type="text"
    class="form-control"
    id="edit-tab-id"
    name="elementor-gs[tab-id-custom]"
    value="<?php echo esc_attr($tab_id); ?>">

</div>
</div>


<!-- Sheet actions: view, download, save -->
<div class="gselef-free-sheet-actions field-row mt-30">
<div class="gselef-free-sheet-url" id="gselef-free-sheet-url">
   <?php if (!empty($sheet_id) && $tab_id !== '') : ?>
    <a class="sheet-url-elementor gselef-free-icon-btn"
    href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . $sheet_id . '/edit#gid=' . $tab_id); ?>"
    target="_blank" rel="noopener noreferrer"
    hover-tooltip="<?php echo esc_attr__('View Spreadsheet', 'gsheetconnector-for-elementor-forms'); ?>"
    aria-label="<?php echo esc_attr__('View Spreadsheet', 'gsheetconnector-for-elementor-forms'); ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 5C6.5 5 2 12 2 12C2 12 6.5 19 12 19C17.5 19 22 12 22 12C22 12 17.5 5 12 5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2" />
        </svg>
    </a>
    <?php
    // Google's own export link: downloads the whole spreadsheet as .xlsx for a signed-in user who has access.
    $is_valid_sheet_id = (bool) preg_match('/^[A-Za-z0-9_-]{20,}$/', $sheet_id);
    $download_label    = $is_valid_sheet_id
        ? __('Download Spreadsheet', 'gsheetconnector-for-elementor-forms')
        : __('Invalid Spreadsheet ID', 'gsheetconnector-for-elementor-forms');
    ?>
    <a class="gselef-free-icon-btn gselef-free-download-sheet<?php echo $is_valid_sheet_id ? '' : ' is-disabled'; ?>"
    <?php if ($is_valid_sheet_id) : ?>
    href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . $sheet_id . '/export?format=xlsx'); ?>"
    target="_blank" rel="noopener noreferrer"
    <?php else : ?>
    aria-disabled="true"
    <?php endif; ?>
    hover-tooltip="<?php echo esc_attr($download_label); ?>"
    aria-label="<?php echo esc_attr($download_label); ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 4V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            <path d="M7 10L12 15L17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M5 20H19" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        </svg>
    </a>
<?php endif; ?>
</div>

    <input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce" value="<?php echo esc_attr(wp_create_nonce('gs-ajax-nonce')); ?>" />

    <input type="submit"
    name="gsele-free-execute-edit-feed"
    id="gselef-free-execute-save"
    class="btn btn-primary"

    value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-for-elementor-forms'); ?>">
</div>




</div> <!-- row #end -->

</div>

<div class="feed-informtion-inner">
    <!----Start Pro Feed Setting Features----->

    <div class="gsc-pro-promo">

        <div class="gsc-pro-header">
            <div class="gsc-pro-icon">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#28a745" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 19c-1 1-2 1-3 1 0-1 0-2 1-3l4-4"></path>
                    <path d="M14 3l7 7"></path>
                    <path d="M9 18l-4 4"></path>
                    <path d="M15 3c2 0 6 4 6 6-2 2-6 6-8 8l-6-6c2-2 6-8 8-8z"></path>
                    <circle cx="15" cy="9" r="1.5"></circle>
                </svg>

            </div>

            <div>
                <div class="unlock-header"><?php echo esc_html(__('Unlock Advanced Features with Form Feeds', 'gsheetconnector-for-elementor-forms')); ?></div>
                <span class="gsc-pro-badge"><?php echo esc_html(__('Advanced options are available in PRO', 'gsheetconnector-for-elementor-forms')); ?></span>
            </div>
        </div>

        <!-- Feature Tabs -->
        <div class="gsc-pro-tabs pt-20 pb-20 pl-20 pr-20">
            <div>
                <div class="mb-20"><a href="#auto-googlesheet-configuration"><?php echo esc_html(__('Automatically Google Sheet Configuration', 'gsheetconnector-for-elementor-forms')); ?></a></div>
                <div class="gsc-pro-grid">
                    <ul>
                        <li><?php esc_html_e('Auto fetch Google Sheets list', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Auto detect sheet tabs', 'gsheetconnector-for-elementor-forms'); ?> </li>
                        <li><?php esc_html_e('One-click configuration', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Real-time entry sync', 'gsheetconnector-for-elementor-forms'); ?></li>
                    </ul>
                </div>
            </div>

            <div>
                <div class="mb-20"><a href="#field-mapping"><?php echo esc_html(__('Select Fields to Sync', 'gsheetconnector-for-elementor-forms')); ?></a></div>
                <div class="gsc-pro-grid">
                    <ul>
                        <li><?php esc_html_e('Drag & drop field reordering', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Rename column headers', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Select specific fields to sync', 'gsheetconnector-for-elementor-forms'); ?></li>
                    </ul>
                </div>
            </div>

            <div>
                <div class="mb-20"><a href="#header-settings-sheet-sorting"><?php echo esc_html(__('Header Settings & Sheet Sorting', 'gsheetconnector-for-elementor-forms')); ?></a></div>
                <div class="gsc-pro-grid">
                    <ul>
                        <li><?php esc_html_e('Freeze header row', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Custom font styling', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Header & row color control', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Sort by any column', 'gsheetconnector-for-elementor-forms'); ?></li>
                    </ul>
                </div>
            </div>

            <div>
                <div class="mb-20"><a href="#spreadsheet-download-sync"><?php echo esc_html(__('Spreadsheet Download & Google Sheets Sync', 'gsheetconnector-for-elementor-forms')); ?></a></div>
                <div class="gsc-pro-grid">
                    <ul>
                        <li><?php esc_html_e('Download spreadsheet as file', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Bulk sync past entries', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Date range sync', 'gsheetconnector-for-elementor-forms'); ?></li>
                        <li><?php esc_html_e('Real-time entry updates', 'gsheetconnector-for-elementor-forms'); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- CTA -->
        <div class="gsc-pro-footer text-center">
            <a href="https://www.gsheetconnector.com/elementor-forms-google-sheet-connector-pro"
            target="_blank"
            class="btn btn-primary text-decoration-none link-hover-white">
            <?php echo esc_html(__('Upgrade to Unlock', 'gsheetconnector-for-elementor-forms')); ?>
        </a>
    </div>

</div>
<!----End Pro Feed Setting Features----->



<!-- ========================================================================= -->
<!-- Auto Google Sheet Settings (PRO)   -->
<!-- ========================================================================= -->
<div class="system-debug-logs" id="opener">
    <a href="https://www.gsheetconnector.com/elementor-forms-google-sheet-connector-pro" class="pro-link" target="_blank" style="text-decoration: none;"></a>

    <div class="auto-section shadow-box mt-40 p-30" id="auto-googlesheet-configuration" style="display:block;">
        <div class="heading mt-0">
            <?php esc_html_e('Automatic Google Sheets Configuration', 'gsheetconnector-for-elementor-forms'); ?>
            <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-elementor-forms'); ?></span>
        </div>

        <p>
            <?php esc_html_e('Automatic configure your Google Sheets and start syncing form submissions in real time.', 'gsheetconnector-for-elementor-forms'); ?>
        </p>

        <div class="gs-fields">
            <div class="sheet-details <?php echo esc_attr($class); ?>">
                <div class="row">
                    <div class="col-4 res-top-20">
                        <div class="form-group field-row mr-10">
                            <label for="gs-elementor-sheet-id">
                                <?php esc_html_e('Google Spreadsheet Name', 'gsheetconnector-for-elementor-forms'); ?>
                                <span class="tooltip"
                                data-tooltip="<?php echo esc_attr__('If sheets are not fetched, you can still add sheet and tab details manually.', 'gsheetconnector-for-elementor-forms'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <i class="fa-solid fa-circle-question help-icon"></i>
                            </span>
                        </label>

                        <select name="elementor-gs[gs-elementor-sheet-id]" id="gs-elementor-sheet-id" class="auto-select-display w-100 mt-5">
                            <option value=""><?php esc_html_e('Select', 'gsheetconnector-for-elementor-forms'); ?></option>
                            <option value="create_new"><?php esc_html_e('Create New', 'gsheetconnector-for-elementor-forms'); ?></option>
                        </select>

                        <span class="error_msg" id="error_spread"></span>
                        <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                    </div>
                </div>

                <div class="col-4 res-top-20">
                    <div class="form-group field-row mr-10">
                        <label for="gs-sheet-tab-name">
                            <?php esc_html_e('Google Spreadsheet Tab Name', 'gsheetconnector-for-elementor-forms'); ?>
                            <span class="tooltip"
                            data-tooltip="<?php echo esc_attr__('If tabs are not fetched, you can still add the tab name manually.', 'gsheetconnector-for-elementor-forms'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <i class="fa-solid fa-circle-question help-icon"></i>
                        </span>
                    </label>

                    <select name="elementor-gs[gs-sheet-tab-name]" id="gs-sheet-tab-name" class="auto-select-display w-100 mt-5">
                        <option value=""><?php esc_html_e('Select', 'gsheetconnector-for-elementor-forms'); ?></option>
                    </select>
                </div>
            </div>
        </div>

        <i class="errorSelect errorSelectsheet"></i>
        <i class="errorSelect errorSelecttabs"></i>

        <!-- Create spreadsheet UI -->
        <div class="create-ss-wrapper mt-20" style="display: none;">
            <label for="_gs_elementor_setting_create_sheet">
                <?php esc_html_e('Create Spreadsheet', 'gsheetconnector-for-elementor-forms'); ?>
            </label>
            <input type="text" name="_gs_elementor_setting_create_sheet" value="" id="_gs_elementor_setting_create_sheet" class="form-control">
            <span class="error_msg" id="error_new_spread"></span>
        </div>

        <p id="gs-validation-message"></p>
        <p id="gs-valid-message"></p>

        <?php if (!empty(get_option('elefgs_verify')) && get_option('elefgs_verify') === 'valid') : ?>
        <div class="gsc-sheet-actions flex-wrap gap-12 gsc-sheet-card-status">
            <div>
                <div class="heading mt-0 mb-0">
                    <?php echo esc_html__('Fetch Sheets', 'gsheetconnector-for-elementor-forms'); ?>
                </div>

                <p class="gscelementorform-sync-row mt-20">
                    <?php esc_html_e('Spreadsheet Name and URL not showing?', 'gsheetconnector-for-elementor-forms'); ?>
                    <a id="gscelementorform-sync" data-init="yes" class="sync-button">
                        <?php esc_html_e('Click Here', 'gsheetconnector-for-elementor-forms'); ?>
                    </a>
                    <?php esc_html_e('to fetch sheets.', 'gsheetconnector-for-elementor-forms'); ?>
                    <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>
</div>
</div>

<!-- ========================================================================= -->
<!-- Field Mapping / Select Fields to Sync -->
<!-- ========================================================================= -->
<div class="feed-setting-pro-wrapper">
    <div class="form-fields-list gscfff-list-set shadow-box mt-40 p-30" id="field-mapping" name="field-mapping">
        <div class="gscfff-color-code">
            <div class="color-ffgs">
                <div class="heading mt-0 ">
                    <?php esc_html_e('Select Fields to Sync', 'gsheetconnector-for-elementor-forms'); ?> <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-elementor-forms'); ?></span>
                </div>
                <p class="gsc-pro-desc">
                    <?php esc_html_e('Enable the fields you want to send to Google Sheets and rename columns if needed.', 'gsheetconnector-for-elementor-forms'); ?>
                </p>
            </div>

            <div class="gscfff-color-code d-flex align-center gap-20 pt-10">
                <div class="color-ffgs field-type-form">
                    <span class="field-list-pill align-center fw-700">
                        <?php esc_html_e('Field List', 'gsheetconnector-for-elementor-forms'); ?>
                    </span>
                </div>
                <div class="color-ffgs field-type-system">
                    <span class="align-center fw-700">
                        <?php esc_html_e('Special Mail Tags', 'gsheetconnector-for-elementor-forms'); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Select all toggle -->
        <div class="toggle-button select-all-toggle gsc-pro-content pt-30">
            <label class="switch">
                <span class="slider round button-toggle"></span>
            </label>
            <span class="label-text">
                <?php esc_html_e('Select All', 'gsheetconnector-for-elementor-forms'); ?>
            </span>
        </div>

        <!-- Sortable field list -->
        <div id="sortable" class="ui-sortable">
            <?php
            if (!empty($merged_fields)) {
                foreach ($merged_fields as $key => $label) {
                    $is_selected       = '';
                    $disabled          = '';
                    $header_name_value = '';
                    $header_name       = '';
                    $cursor_not_allow  = '';

                                    // Entry ID always checked and disabled
                    if ($key === 'Entry ID') {
                        $is_selected = 'checked';
                        $disabled    = 'disabled';
                        $cursor_not_allow = 'disable-cursor';
                    } else {
                        if (!empty($saved_header) && array_key_exists($key, $saved_header) && (int) $saved_header[$key] === 1) {
                            $is_selected = 'checked';
                        }
                    }

                    if (!empty($saved_header_names) && array_key_exists($key, $saved_header_names)) {
                        $header_name_value = $saved_header_names[$key];
                    }

                    $header_name = !empty($header_name_value) ? $header_name_value : $label;

                    $non_sortable_class = ($key === 'Entry ID') ? ' non-sortable disable-submission-id ui-sortable-handle' : '';

                    $special_tags = array(
                        'Entry ID',
                        'Entry Date',
                        'Post ID',
                        'User Name',
                        'User IP',
                        'User Agent',
                        'User ID',
                        'Referrer',
                        'Form Name',
                    );

                    echo '<div class="card form-field-toggle' . esc_attr($non_sortable_class) . '">';
                    echo '<div class="card-content">';

                    if (in_array($key, $special_tags, true)) {
                        echo '<div class="toggle-button special_mail_tags_bg">';
                    } else {
                        echo '<div class="toggle-button field_list_bg">';
                    }

                    echo '<span class="drag-icon">
                    <svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="6" cy="5" r="1.5" fill="currentColor"></circle>
                    <circle cx="14" cy="5" r="1.5" fill="currentColor"></circle>
                    <circle cx="6" cy="10" r="1.5" fill="currentColor"></circle>
                    <circle cx="14" cy="10" r="1.5" fill="currentColor"></circle>
                    <circle cx="6" cy="15" r="1.5" fill="currentColor"></circle>
                    <circle cx="14" cy="15" r="1.5" fill="currentColor"></circle>
                    </svg>
                    </span>';

                    echo '<label class="switch field-list-new">';
                                    // echo '<input type="checkbox" name="sheet_header[' . esc_attr($key) . ']" class="toggle-input" value="1" ' . esc_attr($is_selected) . ' ' . esc_attr($disabled) . '>';
                    echo '<span class="slider round button-toggle"></span>';
                    echo '</label>';

                    echo '<span class="label-text card-label">' . esc_html($key) . '</span>';
                    echo '<i class="dashicons dashicons-edit field-edit-icon"></i>';

                    if ($key != 'Entry ID') {

                        echo '<input type="text" 
                        class="field-input d-none' . esc_attr($cursor_not_allow) . '"
                        name="sheet_header_names[' . esc_attr($key) . ']"
                        value="' . esc_attr($header_name) . '"
                        placeholder="' . esc_attr($label) . '">';
                    }



                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }
            }
            ?>
        </div>

        <!-- MetForm fields -->
        <?php
        $metform_active = class_exists('Metform\Widgets\Manifest') && method_exists('Metform\Widgets\Manifest', 'instance');
        if ($metform_active && !empty($metformOutput)) :
            ?>
            <div class="metform-header-feed ui-sortable">
                <?php foreach ($metformOutput as $mfo => $gl) :
                    $field_list_checked_feed = '';
                    $saved_val = isset($sheet_header_names_metfrom[$gl]) ? $sheet_header_names_metfrom[$gl] : $gl;
                    $field_list_checked_feed = isset($saved_headers_metfrom[$mfo]) && (int) $saved_headers_metfrom[$mfo] === 1 ? 'checked' : '';
                    ?>
                    <div class="li-metform-header-feed field-item card form-field-toggle">
                        <div class="card-content">
                            <div class="toggle-button field_list_bg">

                                <!-- Drag handle (display only in Free, same as the field rows above) -->
                                <span class="drag-icon">
                                    <svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="6" cy="5" r="1.5" fill="currentColor"></circle>
                                        <circle cx="14" cy="5" r="1.5" fill="currentColor"></circle>
                                        <circle cx="6" cy="10" r="1.5" fill="currentColor"></circle>
                                        <circle cx="14" cy="10" r="1.5" fill="currentColor"></circle>
                                        <circle cx="6" cy="15" r="1.5" fill="currentColor"></circle>
                                        <circle cx="14" cy="15" r="1.5" fill="currentColor"></circle>
                                    </svg>
                                </span>

                                <!-- Toggle Switch: display only (OFF), the working toggle is a PRO feature -->
                                <label class="switch field-list-new">
                                    <span class="slider round button-toggle"></span>
                                </label>

                                <!-- Label -->
                                <span class="label-text card-label">
                                    <?php echo esc_html($mfo); ?>
                                </span>

                                <i class="dashicons dashicons-edit field-edit-icon"></i>

                                <!-- Input Field -->
                                <input
                                type="text"
                                class="field-input d-none"
                                name="sheet_header_names_metfrom[<?php echo esc_attr($mfo); ?>]"
                                value="<?php echo esc_attr($saved_val); ?>"
                                placeholder="<?php echo esc_attr($gl); ?>">

                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- Conditional Logic (PRO feature preview: display only, nothing is saved or run) -->
    <!-- ========================================================================= -->
    <div class="freez_order_sort shadow-box mt-40 p-30 gselef-conditional-card">
        <div class="d-flex justify-between align-center mb-20">
            <div class="heading mt-0 mb-0"><?php echo esc_html__('Conditional Logic', 'gsheetconnector-for-elementor-forms'); ?><span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-elementor-forms'); ?></span></div>
            <label class="switch" for="gselef-free-conditional-checkbox">
                <input type="checkbox" id="gselef-free-conditional-checkbox" value="1" checked disabled tabindex="-1">
                <span class="slider round button-toggle"></span>
            </label>
        </div>
        <p><?php echo esc_html__('Create rules to decide which submissions this feed sends to Google Sheets. The rules apply to real-time sync and to Cron Settings.', 'gsheetconnector-for-elementor-forms'); ?></p>

        <div id="gselef-conditional-settings">
            <div class="gselef-conditional-type mb-20">
                <span><?php echo esc_html__('Process this feed if', 'gsheetconnector-for-elementor-forms'); ?></span>
                <select disabled tabindex="-1">
                    <option><?php echo esc_html__('All', 'gsheetconnector-for-elementor-forms'); ?></option>
                    <option><?php echo esc_html__('Any', 'gsheetconnector-for-elementor-forms'); ?></option>
                </select>
                <span><?php echo esc_html__('of the following match:', 'gsheetconnector-for-elementor-forms'); ?></span>
            </div>

            <div id="gselef-conditional-rows">
                <div class="gselef-conditional-row">
                    <select class="gselef-conditional-field" disabled tabindex="-1">
                        <option><?php echo esc_html__('Select a field', 'gsheetconnector-for-elementor-forms'); ?></option>
                    </select>
                    <select class="gselef-conditional-operator" disabled tabindex="-1">
                        <option><?php echo esc_html__('is', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('is not', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('greater than', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('less than', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('contains', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('starts with', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('ends with', 'gsheetconnector-for-elementor-forms'); ?></option>
                    </select>
                    <input type="text" class="gselef-conditional-value" value="" placeholder="<?php echo esc_attr__('Enter a value', 'gsheetconnector-for-elementor-forms'); ?>" disabled tabindex="-1">
                    <button type="button" class="gselef-conditional-add" disabled tabindex="-1" aria-label="<?php echo esc_attr__('Add rule', 'gsheetconnector-for-elementor-forms'); ?>">+</button>
                    <button type="button" class="gselef-conditional-remove" disabled tabindex="-1" aria-label="<?php echo esc_attr__('Remove rule', 'gsheetconnector-for-elementor-forms'); ?>">&minus;</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- Header Management / Styling / Sync -->
    <!-- ========================================================================= -->
    <div class="freez_order_sort form-fields-list gscfff-list-set shadow-box mt-40 p-30 ">
        <div id="header-settings-sheet-sorting" name="header-settings-sheet-sorting">
            <div class="heading mt-0"><?php echo esc_html(__('Header Settings', 'gsheetconnector-for-elementor-forms')); ?><span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-elementor-forms'); ?></span></div>
            <p><?php echo esc_html(__('Customize the appearance and behavior of your sheet headers and rows for better readability and organization.', 'gsheetconnector-for-elementor-forms')); ?></p>
            <!-- SECTION 1: Header Behavior -->
            <div class="header-styling-sheet d-flex gap-20">
                <div class="settings-card mb-20 w-100 bg-white">
                    <div class="mt-0 header-settings-ineer-size fw-600 mb-20"><?php echo esc_html(__('Header Behavior', 'gsheetconnector-for-elementor-forms')); ?></div>
                    <div class="gscfrmnt-cards gscfrmnt-card setting-row">
                        <div class="toggle-button freeze-header-toggle d-flex align-items-center justify-between mb-15">
                            <span class="label-text fw-400"><?php echo esc_html(__('Freeze Header', 'gsheetconnector-for-elementor-forms')); ?></span>
                            <label class="switch">
                                <input type="checkbox" id="freeze-header-checkbox" name="elementorform-gs[freeze_header]"
                                value="true" checked>
                                <span class="slider round button-toggle"></span>
                            </label>
                        </div>
                        <div class="toggle-button freeze-column-toggle d-flex align-items-center justify-between mb-15">
                            <span class="label-text fw-400"><?php echo esc_html(__('Freeze Column', 'gsheetconnector-for-elementor-forms')); ?></span>
                            <label class="switch">
                                <input type="checkbox" id="freeze-column-checkbox" name="elementorform-gs[freeze_column]"
                                value="true" checked>
                                <span class="slider round button-toggle"></span>
                            </label>
                        </div>
                    </div>
                    <div class="sheet_sorting sheet_formatting">
                        <div class="gscfrmnt-cards">
                            <div class="toggle-button sheet-sorting-toggle d-flex align-items-center justify-between">
                                <span class="label-text fw-400"><?php echo esc_html(__('Sheet Sorting', 'gsheetconnector-for-elementor-forms')); ?></span>
                                <label class="switch" for="sheet-sorting-checkbox">
                                    <input type="checkbox" id="sheet-sorting-checkbox"
                                    name="elementorform-gs[sheet_sorting]" value="1" checked>
                                    <span class="slider round button-toggle"></span>
                                </label>
                            </div>
                        </div>
                        <div class="sheet-sorting-settings" id="sheet-sorting-settings">
                            <div class="settings-grid">
                                <div class="gscfrmnt-row form-group">
                                    <label for="sort-column-name">
                                        <?php echo esc_html__('Sort Column', 'gsheetconnector-for-elementor-forms'); ?>
                                    </label>
                                    <select id="sort-column-name" name="elementorform-gs[sort_column]">
                                    </select>
                                </div>
                                <div class="gscfrmnt-row form-group">
                                    <label for="sort-order"><?php echo esc_html__('Sort Order', 'gsheetconnector-for-elementor-forms'); ?></label>
                                    <select id="sort-order" name="elementorform-gs[sort_order]">
                                        <option value="ASCENDING"><?php echo esc_html__('Ascending', 'gsheetconnector-for-elementor-forms'); ?></option>
                                        <option value="DESCENDING"><?php echo esc_html__('Descending', 'gsheetconnector-for-elementor-forms'); ?></option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mt-30 header-settings-ineer-size fw-600 mb-20"><?php echo esc_html__('Header Style', 'gsheetconnector-for-elementor-forms'); ?></div>
                        <div class="sheet_formatting setting-row">
                            <div class="gscfrmnt-sheet_formatting gscfrmnt-sheet_formatting">
                                <div class="toggle-button sheet_formatting-header-toggle d-flex align-items-center justify-between mb-15">
                                    <span
                                    class="label-texts  fw-400"><?php echo esc_html(__('Header Appearance', 'gsheetconnector-for-elementor-forms')); ?>
                                </span>
                                <label class="switch" for="sheet_formatting-header-checkbox">
                                    <input type="checkbox" id="sheet_formatting-header-checkbox"
                                    name="elementorform-gs[sheet_formatting_header]" value="1" checked>
                                    <span class="slider round button-toggle"></span>
                                </label>
                            </div>
                        </div>
                        <div class="font-styling-settings" id="font-styling-settings">
                            <div class="settings-grid">
                                <div class="font-style row-format form-group">
                                    <label
                                    for="font-size"><?php echo esc_html__('Font Style', 'gsheetconnector-for-elementor-forms'); ?></label>
                                    <div class="d-flex gap-5">
                                        <label class="style-btn active"><input type="checkbox" name="font_styles[]" class="toggle-input active" value="normal">
                                            <?php echo esc_html__('Normal', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            <label class="style-btn"><input type="checkbox" name="font_styles[]" value="italic">
                                                <?php echo esc_html__('Italic', 'gsheetconnector-for-elementor-forms'); ?></label>
                                                <label class="style-btn"><input type="checkbox" name="font_styles[]" value="bold"> <?php echo esc_html__('Bold', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            </div>
                                        </div>

                                        <div class="font-size row-format form-group">
                                            <label
                                            for="font-size"><?php echo esc_html__('Font Size', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            <select>
                                                <option value=""> Select size</option>
                                                <option value="11">11</option>
                                                <option value="12">12</option>
                                                <option value="13">13</option>
                                                <option value="14">14</option>
                                                <option value="15">15</option>
                                            </select>
                                        </div>
                                        <div class="font-color row-format form-group">
                                            <label
                                            for="font-color"><?php echo esc_html__('Font Color', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            <input type="color" id="font-color" name="elementorform-gs[font_color]" class="bg-color-set-input"
                                            value="">
                                        </div>
                                        <div class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">

                                            <label for="gscfrmnt-header-color" class="button-gscfrmnt-toggle-color"></label>
                                            <label>
                                                <?php echo esc_html__('Header Background', 'gsheetconnector-for-elementor-forms'); ?>
                                            </label>
                                            <input type="color" id="header-color" name="elementorform-gs[header-color]" class="bg-color-set-input"
                                            value="< ?php echo esc_attr($header_color); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- SECTION 2: Header Appearance -->
                    <div class="settings-card  mb-20 w-100 bg-white">

                        <!-- SECTION 3: Row Appearance -->
                        <div class="sheet_formatting">
                            <div class="gscfrmnt-sheet_formatting_row gscfrmnt-sheet_formatting_row">
                                <div class="mt-0 header-settings-ineer-size fw-600 mb-20"><?php echo esc_html__('Row Style', 'gsheetconnector-for-elementor-forms'); ?></div>
                                <div class="toggle-button sheet_formatting-row-toggle d-flex align-items-center justify-between">
                                    <span
                                    class="label-texts  fw-400"><?php echo esc_html__('Row Appearance', 'gsheetconnector-for-elementor-forms'); ?>
                                </span>
                                <label class="switch" for="sheet_formatting-row-checkbox">
                                    <input type="checkbox" id="sheet_formatting-row-checkbox"
                                    name="elementorform-gs[sheet_formatting_row]" value="1" checked>
                                    <span class="slider round button-toggle"></span>
                                </label>
                            </div>
                        </div>
                        <div class="font-styling-settings-row" id="font-styling-settings-row">
                            <div class="settings-grid">
                                <div class="font-style row-format form-group">
                                    <label><?php echo esc_html__('Font Style', 'gsheetconnector-for-elementor-forms'); ?></label>
                                    <div class="d-flex gap-5">
                                        <label class="style-btn active"><input type="checkbox" name="font_styles[]" class="toggle-input active" value="normal">
                                            <?php echo esc_html__('Normal', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            <label class="style-btn"><input type="checkbox" name="font_styles[]" value="italic">
                                                <?php echo esc_html__('Italic', 'gsheetconnector-for-elementor-forms'); ?></label>
                                                <label class="style-btn"><input type="checkbox" name="font_styles[]" value="bold"> <?php echo esc_html__('Bold', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            </div>
                                        </div>

                                        <div class="font-size row-format form-group">
                                            <label
                                            for="font-size-row"><?php echo esc_html__('Font Size', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            <select>
                                                <option value=""> Select size</option>
                                                <option value="11">11</option>
                                                <option value="12">12</option>
                                                <option value="13">13</option>
                                                <option value="14">14</option>
                                                <option value="15">15</option>
                                            </select>
                                        </div>
                                        <div class="font-color row-format form-group">
                                            <label
                                            for="font-color-row"><?php echo esc_html__('Font Color', 'gsheetconnector-for-elementor-forms'); ?></label>
                                            <input type="color" id="font-color-row" name="elementorform-gs[font_color_row]" class="bg-color-set-input"
                                            value="">
                                        </div>
                                        <div class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">

                                            <label for="gscfrmnt-odd-color" class="button-gscfrmnt-toggle-color"></label>
                                            <label>
                                                <?php echo esc_html__('Odd Row Color', 'gsheetconnector-for-elementor-forms'); ?>
                                            </label>
                                            <input type="color" id="odd-color" name="elementorform-gs[odd-color]" class="bg-color-set-input"
                                            value="< ?php echo esc_attr($odd_color); ?>">
                                        </div>
                                        <div class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">
                                            <label for="gscfrmnt-even-color" class="button-gscfrmnt-toggle-color"></label>
                                            <label>
                                                <?php echo esc_html__('Even Row Color', 'gsheetconnector-for-elementor-forms'); ?>
                                            </label>
                                            <input type="color" id="even-color" name="elementorform-gs[even-color]" class="bg-color-set-input"
                                            value="< ?php echo esc_attr($even_color); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-card mb-20 w-100 bg-white">
                                <div class="toggle-button sheet-sorting-toggle d-flex align-items-center justify-between" id="downloads-toggle-checkbox">
                                    <span class="label-text  fw-400"><?php echo esc_html(__('Spreadsheet Download', 'gsheetconnector-for-elementor-forms')); ?></span>
                                    <label class="switch" for="download-toggle-checkbox">
                                        <input type="checkbox"
                                        id="download-toggle-checkbox"
                                        name="elementorform-gs[download_spreadsheet]"
                                        value="1" checked>
                                        <span class="slider round button-toggle"></span>
                                    </label>
                                </div>
                                <div id="download-button-wrapper" class="mt-15">
                                    <!-- style="display:none;"> -->
                                    <a href="#"
                                    class="gselef-free-sheet-url-elementorform gselef-free-common-sheet-url text-dark fw-700 download-spreadsheet"
                                    hover-tooltip="Spreadsheet Download">
                                    <i class="fa-regular fa-file-zipper text-dark fw-500 mr-5"></i><?php echo esc_html(__('Download', 'gsheetconnector-for-elementor-forms')); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            </div><!-- close #header-settings-sheet-sorting (Cron and Sync get their own cards, like PRO) -->
    </div><!-- close Header Settings card -->

    <!-- ========================================================================= -->
    <!-- Cron Settings (PRO feature preview: display only, no cron event is scheduled) -->
    <!-- ========================================================================= -->
    <div class="freez_order_sort shadow-box mt-40 p-30 gselef-cron-card">
        <div class="d-flex justify-between align-center mb-20">
            <div class="heading mt-0 mb-0"><?php echo esc_html__('Cron Settings', 'gsheetconnector-for-elementor-forms'); ?><span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-elementor-forms'); ?></span></div>
            <label class="switch" for="gselef-free-cron-checkbox">
                <input type="checkbox" id="gselef-free-cron-checkbox" value="1" checked disabled tabindex="-1">
                <span class="slider round button-toggle"></span>
            </label>
        </div>
        <p><?php echo esc_html__('Enable automatic background sync to insert any entries that failed to reach your connected Google Sheet, without clicking Sync manually.', 'gsheetconnector-for-elementor-forms'); ?></p>

        <div class="gselef-cron-settings mt-20" id="gselef-cron-settings">
            <div class="d-flex gap-20 mb-20 flex-wrap">
                <label><input type="radio" value="auto" checked disabled tabindex="-1"> <?php echo esc_html__('Automatic Scheduling', 'gsheetconnector-for-elementor-forms'); ?></label>
                <label><input type="radio" value="none" disabled tabindex="-1"> <?php echo esc_html__('Not Scheduled', 'gsheetconnector-for-elementor-forms'); ?></label>
            </div>

            <div id="gselef-cron-automatic">
                <div class="d-flex gap-20 mb-20 flex-wrap">
                    <label><input type="radio" value="recurrence" checked disabled tabindex="-1"> <?php echo esc_html__('Schedule Recurrence', 'gsheetconnector-for-elementor-forms'); ?></label>
                    <label><input type="radio" value="weekly" disabled tabindex="-1"> <?php echo esc_html__('Every week on…', 'gsheetconnector-for-elementor-forms'); ?></label>
                    <label><input type="radio" value="once" disabled tabindex="-1"> <?php echo esc_html__('One time run at…', 'gsheetconnector-for-elementor-forms'); ?></label>
                </div>

                <div id="gselef-cron-recurrence" class="form-group">
                    <select disabled tabindex="-1">
                        <option><?php echo esc_html__('Every Ten Minutes', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('Every Thirty Minutes', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('Once Daily', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('Twice Daily', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('Every Fifteen Days', 'gsheetconnector-for-elementor-forms'); ?></option>
                        <option><?php echo esc_html__('Monthly', 'gsheetconnector-for-elementor-forms'); ?></option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Google Sheets Data Sync card (own card, like PRO) -->
    <div class="freez_order_sort shadow-box mt-40 p-30 sync-mangement">
        <div class="gselef-free-sync-inner">
            <!-- SECTION 4: Spreadsheet Download -->
            <div id="spreadsheet-download-sync" name="spreadsheet-download-sync">


                <div class="settings-card mt-30 w-100 bg-white">
                    <div class="d-flex justify-between align-center mb-20">
                        <div class="heading mt-0 mb-0"><?php echo esc_html(__('Google Sheets Data Sync', 'gsheetconnector-for-elementor-forms')); ?><span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-elementor-forms'); ?></span></div>
                        <div class="custom-check d-flex align-center gap-10">
                            <input type="checkbox" id="gselef-free-enable-sync" checked disabled tabindex="-1">
                            <label for="gselef-free-enable-sync" class="button-toggle"></label>
                        </div>
                    </div>
                    <p><?php echo esc_html(__('Sync past form submissions to your connected Google Sheet. Sync all of them or choose a date range.', 'gsheetconnector-for-elementor-forms')); ?></p>
                    <form method="post" action="">
                        <div class="gs-wpcore-sync-entries manually-method-add pb-30 w-50">
                            <div class="radio-group d-flex gap-20 mt-20 mb-20">
                                <label>
                                    <input type="radio" value="all" disabled tabindex="-1">
                                    <?php echo esc_html__('Sync All Submissions', 'gsheetconnector-for-elementor-forms'); ?>
                                </label>
                                <label>
                                    <input type="radio" value="date_range" checked disabled tabindex="-1">
                                    <?php echo esc_html__('Sync by Date Range', 'gsheetconnector-for-elementor-forms'); ?>
                                </label>
                            </div>
                            <div class="d-flex gap-10 mb-30">
                                <div class="form-group w-100">
                                    <label for="sync-from-date"><?php echo esc_html__('From Date', 'gsheetconnector-for-elementor-forms'); ?></label>
                                    <input type="date" id="sync-from-date" name="sync_from_date" value="" class="wpgs-date-picker">
                                </div>

                                <div class="form-group w-100">
                                    <label for="sync-to-date"><?php echo esc_html__('To Date', 'gsheetconnector-for-elementor-forms'); ?></label>
                                    <input type="date" id="sync-to-date" name="sync_to_date" value="" class="wpgs-date-picker">
                                </div>
                            </div>

                            <a id="gs-sync-entries" data-init="yes" class="sync-button-entries back-btn text-decoration-none mt-20">
                                <?php echo esc_html__('Sync Entries', 'gsheetconnector-for-elementor-forms'); ?>
                            </a>
                            <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                            <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                            value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />

                            <div id="gs-message-popup" style="display:none;">
                                <div class="popup-content">
                                    <p id="popup-message"></p>
                                    <button id="popup-close"><?php echo esc_html__('Close', 'gsheetconnector-for-elementor-forms'); ?></button>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>
            </div>



        </div>
    </div>
</div>
<!-- End blurred pro area -->

</form>
<!-- Main form end -->

</div>

</div>

<?php
function get_form_name($data)
{
    foreach ($data as $widget) {
        if (is_array($widget) || is_object($widget)) {
            if (isset($widget['widgetType']) && $widget['widgetType'] === 'form') {
                $form_info = array();

                // Check for form name
                $form_info['form_name'] = isset($widget['settings']['form_name'])
                ? $widget['settings']['form_name']
                : '';

                // Get element_id for the form
                $form_info['element_id'] = isset($widget['id'])
                ? $widget['id']
                : '';

                return $form_info;
            }

            // If the widget has child elements, search within them
            if (isset($widget['elements']) && is_array($widget['elements'])) {
                $form_info = get_form_name($widget['elements']);
                if ($form_info) {
                    return $form_info;
                }
            }
        }
    }
    return null;
}

/**
 * Read a possibly-transformable atomic prop value:
 * [ '$$type' => '<type>', 'value' => X ]  ->  X   (otherwise the value as-is).
 *
 * Local to this file on purpose - mirrors GSC_Elementor_Integration's own
 * gscelef_atomic_prop() (edit-sheet.php and the sync class are loaded on
 * mutually exclusive requests; see gsc_find_form_name_by_element_id() above
 * for the same pattern already used in this file).
 *
 * @since 1.3.5
 */
function gsc_atomic_prop($settings, $key)
{
    if (!isset($settings[$key])) {
        return '';
    }
    $v = $settings[$key];
    return (is_array($v) && array_key_exists('value', $v)) ? $v['value'] : $v;
}

/**
 * Build the "Select Fields to Sync" list for an Elementor 4 atomic form,
 * shaped like classic Elementor Pro's `form_fields` repeater (an array of
 * ['field_label' => ...]) so the existing caller in this file needs no change.
 *
 * Per field, the label shown mirrors the same precedence the atomic sync
 * mapper resolves at submission time (gscelef_atomic_fields_to_data() /
 * gscelef_atomic_group_labels() in class-gsc-elementor-integration.php):
 * a connected Label widget's text, else the field's placeholder, else its
 * `name` setting, else its CSS id. Grouped checkbox/radio inputs collapse to
 * one entry per shared group name, matching the single sheet column they
 * write to.
 *
 * @since 1.3.5
 *
 * @param array $form_node The matched `e-form` element (with its 'elements').
 * @return array<int,array{field_label:string}>
 */
function gsc_get_atomic_form_field_labels($form_node)
{
    $label_by_input   = array();
    $singles          = array();
    $choice_groups    = array();
    $single_types     = array('e-form-input', 'e-form-textarea', 'e-form-select', 'e-form-date-picker', 'e-form-file-upload');
    $choice_types     = array('e-form-checkbox', 'e-form-radio-button');

    $walk = function ($nodes) use (&$walk, &$label_by_input, &$singles, &$choice_groups, $single_types, $choice_types) {
        foreach ((array) $nodes as $n) {

            if (!is_array($n)) {
                continue;
            }

            $wt = isset($n['widgetType']) ? $n['widgetType'] : '';
            $s  = (isset($n['settings']) && is_array($n['settings'])) ? $n['settings'] : array();

            if ('e-form-label' === $wt) {
                $for = gsc_atomic_prop($s, 'input-id');
                $txt = gsc_atomic_prop($s, 'text');
                if (is_array($txt)) {
                    $txt = isset($txt['content']['value']) ? $txt['content']['value']
                        : (isset($txt['content']) && is_string($txt['content']) ? $txt['content'] : '');
                }
                $txt = is_string($txt) ? trim(wp_strip_all_tags($txt)) : '';
                if (is_string($for) && '' !== $for && '' !== $txt) {
                    $label_by_input[$for] = $txt;
                }
            }

            if (in_array($wt, $single_types, true)) {
                $cssid = gsc_atomic_prop($s, '_cssid');
                if (is_string($cssid) && '' !== $cssid) {
                    $placeholder = gsc_atomic_prop($s, 'placeholder');
                    $name        = gsc_atomic_prop($s, 'name');
                    $singles[]   = array(
                        'cssid'       => $cssid,
                        'placeholder' => is_string($placeholder) ? $placeholder : '',
                        'name'        => is_string($name) ? $name : '',
                    );
                }
            }

            if (in_array($wt, $choice_types, true)) {
                $group = gsc_atomic_prop($s, 'name');
                $cssid = gsc_atomic_prop($s, '_cssid');
                if (is_string($group) && '' !== $group) {
                    if (!isset($choice_groups[$group])) {
                        $choice_groups[$group] = array();
                    }
                    if (is_string($cssid) && '' !== $cssid) {
                        $choice_groups[$group][] = $cssid;
                    }
                }
            }

            if (!empty($n['elements'])) {
                $walk($n['elements']);
            }
        }
    };
    $walk(isset($form_node['elements']) ? $form_node['elements'] : array());

    $out = array();

    foreach ($singles as $f) {
        if (isset($label_by_input[$f['cssid']]) && '' !== $label_by_input[$f['cssid']]) {
            $label = $label_by_input[$f['cssid']];
        } elseif ('' !== $f['placeholder']) {
            $label = $f['placeholder'];
        } elseif ('' !== $f['name']) {
            $label = $f['name'];
        } else {
            $label = $f['cssid'];
        }
        $out[] = array('field_label' => $label);
    }

    foreach ($choice_groups as $group_name => $cssids) {
        $label = $group_name;
        foreach ($cssids as $cssid) {
            if (isset($label_by_input[$cssid]) && '' !== $label_by_input[$cssid]) {
                $label = $label_by_input[$cssid];
                break;
            }
        }
        $out[] = array('field_label' => $label);
    }

    return $out;
}

function get_specific_form_fields($elements, $saved_element_id = '')
{
    $fields = array();

    foreach ($elements as $element) {

        if (!is_array($element)) {
            continue;
        }

        $gsc_el_type     = isset($element['elType']) ? $element['elType'] : '';
        $gsc_widget_type = isset($element['widgetType']) ? $element['widgetType'] : '';

        $gsc_is_classic_form = ('form' === $gsc_widget_type);

        // Elementor 4 atomic form: elType 'e-form' (no widgetType), same
        // detection already used by gsc_find_form_name_by_element_id() above.
        $gsc_is_atomic_form = ('e-form' === $gsc_el_type || 'e-form' === $gsc_widget_type);

        // Match only selected form
        if ($gsc_is_classic_form) {

            $current_element_id = isset($element['id'])
                ? $element['id']
                : '';

            // -------------------------------------------------------------
            // NEW USERS
            // -------------------------------------------------------------
            if (!empty($saved_element_id)) {

                if ($saved_element_id === $current_element_id) {

                    if (
                        isset($element['settings']['form_fields']) &&
                        is_array($element['settings']['form_fields'])
                    ) {

                        return $element['settings']['form_fields'];
                    }
                }

            } else {

                // ---------------------------------------------------------
                // OLD USERS
                // First form fallback
                // ---------------------------------------------------------
                if (
                    isset($element['settings']['form_fields']) &&
                    is_array($element['settings']['form_fields'])
                ) {

                    return $element['settings']['form_fields'];
                }
            }
        } elseif ($gsc_is_atomic_form) {

            $current_element_id = isset($element['id'])
                ? $element['id']
                : '';

            // Same NEW/OLD-user matching as the classic branch above.
            if (empty($saved_element_id) || $saved_element_id === $current_element_id) {

                $atomic_fields = gsc_get_atomic_form_field_labels($element);

                if (!empty($atomic_fields)) {
                    return $atomic_fields;
                }
            }
        }

        // Recursive child elements
        if (
            isset($element['elements']) &&
            is_array($element['elements'])
        ) {

            $fields = get_specific_form_fields(
                $element['elements'],
                $saved_element_id
            );

            if (!empty($fields)) {
                return $fields;
            }
        }
    }

    return $fields;
}
?>