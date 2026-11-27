<?php
/**
 * Plugin Name: oopspam Anti-Spam
 * Plugin URI: https://www.oopspam.com/
 * Description: Stop bots and manual spam from reaching you in comments & contact forms. All with high accuracy, accessibility, and privacy.
 * Version: 1.2.92
 * Author: oopspam
 * Author URI: https://www.oopspam.com/
 * URI: https://www.oopspam.com/
 * Text Domain: oopspam-anti-spam
 * Copyright: (c) 2017 - 2026, oopspam LLC
 * License: GPL3
 */
if (!function_exists('add_action')) {
    die();
}

// Include the setup wizard
require_once dirname(__FILE__) . '/setup-wizard.php';

// Start session handling before any output
function oopspam_start_session() {
    try {
        // Get rate limiting settings first
        $rtOptions = get_option('oopspamantispam_ratelimit_settings');
        
        // Only start session if rate limiting is enabled AND minimum submission time is set
        if (empty($rtOptions['oopspam_is_rt_enabled']) || !isset($rtOptions['oopspamantispam_min_submission_time'])) {
            return;
        }

        // Check if session is already active
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $session_started = session_start([
                'cookie_httponly' => true,
                'cookie_secure' => is_ssl(),
                'use_only_cookies' => true,
                'cookie_samesite' => 'Strict'
            ]);
            
            if (!$session_started) {
                error_log('oopspam: Failed to start session');
            } else {
                // Initialize entry time if not set
                if (!isset($_SESSION['oopspam_entry_time'])) {
                    $_SESSION['oopspam_entry_time'] = time();
                }
                // Close session write immediately after setting values
                session_write_close();
            }
        }
    } catch (Exception $e) {
        error_log('oopspam: Session start error - ' . $e->getMessage());
    }
}

// Initialize session very early
add_action('init', 'oopspam_start_session', 1);

// Output buffering
function oopspam_do_output_buffer() {
    ob_start();
}
add_action('init', 'oopspam_do_output_buffer', 2);

// include a helper class to call the OOPSpam API
require_once dirname(__FILE__) . '/OOPSpamAPI.php';
use OOPSPAM\API\OOPSpamAPI;
use OOPSPAM\RateLimiting\OOPSpam_RateLimiter;

if (is_admin()) { //if admin include the admin specific functions
    require_once dirname(__FILE__) . '/options.php';
    
    // Add admin notice if plugin is not set up
    add_action('admin_notices', 'oopspam_admin_setup_notice');
    
    // Add admin notice if proxy headers detected but setting not enabled
    add_action('admin_notices', 'oopspam_proxy_headers_notice');
}

// Include the plugin helpers.
require_once dirname(__FILE__) . '/include/helpers.php';
require_once dirname(__FILE__) . '/include/oopspam-country-list.php';
require_once dirname(__FILE__) . '/include/oopspam-language-list.php';
require_once dirname(__FILE__) . '/include/oopspam-spam-words.php';
require_once dirname(__FILE__) . '/include/UI/display-ham-entries.php';
require_once dirname(__FILE__) . '/include/UI/display-spam-entries.php';
require_once dirname(__FILE__) . '/include/oopspam-rate-limiting.php';
require_once dirname(__FILE__) . '/include/Background/AsyncProcessor.php';
require_once dirname(__FILE__) . '/include/class-oopspam-settings-transfer.php';

// WordPress Abilities API (6.9+) support. No-ops when the API or the feature is unavailable.
require_once dirname(__FILE__) . '/include/oopspam-abilities.php';

// WordPress Connectors API (7.0+) support for registering the oopspam API key
// from Settings > Connectors as a low-priority fallback source.
require_once dirname(__FILE__) . '/include/oopspam-connectors.php';

// Used to detect installed plugins.
require_once ABSPATH . 'wp-admin/includes/plugin.php';

// Integrations
require_once dirname(__FILE__) . '/integration/NinjaForms.php';
require_once dirname(__FILE__) . '/integration/GravityForms.php';
require_once dirname(__FILE__) . '/integration/ContactForm7.php';
require_once dirname(__FILE__) . '/integration/ElementorForm.php';
require_once dirname(__FILE__) . '/integration/ElementorAtomicForm.php';
require_once dirname(__FILE__) . '/integration/FluentForms.php';
require_once dirname(__FILE__) . '/integration/WPForms.php';
require_once dirname(__FILE__) . '/integration/FormidableForms.php';
require_once dirname(__FILE__) . '/integration/GiveWP.php';
require_once dirname(__FILE__) . '/integration/WPRegistration.php';
require_once dirname(__FILE__) . '/integration/Buddypress.php';
require_once dirname(__FILE__) . '/integration/BricksForm.php';
require_once dirname(__FILE__) . '/integration/BricksforgeForms.php';
require_once dirname(__FILE__) . '/integration/EForm.php';
require_once dirname(__FILE__) . '/integration/WPBookingSystem.php';
require_once dirname(__FILE__) . '/integration/Spectra.php';
require_once dirname(__FILE__) . '/integration/JetFormBuilder.php';
require_once dirname(__FILE__) . '/integration/MetaBoxFrontendSubmission.php';
require_once dirname(__FILE__) . '/integration/WSForm.php';
require_once dirname(__FILE__) . '/integration/Toolset.php';
require_once dirname(__FILE__) . '/integration/PionetForms.php';
require_once dirname(__FILE__) . '/integration/Kadence.php';
require_once dirname(__FILE__) . '/integration/WPDiscuz.php';
require_once dirname(__FILE__) . '/integration/Mailpoet.php';
require_once dirname(__FILE__) . '/integration/Forminator.php';
require_once dirname(__FILE__) . '/integration/BeaverBuilder.php';
require_once dirname(__FILE__) . '/integration/UMember.php';
require_once dirname(__FILE__) . '/integration/MemberPress.php';
require_once dirname(__FILE__) . '/integration/Pmpro.php';
require_once dirname(__FILE__) . '/integration/JetpackForms.php';
require_once dirname(__FILE__) . '/integration/MC4WP.php';
require_once dirname(__FILE__) . '/integration/TribulantNewsletters.php';
require_once dirname(__FILE__) . '/integration/SureForms.php';
require_once dirname(__FILE__) . '/integration/SureCart.php';
require_once dirname(__FILE__) . '/integration/FluentCart.php';
require_once dirname(__FILE__) . '/integration/BreakdanceForm.php';
require_once dirname(__FILE__) . '/integration/Quform.php';
require_once dirname(__FILE__) . '/integration/HappyForms.php';
require_once dirname(__FILE__) . '/integration/AvadaForm.php';
require_once dirname(__FILE__) . '/integration/Metform.php';
require_once dirname(__FILE__) . '/integration/SuperForms.php';
require_once dirname(__FILE__) . '/integration/AcfFrontEndForm.php';

require_once dirname(__FILE__) . '/integration/WooCommerce.php';
add_action('plugins_loaded', array('\OOPSPAM\WOOCOMMERCE\WooSpamProtection', 'getInstance'));

require_once dirname(__FILE__) . '/db/oopspam-spamentries.php';
require_once dirname(__FILE__) . '/db/oopspam-db-ratelimit.php';

// WP-CLI support (wp oopspam ...).
if (defined('WP_CLI') && WP_CLI) {
    require_once dirname(__FILE__) . '/cli/class-oopspam-cli.php';
    WP_CLI::add_command('oopspam', 'OOPSpam_Command');
}

register_activation_hook(__FILE__, 'oopspam_plugin_activate');
register_activation_hook(__FILE__, 'oopspam_db_install');
register_deactivation_hook(__FILE__, 'oopspam_plugin_deactivation');

// Migrate the privacy settings. Added: v. 1.2.14
register_activation_hook(__FILE__, 'oopspamantispam_check_run_migration');
add_action('plugins_loaded', 'oopspamantispam_check_run_migration');

// Automatically mark wizard as completed for existing installations with API keys
add_action('admin_init', 'oopspam_check_and_mark_wizard_completed', 5); // Run with high priority

function oopspamantispam_migrate_privacy_settings() {
    $old_options = get_option('oopspamantispam_settings');
    $privacy_options = get_option('oopspamantispam_privacy_settings', array());

    $privacy_fields = array('oopspam_is_check_for_ip', 'oopspam_is_check_for_email', 'oopspam_anonym_content');

    foreach ($privacy_fields as $field) {
        if (isset($old_options[$field])) {
            $privacy_options[$field] = $old_options[$field];
            unset($old_options[$field]);
        }
    }

    update_option('oopspamantispam_privacy_settings', $privacy_options);
    update_option('oopspamantispam_settings', $old_options);

    // Set a flag in the database to indicate that migration has been performed
    update_option('oopspamantispam_privacy_migration_completed', true);
}

function oopspamantispam_check_run_migration() {
    // Run privacy settings migration if needed
    if (!get_option('oopspamantispam_privacy_migration_completed')) {
        oopspamantispam_migrate_privacy_settings();
    }
    
    // Check if this is a plugin update by checking if API key exists but wizard is not completed
    // This is especially important for updates from older versions
    if (function_exists('oopspamantispam_checkIfValidKey')) {
        $api_key = oopspamantispam_checkIfValidKey();
        
        if ($api_key && !get_option('oopspam_wizard_completed', false)) {
            // API key exists but wizard is not marked as completed
            // Mark wizard as completed to prevent notice after update
            update_option('oopspam_wizard_completed', true);
        }
    }
}

