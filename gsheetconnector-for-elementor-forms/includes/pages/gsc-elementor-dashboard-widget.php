<?php
/*
 * Elementor Forms Google Sheet Connector Dashboard Widget
 * @since 1.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
  exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals
?>

<div class="dashboard-content">
  <?php
  $elementorgs_connector_service = new GSC_Elementor_Integration();
  $forms_feeds_list              = $elementorgs_connector_service->get_dashboard_widget_feeds();
  ?>
  <div class="main-content">
    <div>
      <p><?php echo esc_html__('Elementor Forms Connected with Google Sheets.', 'gsheetconnector-for-elementor-forms'); ?></p>

      <?php if (!empty($forms_feeds_list)) : ?>
        <div class="elementor-table-wrap">
          <table class="widget-table elementor-table">
            <thead>
              <tr>
                <th><?php esc_html_e('Form Name', 'gsheetconnector-for-elementor-forms'); ?></th>
                <th><?php esc_html_e('Feed Name', 'gsheetconnector-for-elementor-forms'); ?></th>
                <th><?php esc_html_e('Sheet Name', 'gsheetconnector-for-elementor-forms'); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($forms_feeds_list as $feed_item) :
                $sheet_label = '' !== $feed_item['sheet_name']
                  ? $feed_item['sheet_name'] . ' — ' . $feed_item['tab_name']
                  : __('Sheet URL', 'gsheetconnector-for-elementor-forms');
                ?>
                <tr>
                  <td><?php echo esc_html($feed_item['form_name']); ?></td>
                  <td>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=gsheetconnector-elementor-config&tab=form_feed_settings&form_id=' . $feed_item['form_id'] . '&feed_id=' . $feed_item['feed_id'])); ?>" target="_blank">
                      <?php echo esc_html($feed_item['feed_name']); ?>
                    </a>
                  </td>
                  <td>
                    <a href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($feed_item['sheet_id']) . '/edit#gid=' . rawurlencode($feed_item['tab_id'])); ?>" target="_blank" rel="noopener noreferrer">
                      <?php echo esc_html($sheet_label); ?>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else : ?>
        <p><?php echo esc_html__('No Elementor Forms are connected with Google Sheets', 'gsheetconnector-for-elementor-forms'); ?></p>
      <?php endif; ?>

      <style>
        .elementor-table td {
          font-size: 13px;
          line-height: 1.5em;
          padding: 10px 10px;
        }

        .elementor-table th {
          text-align: left;
          padding: 12px 14px;
          color: #6b7280;
          font-size: 14px;
          font-weight: 600;
          letter-spacing: 0.04em;
          text-transform: capitalize;
          border-bottom: 1px solid #e5e7eb;
        }

        table.elementor-table thead th {
          position: sticky;
          top: 0;
          z-index: 1;
          background: #fff;
        }

        /* Odd / even row colors */
        .elementor-table tbody tr:nth-child(odd) {
          background-color: #f6f7f7;
        }

        .elementor-table tbody tr:nth-child(even) {
          background-color: #ffffff;
        }

        .elementor-table-wrap {
          max-height: 210px;
          overflow-y: auto;
          border: 1px solid #e5e7eb;
          width: fit-content;
        }

        .postbox-header .hndle {
          justify-content: flex-start !important;
        }
      </style>
    </div>
  </div> <!-- main-content end -->
</div> <!-- dashboard-content end -->
