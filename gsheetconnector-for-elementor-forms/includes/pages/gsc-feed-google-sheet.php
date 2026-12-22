<?php
/*
 * Google Sheet configuration and settings page
 * @since 1.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals

if (!function_exists('gscelef_form_node_info')) {
    /**
     * Normalise a single Elementor element node into form information.
     *
     * Elementor can persist a form in `_elementor_data` in TWO different shapes,
     * and both have to be recognised:
     *
     *   1. Classic Elementor Pro "Form" widget
     *        [ 'elType' => 'widget', 'widgetType' => 'form', 'id' => 'abc123',
     *          'settings' => [ 'form_name' => 'New Form' ] ]
     *
     *   2. Elementor 4 "Atomic" form element — rendered on the front end as
     *      <form data-element_type="e-form" data-e-type="e-form">
     *        [ 'elType' => 'e-form', 'id' => 'aafc77b',
     *          'settings' => [ 'form-name' => [ '$$type' => 'string', 'value' => 'Form' ] ] ]
     *      Atomic *elements* carry no 'widgetType' key at all, and their prop
     *      values are stored in the transformable shape
     *      [ '$$type' => '<type>', 'value' => <value> ]. The form-name key also
     *      switches from `form_name` (underscore) to `form-name` (hyphen).
     *
     * @param mixed $node One entry from a decoded `_elementor_data` tree.
     * @return array{is_form:bool, form_name:string, element_id:string, is_atomic:bool}
     *               `is_atomic` is true only for the Elementor 4 atomic `e-form`
     *               element; false for the classic Form widget. Discovery,
     *               feed values and submission handling are identical for both -
     *               this flag is used purely for the dropdown display label.
     */
    function gscelef_form_node_info($node)
    {
        $empty = array('is_form' => false, 'form_name' => '', 'element_id' => '', 'is_atomic' => false);

        if (is_object($node)) {
            $node = (array) $node;
        }
        if (!is_array($node)) {
            return $empty;
        }

        $el_type     = isset($node['elType']) ? $node['elType'] : '';
        $widget_type = isset($node['widgetType']) ? $node['widgetType'] : '';

        $is_classic_form = ('form' === $widget_type);
        $is_atomic_form  = ('e-form' === $el_type || 'e-form' === $widget_type);

        if (!$is_classic_form && !$is_atomic_form) {
            return $empty;
        }

        $settings = (isset($node['settings']) && is_array($node['settings'])) ? $node['settings'] : array();

        if ($is_atomic_form) {
            $raw_name = isset($settings['form-name']) ? $settings['form-name'] : '';
            if (is_array($raw_name)) {
                // Transformable atomic prop: [ '$$type' => 'string', 'value' => '...' ].
                $raw_name = isset($raw_name['value']) ? $raw_name['value'] : '';
            }
        } else {
            $raw_name = isset($settings['form_name']) ? $settings['form_name'] : '';
        }

        return array(
            'is_form'    => true,
            'form_name'  => is_string($raw_name) ? trim($raw_name) : '',
            'element_id' => isset($node['id']) ? (string) $node['id'] : '',
            'is_atomic'  => $is_atomic_form,
        );
    }
}

/* --------------------------------------------------------------------------
 * Discover every post/page/template that can hold an Elementor Form widget.
 *
 * Elementor keeps the form widget inside the `_elementor_data` meta of the post
 * that owns the document. That owner can be:
 *   - a normal post / page,
 *   - an Elementor Landing Page      (post type `e-landing-page`),
 *   - a Floating Buttons document    (post type `e-floating-buttons`),
 *   - an `elementor_library` entry   (popup, section, container, header,
 *     footer, loop item, ...)        <-- popup forms live here,
 *   - any public custom post type that has the Elementor editor enabled.
 *
 * All of Elementor's own CPTs are registered with `public => true`, so instead
 * of hard-coding a post-type list (which silently dropped popup forms saved as
 * `private`, floating-button forms and CPT forms) we ask WordPress for every
 * public post type and let the `_elementor_data` meta key do the filtering.
 *
 * Status: Elementor treats BOTH `publish` and `private` as "published"
 * (\Elementor\Core\Base\Document::is_published()). A popup that is live on the
 * front end but stored as `private` must therefore be included too.
 * -------------------------------------------------------------------------- */