// Add two weeks & monthly intervals
function oopspam_schedule_intervals($schedules)
{

    try {
        if (!is_array($schedules)) {
            throw new Exception('The provided schedules parameter is not an array.');
        }

        // add a 'weekly' interval
        $schedules['oopspam-biweekly'] = array(
            'interval' => 1209600,
            'display' => __('Every two weeks', 'oopspam-anti-spam'),
        );
        $schedules['oopspam-monthly'] = array(
            'interval' => MONTH_IN_SECONDS,
            'display' => __('Once a month', 'oopspam-anti-spam'),
        );
        $schedules['weekly'] = array(
            'interval' => WEEK_IN_SECONDS,
            'display' => __('Once a week', 'oopspam-anti-spam'),
        );
        return $schedules;
    } catch (Exception $e) {
        // Handle the exception
        error_log('Error in oopspam_schedule_intervals: ' . $e->getMessage());
        return $schedules; // Return the original schedules array or handle it as needed
    }
}
add_filter('cron_schedules', 'oopspam_schedule_intervals');

// Schedule Cron Job Event
function oopspam_cron_job() {
    try {
        $rtOptions = get_option('oopspamantispam_ratelimit_settings');
        
        $options = get_option('oopspamantispam_settings');
        if (!is_array($options)) {
            $options = [];
        }

        if (oopspam_isRateLimitingEnabled()) {
            $cleanDuration = isset($rtOptions['oopspamantispam_ratelimit_cleanup_duration']) ? $rtOptions['oopspamantispam_ratelimit_cleanup_duration'] : 48; // Default is 48 hours
            $rateLimiter = new OOPSpam_RateLimiter();
            $rateLimiter->reschedule_cleanup(0, $cleanDuration);
        }

        if (!wp_next_scheduled('oopspam_cleanup_ham_entries_cron')) {
            wp_schedule_event(strtotime('+1 month'), 'oopspam-monthly', 'oopspam_cleanup_ham_entries_cron');
            $options['oopspam_clear_ham_entries'] = "monthly";
        }

        if (!wp_next_scheduled('oopspam_cleanup_spam_entries_cron')) {
            wp_schedule_event(strtotime('+1 month'), 'oopspam-monthly', 'oopspam_cleanup_spam_entries_cron');
            $options['oopspam_clear_spam_entries'] = "monthly";
        }

        update_option('oopspamantispam_settings', $options);
    } catch (Exception $e) {
        error_log('oopspam_cron_job error: ' . $e->getMessage());
    }
}

function oopspam_cleanup_ham_entries() {
    try {
        global $wpdb;
        
        // Ensure MySQL compares TIMESTAMP values in UTC
        \oopspam_ensure_mysql_utc_timezone();
        
        $table = $wpdb->prefix . 'oopspam_frm_ham_entries';
        $options = get_option('oopspamantispam_settings');

        // Determine the time threshold based on the user setting
        $time_period = isset($options['oopspam_clear_ham_entries']) ? $options['oopspam_clear_ham_entries'] : 'monthly';
        $interval = ($time_period === 'monthly') ? '-1 month' : '-2 weeks';

        // Calculate the date threshold
        $date_threshold = date('Y-m-d H:i:s', strtotime($interval));

        // Delete entries older than the calculated date
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM " . esc_sql($table) . " WHERE `date` < %s",
                $date_threshold
            )
        );

        wp_send_json_success(array(
            'success' => true,
        ), 200);
    } catch (Exception $e) {
        error_log('oopspam_cleanup_ham_entries: ' . $e->getMessage());
    }
}
function oopspam_cleanup_spam_entries() {
    try {
        global $wpdb;
        
        // Ensure MySQL compares TIMESTAMP values in UTC
        \oopspam_ensure_mysql_utc_timezone();
        
        $table = $wpdb->prefix . 'oopspam_frm_spam_entries';
        $options = get_option('oopspamantispam_settings');

        // Determine the time threshold based on the user setting
        $time_period = isset($options['oopspam_clear_spam_entries']) ? $options['oopspam_clear_spam_entries'] : 'monthly';
        $interval = ($time_period === 'monthly') ? '-1 month' : '-2 weeks';

        // Calculate the date threshold
        $date_threshold = date('Y-m-d H:i:s', strtotime($interval));

        // Delete entries older than the calculated date
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM " . esc_sql($table) . " WHERE `date` < %s",
                $date_threshold
            )
        );

        wp_send_json_success(array(
            'success' => true,
        ), 200);
    } catch (Exception $e) {
        error_log('oopspam_cleanup_spam_entries: ' . $e->getMessage());
    }
}
add_action('oopspam_cleanup_spam_entries_cron', 'oopspam_cleanup_spam_entries');
add_action('oopspam_cleanup_ham_entries_cron', 'oopspam_cleanup_ham_entries');

add_action('oopspam_cleanup_ratelimit_entries_cron', 'oopspam_ratelimit_cleanup');

 function oopspam_ratelimit_cleanup() {
     $rate_limiter = new OOPSpam_RateLimiter();
    

    // Schedule rate limiter cleanup
    $rate_limiter->oopspam_ratelimit_cleanup();
   
 }
function oopspam_plugin_activate() {

    // Schedule other cron jobs
    oopspam_cron_job();

    // Set default settings
    do_action('oopspam_set_default_settings');
    
    // Use function to check if API key exists (after helpers.php is included)
    // If helpers.php hasn't been included yet, fall back to direct option check
    if (function_exists('oopspamantispam_checkIfValidKey')) {
        $has_key = oopspamantispam_checkIfValidKey();
    } else {
        // Fallback to direct option check if function not available yet
        $options = get_option('oopspamantispam_settings');
        $has_key = defined('OOPSPAM_API_KEY') || (isset($options['oopspam_api_key']) && !empty($options['oopspam_api_key']));
    }
    
    // If API key exists, mark wizard as completed automatically
    if ($has_key) {
        update_option('oopspam_wizard_completed', true);
    }
    // Otherwise, set transient for redirect to setup wizard
    elseif (!get_option('oopspam_wizard_completed', false)) {
        // Set a transient to redirect to the setup wizard
        set_transient('oopspam_activation_redirect', true, 30);
    }
}

/**
 * Seed default settings.
 *
 * Runs on every activation, including the reactivation WordPress performs while
 * updating a plugin, so it must never overwrite settings that are already there.
 */
function oopspam_default_options()
{
    $options = get_option('oopspamantispam_settings');
    if (!is_array($options)) {
        $options = array();
    }

    $rtOptions = get_option('oopspamantispam_ratelimit_settings');

    // Only seed rate limiting defaults on a site that has none yet.
    if (!is_array($rtOptions) || empty($rtOptions)) {
        update_option('oopspamantispam_ratelimit_settings', array(
            'oopspamantispam_ratelimit_ip_limit' => 2,
            'oopspamantispam_ratelimit_email_limit' => 2
        ));
    }

    // Backfill individual defaults. Everything else - the API key and every
    // oopspam_is_*_activated integration toggle - is left as it is.
    $defaults = array(
        'oopspam_api_key_source' => 'OOPSpamDashboard',
        'oopspam_api_key_usage' => '0/0',
        'oopspam_clear_spam_entries' => 'monthly',
        'oopspam_clear_ham_entries' => 'monthly',
    );

    $changed = false;
    foreach ($defaults as $key => $value) {
        if (!isset($options[$key]) || '' === $options[$key]) {
            $options[$key] = $value;
            $changed = true;
        }
    }

    if ($changed) {
        update_option('oopspamantispam_settings', $options);
    }
}

add_action('oopspam_set_default_settings', 'oopspam_default_options');

function oopspam_plugin_deactivation()
{
    // plugin deactivation
    wp_clear_scheduled_hook('oopspam_cleanup_ham_entries_cron');
    wp_clear_scheduled_hook('oopspam_cleanup_spam_entries_cron');
    wp_clear_scheduled_hook('oopspam_cleanup_ratelimit_entries_cron');
    wp_clear_scheduled_hook('oopspam_spam_report_cron');
    
    // Clean up session variables
    if (session_id()) {
        session_destroy();
    }
}

add_filter('plugin_action_links', 'oopspam_plugin_action_links', 10, 2);
add_filter('plugin_row_meta', 'oopspam_plugin_row_meta', 10, 2);

function oopspam_plugin_action_links($links, $file)
{
    static $this_plugin;

    if (!$this_plugin) {
        $this_plugin = plugin_basename(__FILE__);
    }

    if ($file == $this_plugin) {
        // add Settings link on the plugins page
        $settings_link = '<a href="' . get_bloginfo('wpurl') . '/wp-admin/admin.php?page=wp_oopspam_settings_page">Settings</a>';
        array_unshift($links, $settings_link);
    }

    return $links;
}

/**
 * Add a "Rate this plugin" link with star icons to the plugin row meta.
 *
 * @param array  $links Array of plugin row meta links.
 * @param string $file  Plugin basename.
 * @return array Modified array of plugin row meta links.
 */
