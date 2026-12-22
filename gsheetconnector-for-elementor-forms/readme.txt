=== GSheetConnector - Elementor Forms Google Sheet Connector to Sync Submissions to Google Sheets ===
Contributors: westerndeal, abdullah17, gsheetconnector
Donate link: https://www.paypal.me/WesternDeal
Tags: elementor, elementor forms, elementor addons, metform google sheets, atomic forms
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Author URI: https://www.gsheetconnector.com/

Sync Elementor Forms, Elementor Atomic Forms, and MetForm to Google Sheets in real-time with secure Google Sheets integration and automatic form submission sync.

== Description ==

**GSheetConnector for Elementor Forms** is a powerful **Elementor Google Sheets integration plugin** that connects Elementor Forms, Elementor Atomic Forms, and MetForm directly to Google Sheets.

GSheetConnector acts as a secure bridge between your WordPress site, Elementor Pro Forms, Elementor Atomic Forms, or MetForm, and Google Sheets — enabling real-time form submission sync and automated spreadsheet management without manual exports.

Automatically sync Elementor form submissions to Google Sheets in real-time and eliminate manual exports, CSV downloads, or copy-paste workflows. Every submission is securely transferred to your selected Google Spreadsheet instantly after form submission.

Whether you collect leads, contact inquiries, bookings, registrations, or customer data, GSheetConnector ensures reliable Google Sheets sync and structured spreadsheet management directly from your WordPress site.

Built specifically for Elementor Pro Forms, Elementor Atomic Forms, and MetForm, this plugin delivers seamless Google Sheets integration with secure authentication and automatic data synchronization.

== Why Choose GSheetConnector? ==

✔ Sync Elementor Forms to Google Sheets instantly  
✔ Direct Google Sheets integration without third-party automation tools like Zapier  
✔ Support for Elementor Pro Forms, Elementor Atomic Forms, and MetForm  
✔ Secure Google OAuth 2.0 authentication  
✔ Lightweight, fast, and performance optimized  

Built specifically for Elementor Pro Forms, Elementor Atomic Forms, and MetForm users who need secure, real-time Google Sheets integration and reliable form submission sync.

== How Elementor to Google Sheets Sync Works ==

When a visitor submits an Elementor Form (Elementor Pro), Elementor Atomic Form, or MetForm (Free or Pro), GSheetConnector automatically syncs the form submission to Google Sheets in real-time by creating a new row in your connected Google Spreadsheet.

All standard and advanced form field types are supported. Submission date is recorded automatically, with extended metadata available in the Pro version.

Secure Google OAuth authentication ensures safe data transfer without complex API configuration.

== Core Features (Free Version) ==

= Real-Time Elementor Forms to Google Sheets Sync =
Automatically sync Elementor Forms, Elementor Atomic Forms, and MetForm submissions to Google Sheets in real-time.

= One-Time Google Authentication =
Authenticate once and enable continuous automatic form submission sync.

= Field & Column Mapping =
Map Elementor form fields directly to Google Sheet columns.

= Submission Date Capture =
Automatically record submission date with every form entry.

= View Connected Google Spreadsheet =
Access your linked Google Sheet directly from plugin settings.

= Secure Google OAuth Authentication =
Includes one-click Google authentication using official Google APIs.

= Full Compatibility =
Works with Elementor Pro Forms, Elementor Atomic Forms, MetForm (Free & Pro), latest WordPress versions, and modern PHP environments.

== 🛠️ How to Send Elementor Forms Entries to Google Sheets ==

After installing and activating GSheetConnector:

= Step 1: Authenticate with Google =
Use the one-click Google authentication button to securely connect your WordPress site to your Google Sheets account.

= Step 2: Configure Sheet Details =
Enter your Google Sheet Name, Sheet ID, Tab Name, and Tab ID inside plugin settings or within the Elementor Form editor under “Actions After Submit” → select “GSheetConnector”.