$gscelef_form_post_types = get_post_types(array('public' => true));
unset($gscelef_form_post_types['attachment']);

/**
 * Filter the list of post types scanned for Elementor Form widgets when building
 * the Form Feeds "Select Form" dropdown.
 *
 * @since 1.3.5
 *
 * @param string[] $post_types Array of post type slugs.
 */
$gscelef_form_post_types = apply_filters(
    'gscelef_form_feed_form_post_types',
    array_values($gscelef_form_post_types)
);

/**
 * Filter the post statuses considered "live" when listing Elementor forms.
 *
 * Defaults to Elementor's own definition of a published document
 * (\Elementor\Core\Base\Document::is_published() -> publish | private).
 *
 * @since 1.3.5
 *
 * @param string[] $statuses Array of post status slugs.
 */
$gscelef_form_post_status = apply_filters(
    'gscelef_form_feed_form_post_status',
    array('publish', 'private')
);

// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Needed to fetch all Elementor-designed posts
$args = array(
    'post_type' => $gscelef_form_post_types,
    'post_status' => $gscelef_form_post_status,
    'posts_per_page' => -1,
    'no_found_rows' => true,
    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Needed to fetch all Elementor-designed posts
    'meta_query' => array(
        array(
            'key' => '_elementor_data',
            'compare' => 'EXISTS'
        )
    )
);

global $wpdb;

$forms_query = new WP_Query($args);
$all_elementor_forms = $forms_query->posts;

$feed = $wpdb->prefix . 'postmeta';
/* --------------------------------------------------------------------------
 * Get all Elementor feeds
 *
 * Backward compatibility support:
 * OLD:
 * meta_value = 'gscele_form_feeds'
 *
 * NEW:
 * meta_value = serialized array(
 *      'type'       => 'gscele_form_feeds',
 *      'element_id' => 'xxxx'
 * )
 * -------------------------------------------------------------------------- */
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
// Cached table-wide discovery; flushed whenever feed data changes.
$feedList = GSC_Elementor_Integration::get_cached_feed_rows( false );


$authenticated = get_option('elefgs_token');
$per = get_option('elefgs_verify');
$gselef_email_account = get_option('gsc_elementor_email_account');
$show_setting = 0;
$selected_method = '';


$selected_method = esc_html(__('Existing Client / Secret Key (Auto Setup)', 'gsheetconnector-for-elementor-forms'));


if (!empty($authenticated) && $per == "valid" && !empty($gselef_email_account)) {
$show_setting = 1;
} else { ?>


    <div class="gsc-setup-alert">
        <div class="gsc-alert-icon">
            <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#9a3412" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#9a3412" />
            </svg>
        </div>
        <div class="gsc-alert-content">
            <div class="feed-alert-header"><?php esc_html_e('Google Sheets Setup Required', 'gsheetconnector-for-elementor-forms'); ?></div>
            <p><?php esc_html_e('your selected Method is : ', 'gsheetconnector-for-elementor-forms'); ?><?php echo esc_html($selected_method); ?></p>
            <p><?php esc_html_e('To start sending form entries to Google Sheets, please connect your Google account first.', 'gsheetconnector-for-elementor-forms'); ?></p>
            <ul>
                <li><?php esc_html_e('✔ Click on the Sign in with Google button', 'gsheetconnector-for-elementor-forms'); ?></li>
                <li><?php esc_html_e('✔ Log in using your Google account', 'gsheetconnector-for-elementor-forms'); ?></li>
                <li><?php esc_html_e('✔ Select the Google account where your Sheets are stored', 'gsheetconnector-for-elementor-forms'); ?></li>
                <li><?php esc_html_e('✔ Grant access to: Google Drive & Google Sheets', 'gsheetconnector-for-elementor-forms'); ?></li>
                <li><?php esc_html_e('✔ Save the authentication code if prompted', 'gsheetconnector-for-elementor-forms'); ?></li>
            </ul>
            <a href="admin.php?page=gsheetconnector-elementor-config&tab=integration" class="gsc-alert-btn link-hover-white">
                <?php esc_html_e('Go to Integration Setup', 'gsheetconnector-for-elementor-forms'); ?>
            </a>
        </div>
    </div>


<?php }