function oopspam_plugin_row_meta($links, $file) {
    static $this_plugin;

    if (!$this_plugin) {
        $this_plugin = plugin_basename(__FILE__);
    }

    if ($file == $this_plugin) {
        $stars  = '<span class="dashicons dashicons-star-filled" style="color:#ffb900;font-size:14px;width:14px;height:14px;vertical-align:text-bottom;"></span>';
        $stars .= '<span class="dashicons dashicons-star-filled" style="color:#ffb900;font-size:14px;width:14px;height:14px;vertical-align:text-bottom;"></span>';
        $stars .= '<span class="dashicons dashicons-star-filled" style="color:#ffb900;font-size:14px;width:14px;height:14px;vertical-align:text-bottom;"></span>';
        $stars .= '<span class="dashicons dashicons-star-filled" style="color:#ffb900;font-size:14px;width:14px;height:14px;vertical-align:text-bottom;"></span>';
        $stars .= '<span class="dashicons dashicons-star-filled" style="color:#ffb900;font-size:14px;width:14px;height:14px;vertical-align:text-bottom;"></span>';

        $links[] = '<a href="https://wordpress.org/support/plugin/oopspam-anti-spam/reviews/?filter=5#new-post" '
                 . 'target="_blank" rel="noopener noreferrer" '
                 . 'title="' . esc_attr__('Rate oopspam Anti-Spam on WordPress.org', 'oopspam-anti-spam') . '" '
                 . 'aria-label="' . esc_attr__('Rate oopspam Anti-Spam on WordPress.org', 'oopspam-anti-spam') . '">'
                 . $stars
                 . '</a>';
    }

    return $links;
}

function oopspam_is_keyword_blocked($text) {
    // Get keywords
    $manual_moderation_options = get_option('manual_moderation_settings');
    $blocked_keywords = isset($manual_moderation_options['mm_blocked_keywords']) ? $manual_moderation_options['mm_blocked_keywords'] : '';

    
    if ('' == $blocked_keywords || empty($text)) {
        return false;
    }
    
    
    // Remove HTML tags
    $text_without_html = strtolower(wp_strip_all_tags($text));
    
    $words = explode("\n", $blocked_keywords);
    
    foreach ((array)$words as $word) {
        $word = strtolower(trim($word));
        
        // Skip empty lines.
        if (empty($word)) {
            continue;
        }
        

        $word = preg_quote($word, '~');
        
        $pattern = "~\b$word\b~i";
        if (preg_match($pattern, $text_without_html)) {
            return true;
        }
    }
    
    
    return false;
}

function oopspam_matches_email_pattern($email, $pattern) {
    $email = strtolower(trim((string) $email));
    $pattern = strtolower(trim((string) $pattern));

    if ('' === $email || '' === $pattern) {
        return false;
    }

    if (strpos($pattern, '@') === false) {
        return false;
    }

    if (strpos($pattern, '*') === false) {
        return $pattern === $email;
    }

    return fnmatch($pattern, $email);
}

function oopspam_get_manual_moderation_entries($option_key) {
    $manual_moderation_options = get_option('manual_moderation_settings', array());
    $entries = isset($manual_moderation_options[$option_key]) ? $manual_moderation_options[$option_key] : '';

    if ('' === $entries) {
        return array();
    }

    return array_values(array_filter(array_map('trim', explode("\n", $entries)), 'strlen'));
}

function oopspam_update_manual_moderation_entries($option_key, $entries) {
    $manual_moderation_options = get_option('manual_moderation_settings', array());
    $manual_moderation_options[$option_key] = implode("\n", array_values($entries));

    update_option('manual_moderation_settings', $manual_moderation_options);
}

function oopspam_add_manual_moderation_entry($option_key, $value, $case_insensitive = false) {
    $value = trim((string) $value);

    if ('' === $value) {
        return false;
    }

    $entries = oopspam_get_manual_moderation_entries($option_key);
    foreach ($entries as $entry) {
        if (($case_insensitive && strtolower($entry) === strtolower($value)) || (!$case_insensitive && $entry === $value)) {
            return false;
        }
    }

    $entries[] = $value;
    oopspam_update_manual_moderation_entries($option_key, $entries);

    return true;
}

function oopspam_remove_manual_moderation_entry($option_key, $value, $case_insensitive = false) {
    $value = trim((string) $value);

    if ('' === $value) {
        return false;
    }

    $entries = oopspam_get_manual_moderation_entries($option_key);
    $filtered_entries = array_values(array_filter(
        $entries,
        function($entry) use ($value, $case_insensitive) {
            if ($case_insensitive) {
                return strtolower($entry) !== strtolower($value);
            }

            return $entry !== $value;
        }
    ));

    if (count($filtered_entries) === count($entries)) {
        return false;
    }

    oopspam_update_manual_moderation_entries($option_key, $filtered_entries);

    return true;
}

// Check if an email is blocked locally
function oopspam_is_email_blocked($email) {
 
    $email = strtolower($email);
     // Get email
     $manual_moderation_options = get_option('manual_moderation_settings');
     $blocked_emails= isset($manual_moderation_options['mm_blocked_emails']) ? $manual_moderation_options['mm_blocked_emails'] : '';
     
     if ('' == $blocked_emails || empty($email)) {
        return false;
    }

     $emails = explode("\n", $blocked_emails);

     foreach ((array)$emails as $b_email) {
        $b_email = strtolower(trim($b_email));


        // Skip empty lines.
        if (empty($b_email)) {
            continue;
        }

        if (oopspam_matches_email_pattern($email, $b_email)) {
            return true;
        }
    }
    return false;
}

/**
 * Convert an IP address to its packed (binary) form for comparison.
 *
 * IPv4 and IPv6 are both supported. Comparing the packed bytes means different
 * spellings of the same IPv6 address (e.g. ::1 and 0:0:0:0:0:0:0:1) match.
 *
 * @param string $ip IP address.
 * @return string|false Packed address, or false when the value is not a valid IP.
 */
function oopspam_ip_to_binary($ip)
{
    $ip = trim((string) $ip);

    if ('' === $ip) {
        return false;
    }

    // Drop an IPv6 zone index (fe80::1%eth0); it is not part of the address.
    $zone_separator = strpos($ip, '%');
    if ($zone_separator !== false) {
        $ip = substr($ip, 0, $zone_separator);
    }

    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }

    $binary = @inet_pton($ip);

    return is_string($binary) ? $binary : false;
}

/**
 * Check whether an IP address falls inside a CIDR block.
 *
 * Works for IPv4 (/0 - /32) and IPv6 (/0 - /128) blocks.
 *
 * @param string $ip   IP address to test.
 * @param string $cidr CIDR notation, e.g. 192.168.1.0/24 or 2001:db8::/32.
 * @return bool
 */
function oopspam_ip_in_cidr($ip, $cidr)
{
    $parts = explode('/', trim((string) $cidr), 2);

    if (count($parts) !== 2 || !is_numeric($parts[1])) {
        return false;
    }

    $ip_binary = oopspam_ip_to_binary($ip);
    $subnet_binary = oopspam_ip_to_binary($parts[0]);

    if ($ip_binary === false || $subnet_binary === false) {
        return false;
    }

    // An IPv4 address can never be inside an IPv6 block and vice versa.
    if (strlen($ip_binary) !== strlen($subnet_binary)) {
        return false;
    }

    $prefix = (int) $parts[1];
    $address_bits = strlen($ip_binary) * 8;

    if ($prefix < 0 || $prefix > $address_bits) {
        return false;
    }

    $whole_bytes = (int) ($prefix / 8);
    $remaining_bits = $prefix % 8;

    if ($whole_bytes > 0 && substr($ip_binary, 0, $whole_bytes) !== substr($subnet_binary, 0, $whole_bytes)) {
        return false;
    }

    if ($remaining_bits > 0) {
        $mask = (0xFF << (8 - $remaining_bits)) & 0xFF;

        if ((ord($ip_binary[$whole_bytes]) & $mask) !== (ord($subnet_binary[$whole_bytes]) & $mask)) {
            return false;
        }
    }

    return true;
}

/**
 * Check whether an IP address falls inside a "start-end" range.
 *
 * Both ends must belong to the same address family as the tested IP.
 *
 * @param string $ip    IP address to test.
 * @param string $range Range notation, e.g. 192.168.1.1-192.168.1.10.
 * @return bool
 */
function oopspam_ip_in_range($ip, $range)
{
    $parts = explode('-', trim((string) $range), 2);

    if (count($parts) !== 2) {
        return false;
    }

    $ip_binary = oopspam_ip_to_binary($ip);
    $start_binary = oopspam_ip_to_binary($parts[0]);
    $end_binary = oopspam_ip_to_binary($parts[1]);

    if ($ip_binary === false || $start_binary === false || $end_binary === false) {
        return false;
    }

    if (strlen($ip_binary) !== strlen($start_binary) || strlen($ip_binary) !== strlen($end_binary)) {
        return false;
    }

    return strcmp($ip_binary, $start_binary) >= 0 && strcmp($ip_binary, $end_binary) <= 0;
}

/**
 * Check an IP address against a newline-separated Manual Moderation list.
 *
 * Each entry may be a plain IP (IPv4 or IPv6), a CIDR block, or a start-end
 * range. Comparing packed bytes keeps IPv6 support intact - the previous
 * ip2long()-based implementation silently ignored every IPv6 entry.
 *
 * @param string $ip   IP address to test.
 * @param string $list Newline-separated list of entries.
 * @return bool True when the IP matches any entry in the list.
 */
function oopspam_ip_matches_list($ip, $list)
{
    $ip_binary = oopspam_ip_to_binary($ip);

    if ($ip_binary === false || !is_string($list) || '' === trim($list)) {
        return false;
    }

    $entries = preg_split('/\r\n|\r|\n/', $list);

    foreach ((array) $entries as $entry) {
        $entry = trim((string) $entry);

        // Skip empty lines
        if ('' === $entry) {
            continue;
        }

        // Check for exact match
        if (oopspam_ip_to_binary($entry) === $ip_binary) {
            return true;
        }

        // Check for IP range in CIDR notation (e.g., 192.168.1.0/24, 2001:db8::/32)
        if (strpos($entry, '/') !== false && oopspam_ip_in_cidr($ip, $entry)) {
            return true;
        }

        // Check for IP range with hyphen (e.g., 192.168.1.1-192.168.1.10)
        if (strpos($entry, '-') !== false && oopspam_ip_in_range($ip, $entry)) {
            return true;
        }
    }

    return false;
}