= Step 3: Match Form Fields with Sheet Columns =
Ensure your Google Spreadsheet has column headers in the first row that match your Elementor form field labels.

Save and submit a test form — your data will sync to Google Sheets in real-time.

== 🚀 Pro Features ==

Upgrade to Elementor Forms Google Sheets Connector PRO for advanced automation and enhanced control.

= Automatic Header Creation =
Generate Google Sheet column headers automatically from form fields.

= Synchronize Existing Entries =
Sync previously submitted Elementor, Elementor Atomic Form, or MetForm entries.

= Advanced Field & Column Management =
Edit, reorder, enable, or disable specific form fields before syncing.

= Extended Submission Metadata =
Capture submission time, IP address, browser info, and additional metadata.

= Freeze Header Rows =
Freeze header rows in Google Sheets for better readability.

= Header & Row Styling =
Customize header colors and alternate row styling.

= Manual API & Service Account Authentication =
Supports manual Google API configuration and Service Account authentication.


== Live Demo & Resources ==

[Homepage](https://www.gsheetconnector.com/) | [Documentation](https://www.gsheetconnector.com/docs/elementor-google-sheet-connector) | [Support](https://www.gsheetconnector.com/support/) | [Demo](https://demo.gsheetconnector.com/elementor-forms-gsheetconnector-pro/) | [Premium Version](https://www.gsheetconnector.com/elementor-forms-google-sheet-connector-pro?wp-repo)

== 🌟 About GSheetConnector ==

Part of the GSheetConnector suite, supporting over 80,000 WordPress users worldwide across multiple Google Sheets integrations.

GSheetConnector provides Google Sheets integrations for popular WordPress forms and WooCommerce, helping automate data syncing without writing code.

== Important Notes ==

Ensure your Google Sheet Name, Sheet ID, Tab Name, Tab ID, and Column Headers match exactly with the values entered in plugin settings.

• Use exact form field labels as column headers  
• Avoid special characters in column names  
• Keep column headers consistent with form field labels  

Proper formatting ensures accurate real-time Elementor to Google Sheets synchronization.

== Frequently Asked Questions ==

= Why is my Elementor form submission spinning and not sending data to Google Sheets? =

Check the Integration tab and click “View Debug Log” for error details.  
Ensure WordPress debugging is enabled:  
https://www.gsheetconnector.com/docs/general/how-to-enable-debugging-in-wordpress

Confirm your authenticated Google email is visible under Integration settings.

If issues persist, send error logs to helpdesk@gsheetconnector.com.

= I configured the plugin, but entries are not syncing to Google Sheets. What should I check? =

Verify:

1. Google authentication is valid  
2. Sheet Name, Sheet ID, Tab Name, and Tab ID are correct  
3. Column headers match Elementor form field labels exactly  

Avoid using dynamic mail tags as column headers.

= Can I sync multiple Elementor forms to different Google Sheets? =

Yes. Each form can connect to a different Google Spreadsheet.  
Pro version supports multiple feeds per form.

= Does this plugin work with Elementor Free? =

No. Elementor Pro is required for the Form widget.

= Is MetForm supported? =

Yes. MetForm (Free & Pro) is supported.

= Are Elementor Atomic Forms supported? =

Yes. Elementor Atomic Forms are supported for Google Sheets synchronization.

= Why do I see “This app isn’t verified”? =

This appears when using custom API credentials (Pro).  
Free version uses simplified one-click authentication.

= Why do I see “Range exceeds grid limits”? =

Increase rows or columns in your Google Sheet.

= Is manual API configuration required? =

No. Free version supports one-click authentication.  
Manual API and Service Account options are available in Pro.

== Installation ==

1. Upload `gsheetconnector-for-elementor-forms` to `/wp-content/plugins/` or install via Plugins screen.
2. Activate the plugin.
3. Navigate to Elementor Form → Google Sheets.
4. Integration Tab – Authenticate your Google account and configure sheet details.

Alternatively, open the Elementor editor → select the Form widget → enable “Actions After Submit” → choose “GSheetConnector” → enter your sheet details.

Your Elementor Forms, Elementor Atomic Forms, and MetForm submissions will now sync automatically.

== Screenshots ==

1. Google Sheets Integration setup with Authentication and required Permissions.
2. Creating a Form.
3. How to create feeds, display the Sheet Name and Tab Name, manually enter Field Header Names in the connected Google Sheet, and submit the form.
4. General Settings including the “Delete Plugin Data on Uninstall” option.
5. Role Permissions.
6. Version Control.
7. System Status.


== Changelog ==

= 1.4.3 (22-12-2026) =
* Improved: Set GDPR & Privacy toggles to OFF by default for new installations while preserving existing users' saved settings.
* Improved: Prevented feed activation when a Google Spreadsheet is not connected, with a notification prompting users to connect a spreadsheet first.
* Improved: Displayed both the spreadsheet name and tab name in the Spreadsheet Connected column on the Form Feeds page.
* Improved: Added a loading indicator to the feed Status toggle when enabling or disabling feeds.
* Improved: Added support for displaying and mapping fields from both legacy Elementor-widget-based MetForm forms and new MetForm Builder forms.
* Improved: Updated the Elementor Forms Dashboard widget to display connected forms, feed names, and Google Spreadsheet names with tab links.
* Improved: Added display-only previews of PRO features, including Sheet Sorting, Cron Settings, Conditional Logic, Sync All, and Sync by Date Range, to the Elementor Free Edit Feed page.
* Fixed: Resolved an issue where Form Feeds pagination links redirected users to the Dashboard tab instead of keeping them on the Form Feeds tab.

= 1.4.2 (17-12-2026) =
* Added: Spreadsheet Connected column to the Elementor Form Feeds tab to display the Google Spreadsheet connection status for each feed, including a direct link to the connected spreadsheet.
* Added: Download Spreadsheet icon to the Elementor Form Feed settings, allowing users to download the connected Google Spreadsheet as an XLSX file.
* Improved: Simplified the Edit Feed interface by removing the Reset button and its associated functionality.
* Fixed: Resolved an issue with the Elementor **Actions After Submit** integration where form submissions were not being added to Google Sheets when using worksheets with non-zero Tab IDs. Ensured correct worksheet Tab ID handling in both Automatic and Manual methods and improved error logging for failed submissions.

= 1.4.1 (24-11-2026) =
* Fixed: Security vulnerabilities by adding capability checks to AJAX handlers to prevent unauthorized users from modifying Google authentication settings, disconnecting integrations, or deleting feeds.
* Fixed: File System Permissions status display in the System Status tab.
* Fixed: Copy System Status functionality to include file system directory paths and their writable status.
* Removed: Obsolete Dashboard feed pagination code and improved feed loading behavior while retaining the scrollable feed list.

= 1.4.0 (14-11-2026) =
* Fixed: Added missing capability checks to authenticated AJAX handlers to prevent unauthorized users from accessing Elementor Google Sheets integration actions.

= 1.3.9 (13-11-2026) =
* Added: GDPR & Privacy Policy tab to manage the GDPR notice shown below Elementor forms, the Privacy Policy page notice and an optional "Powered by GSheetConnector" credit.
* Added: Entries analytics on the Dashboard tab (stat cards, form filter, "Entries Over Time" chart and "Entries by Status" chart) built from Elementor Pro form submissions.
* Added: Google authentication and plugin review notices are now shown on all WordPress admin pages (until authenticated / until dismissed), with the same dismiss options as the plugin page.
* Added: JetFormBuilder Google Sheet Connector to the Extensions tab.
* Improved: The GDPR notice and "Powered by" credit now also appear below Elementor Atomic Forms and MetForm forms (widget, shortcode and form page), and MetForm forms can be selected and previewed in the GDPR & Privacy Policy tab.
* Improved: Google OAuth token and API credentials are now stored encrypted (existing saved data is migrated automatically).
* Improved: The last connected Google account email is now shown on the sign-in screen, in the expired-authentication message and in the deactivate popup.
* Fixed: A failed Google authentication no longer leaves the integration looking connected and hides the "Sign in with Google" button.
* Fixed: Extensions tab detected and linked the wrong plugins for Fluent Forms, WP Core, Gravity Forms Pro, Ninja Forms Pro, WPForms Pro, Formidable Pro, Avada, Divi, WooCommerce Pro and Easy Digital Downloads. Plugin paths, download links and host-plugin checks now match the installed GSheetConnector plugins.

= 1.3.8 (26-10-2026) =
* Fixed: Resolved an issue where form submissions from Elementor Global Widget forms were not syncing to Google Sheets.
* Fixed: Resolved a PHP fatal error caused by an undefined global variable in the Global Widget form submission process.

= 1.3.7 (09-10-2026) =
* Improved: Optimized Elementor form feed data retrieval by caching feed queries, reducing repeated database scans and improving overall database performance and resource usage.
* Updated: Updated Freemius integration code and related files.

= 1.3.6 (30-09-2026) =
* Fixed: Resolved plugin activation and compatibility issues on WordPress Multisite, including per-site and network activation with Elementor and supported integrations.

= 1.3.5 (12-09-2026) =
* Added: Compatibility with Elementor Atomic Forms, including Google Sheets submission synchronization, form and field detection, field mapping, date picker, file upload, Select, Checkbox, and Radio field support.
* Improved: Elementor Atomic Forms are now identified in the Form Feeds and Edit Feed pages with the correct form name and "[Atomic Form]" label.
* Fixed: Atomic Form fields with connected Label widgets are now correctly mapped to their corresponding Google Sheet columns.
* Fixed: Elementor Forms inside private Elementor templates, Popups, Landing Pages, Floating Buttons, and custom post types are now correctly detected in the Form Feeds dropdown.
* Fixed: MetForm feeds now correctly display the MetForm name instead of "Unnamed Form" in the Form Feeds and Edit Feed pages.

= 1.3.4 (27-08-2026) =
* Fixed: Fixed an issue where renamed Google Sheet tab names were not refreshed and displayed correctly in the Elementor Forms feed settings.

= 1.3.3 (22-08-2026) =
* Added: Connected feeds table with pagination to the Dashboard for quick access to Google Sheet connections.
* Fixed: Improved the Elementor Forms dashboard widget to correctly display connected feed names and Google Sheet names, with clickable sheet links that open the configured Google Sheet directly.

= 1.3.3-beta2 (19-06-2026) =
* Improved: Optimized form feed retrieval using WordPress object caching to improve performance and reduce database load.
* Improved: Added backward compatibility support for both legacy and new feed structures.
* Fixed: Improved feed detection and processing for Elementor and MetForm integrations.

= 1.3.3-beta1 (18-06-2026) =
* Improved: Optimized feed retrieval queries with caching to reduce database load and improve performance.

= 1.3.2 (17-06-2026) =
* Improved: Optimized bundled library files by including only required components.
* Fixed: Enhanced compatibility with PHP 8.x versions.

= 1.3.1 (13-05-2026) =
* Added: Support for handling multiple Elementor forms on the same page by syncing submissions only to their respective Google Sheet feeds using Elementor Form Element ID mapping.
* Added: Delete alert message and confirmation popup in Feed Settings.
* Added: Pagination support in the Feed Settings page.
* Added: Status toggle functionality with improved UI handling.
* Added: Admin notice slider for plugin announcements, reviews, upgrade prompts, and authentication reminders.
* Added: Dashboard tab for quick access to plugin information, notices, and settings.
* Improved: Feed table row UI to properly reflect disabled feed status.
* Improved: Overall Feed Settings UI and user experience.
* Fixed: Proper handling and display of error messages when required Google Sheets and Google Drive permissions are not granted in the Integration tab.
* Fixed: Improved handling of invalid OAuth tokens to prevent repeated debug log entries on page refresh.
* Fixed: An issue where sheet details were not being saved in the Edit Feed settings when the Tab ID value was set to 0 or similar values.

= 1.3.0 (17-04-2026) =
* Added: Status functionality in Elementor Feed Settings.
* Added: Option to delete plugin data upon uninstall.
* Added: Debug log table for improved error tracking and monitoring.
* Added: One-time migration to update existing feed records by setting the gselef_status meta field for previously created entries.
* Improved: Major UI overhaul with improved layout, design, and user experience.

= 1.2.9 (25-02-2026) =
* Added: Compatibility for Elementor Landing Pages in the Feed Settings dropdown.

= 1.2.8 (20-02-2026) =
* Fixed: Compatibility issues with GSheetConnector for Elementor Free and Pro.

= 1.2.7 (16-02-2026) =
* Fixed: Data not being saved to the Google Sheet if sheet settings are done under Elementor Page -> Form -> GSheetConnector ( Action After Submit ).

= 1.2.6 (24-12-2025) =
* Fixed: An issue where special characters (such as &, ", and ') were being encoded when syncing form data. Input values are now properly sanitized before saving to Google Sheets.

= 1.2.5 (21-11-2025) =
* Fixed: Responsive CSS.

= 1.2.4 (24-09-2025) =
* Added: Extensions tab.
* Updated: Readme file updated.
* Fixed: UI improvements.

= 1.2.3 (05-09-2025) =
* Fixed: security issue while fetching sheet details on Integration page and Elementor editor.

= 1.2.2 (07-08-2025) =
* Fixed : After selecting a sheet and a tab name in the Elementor widget, the tab name selection disappears (gets removed) after some time — possibly after page reload or re-render.
* Fixed : MetForm compatibility for form feeds.

= 1.2.1 (21-07-2025) =
* Fixed: Solved  Licensing/Trademark issues in main plugin file and readme.
* Removed direct links to 5-star reviews to comply with WordPress plugin guidelines.
* Updated “Tested Up To” value to reflect compatibility with the latest WordPress version.
* Replaced static <script> and <link> tags with wp_enqueue_script and wp_enqueue_style for proper asset loading and dependency management.
* Eliminated all remote file inclusions to improve security and meet WordPress repository requirements.
* Removed plugin folder write operations and any instructions requiring users to manually edit/write files inside the plugin directory.
* Escaped all variables and options before outputting to the frontend or admin interface.
* Replaced generic function/class/constant/option names with properly prefixed versions to avoid naming collisions.
* Corrected text domain to match the plugin slug for consistent internationalization support.
* Blocked direct file access by adding appropriate file-level checks (e.g., defined( 'ABSPATH' ) || exit;).
* Implemented proper nonce verification and security best practices throughout AJAX and form submissions.
* Passed Plugin Check review with all critical issues resolved.

= 1.0.25 = (17-06-2025)
* Improved: MetForm settings are now organized under the "Form Feed Settings" section for better accessibility.
* Added: Manual sheet configuration options are now available within the Elementor form's Page Settings panel.
* Added: Date and time fields are now included in MetForm submissions.
* Enhanced: A new section showcasing MetForm PRO features has been added.
* Added: Date and time fields are now included in elementor form submissions.
* Added: "Run Activation" button to resolve the "Something went wrong!" error if it appears.

= 1.0.24 = (21-04-2025)
* Added: Moved saving of credentials to database for Auto API Integration.

= 1.0.23 = (05-02-2025)
* Fixed : Minor UI changes.

= 1.0.22 = (03-02-2025)
* Fixed : Uncaught fatal error (json_decode).

= 1.0.21 = (27-01-2025)
* Fixed : Minor UI changes.

= 1.0.20 = (04-01-2025)
* Added PRO showcase: Date Filter for Sync - Added a date filter option to streamline syncing for users handling large data entries.
* Added: Advanced Feed Settings - Introduced an improved configuration system for better usability.
* Added: The "Copy Log" button has been added.
* Deprecated: Manual Client/Secret Key - Replaced with Google API Configuration for enhanced security and simplicity.
* Fixed: Enhanced Form Feed Settings UI - Upgraded the user interface for improved design and usability.
* Fixed: Addressed various CSS issues and made small adjustments for a smoother experience.
* Fixed: CF7 GSheetConnector Conflict Resolved - Fixed compatibility issues for seamless integration.
* Fixed: Undefined error when clicking the "Copy to Clipboard" button in the System Info tab.
* Fixed: The issue with the Debug Log view and the close button has been fixed.
* Fixed: Dashboard widget formatting has been improved.

= 1.0.19 = (21-08-2024)
* Fixed : Google hasn’t verified this app error.

= 1.0.18 = (15-07-2024)
* Fixed: Some fields to show in sheet, while Enabling Manual Adding Headers for Fields entering into the Google Sheet.
* Added: UI changes for showcasing PRO Features.

= 1.0.18-beta1 = (01-07-2024)
* Compatibility : Compatible with PRO Elements Plugin.

= 1.0.17 = (04-05-2024)
* Fixed : undefined array key issues.

= 1.0.16 = (12-04-2024)
- UI Changes.

= 1.0.15 = (07-03-2024)
* UI and Add links for support,docs,upgrade to pro.
* Changed UI of MetForm Settings Page.

= 1.0.14 = (12-01-2024)
* Fixed data saving issue when both free and pro versions are active. 
* Fixed plugin not getting activated for multisite setup.

= 1.0.13 = (30-12-2023)
* Fixed validate parent plugin exists or not then show alert message display issue.

= 1.0.12 = (18-12-2023)
* Compatible with metform to send metforms submissions to google sheet, option given in Elementor --> Google Sheet, Metform Tab will be seen if Metforms is installed.

= 1.0.11 = (26-10-2023)

* Updated Google API Client Library to Version-2.12.6
* Redesigned plugin Debug log, System Status and WordPress debug log view for improved functionality and user experience.
* Developed a streamlined mechanism of Debug Log View And Close.
* For users without Google Drive and Google Sheets permissions for Authentication displayed an alert with a message.
* Fixed plugin not getting activated for multisite setup.

= 1.0.10 = (14-08-2023)

* Fixed Vulnerability to ensure data security.
* UI Changes.
* Added system status tab to assists in troubleshooting.

= 1.0.9  = (05-07-2023)
* Updated Freemius SDK version to 2.5.10

= 1.0.8 = (17-05-2023)
* compatible with pro-element plugins.


= 1.0.7 = (27-04-2023)
* Fixed : Vulnerabilities issue resolved.

= 1.0.6 = (16-03-2023)
* Fixed : New tabs are not showing in google sheet tab drop-down.

= 1.0.5 = (06-03-2023)
* Fixed : Solved compatiblity issue with Elementor Forms Google Sheet Connector Pro plugins with header of google sheet.
* Fixed : Permission validation displayed with authentication of google, if not given permissions.

= 1.0.4 = (30-11-2022)
* Fixed : Solved compatiblity issue with Elementor Forms Google Sheet Connector Pro plugins.

= 1.0.3 = (10-11-2022)
* Fixed : undefined class issues.

= 1.0.2 = (31-10-2022)
* Freemius Integration.

= 1.0.1 = (29-10-2022)
* Added Screenshot

= 1.0.0 =
* First public release
* Integrated Elementor Form with Google sheets.