if ($show_setting == 1) {
    ?>
    <div class="feed-error-message gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10 manual-margin d-none"></div>
    <div class="feed-success-message gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin d-none"></div>

    <!-- feed message display block -->
    <div class="gscefp-feed-error-message" class="d-none"></div>
    <div class="gscefp-feed-success-message" class="d-none"></div>

    <div class="heading mt-0"><?php echo esc_html__('Sheet Sync Feeds', 'gsheetconnector-for-elementor-forms'); ?></div>
    <p><?php echo esc_html__('Create, connect, manage, and monitor how your form submissions are automatically synced to Google Sheets in real time.', 'gsheetconnector-for-elementor-forms'); ?></p>


    <div class="elementor-main">
        <div class="elementor-row">
            <div>
                <button class="elementor-btn btn btn-primary mt-20" id="add-new-feed">
                    <?php echo esc_html__('+ Add Form Feed', 'gsheetconnector-for-elementor-forms'); ?>
                </button>
                <button class="elementor-close-btn btn btn-primary mt-20 d-none" id="close-feed">
                    <?php echo esc_html__('- Close Form Feed', 'gsheetconnector-for-elementor-forms'); ?>
                </button>
            </div>

            <div class="add-feed-form shadow-box mt-50 p-30">
                <div class="heading"><?php echo esc_html__('Create Sheet Sync Feeds', 'gsheetconnector-for-elementor-forms'); ?></div>
                <p><?php echo esc_html__('Select a form and give your feed a name to start syncing form submissions with Google Sheets in real time.', 'gsheetconnector-for-elementor-forms'); ?></p>


                <form method="post">

                    <div class="row">
                        <div class="col-4">
                            <div class="mr-10">
                                <label for="feed_name"><?php echo esc_html__('Feed Name', 'gsheetconnector-for-elementor-forms'); ?></label>
                                <input type="text" id="feed_name" class="feedName form-control mt-5" name="feed_name" />
                                <div class="input-msg d-none"><?php echo esc_html('Please fill out this field', 'gsheetconnector-for-elementor-forms'); ?></div>
                            </div>
                        </div>

                        <div class="col-4">
                            <div class="mr-10">
                                <label for="elementor_form_select"><?php echo esc_html__('Select Form', 'gsheetconnector-for-elementor-forms'); ?></label>
                                <div class="auto-select mt-5 w-100">
                                    <select id="elementor_form_select" name="elementorforms" class="elementorForms gsc-select">
                                        <option value=""><?php echo esc_html__('Select Form', 'gsheetconnector-for-elementor-forms'); ?></option>
                                        <?php
                                        function extract_elementor_forms($data)
                                        {
                                            $forms = [];
                                            foreach ($data as $element) {
                                                $info = gscelef_form_node_info($element);
                                                if ($info['is_form']) {
                                                    $forms[] = [
                                                        'form_name' => ('' !== $info['form_name'])
                                                            ? $info['form_name']
                                                            : esc_html__('Unnamed Form', 'gsheetconnector-for-elementor-forms'),
                                                        'element_id' => ('' !== $info['element_id'])
                                                            ? $info['element_id']
                                                            : esc_html__('Unknown Element ID', 'gsheetconnector-for-elementor-forms'),
                                                        'is_atomic' => ! empty($info['is_atomic'])
                                                    ];
                                                }
                                                if (isset($element['elements']) && is_array($element['elements'])) {
                                                    $forms = array_merge($forms, extract_elementor_forms($element['elements']));
                                                }
                                            }
                                            return $forms;
                                        }

                                        foreach ($all_elementor_forms as $f) {
                                            $form_id = $f->ID;
                                            $elementor_data = get_post_meta($form_id, '_elementor_data', true);
                                            $data = is_array($elementor_data) ? $elementor_data : json_decode($elementor_data, true);

                                            if ($data && is_array($data)) {
                                                $forms = extract_elementor_forms($data);
                                                foreach ($forms as $form) {
                                                    $form_name = $form['form_name'];
                                                    $element_id = $form['element_id'];
                                                    $form_source = ($f->post_type == 'elementor_library' && get_post_meta($f->ID, '_elementor_template_type', true) == 'popup') ? 'Popup: ' : 'Page/Post: ';
                                                    // Display-only tag so admins can tell Elementor 4 atomic forms
                                                    // apart from the classic Form widget. The option value is unchanged.
                                                    $form_type_tag = ! empty($form['is_atomic'])
                                                        ? ' ' . esc_html__('[Atomic Form]', 'gsheetconnector-for-elementor-forms')
                                                        : '';
                                                    echo '<option value="' . esc_attr($form_id . '|' . $element_id) . '">' . esc_html($form_source . $form_name . $form_type_tag . ' (Element ID: ' . $element_id . ')') . '</option>';
                                                }
                                            }
                                        }

                                        $metforms = get_posts(array(
                                            'post_type' => 'metform-form',
                                            'numberposts' => -1
                                        ));

                                        if (!empty($metforms)) {
                                            foreach ($metforms as $metform) {
                                                echo '<option value="' . esc_attr($metform->ID) . '">' . esc_html__('MetForm: ', 'gsheetconnector-for-elementor-forms') . esc_html($metform->post_title) . '</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                    <div class="input-msg d-none"><?php echo esc_html('Please fill out this field', 'gsheetconnector-for-elementor-forms'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-4 mt-25">
                            <div class="mr-10">
                                <input type="hidden" name="elementorform-ajax-nonce" id="elementorform-ajax-nonce" value="<?php echo esc_attr(wp_create_nonce('elementorform-ajax-nonce')); ?>" />
                                <!-- phpcs:ignore WordPress.Security.NonceVerification.Recommended -->
                                <input type="button" name="execute-submit-feed-elementor" class="gselef-free-feed-sub-btn btn btn-primary" value="<?php echo esc_attr__('Submit', 'gsheetconnector-for-elementor-forms'); ?>">
                                <span class="fld-fetch-load"></span>
                            </div>
                        </div>
                    </div> <!-- row #end -->
                </form>
            </div>
        </div>

        <div class="elementor-feeds-list form-feed-table-common mt-30">
            <table id="elementorformtable" class="full-table">
                <?php
                $feeds_per_page = 10;
                $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $total_feeds = count($feedList);
                $total_pages = ceil($total_feeds / $feeds_per_page);
                $start_index = ($current_page - 1) * $feeds_per_page;
                $current_feeds = array_slice($feedList, $start_index, $feeds_per_page);

                if (!empty($current_feeds)) {

                    echo '<tr>
                    
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Form ID', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Feed Name', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Form Name', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Page Name', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Timestamp', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Actions', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Spreadsheet Connected', 'gsheetconnector-for-elementor-forms') . '</th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">' . esc_html__('Status', 'gsheetconnector-for-elementor-forms') . '</th>
                    </tr>';

                    foreach ($current_feeds as $key => $value) {

                        $sr_no = $start_index + $key + 1;
                        $post_title = get_the_title($value->post_id);
                        $form_id = $value->post_id;

                        $elementor_data = get_post_meta($form_id, '_elementor_data', true);

                        $form_name = '';
                        $form_title = 'Unnamed Form';
                        $form_result = null;

                        if ($elementor_data) {

                            $data = json_decode($elementor_data, true);

                            if (is_array($data)) {

        /* ------------------------------------------
         * Handle old + new feed structure
         * ------------------------------------------ */

        $meta_value = maybe_unserialize($value->meta_value);

        $feed_element_id = '';

        // NEW feeds
        if (
            is_array($meta_value) &&
            isset($meta_value['element_id'])
        ) {

            $feed_element_id = sanitize_text_field(
                $meta_value['element_id']
            );
        }

        /* ------------------------------------------
         * NEW feeds -> element_id based
         * ------------------------------------------ */
        if (!empty($feed_element_id)) {

            $form_result = get_form_by_element_id(
                $data,
                $feed_element_id
            );

        } else {

            /* ------------------------------------------
             * OLD feeds support
             * ------------------------------------------ */
            $form_result = get_form_name($data);
        }

        if (
            is_array($form_result) &&
            !empty($form_result['form_name'])
        ) {

            $form_name = $form_result['form_name'];
        }
    }
}

// MetForm forms have no `_elementor_data` at all, so $form_name is still
// empty at this point for them. The feed's post_id IS the metform-form CPT
// post id, so that post's own title (already fetched above as $post_title)
// is the form name - matching the "MetForm: " convention already used by
// the New Feed form-picker dropdown.
if (empty($form_name) && 'metform-form' === get_post_type($form_id)) {
    $form_name = $post_title;
}

if (!empty($form_name)) {
    // Display-only: tag feeds that belong to an Elementor 4 atomic form or a
    // MetForm form. Reuses the structural is_atomic flag from
    // gscelef_form_node_info(); the stored feed name / form ID / element ID
    // are untouched either way.
    if (is_array($form_result) && !empty($form_result['is_atomic'])) {
        $form_title = 'Atomic Form : ' . $form_name;
    } elseif ('metform-form' === get_post_type($form_id)) {
        $form_title = 'MetForm: ' . $form_name;
    } else {
        $form_title = $form_name;
    }
} else {
    $form_title = 'Unnamed Form';
}

/* timezone */
$timezone_string = get_option('timezone_string');
if (!empty($timezone_string)) {
    $display_timezone = $timezone_string;
} else {
    $offset = get_option('gmt_offset');
    $hours = (int)$offset;
    $minutes = abs(($offset - $hours) * 60);
    $sign = ($offset < 0) ? '-' : '+';
    $display_timezone = 'UTC' . $sign . abs($hours);
    if ($minutes > 0) {
        $display_timezone .= ':' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
    }
}

/* status */
$status = get_post_meta($value->meta_id, 'gselef_status', true);

/* row class */
$row_class = ($status == 0) ? 'row-disabled' : '';

/* spreadsheet connection: this feed's own saved sheet settings, with the values the writer requires */
$sheet = get_post_meta($value->meta_id, 'gscele_form_feeds', true);
$sheet = is_array($sheet) ? $sheet : array();
$sheet_connected = false;
$sheet_id = (string) ($sheet['sheet-id'] ?? '');
$tab_id = (string) ($sheet['tab-id'] ?? ''); // "0" is a valid tab ID

if ('' !== $sheet_id && !empty($sheet['sheet-tab-name']) && '' !== $tab_id) {
    $sheet_connected = true;
    $dot_state = 'connected';
    $sheet_label = (!empty($sheet['sheet-name']) ? $sheet['sheet-name'] : __('View Spreadsheet', 'gsheetconnector-for-elementor-forms')) . ' - ' . $sheet['sheet-tab-name'];
    $sheet_cell = '<a href="' . esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($sheet_id) . '/edit#gid=' . rawurlencode($tab_id)) . '" target="_blank" rel="noopener noreferrer" class="text-decoration-none">' . esc_html($sheet_label) . '</a>';
} else {
    $dot_state = 'not-connected';
    $sheet_cell = '<span class="text-gray">' . esc_html__('Not Connected', 'gsheetconnector-for-elementor-forms') . '</span>';
}

echo '<tr id="feed-' . esc_attr($value->meta_id) . '" class="' . esc_attr($row_class) . '">



<td class="pt-15 pb-15 pl-20 pr-20 text-left">' . esc_html($value->post_id) . '</td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left">
<div class="feed-info">
<div class="feed-title">' . esc_html($value->meta_key) . '</div>
</div>
</td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left">' . esc_html($form_title) . '</td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left">' . esc_html($post_title) . '</td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left">' . esc_html($display_timezone) . '</td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left">
<div class="feed-info d-flex align-center">
<div class="feed-edit-option">

<a href="' . esc_url(get_permalink($value->post_id)) . '" target="_blank">
<i class="fa-regular fa-eye"></i></a>

<a href="?page=gsheetconnector-elementor-config&tab=form_feed_settings&form_id=' . esc_attr($value->post_id) . '&feed_id=' . esc_attr($value->meta_id) . '">
<i class="fa-regular fa-pen-to-square"></i></a>

<a href="#" class="delete elementor-gs-btn delete-feed" data-form-id="' . esc_attr($value->post_id) . '" data-feed-id="' . esc_attr($value->meta_id) . '">
<i class="fa-regular fa-trash-can"></i></a>

</div>

<span class="loading-sign-delete-feed-elegs' . esc_attr($value->meta_id) . '">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
</div>
</td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left"><div class="d-flex align-center gap-5"><span class="gsc-status-dot ' . $dot_state . '"></span>' . $sheet_cell . '</div></td>

<td class="pt-15 pb-15 pl-20 pr-20 text-left gselef-free_elementorform_status">
<div class="custom-check">

<input type="checkbox"
class="check-toggle gselef-status-toggle"
id="gselef-free_elementorform_status_' . esc_attr($value->meta_id) . '"
data-feed-id="' . esc_attr($value->meta_id) . '" data-sheet-connected="' . ($sheet_connected ? '1' : '0') . '" data-feed-url="' . esc_url('?page=gsheetconnector-elementor-config&tab=form_feed_settings&form_id=' . $value->post_id . '&feed_id=' . $value->meta_id) . '"
value="1"
' . checked($sheet_connected && 1 === (int) $status, true, false) . '>

<label for="gselef-free_elementorform_status_' . esc_attr($value->meta_id) . '" class="button-toggle"></label>
<span class="gselef-feed-status-spinner"></span>

</div>
</td>

</tr>';
}
}
?>
</table>

<!--  Delete feed popup start -->
<div id="gselef-free-delete-feed-confirm-popup" class="gselef-free-delete-feed-popup-overlay d-none">
    <div class="gselef-free-delete-feed-popup text-center">

        <div class="gsc-modal-icon">
            <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none"
            xmlns="http://www.w3.org/2000/svg">
            <path
            d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z"
            stroke="#d97706" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
            <path
            d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z"
            fill="#d97706"></path>
        </svg>
    </div>

    <div class="gsc-modal-title">
        <?php echo esc_html__('Delete Feed', 'gsheetconnector-for-elementor-forms'); ?>
    </div>

    <p class="gsc-modal-text">
        <?php echo esc_html__('Are you sure you want to Delete Feed.', 'gsheetconnector-for-elementor-forms'); ?>
    </p>

    <div class="popup-actions d-flex justify-center gap-10">

        <button type="button" class="btn deactivate-btn" id="gselef-free-delete-feed-popup-cancel">
            <?php echo esc_html__('Cancel', 'gsheetconnector-for-elementor-forms'); ?>
        </button>

        <button type="button" class="btn btn-primary" id="gselef-free-delete-feed-popup-confirm">
            <?php echo esc_html__('Delete', 'gsheetconnector-for-elementor-forms'); ?>
        </button>

    </div>

</div>
</div>
<!--  Delete feed popup end -->
<!-- Spreadsheet connection required popup -->
<div id="gselef-free-feed-not-connected-popup" class="gselef-free-delete-feed-popup-overlay d-none">
    <div class="gselef-free-delete-feed-popup text-center">
        <div class="gsc-modal-title"><?php echo esc_html__('Google Sheet Connection Required', 'gsheetconnector-for-elementor-forms'); ?></div>
        <p class="gsc-modal-text"><?php echo esc_html__('Connect this feed to a Google Sheet before changing its status to enabled.', 'gsheetconnector-for-elementor-forms'); ?></p>
        <div class="popup-actions d-flex justify-center gap-10">
            <button type="button" class="btn deactivate-btn gselef-free-feed-not-connected-close"><?php echo esc_html__('Close', 'gsheetconnector-for-elementor-forms'); ?></button>
            <a id="gselef-free-connect-feed-link" class="btn btn-primary link-hover-white" href="#"><?php echo esc_html__('Connect Feed', 'gsheetconnector-for-elementor-forms'); ?></a>
        </div>
    </div>
</div>
<!-- pagination -->

<?php if ($total_pages > 1) :
    $paged = 1;

    if (
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin pagination parameter.
        isset( $_GET['paged'] )
    ) {
        $paged =
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin pagination parameter.
        absint( wp_unslash( $_GET['paged'] ) );
    }

    $page = '';

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page parameter.
    if ( isset( $_GET['page'] ) ) {
        $page =
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page parameter.
        sanitize_text_field( wp_unslash( $_GET['page'] ) );
    }

    $base_url = add_query_arg(
        array(
            'page'  => $page,
            'tab'   => 'form_feed_settings',
            'paged' => '%#%',
        ),
        admin_url( 'admin.php' )
    );

    $pagination = paginate_links(
        array(
            'base'      => $base_url,
            'format'    => '',
            'prev_text' => esc_html__( '« Prev', 'gsheetconnector-for-elementor-forms' ),
            'next_text' => esc_html__( 'Next »', 'gsheetconnector-for-elementor-forms' ),
            'total'     => (int) $total_pages,
            'current'   => (int) $paged,
            'type'      => 'array',
        )
    );
    ?>

    <div class="gscefp-pagination mt-40 text-center">
        <ul class="gsc-pagination-list">
            <?php if (!empty($pagination)) : ?>
                <?php foreach ($pagination as $page_link) : ?>
                    <li><?php echo wp_kses_post($page_link); ?></li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>

<?php endif; ?>
</div>
</div>
<?php }

/**
 * Get first form name (Old feeds support)
 *
 * Recognises both the classic Form widget and the Elementor 4 atomic `e-form`
 * element via gscelef_form_node_info().
 */
function get_form_name($data)
{
    foreach ($data as $widget) {

        if (is_array($widget) || is_object($widget)) {

            $info = gscelef_form_node_info($widget);

            if ($info['is_form']) {

                return array(
                    'form_name'  => $info['form_name'],
                    'element_id' => $info['element_id'],
                    'is_atomic'  => ! empty($info['is_atomic']),
                );
            }

            if (
                isset($widget['elements']) &&
                is_array($widget['elements'])
            ) {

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
 * Get form by Elementor element ID (New feeds support)
 *
 * Recognises both the classic Form widget and the Elementor 4 atomic `e-form`
 * element via gscelef_form_node_info().
 */
function get_form_by_element_id($data, $target_element_id)
{
    foreach ($data as $widget) {

        if (is_array($widget) || is_object($widget)) {

            $info = gscelef_form_node_info($widget);

            if (
                $info['is_form'] &&
                '' !== $info['element_id'] &&
                $info['element_id'] === $target_element_id
            ) {

                return array(
                    'form_name'  => $info['form_name'],
                    'element_id' => $info['element_id'],
                    'is_atomic'  => ! empty($info['is_atomic']),
                );
            }

            if (
                isset($widget['elements']) &&
                is_array($widget['elements'])
            ) {

                $found = get_form_by_element_id(
                    $widget['elements'],
                    $target_element_id
                );

                if ($found) {
                    return $found;
                }
            }
        }
    }

    return null;
}
?>