// Check if an IP is blocked locally
function oopspam_is_ip_blocked($ip) {
 
    // Get blocked IPs
    $manual_moderation_options = get_option('manual_moderation_settings');
    $blocked_ips = isset($manual_moderation_options['mm_blocked_ips']) ? $manual_moderation_options['mm_blocked_ips'] : '';

    if ('' == $blocked_ips || empty($ip)) {
       return false;
    }

    return oopspam_ip_matches_list($ip, $blocked_ips);
}

// Check if an email is allowed locally
function oopspam_is_email_allowed($email) {
 
    $email = strtolower($email);
     // Get email
     $manual_moderation_options = get_option('manual_moderation_settings');
     $allowed_emails= isset($manual_moderation_options['mm_allowed_emails']) ? $manual_moderation_options['mm_allowed_emails'] : '';
     
     if ('' == $allowed_emails || empty($email)) {
        return false;
    }

     $emails = explode("\n", $allowed_emails);

     foreach ((array)$emails as $b_email) {
        $b_email = strtolower(trim($b_email));


        // Skip empty lines.
        if (empty($b_email)) {
            continue;
        }

        if (oopspam_matches_email_pattern($email, $b_email)) {
            return true;
        }
    }
    return false;
}

// Check if an IP is allowed locally
function oopspam_is_ip_allowed($ip) {
 
    // Get allowed IPs
    $manual_moderation_options = get_option('manual_moderation_settings');
    $allowed_ips = isset($manual_moderation_options['mm_allowed_ips']) ? $manual_moderation_options['mm_allowed_ips'] : '';

    if ('' == $allowed_ips || empty($ip)) {
       return false;
    }

    return oopspam_ip_matches_list($ip, $allowed_ips);
}


function oopspam_containsUrl($text) {
    // The Regular Expression filter to detect URLs
    $reg_exUrl = "/(?i)\b((?:https?:\/\/|www\d{0,3}[.]|[a-z0-9.\-]+[.][a-z]{2,4}\/)(?:[^\s()<>]+|\(([^\s()<>]+|(\([^\s()<>]+\)))*\))+(?:\(([^\s()<>]+|(\([^\s()<>]+\)))*\)|[^\s`!()\[\]{};:'\".,<>?«»“”‘’]))/";

    // Check if there is a URL in the text
    return preg_match($reg_exUrl, $text);
}

function oopspam_isRateLimitingEnabled() {
    $options = get_option('oopspamantispam_ratelimit_settings');

    // The master toggle must be explicitly enabled (non-empty).
    if (empty($options['oopspam_is_rt_enabled'])) {
        return false;
    }

    // At least one limit type must be set to a positive value.
    // block_duration and cleanup_duration have sensible defaults in the
    // OOPSpam_RateLimiter constructor, so they are not required here.
    $ipLimit  = isset($options['oopspamantispam_ratelimit_ip_limit'])
        ? intval($options['oopspamantispam_ratelimit_ip_limit']) : 0;
    $emailLimit = isset($options['oopspamantispam_ratelimit_email_limit'])
        ? intval($options['oopspamantispam_ratelimit_email_limit']) : 0;

    return ($ipLimit > 0 || $emailLimit > 0);
}

function oopspamantispam_call_OOPSpam($commentText, $commentIP, $email, $returnReason, $type, $metadata = '')
{
    // Reset the country remembered for the entry about to be logged.
    oopspam_set_last_country_code('');

    // Get rate limiting settings
    $rtOptions = get_option('oopspamantispam_ratelimit_settings');

    // Check blocked emails, IPs, keywords locally
    $hasBlockedKeyword = oopspam_is_keyword_blocked($commentText);
    $hasBlockedEmail = oopspam_is_email_blocked($email);
    $hasBlockedIP = oopspam_is_ip_blocked($commentIP);

    $hasAllowedEmail = oopspam_is_email_allowed($email);
    $hasAllowedIP = oopspam_is_ip_allowed($commentIP);

    if ($hasBlockedEmail || $hasBlockedIP) {
    
        // The entry blocked locally by the Manual moderation settings
        if ($returnReason) {
            $reason = [
                "Score" => 6,
                "isItHam" => false,
                "Reason" => $hasBlockedEmail && $hasBlockedIP ? "Blocked Email and IP under the Manual Moderation" : ($hasBlockedEmail ? "Blocked Email under the Manual Moderation" : "Blocked IP under the Manual Moderation")
            ];
            return $reason;
        }
        return false;
}

    if ($hasAllowedEmail || $hasAllowedIP) {
    
        // The entry allowed locally by the Manual moderation settings
        if ($returnReason) {
            $reason = [
                "Score" => 0,
                "isItHam" => true,
            ];
            return $reason;
        }
        return false;
    }

    if ($hasBlockedKeyword) {
    
            // The entry blocked locally by the Manual moderation settings
            if ($returnReason) {
                $reason = [
                    "Score" => 6,
                    "isItHam" => false,
                    "Reason" => "Blocked keyword or phrase under the Manual Moderation"
                ];
                return $reason;
            }
            return false;
    }

     // Only check submission speed if rate limiting is enabled and min_submission_time is set
    if (isset($rtOptions['oopspam_is_rt_enabled']) && $rtOptions['oopspam_is_rt_enabled'] && 
        isset($rtOptions['oopspamantispam_min_submission_time'])) {
        $submissionSpeed = 0;
        if (isset($_SESSION['oopspam_entry_time'])) {
            $submissionSpeed = time() - $_SESSION['oopspam_entry_time'];
        }

        // Get minimum submission time from settings
        $minSubmissionTime = intval($rtOptions['oopspamantispam_min_submission_time']);

        // If submission is too fast, mark as spam
        if ($submissionSpeed < $minSubmissionTime && $submissionSpeed > 0) {
            if ($returnReason) {
                return [
                    "Score" => 6,
                    "isItHam" => false,
                    "Reason" => "Submission too fast - " . $submissionSpeed . " seconds"
                ];
            }
            return false;
        }
    }
    
    // Run rate limiting check
    try {
        if($type !== "search") {
            $rtOptions = get_option('oopspamantispam_ratelimit_settings');
            $isRateLimitEnabled = oopspam_isRateLimitingEnabled();
            if($isRateLimitEnabled) {
                $rate_limiter = new OOPSpam_RateLimiter();
            
                if (!$rate_limiter->checkLimit($commentIP, 'ip')) {
                    if ($returnReason) {
                        $reason = [
                            "Score" => 6,
                            "isItHam" => false,
                            "Reason" => "Too many submissions from the IP address"
                        ];
                        return $reason;
                    }
                    return false;
                }
            
                if (!$rate_limiter->checkLimit($email, 'email')) {
                    if ($returnReason) {
                        $reason = [
                            "Score" => 6,
                            "isItHam" => false,
                            "Reason" => "Too many submissions from the email"
                        ];
                        return $reason;
                    }
                    return false;
                }
        }
        }

        // Check for unique Google Ads lead per submission (only if rate limiting is enabled)
        $gclid = oopspam_get_gclid_from_url();
        $gclidLimit = isset($rtOptions['oopspamantispam_ratelimit_gclid_limit']) ? $rtOptions['oopspamantispam_ratelimit_gclid_limit'] : '';
        
        if (isset($rtOptions['oopspam_is_rt_enabled']) && $rtOptions['oopspam_is_rt_enabled'] && 
            !empty($gclid) && !empty($gclidLimit)) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'oopspam_frm_ham_entries';
            $gclid_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . esc_sql($table_name) . " WHERE gclid = %s", $gclid));
            if ($gclid_count >= $gclidLimit) {
            if ($returnReason) {
                $reason = [
                "Score" => 6,
                "isItHam" => false,
                "Reason" => "Submission with this Google Ads lead exceeds the allowed limit"
                ];
                return $reason;
            }
            return false;
            }
        }

    } catch (Exception $e) {
        error_log('Rate limiter check failed: ' . $e->getMessage());
    }

    
    $options = get_option('oopspamantispam_settings');
    $privacyOptions = get_option('oopspamantispam_privacy_settings');

    // Check if the message contains any URLs
    $blockURLs = (isset($options['oopspam_is_urls_allowed']) ? $options['oopspam_is_urls_allowed'] : false);
    if ($blockURLs) {
        $hasURL = oopspam_containsUrl($commentText);
        if ($hasURL) {
            if ($returnReason) {
                $reason = [
                    "Score" => 6,
                    "isItHam" => false,
                    "Reason" => "A URL in the message"
                ];
                return $reason;
            }
            return false;
        }
    }

    $apiKey = oopspamantispam_checkIfValidKey();


    $ipFilteringOptions = get_option('oopspamantispam_ipfiltering_settings');
    
    // Properly handle empty arrays by filtering out any empty strings
    $countryallowlistSetting = array_filter((array)get_option('oopspam_countryallowlist', []));
    $countryblocklistSetting = array_filter((array)get_option('oopspam_countryblocklist', []));
    $countryAlwaysAllowSetting = array_filter((array)get_option('oopspam_country_always_allow', []));
    $languageallowlistSetting = array_filter((array)get_option('oopspam_languageallowlist', []));

    if ($type === "woo" && trim((string) $commentText) === '' && !empty($languageallowlistSetting)) {
        $languageallowlistSetting = [];
    }

    $checkForLength = (isset($options['oopspam_is_check_for_length']) ? $options['oopspam_is_check_for_length'] : false);
    $isLoggable = defined('OOPSPAM_ENABLE_REMOTE_LOGGING') ? OOPSPAM_ENABLE_REMOTE_LOGGING : (isset($options['oopspam_is_loggable']) ? $options['oopspam_is_loggable'] : false);
    
    // Check if submission is from an always allowed country
    if (!empty($commentIP) && !empty($countryAlwaysAllowSetting)) {
        $country_code = oopspam_get_country_code_for_ip($commentIP);
        $allowed_countries = array_map('strtolower', array_map('strval', $countryAlwaysAllowSetting));

        if ('' !== $country_code && in_array($country_code, $allowed_countries, true)) {
            if ($returnReason) {
                $reason = [
                    "Score" => 0,
                    "isItHam" => true,
                    "Reason" => "Allowed due to always Trusted Country setting"
                ];
                return $reason;
            }
            return true;
        }
    }

    $blockTempEmail = (isset($options['oopspam_block_temp_email']) ? $options['oopspam_block_temp_email'] : false);
    $blockVPNs = (isset($ipFilteringOptions['oopspam_block_vpns']) ? $ipFilteringOptions['oopspam_block_vpns'] : false);
    $blockDC = (isset($ipFilteringOptions['oopspam_block_cloud_providers']) ? $ipFilteringOptions['oopspam_block_cloud_providers'] : false);

    // Attempt to anonymize messages
    if (isset($privacyOptions['oopspam_anonym_content']) && $privacyOptions['oopspam_anonym_content'] && !empty($commentText)) {
        $email_regex = '/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i';
        $address_regex = '/\d+\s[A-z]+\s[A-z]+/';
        $phoneNumber_regex = '/(?:\+|\d+)(?:\-|\s|\d)/';
        // $name_regex = '/\p{Lu}\p{L}+\s\p{Lu}\p{L}+/';

        $commentText = preg_replace($email_regex, '', $commentText);
        $commentText = preg_replace($address_regex, '', $commentText);
        $commentText = preg_replace($phoneNumber_regex, '', $commentText);
        // $commentText = preg_replace($name_regex, '', $commentText);
    }

    // Don't send Email if not allowed by user
    if (isset($privacyOptions['oopspam_is_check_for_email']) && 
        ($privacyOptions['oopspam_is_check_for_email'] === true || $privacyOptions['oopspam_is_check_for_email'] === 'on')) {
        $email = "";
    }

    // Dev filter: 0-2 = ham, 3+ = spam. The default return is the message itself.
    $filtered_score = apply_filters('oopspam_check_for_spam', $commentText, $commentIP, $email);
    if (is_numeric($filtered_score) && $filtered_score !== $commentText) {

        $filtered_score = (float) $filtered_score;
        $isItHam = $filtered_score < 3;
        if ($returnReason) {
            $reason = [
                "Score" => $filtered_score,
                "isItHam" => $isItHam,
                "Reason" => "Blocked by the oopspam_check_for_spam filter",
            ];
            return $reason;
        }
        return $isItHam;
    }


    // Bypass content length check as GiveWP & Woo usually doesn't have content field
    if ($type === "give" || $type === "woo" || $type === "mc4wp"
    || $type === "mailpoet" || $type === "search" 
    || $type === "wpregister" || $type === "umember" || $type === "mpress"
    || $type === "pmp" || $type === "surecart" || $type === "fluentcart" || $type === "buddypress"
    || $type === "spectra_register") {
        $checkForLength = false;
    }

    // If length check allowed then anything shorter than 20 should return spam
    if ($checkForLength && strlen($commentText) <= 20) {
        if ($returnReason) {
            $reason = [
                "Score" => 6,
                "isItHam" => false,
                "Reason" => "Consider short messages as spam setting"
            ];

            return $reason;
        }
        return false;
    }

    if ($apiKey) {

        $OOPSpamAPI = new OOPSpamAPI($apiKey, $checkForLength, $isLoggable, $blockTempEmail, $blockVPNs, $blockDC);

        if (empty($metadata)) {
            $request_metadata = oopspam_get_request_metadata();
            if (!empty($request_metadata)) {
                $metadata = wp_json_encode(
                    array('request_metadata' => $request_metadata),
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                );
            }
        }
        
        // Unicode support.
        // mbstring is not installed on every host, so only convert when the
        // function is available; otherwise fall back to WordPress' UTF-8 check.
        if (function_exists('mb_convert_encoding')) {
            $commentText = mb_convert_encoding($commentText, 'UTF-8');
        } elseif (function_exists('wp_check_invalid_utf8')) {
            $commentText = wp_check_invalid_utf8($commentText, true);
        }

        $response = $OOPSpamAPI->SpamDetection($commentText, 
        $commentIP, 
        $email, 
        $countryallowlistSetting, 
        $languageallowlistSetting, 
        $countryblocklistSetting,
        $metadata);

        $response_code = wp_remote_retrieve_response_code($response);
        if (!is_wp_error($response) && $response_code == "200") {
            update_option('over_rate_limit', false);

            $response = json_decode($response['body'], true);
            $api_reason = extractReasonFromAPIResponse($response, $countryallowlistSetting, $countryblocklistSetting);

            // Country reported by the API; older responses omit it.
            oopspam_set_last_country_code(isset($response['Details']['ipCountry']) ? $response['Details']['ipCountry'] : '');

            // Trusted Countries, using the country the API reported.
            if (!empty($countryAlwaysAllowSetting) && '' !== oopspam_get_last_country_code()) {
                $allowed_countries = array_map('strtolower', array_map('strval', $countryAlwaysAllowSetting));

                if (in_array(oopspam_get_last_country_code(), $allowed_countries, true)) {
                    if ($returnReason) {
                        return [
                            "Score" => 0,
                            "isItHam" => true,
                            "Reason" => "Allowed due to always Trusted Country setting"
                        ];
                    }
                    return true;
                }
            }

            $contextDetectionOptions = get_option('oopspamantispam_contextai_settings');
            $contextualEnabled = isset($contextDetectionOptions['oopspam_is_contextai_enabled']) ? true : false;

            if (isset($response['Details']['isContentSpam'])) {
                $isContent = $response['Details']['isContentSpam'];
            }


            if ($contextualEnabled && isset($isContent)) {
                if ($isContent === 'spam') {
                    if ($returnReason) {
                        return [
                            "Score" => 6,
                            "isItHam" => false,
                            "Reason" => "Contextual Content detection: Spam content"
                        ];
                    }
                    return false;
                } else if ($isContent === 'notspam') {
                    if ($returnReason) {
                        return [
                            "Score" => 0,
                            "isItHam" => true
                        ];
                    }
                    return true;
                }
            }

            // Default scoring logic if contextual detection is disabled or no result
            $currentThreshold = oopspamantispam_get_spamscore_threshold();

            if ($response['Score'] >= $currentThreshold) {
                // It is spam
                if ($returnReason) {
                    $reason = [
                        "Score" => $response['Score'],
                        "isItHam" => false,
                        "Reason" => $api_reason
                    ];
                    return $reason;
                }
                return false;
            } else {
                // It is ham
                if ($returnReason) {
                    $reason = [
                        "Score" => $response['Score'],
                        "isItHam" => true,
                    ];
                    return $reason;
                }
                return true;
            }

        } else if (!is_wp_error($response) && $response_code == "429") {
            // The API limit is reached
            update_option('over_rate_limit', true);
            // Reset dismissal so the notice reappears
            delete_option('oopspam_rate_limit_notice_dismissed');
            // Return special score -1 to indicate rate limit
            return $returnReason ? ["Score" => -1, "isItHam" => true, "Reason" => "Rate limit reached"] : true;
        } else {
            // Allow all submissions as no analyses are done but mark with special negative scores
            // Score meanings:
            // -1: Rate limit reached (handled above)
            // -2: Generic API/connection error
            // -3: API key disabled
            // -4: API key invalid
            // -5: API key missing
            // -6: Connection timeout
            // -7: Server error (5xx)
            // -8: Bad request (400)
            // -9: Unauthorized (401)
            // -10: Not found (404)
            
            $error_score = -2; // Default generic error
            $error_reason = "Unknown error";
            
            if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                error_log('OOPSpam API Error: ' . $error_message);
                
                // Categorize the error type
                if (stripos($error_message, 'timed out') !== false || stripos($error_message, 'timeout') !== false) {
                    $error_score = -6;
                    $error_reason = "Connection timeout";
                } elseif (stripos($error_message, 'Could not resolve host') !== false || stripos($error_message, 'DNS') !== false) {
                    $error_score = -2;
                    $error_reason = "DNS resolution failed";
                } elseif (stripos($error_message, 'Connection refused') !== false) {
                    $error_score = -2;
                    $error_reason = "Connection refused";
                } elseif (stripos($error_message, 'SSL') !== false || stripos($error_message, 'certificate') !== false) {
                    $error_score = -2;
                    $error_reason = "SSL/TLS error";
                } else {
                    $error_score = -2;
                    $error_reason = "Connection error";
                }
            } else {
                // HTTP error response (non-200, non-429)
                $response_body = wp_remote_retrieve_body($response);
                $decoded_body = json_decode($response_body, true);
                
                // Extract error code and message from API response
                $api_error_code = isset($decoded_body['error']['code']) ? $decoded_body['error']['code'] : '';
                $api_error_message = isset($decoded_body['error']['message']) ? $decoded_body['error']['message'] : '';
                
                if ($response_code == "403") {
                    // Handle specific 403 error codes
                    if ($api_error_code === 'API_KEY_DISABLED') {
                        $error_score = -3;
                        $error_reason = "API key disabled";
                    } elseif ($api_error_code === 'API_KEY_INVALID') {
                        $error_score = -4;
                        $error_reason = "Invalid API key";
                    } elseif ($api_error_code === 'API_KEY_MISSING') {
                        $error_score = -5;
                        $error_reason = "API key missing";
                    } else {
                        $error_score = -4;
                        $error_reason = !empty($api_error_message) ? substr($api_error_message, 0, 50) : "Forbidden";
                    }
                } elseif ($response_code == "401") {
                    $error_score = -9;
                    $error_reason = !empty($api_error_message) ? substr($api_error_message, 0, 50) : "Unauthorized";
                } elseif ($response_code == "400") {
                    $error_score = -8;
                    $error_reason = !empty($api_error_message) ? substr($api_error_message, 0, 50) : "Bad request";
                } elseif ($response_code == "404") {
                    $error_score = -10;
                    $error_reason = "API endpoint not found";
                } elseif ($response_code >= 500 && $response_code < 600) {
                    $error_score = -7;
                    $error_reason = "Server error (HTTP " . $response_code . ")";
                } else {
                    $error_score = -2;
                    $error_reason = !empty($api_error_message) ? substr($api_error_message, 0, 50) : "HTTP error " . $response_code;
                }
                
            }
            
            return $returnReason ? ["Score" => $error_score, "isItHam" => true, "Reason" => $error_reason] : true;
        }
        unset($OOPSpamAPI);
    }
}


/**
 * Public API for checking spam from custom forms or any custom PHP code.
 * Runs the full oopspam pipeline: local checks (blocked/allowed keywords and phrases, emails, IPs),
 * rate limiting, country/language filters, and the oopspam API call.
 *
 * @param string $ip      The submitter's IP address.
 * @param string $email   The submitter's email address.
 * @param string $content The message/content to check.
 * @param array  $args    Optional. {
 *     @type bool   $log      Whether to log the result to Spam/Ham Entries tables. Default true.
 *     @type string $raw_data Raw form data for logging and API metadata enrichment (e.g. json_encode($_POST)). Default ''.
 *     @type string $form_id  An identifier for the form. Default ''.
 * }
 * @return array {
 *     @type int    $Score    Spam score (0 = clean, 6 = spam, negative = error).
 *     @type bool   $isSpam   True if the submission is spam.
 *     @type string $Reason   Reason for the spam verdict (only present when spam).
 * }
 */
function oopspam_check_spam($ip, $email, $content, $args = []) {
    $defaults = [
        'log'      => true,
        'raw_data' => '',
        'form_id'  => '',
    ];
    $args = wp_parse_args($args, $defaults);

    $metadata = '';
    if (!empty($args['raw_data'])) {
        $metadata = oopspam_enrich_raw_entry($args['raw_data']);
    }

    $result = oopspamantispam_call_OOPSpam(
        sanitize_textarea_field($content),
        sanitize_text_field($ip),
        sanitize_email($email),
        true,
        'custom',
        $metadata
    );

    // Handle unexpected return (e.g. no API key, function returned null)
    if (!is_array($result) || !isset($result['isItHam'])) {
        return [
            'Score'  => -2,
            'isSpam' => false,
            'Reason' => 'Unable to determine spam status',
        ];
    }

    $isSpam = !$result['isItHam'];

    // Log to Spam/Ham Entries tables
    if ($args['log']) {
        $frmEntry = [
            'Score'    => $result['Score'],
            'Message'  => sanitize_textarea_field($content),
            'IP'       => sanitize_text_field($ip),
            'Email'    => sanitize_email($email),
            'RawEntry' => $args['raw_data'],
            'FormId'   => \oopspam_format_form_id(sanitize_text_field($args['form_id']), '', 'custom'),
        ];

        if ($isSpam) {
            $reason = isset($result['Reason']) ? $result['Reason'] : '';
            oopspam_store_spam_submission($frmEntry, $reason);
        } else {
            oopspam_store_ham_submission($frmEntry);
        }
    }

    $response = [
        'Score'  => $result['Score'],
        'isSpam' => $isSpam,
    ];

    if ($isSpam && isset($result['Reason'])) {
        $response['Reason'] = $result['Reason'];
    }

    return $response;
}

function extractReasonFromAPIResponse($response, $countryallowlistSetting = array(), $countryblocklistSetting = array()) {

    if (isset($response['Details'])) {
        $details = $response['Details'];

        // An IP can be blocked for different reasons. The API includes
        // isItVPN / isItDataCenter only when it knows why, and omits both for
        // other causes (ASN, DNSBL, manual block, and so on).
        if (isset($details['isIPBlocked']) && $details['isIPBlocked'] === true) {
            if (isset($details['isItVPN']) && $details['isItVPN'] === true) {
                return 'IP blocked: VPN';
            }

            if (isset($details['isItDataCenter']) && $details['isItDataCenter'] === true) {
                return 'IP blocked: data center';
            }

            return 'IP blocked';
        }

        $booleanChecks = [
            'isEmailBlocked' => 'Email blocked',
            'isContentTooShort' => 'Content too short'
        ];

        foreach ($booleanChecks as $key => $reason) {
            if (isset($details[$key]) && $details[$key] === true) {
                return $reason;
            }
        }

        if (isset($details['isContentSpam']) && $details['isContentSpam'] === 'spam') {
            return 'Content identified as spam';
        }

        // Check for language and country mismatch
        if (isset($details['langMatch']) && $details['langMatch'] === false) {
            return 'Language not allowed';
        }

       
        if (isset($details['countryMatch'])) {
            if ($details['countryMatch'] === false) {
                return 'Country not in Allowed Countries';
            }

            if ($details['countryMatch'] === true
                && !empty($countryblocklistSetting)
                && isset($response['Score'])
                && $response['Score'] >= 6) {
                return 'Country blocked';
            }
        }
    }
    

       
    // If no specific reason found, use the overall score
    if (isset($response['Score']) && $response['Score'] >= 3 ) {
        return 'High spam score';
    }

    // If no reason found at all
    return 'Multiple spam indicators';
}

function oopspamantispam_report_OOPSpam($commentText, $commentIP, $email, $isSpam, $metadata = '')
{

    $apiKey = oopspamantispam_checkIfValidKey();

    $options = get_option('oopspamantispam_settings');
    $ipFilterOptions = get_option('oopspamantispam_ipfiltering_settings');

    $countryallowlistSetting = (get_option('oopspam_countryallowlist') != null ? get_option('oopspam_countryallowlist') : [""]);
    $countryblocklistSetting = (get_option('oopspam_countryblocklist') != null ? get_option('oopspam_countryblocklist') : [""]);
    $languageallowlistSetting = (get_option('oopspam_languageallowlist') != null ? get_option('oopspam_languageallowlist') : [""]);
    $checkForLength = (isset($options['oopspam_is_check_for_length']) ? $options['oopspam_is_check_for_length'] : false);
    $blockTempEmail = (isset($options['oopspam_block_temp_email']) ? $options['oopspam_block_temp_email'] : false);
    $blockVPNs = (isset($ipFilterOptions['oopspam_block_vpns']) ? $ipFilterOptions['oopspam_block_vpns'] : false);
    $blockDC = (isset($ipFilterOptions['oopspam_block_cloud_providers']) ? $ipFilterOptions['oopspam_block_cloud_providers'] : false);


    if (oopspamantispam_checkIfValidKey()) {

        $OOPSpamAPI = new OOPSpamAPI($apiKey, $checkForLength, 0, $blockTempEmail, $blockVPNs, $blockDC);
        $response = $OOPSpamAPI->Report($commentText, $commentIP, $email, $countryallowlistSetting, $languageallowlistSetting, $countryblocklistSetting, $isSpam, $metadata);

        $response_code = wp_remote_retrieve_response_code($response);
        if (!is_wp_error($response) && $response_code == "201") {
            $response = json_decode($response['body'], true);
            return $response['message'];
        } else {
            if (is_wp_error($response)) {
                echo $response->get_error_message();
            }
            return false;
        }
        unset($OOPSpamAPI);
    }
}

// Remove http & https from domain
function oopspam_urlToDomain($url)
{
    return implode(array_slice(explode('/', preg_replace('/https?:\/\/(www\.)?/', '', $url)), 0, 1));
}


function oopspamantispam_check_comment($approved, $commentdata)
{    

    static $processed_comments = array();
    
    // Generate a unique identifier for this comment
    $comment_identifier = md5($commentdata['comment_content'] . $commentdata['comment_author_IP']);
    
    // If we've already processed this comment, return the previous result
    if (isset($processed_comments[$comment_identifier])) {
        return $processed_comments[$comment_identifier];
    }
        
    // If admin skip
    if (current_user_can('administrator')) {
        return $approved;
    }

    $senderIp = "";
    $email = "";
    $isItSpam = false;
    $reason = "";
    $options = get_option('oopspamantispam_settings');
    $privacyOptions = get_option('oopspamantispam_privacy_settings');
    $currentSpamFolder = oopspamantispam_get_folder_for_spam();

    $checkForLength = (isset($options['oopspam_is_check_for_length']) ? $options['oopspam_is_check_for_length'] : false);

    if (!isset($privacyOptions['oopspam_is_check_for_ip']) || 
        ($privacyOptions['oopspam_is_check_for_ip'] !== true && $privacyOptions['oopspam_is_check_for_ip'] !== 'on')) {
        $senderIp = oopspamantispam_get_ip();
    }

    if (!isset($privacyOptions['oopspam_is_check_for_email']) || 
        ($privacyOptions['oopspam_is_check_for_email'] !== true && $privacyOptions['oopspam_is_check_for_email'] !== 'on')) {
        $email = sanitize_email($commentdata['comment_author_email']);
    }

    $trimmedURL = oopspam_urlToDomain($commentdata['comment_author_url']);

    $sanitized_author_url = esc_url_raw($trimmedURL);
    $sanitized_content = wp_kses_post($commentdata['comment_content']);

    $content = $sanitized_content . " " . $sanitized_author_url;

    // Capture non-URLs that doesn't contain dot and able to bypass WP's validation
    if (!empty($trimmedURL) && strpos($trimmedURL, ".") === false) {
        $isItSpam = true;
        $reason = "Invalid website";
    }    

    // If length check allowed then anything shorter than 20 should be considered as spam
    if ($checkForLength && strlen($commentdata['comment_content']) <= 20) {
        $isItSpam = true;
        $reason = "Consider short messages as spam setting";
    }

    if ($isItSpam) {
        $detectionResult = [
            "Score" => 6,
            "isItHam" => false,
            "Reason" => $reason
        ];
    } else {
        // if Spam filtering is on and the OOPSpam Service considers it spam then mark it as spam
        $detectionResult = oopspamantispam_call_OOPSpam($content, $senderIp, $email, true, "comment");
        // No verdict (e.g. no API key): keep WordPress' own approval status.
        if (!isset($detectionResult["isItHam"])) {
            return $approved;
        }
    }
   
    $raw_entry = json_encode($commentdata);
    $frmEntry = [
            "Score" => $detectionResult["Score"],
            "Message" => $content,
            "IP" => $senderIp,
            "Email" => $email,
            "RawEntry" => $raw_entry,
            "FormId" => "comment",
        ];

    // Move the spam comment select folder (Trash or spam) and log
    if (!$detectionResult["isItHam"]) {
        oopspam_store_spam_submission($frmEntry, $detectionResult["Reason"]);
        $processed_comments[$comment_identifier] = $currentSpamFolder;
        return $currentSpamFolder;
        // TODO: Allow UI customization for this message
        // wp_die(__('Your comment has been flagged as spam.', 'oopspam-anti-spam'));
    } else {
        // It's ham
        oopspam_store_ham_submission($frmEntry);
        // Store the result before returning
        $processed_comments[$comment_identifier] = $approved;
        return $approved;
    }

    // Return the processed comment data
    return $approved;
}

function oopspamantispam_check_pingback($approved, $commentdata)
{

    if ($commentdata['comment_type'] == 'pingback' || $commentdata['comment_type'] == 'trackback') {

        $senderIp = "";
        $email = "";
        $isItSpam = false;
        $options = get_option('oopspamantispam_settings');
        $privacyOptions = get_option('oopspamantispam_privacy_settings');
        $currentSpamFolder = oopspamantispam_get_folder_for_spam();

        $checkForLength = (isset($options['oopspam_is_check_for_length']) ? $options['oopspam_is_check_for_length'] : false);

        if (!isset($privacyOptions['oopspam_is_check_for_ip']) || 
            ($privacyOptions['oopspam_is_check_for_ip'] !== true && $privacyOptions['oopspam_is_check_for_ip'] !== 'on')) {
            $senderIp = $commentdata['comment_author_IP'];
        }

        if (!isset($privacyOptions['oopspam_is_check_for_email']) || 
            ($privacyOptions['oopspam_is_check_for_email'] !== true && $privacyOptions['oopspam_is_check_for_email'] !== 'on')) {
            $email = sanitize_email($commentdata['comment_author_email']);
        }

        $trimmedURL = oopspam_urlToDomain($commentdata['comment_author_url']);

        $sanitized_author_url = esc_url_raw($trimmedURL);
        $sanitized_content = wp_kses_post($commentdata['comment_content']);

        $content = $sanitized_author_url . " " . $sanitized_content;

        // Capture non-URLs that doesn't contain dot and able to bypass WP's validation
        if (!empty($trimmedURL) && strpos($trimmedURL, ".") === false) {
            $isItSpam = true;
        }

        // If length check allowed then anything shorter than 20 should be considered as spam
        if ($checkForLength && strlen($commentdata['comment_content']) <= 20) {
            $isItSpam = true;
        } else if (oopspamantispam_call_OOPSpam($content, $senderIp, $email, false, "comment") == false) {
            // if Spam filtering is on and the oopspam Service considers it spam then mark it as spam
            $isItSpam = true;
        }

        // Move the spam comment select folder (Trash or spam)
        if ($isItSpam) {
            $currentSpamFolder === "trash" ? "trash" : "spam";
            return $currentSpamFolder;
        }
    }
    return $approved;
}


add_filter('pre_comment_approved', 'oopspamantispam_check_comment', 10, 2);
add_filter( 'pre_comment_approved', 'oopspamantispam_check_pingback', 10, 2 );
add_filter('preprocess_comment', 'oopspam_fix_comment_author_ip');
// WordPress doesn't handle comment author IP correctly, especially when using proxies or load balancers.
function oopspam_fix_comment_author_ip($commentdata) {
    // Get the real IP address
    $real_ip = oopspamantispam_get_ip();
    
    // Override the comment author IP
    $commentdata['comment_author_IP'] = $real_ip;
    
    return $commentdata;
}

add_action('admin_init', 'oopspam_admin_init');

add_action('pre_get_posts', 'oopspam_check_search_for_spam');

// When a comment flagged as spam, let oopspam know too
add_action('transition_comment_status', 'oopspam_comment_spam_transition', 10, 3);
function oopspam_comment_spam_transition($new_status, $old_status, $comment) {
    if ($new_status === 'spam' && $old_status !== 'spam') {
         // Report as spam
         $commentText = $comment->comment_content; 
         $commentIP = $comment->comment_author_IP;
         $email = $comment->comment_author_email;  
         $isSpam = true;  
        
         oopspamantispam_report_OOPSpam($commentText, $commentIP, $email, $isSpam);
    }
    else if ($old_status === 'spam' && ($new_status === 'approved' || $new_status === 'unapproved')) {
         // Report as ham
         $commentText = $comment->comment_content;
         $commentIP = $comment->comment_author_IP; 
         $email = $comment->comment_author_email;
         $isSpam = false;

         oopspamantispam_report_OOPSpam($commentText, $commentIP, $email, $isSpam); 
    }
}

function oopspam_check_search_for_spam($query)
{
    // Only front end search
    if (!is_admin() && $query->is_main_query() && $query->is_search()) {

        $options = get_option('oopspamantispam_settings');
        $privacyOptions = get_option('oopspamantispam_privacy_settings');

        if (isset($options['oopspam_is_search_protection_on']) && $options['oopspam_is_search_protection_on'] == true)

        // WP Site Search is enabled only if IP check is allowed
        {
            if (!isset($privacyOptions['oopspam_is_check_for_ip']) || 
                ($privacyOptions['oopspam_is_check_for_ip'] !== true && $privacyOptions['oopspam_is_check_for_ip'] !== 'on')) {

                // Get the user's IP address
                $userIP = oopspamantispam_get_ip();
                $sanitizedQuery = sanitize_text_field(get_search_query()); // Sanitize the search query

                $detectionResult = oopspamantispam_call_OOPSpam("", $userIP, "", true, "search");

                if (!isset($detectionResult["isItHam"])) {
                    return;
                }

                $frmEntry = [
                    "Score" => $detectionResult["Score"],
                    "Message" => $sanitizedQuery,
                    "IP" => $userIP,
                    "Email" => "",
                    "RawEntry" => "",
                    "FormId" => "WordPress Site Search",
                ];

                if (!$detectionResult["isItHam"]) {
                    // block search
                    oopspam_store_spam_submission($frmEntry, $detectionResult["Reason"]);
                    wp_safe_redirect(home_url('/')); // Redirect to the homepage
                    exit();

                }

            }
        }

    }
}

// load the main.css style
function oopspam_admin_init()
{
    // Initialize rate limiter and create table
    $rate_limiter = new OOPSpam_RateLimiter();
    
    // Ensure styles are added only on plugin settings pages
    if (isset($_GET['page']) && (
        $_GET['page'] === 'wp_oopspam_settings_page' ||
        $_GET['page'] === 'wp_oopspam_settings_tools_page' ||
        $_GET['page'] === 'wp_oopspam_frm_ham_entries' ||
        $_GET['page'] === 'wp_oopspam_frm_spam_entries'
    )) {
        wp_register_style('oopspam_stylesheet', plugins_url('styles/main.css', __FILE__));
        wp_register_style('tom-select', plugins_url('./include/libs/tom-select.min.css', __FILE__));
        add_action('admin_print_styles', 'oopspam_admin_style');
    
        require_once plugin_dir_path(__FILE__) . 'include/localize-script.php';
    }
}

function oopspam_admin_style()
{
    wp_enqueue_style('oopspam_stylesheet');
    wp_enqueue_style('tom-select');
}

/**
 * Display admin notice if the plugin is not set up
 */
/**
 * Check for existing API key and mark wizard as completed
 * This ensures older installations with API keys don't see the wizard notice
 */
function oopspam_check_and_mark_wizard_completed() {
    static $already_run = false;
    
    // Make sure this only runs once per page load
    if ($already_run) {
        return;
    }
    $already_run = true;
    
    // Use the most reliable API key check
    if (function_exists('oopspamantispam_checkIfValidKey')) {
        $has_api_key = oopspamantispam_checkIfValidKey();
    } else if (function_exists('oopspam_has_api_key')) {
        $has_api_key = oopspam_has_api_key();
    } else {
        $options = get_option('oopspamantispam_settings');
        $has_api_key = defined('OOPSPAM_API_KEY') || (isset($options['oopspam_api_key']) && !empty($options['oopspam_api_key']));
    }
    
    // If API key exists but wizard not completed, mark it as completed
    if (!get_option('oopspam_wizard_completed', false) && $has_api_key) {
        update_option('oopspam_wizard_completed', true);
    }
}

/**
 * Display admin notice for setup wizard
 */
function oopspam_admin_setup_notice() {
    // Don't show notice on the setup wizard page
    if (isset($_GET['page']) && $_GET['page'] === 'oopspam_setup_wizard') {
        return;
    }
    
    // Check and mark wizard completed first if API key exists
    oopspam_check_and_mark_wizard_completed();
    
    // Run the check for existing installations one more time using the most reliable method
    if (function_exists('oopspamantispam_checkIfValidKey')) {
        $api_key = oopspamantispam_checkIfValidKey();
        if ($api_key && !get_option('oopspam_wizard_completed', false)) {
            update_option('oopspam_wizard_completed', true);
        }
    }
    
    // Only show the notice if wizard is not completed AND API key is missing after the check
    if (!get_option('oopspam_wizard_completed', false) && !oopspam_has_api_key()) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong><?php esc_html_e('oopspam Anti-Spam is not fully set up!', 'oopspam-anti-spam'); ?></strong>
                <?php esc_html_e('Complete the setup wizard to protect your site from spam.', 'oopspam-anti-spam'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=oopspam_setup_wizard')); ?>" class="button button-primary">
                    <?php esc_html_e('Run Setup Wizard', 'oopspam-anti-spam'); ?>
                </a>
            </p>
        </div>
        <?php
    }
}

/**
 * Display admin notice when proxy headers are detected but Trust Proxy Headers is not enabled
 */
function oopspam_proxy_headers_notice() {
    // Only show to users who can manage options
    if (!current_user_can('manage_options')) {
        return;
    }
    
    // Don't show if already dismissed
    if (get_option('oopspam_proxy_notice_dismissed', false)) {
        return;
    }
    
    // Check if Trust Proxy Headers is already enabled (via constant or setting)
    if (defined('OOPSPAM_TRUST_PROXY_HEADERS') && OOPSPAM_TRUST_PROXY_HEADERS) {
        return;
    }
    
    $misc_options = get_option('oopspamantispam_misc_settings');
    if (isset($misc_options['oopspam_trust_proxy_headers'])) {
        return;
    }
    
    // Detect common proxy headers
    $detected_proxy = oopspam_detect_proxy_service();
    
    if (!$detected_proxy) {
        return;
    }
    
    // Handle dismiss action
    if (isset($_GET['oopspam_dismiss_proxy_notice']) && $_GET['oopspam_dismiss_proxy_notice'] === '1') {
        if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'oopspam_dismiss_proxy_notice')) {
            update_option('oopspam_proxy_notice_dismissed', true);
            return;
        }
    }
    
    $settings_url = admin_url('admin.php?page=wp_oopspam_settings_page&tab=misc');
    $dismiss_url = wp_nonce_url(add_query_arg('oopspam_dismiss_proxy_notice', '1'), 'oopspam_dismiss_proxy_notice');
    ?>
    <div class="notice notice-warning" style="position: relative;">
        <p>
            <strong><?php esc_html_e('oopspam: Proxy/CDN Detected!', 'oopspam-anti-spam'); ?></strong>
            <?php 
            printf(
                /* translators: %s: detected proxy service name */
                esc_html__('Your site appears to be behind %s. To ensure accurate IP detection for spam filtering, please enable the Misc -> Trust proxy headers setting.', 'oopspam-anti-spam'),
                '<strong>' . esc_html($detected_proxy) . '</strong>'
            ); 
            ?>
        </p>
        <p>
            <a href="<?php echo esc_url($settings_url); ?>" class="button button-primary">
                <?php esc_html_e('Enable Trust Proxy Headers', 'oopspam-anti-spam'); ?>
            </a>
            <a href="<?php echo esc_url($dismiss_url); ?>" class="button button-secondary" style="margin-left: 10px;">
                <?php esc_html_e('Dismiss', 'oopspam-anti-spam'); ?>
            </a>
        </p>
        <p class="description" style="margin-top: 5px;">
            <?php esc_html_e('Without this setting, oopspam may capture the proxy IP instead of the real visitor IP, reducing spam detection accuracy.', 'oopspam-anti-spam'); ?>
        </p>
    </div>
    <?php
}

/**
 * Detect if the site is behind a known proxy/CDN service
 * 
 * @return string|false The name of the detected proxy service, or false if none detected
 */
function oopspam_detect_proxy_service() {
    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $is_localhost = oopspam_is_localhost($remote_addr);
    
    // Always check for specific CDN headers (even on localhost for testing/staging)
    // These are definitive indicators of a CDN, not just generic proxy headers
    
    // Check for Cloudflare (most common)
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) || !empty($_SERVER['HTTP_CF_RAY'])) {
        return 'Cloudflare';
    }
    
    // Check for Sucuri
    if (!empty($_SERVER['HTTP_X_SUCURI_CLIENTIP'])) {
        return 'Sucuri';
    }
    
    // Check for Fastly
    if (!empty($_SERVER['HTTP_FASTLY_CLIENT_IP'])) {
        return 'Fastly';
    }
    
    // Check for Akamai (True-Client-IP is commonly used by Akamai)
    if (!empty($_SERVER['HTTP_TRUE_CLIENT_IP'])) {
        return 'Akamai';
    }
    
    // Check for AWS CloudFront
    if (!empty($_SERVER['HTTP_X_AMZN_TRACE_ID']) || !empty($_SERVER['HTTP_CLOUDFRONT_VIEWER_ADDRESS'])) {
        return 'AWS CloudFront';
    }
    
    // Check for Azure CDN / Azure Front Door
    if (!empty($_SERVER['HTTP_X_AZURE_REF']) || !empty($_SERVER['HTTP_X_AZURE_CLIENTIP'])) {
        return 'Azure CDN';
    }
    
    // Check for Google Cloud Load Balancer
    if (!empty($_SERVER['HTTP_X_CLOUD_TRACE_CONTEXT'])) {
        return 'Google Cloud';
    }
    
    // Check for KeyCDN
    if (!empty($_SERVER['HTTP_X_PULL'])) {
        return 'KeyCDN';
    }
    
    // Check for StackPath / MaxCDN
    if (!empty($_SERVER['HTTP_X_SP_EDGE_HOST'])) {
        return 'StackPath';
    }
    
    // Check for Incapsula / Imperva
    if (!empty($_SERVER['HTTP_INCAP_CLIENT_IP'])) {
        return 'Imperva (Incapsula)';
    }
    
    // Skip generic proxy header detection for localhost/local development
    // Local dev servers (MAMP, Local, Docker) often set these headers internally
    if ($is_localhost) {
        return false;
    }
    
    // Check for common proxy headers (generic detection)
    $proxy_headers = [
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_REAL_IP',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'HTTP_CLIENT_IP'
    ];
    
    foreach ($proxy_headers as $header) {
        if (!empty($_SERVER[$header])) {
            $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
            $forwarded_ip = trim(explode(',', $_SERVER[$header])[0]);
            
            // Only show notice if the forwarded IP is different from REMOTE_ADDR
            // This indicates we're actually behind a proxy
            if ($forwarded_ip !== $remote_addr && filter_var($forwarded_ip, FILTER_VALIDATE_IP)) {
                // Check for Nginx proxy
                if ($header === 'HTTP_X_REAL_IP') {
                    return 'Nginx reverse proxy';
                }
                // Check for load balancer / cluster
                if ($header === 'HTTP_X_CLUSTER_CLIENT_IP') {
                    return 'a load balancer';
                }
                // Generic proxy detection
                return __('a reverse proxy or CDN', 'oopspam-anti-spam');
            }
        }
    }
    
    return false;
}

/**
 * Check if the given IP address is a localhost/local development environment
 * 
 * @param string $ip The IP address to check
 * @return bool True if localhost, false otherwise
 */
function oopspam_is_localhost($ip) {
    $localhost_ips = [
        '127.0.0.1',
        '::1',
        'localhost',
        '0.0.0.0',
    ];
    
    // Check exact match
    if (in_array($ip, $localhost_ips, true)) {
        return true;
    }
    
    // Check for 127.x.x.x range
    if (strpos($ip, '127.') === 0) {
        return true;
    }
    
    // Check for private network ranges commonly used in local dev (Docker, etc.)
    // 10.x.x.x, 172.16-31.x.x, 192.168.x.x
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        // IP is in private or reserved range - likely local dev
        // But we only want to skip for truly local environments
        // Check if the site URL contains common local dev indicators
        $site_url = get_site_url();
        $local_indicators = ['.local', '.test', '.localhost', 'localhost', '.dev', '.invalid', ':10'];
        
        foreach ($local_indicators as $indicator) {
            if (stripos($site_url, $indicator) !== false) {
                return true;
            }
        }
    }
    
    return false;
}
