<?php
if (!function_exists('add_action')) {
    die();
}

include_once dirname(__FILE__) . '/include/UI/display-spam-entries.php';
include_once dirname(__FILE__) . '/include/UI/display-ham-entries.php';
require_once dirname(__FILE__) . '/include/oopspam-rate-limiting.php';

use OOPSPAM\RateLimiting\OOPSpam_RateLimiter;

add_action('admin_menu', 'oopspamantispam_admin_menu');
add_action('admin_init', 'oopspamantispam_settings_init');

// Settings import/export handlers (Tools tab).
add_action('admin_post_oopspam_export_settings', 'oopspam_handle_export_settings');
add_action('admin_post_oopspam_import_settings', 'oopspam_handle_import_settings');

function oopspamantispam_admin_menu()
{
    $hook = add_menu_page(
        'oopspam Anti-Spam',
        'oopspam Anti-Spam',
        'manage_options',
        'wp_oopspam_settings_page',
        'oopspamantispam_options_page',
        'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMCIgaGVpZ2h0PSIxNyIgdmlld0JveD0iMCAwIDIwIDE3Ij48cGF0aCBmaWxsPSIjRkZGIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiIGQ9Ik0xOS41MTk1NDAyLDE0Ljg0ODI3NTkgQzE3Ljc3OTMxMDMsMTQuMzEyNjQzNyAxNi4wNDgyNzU5LDEzLjQ5NDI1MjkgMTUuNTcyNDEzOCwxMS41MzU2MzIyIEMxNS4xNzI0MTM4LDkuOTEyNjQzNjggMTUuOTUxNzI0MSw4LjAwNjg5NjU1IDE3LjEwMzQ0ODMsNi44NjY2NjY2NyBDMTcuODI3NTg2Miw2LjE0NzEyNjQ0IDE4Ljc4MzkwOCw1LjUwNTc0NzEzIDE5LjI2ODk2NTUsNC41Njc4MTYwOSBDMTkuNjg3MzU2MywzLjc3MDExNDk0IDE5LjM0MDIyOTksMi45MzEwMzQ0OCAxOC40MDIyOTg5LDIuODk2NTUxNzIgQzE3LjAxMTQ5NDMsMi44NTUxNzI0MSAxNS40OTY1NTE3LDQuMzQyNTI4NzQgMTQuMTEyNjQzNywzLjg4NTA1NzQ3IEMxMy4xNzkzMTAzLDMuNTc3MDExNDkgMTIuOTg4NTA1NywyLjI3NTg2MjA3IDEyLjQ4NzM1NjMsMS41NzAxMTQ5NCBDMTIuMTY1ODU5MiwxLjEwODkyNzUxIDExLjcxNDU3OTcsMC43NTM2NjQ5OTUgMTEuMTkwODA0NiwwLjU0OTQyNTI4NyBDMTAuMTEwOTIyMywwLjExMjk4NTUxNyA4LjkwMTgzNTYzLDAuMTIzNzM2NjMgNy44Mjk4ODUwNiwwLjU3OTMxMDM0NSBDNi41MjQxMzc5MywxLjE3MjQxMzc5IDYuMDU1MTcyNDEsMi41Mjg3MzU2MyA1LjEzNzkzMTAzLDMuNTM3OTMxMDMgQzUuMTA3NDQxODYsMy41NzI0NDMxNyA1LjA3OTc2NzA4LDMuNjA5MzQyODUgNS4wNTUxNzI0MSwzLjY0ODI3NTg2IEM0LjI2NjY2NjY3LDQuMTc5MzEwMzQgMy44NDgyNzU4Niw0LjE5MDgwNDYgMy4wNjY2NjY2NywzLjUxNDk0MjUzIEMyLjU1ODYyMDY5LDMuMDc1ODYyMDcgMi4wMzkwODA0NiwyLjI5ODg1MDU3IDEuMzE3MjQxMzgsMi4yMTgzOTA4IEMtMC4xOTc3MDExNDksMi4wNjg5NjU1MiAtMC4yMDQ1OTc3MDEsMy43NDk0MjUyOSAwLjMwMTE0OTQyNSw0LjcwMzQ0ODI4IEMwLjc3NDcxMjY0NCw1LjU5MzEwMzQ1IDEuNTMzMzMzMzMsNi4yNzgxNjA5MiAxLjgzOTA4MDQ2LDcuMjY0MzY3ODIgQzIuMTQxNDg0MDMsOC4zMDI1MDA2IDIuMDU5ODc1ODMsOS40MTQ4MjAzIDEuNjA5MTk1NCwxMC4zOTc3MDExIEMxLjA0NTk3NzAxLDExLjc0MjUyODcgMC4xOTc3MDExNDksMTMuMzMzMzMzMyAxLjE5MDgwNDYsMTQuNjk2NTUxNyBDMi4xMjE4MzkwOCwxNS45ODM5MDggMy44OTE5NTQwMiwxNS44MDY4OTY2IDUuMjMyMTgzOTEsMTUuMzg2MjA2OSBDNi4wMzkwODA0NiwxNS4xNDAyMjk5IDYuODExNDk0MjUsMTQuNzY3ODE2MSA3LjY0MTM3OTMxLDE0LjYgQzguNzI4NzM1NjMsMTQuMzcwMTE0OSA5Ljc3MjQxMzc5LDE0LjY0ODI3NTkgMTAuNzkzMTAzNCwxNS4wMjA2ODk3IEMxMi40MzIxODM5LDE1LjYxODM5MDggMTMuODQxMzc5MywxNi4xNzAxMTQ5IDE1LjYwNjg5NjYsMTYuMTQ5NDI1MyBDMTYuODEzNzkzMSwxNi4xNDk0MjUzIDE4LjM0NzEyNjQsMTYuMzI2NDM2OCAxOS41MTQ5NDI1LDE1Ljk2NTUxNzIgQzE5Ljc2MDE3MzgsMTUuODkwNjgyNyAxOS45MzAzNTg1LDE1LjY2Nzc3NzggMTkuOTM3OTMxLDE1LjQxMTQ5NDMgTDE5LjkzNzkzMSwxNS40MDIyOTg5IEMxOS45MzY4MjYsMTUuMTQ1MjUzNyAxOS43NjY0NzI0LDE0LjkxOTY3NTYgMTkuNTE5NTQwMiwxNC44NDgyNzU5IFogTTcuNjk0MjUyODcsOS4yOTg4NTA1NyBDNi41MTEzNjU1NCw5LjI2ODc1MDg1IDUuNTc2MzEzNDcsOC4yODYzODA0MSA1LjYwNDU5NzcsNy4xMDM0NDgyOCBDNS41NzYzMTM0Nyw1LjkyMDUxNjE0IDYuNTExMzY1NTQsNC45MzgxNDU3IDcuNjk0MjUyODcsNC45MDgwNDU5OCBDOC44NzcxNDAyMSw0LjkzODE0NTcgOS44MTIxOTIyOCw1LjkyMDUxNjE0IDkuNzgzOTA4MDUsNy4xMDM0NDgyOCBDOS44MTIxOTIyOCw4LjI4NjM4MDQxIDguODc3MTQwMjEsOS4yNjg3NTA4NSA3LjY5NDI1Mjg3LDkuMjk4ODUwNTcgWiBNMTIuMzM1NjMyMiw5LjEzMzMzMzMzIEMxMS42NjIzNzQ4LDkuMTI5NTI5NTYgMTEuMTE5MzE1NCw4LjU4MTMzNTMzIDExLjEyMTgzODksNy45MDgwNzE5MyBDMTEuMTI0MzgsNy4yMzQ4MDg1NSAxMS42NzE1NDc2LDYuNjkwNzE0ODcgMTIuMzQ0ODE0Niw2LjY5MTk3MzQ3IEMxMy4wMTgwODE2LDYuNjkzMjM2NDEgMTMuNTYzMjIwNiw3LjIzOTM3NTUyIDEzLjU2MzIyMDYsNy45MTI2NDM2OCBDMTMuNTYzODQxMSw4LjIzNzc3ODggMTMuNDM0NDg0Myw4LjU0OTY3NTkzIDEzLjIwMzkzMiw4Ljc3ODkzMzA4IEMxMi45NzMzNzk2LDkuMDA4MTkwMjEgMTIuNjYwNzU4Niw5LjEzNTc4Nzc5IDEyLjMzNTYzMjIsOS4xMzMzMzMzMyBaIi8+PC9zdmc+'
    );

    // Remove the auto-generated submenu item (older WP adds a duplicate of the parent name).
    remove_submenu_page('wp_oopspam_settings_page', 'wp_oopspam_settings_page');

    // Submenu: Settings.
    // Registered first (with the parent's own slug) so newer WordPress versions
    // do not lazily insert an auto-generated "oopspam Anti-Spam" parent link
    // as the first submenu item.
    add_submenu_page(
        'wp_oopspam_settings_page',
        'oopspam Anti-Spam Settings',
        'Settings',
        'manage_options',
        'wp_oopspam_settings_page',
        'oopspamantispam_options_page'
    );

    // Submenu: Spam Entries.
    $spam_entries_hook = add_submenu_page(
        'wp_oopspam_settings_page',
        'Spam Entries',
        'Spam Entries',
        'manage_options',
        'wp_oopspam_frm_spam_entries',
        array( \OOPSPAM\UI\OOPSpam_Spam::get_instance(), 'plugin_settings_page' )
    );
    add_action('load-' . $spam_entries_hook, array( \OOPSPAM\UI\OOPSpam_Spam::get_instance(), 'screen_option' ));

    // Submenu: Valid Entries.
    $ham_entries_hook = add_submenu_page(
        'wp_oopspam_settings_page',
        'Valid Entries',
        'Valid Entries',
        'manage_options',
        'wp_oopspam_frm_ham_entries',
        array( \OOPSPAM\UI\OOPSpam_Ham::get_instance(), 'plugin_settings_page' )
    );
    add_action('load-' . $ham_entries_hook, array( \OOPSPAM\UI\OOPSpam_Ham::get_instance(), 'screen_option' ));

    // Submenu: Tools (import / export).
    add_submenu_page(
        'wp_oopspam_settings_page',
        'Tools',
        'Tools',
        'manage_options',
        'wp_oopspam_settings_tools_page',
        'oopspamantispam_tools_submenu_page'
    );
}

/**
 * Render the standalone Tools (import / export) submenu page.
 *
 * @return void
 */
function oopspamantispam_tools_submenu_page() {
    oopspamantispam_tools_tab_render();
}

add_action('wp_ajax_update_cloud_providers_setting', 'oopspam_update_cloud_providers_setting');
add_action('wp_ajax_oopspam_dismiss_oopvulns_notice', 'oopspam_dismiss_oopvulns_notice');

function oopspam_dismiss_oopvulns_notice() {
    if (!check_ajax_referer('oopspam_dismiss_oopvulns', 'nonce', false)) {
        wp_send_json_error('Invalid security token');
        return;
    }
    update_option('oopspam_oopvulns_notice_dismissed', true);
    wp_send_json_success();
}

function oopspam_update_cloud_providers_setting() {
    // Verify nonce
    if (!check_ajax_referer('oopspam_update_cloud_providers', 'nonce', false)) {
        wp_send_json_error('Invalid security token');
        return;
    }

    // Check user permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
        return;
    }

    // Get current settings
    $options = get_option('oopspamantispam_ipfiltering_settings', array());
    
    // Update based on enable parameter
    $enable = isset($_POST['enable']) && filter_var($_POST['enable'], FILTER_VALIDATE_BOOLEAN);
    if (!is_array($options)) {
        $options = array();
    }
    
    if ($enable) {
        $options['oopspam_block_cloud_providers'] = "1";
    } else {
        unset($options['oopspam_block_cloud_providers']);
    }
    
    // Save the updated settings
    if (update_option('oopspamantispam_ipfiltering_settings', $options)) {
        wp_send_json_success('Setting updated successfully');
    } else {
        wp_send_json_error('Failed to update setting');
    }
}

add_action('updated_option', 'oopspam_schedule_cron_job', 10, 3);
function oopspam_schedule_cron_job($option, $old_value, $new_value)
{
    if (strpos($option, "oopspam-anti-spam") === false) {
        return;
    }

    $options = get_option('oopspamantispam_settings');
    
    if (isset($new_value["oopspam_clear_spam_entries"]) && 
        (!isset($old_value["oopspam_clear_spam_entries"]) || 
        $new_value["oopspam_clear_spam_entries"] != $old_value["oopspam_clear_spam_entries"])) {
        
        $options["oopspam_clear_spam_entries"] = $new_value["oopspam_clear_spam_entries"];
        schedule_cron_job('oopspam_cleanup_spam_entries_cron', $new_value["oopspam_clear_spam_entries"]);
    }
    
    if (isset($new_value["oopspam_clear_ham_entries"]) && 
        (!isset($old_value["oopspam_clear_ham_entries"]) || 
        $new_value["oopspam_clear_ham_entries"] != $old_value["oopspam_clear_ham_entries"])) {

        $options["oopspam_clear_ham_entries"] = $new_value["oopspam_clear_ham_entries"];
        schedule_cron_job('oopspam_cleanup_ham_entries_cron', $new_value["oopspam_clear_ham_entries"]);
    }
}

add_action('updated_option', 'oopspam_ratelimit_schedule_cron_job', 10, 3);

function oopspam_ratelimit_schedule_cron_job($option, $old_value, $new_value)
{
    if ($option !== 'oopspamantispam_ratelimit_settings') {
        return;
    }

    $new_duration = $new_value['oopspamantispam_ratelimit_cleanup_duration'] ?? null;
    $old_duration = $old_value['oopspamantispam_ratelimit_cleanup_duration'] ?? null;


    if (oopspam_isRateLimitingEnabled() && !wp_next_scheduled("oopspam_cleanup_ratelimit_entries_cron")) {
        if (class_exists('OOPSPAM\RateLimiting\OOPSpam_RateLimiter')) {
            try {
                $rateLimiter = new OOPSpam_RateLimiter();
                $rateLimiter->schedule_cleanup($new_duration);
            } catch (Exception $e) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log("Error scheduling cleanup job: " . $e->getMessage());
                }
            }
        } else {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log("OOPSpam_RateLimiter class not found");
            }
        }
    }
    // Case 2: Duration changed while rate limit is enabled - reschedule cleanup job
    elseif ($new_duration !== $old_duration && oopspam_isRateLimitingEnabled()) {
        if (class_exists('OOPSPAM\RateLimiting\OOPSpam_RateLimiter')) {
            try {
                $rateLimiter = new OOPSpam_RateLimiter();
                $rateLimiter->reschedule_cleanup($old_duration, $new_duration);
            } catch (Exception $e) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log("Error rescheduling cleanup job: " . $e->getMessage());
                }
            }
        } else {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log("OOPSpam_RateLimiter class not found");
            }
        }
    }
    // Case 3: Rate limit fields are cleared - unschedule any existing cleanup job
    elseif (!oopspam_isRateLimitingEnabled()) {
        $timestamp = wp_next_scheduled('oopspam_cleanup_ratelimit_entries_cron');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'oopspam_cleanup_ratelimit_entries_cron');
            $rateLimiter = new OOPSpam_RateLimiter();
            $rateLimiter->oopspam_truncate_ratelimit();
        }
    }
}


function schedule_cron_job($hook, $frequency)
{
    wp_clear_scheduled_hook($hook);
    $interval = $frequency === "monthly" ? '+1 month' : '+2 weeks';
    $schedule = $frequency === "monthly" ? 'oopspam-monthly' : 'oopspam-biweekly';
    wp_schedule_event(strtotime($interval), $schedule, $hook);
}



function manual_moderation_blockedemails_render() {
    $manual_moderation_options = get_option('manual_moderation_settings');
    $blocked_emails = isset($manual_moderation_options['mm_blocked_emails']) ? $manual_moderation_options['mm_blocked_emails'] : '';
    ?>
    <details>
        <summary><?php echo esc_html__('View blocked emails', 'oopspam-anti-spam'); ?></summary>
        <div style="margin-top: 10px;">
            <textarea name="manual_moderation_settings[mm_blocked_emails]" 
                      placeholder="testing@example.com&#10;test@test.com&#10;*@example.com&#10;*@*.com"  
                      rows="10" 
                      cols="50" 
                      id="mm_blocked_emails" 
                      class="large-text code"><?php echo esc_textarea($blocked_emails); ?></textarea>
            <p class="description">
                <?php echo esc_html__('One email or wildcard pattern per line (for example: *@example.com, *@*.com).', 'oopspam-anti-spam'); ?>
            </p>
        </div>
    </details>
    <?php
}

function manual_moderation_blockedips_render() {
    $manual_moderation_options = get_option('manual_moderation_settings');
    $mm_blocked_ips = isset($manual_moderation_options['mm_blocked_ips']) ? $manual_moderation_options['mm_blocked_ips'] : '';
    ?>
    <details>
        <summary><?php echo esc_html__('View blocked IPs', 'oopspam-anti-spam'); ?></summary>
        <div style="margin-top: 10px;">
            <textarea name="manual_moderation_settings[mm_blocked_ips]" 
                      placeholder="125.450.87.89&#10;127.0.0.1&#10;192.168.1.0/24&#10;10.0.0.1-10.0.0.50"  
                      rows="10" 
                      cols="50" 
                      id="mm_blocked_ips" 
                      class="large-text code"><?php echo esc_textarea($mm_blocked_ips); ?></textarea>
            <p class="description">
                <?php echo esc_html__('One IP per line. Supports individual IPs (e.g., 127.0.0.1), CIDR notation (e.g., 192.168.1.0/24), or IP ranges (e.g., 192.168.1.1-192.168.1.10)', 'oopspam-anti-spam'); ?>
            </p>
        </div>
    </details>
    <?php
}

function manual_moderation_keywords_render() {
    $manual_moderation_options = get_option('manual_moderation_settings');
    $mm_blocked_keywords = isset($manual_moderation_options['mm_blocked_keywords']) ? $manual_moderation_options['mm_blocked_keywords'] : '';
    ?>
    <details>
        <summary><?php echo esc_html__('View blocked keywords and phrases', 'oopspam-anti-spam'); ?></summary>
        <div style="margin-top: 10px;">
            <textarea name="manual_moderation_settings[mm_blocked_keywords]" 
                      placeholder="seo&#10;invest&#10;buy now"  
                      rows="10" 
                      cols="50" 
                      id="mm_blocked_keywords" 
                      class="large-text code"><?php echo esc_textarea($mm_blocked_keywords); ?></textarea>
            <p class="description">
                <?php echo esc_html__('One keyword or phrase per line. Matching is case-insensitive and exact, so "seo" matches "seo" but not "seoul".', 'oopspam-anti-spam'); ?>
            </p>
            <p>
                <?php foreach (oopspam_get_spam_words() as $oopspam_word_list_code => $oopspam_word_list) : ?>
                    <button type="button" class="button oopspam-add-spam-words" data-lang="<?php echo esc_attr($oopspam_word_list_code); ?>">
                        <?php
                        printf(
                            /* translators: %s: language name. */
                            esc_html__('Add %s spam words', 'oopspam-anti-spam'),
                            esc_html($oopspam_word_list['label'])
                        );
                        ?>
                    </button>
                <?php endforeach; ?>
            </p>
            <p class="description">
                <?php
                printf(
                    /* translators: %s: link to the OOPSpam spam-words list on GitHub. */
                    esc_html__('Words are appended to the list above and duplicates are skipped. Click "Save Changes" to apply. Source: %s', 'oopspam-anti-spam'),
                    '<a href="https://github.com/OOPSpam/spam-words" target="_blank" rel="noopener noreferrer">OOPSpam/spam-words</a>'
                );
                ?>
            </p>
        </div>
    </details>
    <?php
}

function manual_moderation_allowedemails_render() {
    $manual_moderation_options = get_option('manual_moderation_settings');
    $allowed_emails = isset($manual_moderation_options['mm_allowed_emails']) ? $manual_moderation_options['mm_allowed_emails'] : '';
    ?>
    <details>
        <summary><?php echo esc_html__('View allowed emails', 'oopspam-anti-spam'); ?></summary>
        <div style="margin-top: 10px;">
            <textarea name="manual_moderation_settings[mm_allowed_emails]" 
                      placeholder="testing@example.com&#10;test@test.com&#10;*@example.com&#10;*@*.com"  
                      rows="10" 
                      cols="50" 
                      id="mm_allowed_emails" 
                      class="large-text code"><?php echo esc_textarea($allowed_emails); ?></textarea>
            <p class="description">
                <?php echo esc_html__('One email or wildcard pattern per line (for example: *@example.com, *@*.com).', 'oopspam-anti-spam'); ?>
            </p>
        </div>
    </details>
    <?php
}

function manual_moderation_allowedips_render() {
    $manual_moderation_options = get_option('manual_moderation_settings');
    $mm_allowed_ips = isset($manual_moderation_options['mm_allowed_ips']) ? $manual_moderation_options['mm_allowed_ips'] : '';
    ?>
    <details>
        <summary><?php echo esc_html__('View allowed IPs', 'oopspam-anti-spam'); ?></summary>
        <div style="margin-top: 10px;">
            <textarea name="manual_moderation_settings[mm_allowed_ips]" 
                      placeholder="125.450.87.89&#10;127.0.0.1&#10;192.168.1.0/24&#10;10.0.0.1-10.0.0.50"  
                      rows="10" 
                      cols="50" 
                      id="mm_allowed_ips" 
                      class="large-text code"><?php echo esc_textarea($mm_allowed_ips); ?></textarea>
            <p class="description">
                <?php echo esc_html__('One IP per line. Supports individual IPs (e.g., 127.0.0.1), CIDR notation (e.g., 192.168.1.0/24), or IP ranges (e.g., 192.168.1.1-192.168.1.10)', 'oopspam-anti-spam'); ?>
            </p>
        </div>
    </details>
    <?php
}

function render_section_info() {
    echo '<p>Configure rate limits to control the number of allowed submissions per IP and email, effectively preventing spam and abuse.</p>
<p><strong>Note</strong>: To reset all limits, toggle the ‘Enable rate limiting’ setting off, save, then toggle it back on.</p>';
}

function render_number_field($args) {
    $option_name = $args['label_for'];
    $rtOptions = get_option('oopspamantispam_ratelimit_settings');
    
    // Define default values for the rate limit settings
    $default_values = [
        'oopspamantispam_ratelimit_ip_limit' => 3,
        'oopspamantispam_ratelimit_email_limit' => 3,
        'oopspamantispam_ratelimit_block_duration' => 24,
        'oopspamantispam_ratelimit_cleanup_duration' => 48
    ];
    
    // Determine the value to display in the input field
    $value = isset($rtOptions[$option_name]) ? $rtOptions[$option_name] : '';
    
    ?>
    <input type="number" min="0" step="1" 
           id="<?php echo esc_attr($option_name); ?>" 
           name="oopspamantispam_ratelimit_settings[<?php echo esc_attr($option_name); ?>]" 
           value="<?php echo esc_attr($value); ?>" 
           placeholder="Example: <?php echo esc_attr($default_values[$option_name]); ?>"
           class="regular-text">
    <?php
}

function render_oopspamantispam_ratelimit_gclid_limit($args) {
    $option_name = $args['label_for'];
    $rtOptions = get_option('oopspamantispam_ratelimit_settings');

    $value = isset($rtOptions[$option_name]) ? $rtOptions[$option_name] : '';
    ?>
    <style>
        tr:has(#<?php echo esc_attr($option_name); ?>) {
            background-color: #f9f9f9;
            border-left: 4px solid #0073aa;
        }
        tr:has(#<?php echo esc_attr($option_name); ?>) th {
            padding-left: 15px;
        }
    </style>
    <input type="number" min="0" step="1" 
           id="<?php echo esc_attr($option_name); ?>" 
           name="oopspamantispam_ratelimit_settings[<?php echo esc_attr($option_name); ?>]" 
           value="<?php echo esc_attr($value); ?>" 
           placeholder="Example: 1"
           class="regular-text">
    <p class="description">
        <?php echo wp_kses(__('🎯 <strong>Additional Control:</strong> Limit submissions based on Google Ads campaign tracking. Requires "Enable rate limiting" to be active.',  'oopspam-anti-spam'), array('strong' => array())); ?>
    </p>
    <?php
}

function render_oopspam_min_submission_time_field($args) {
    $option_name = $args['label_for'];
    $rtOptions = get_option('oopspamantispam_ratelimit_settings');
    
    $value = isset($rtOptions[$option_name]) ? $rtOptions[$option_name] : '';
    ?>
    <style>
        tr:has(#<?php echo esc_attr($option_name); ?>) {
            background-color: #f9f9f9;
            border-left: 4px solid #0073aa;
        }
        tr:has(#<?php echo esc_attr($option_name); ?>) th {
            padding-left: 15px;
        }
    </style>
    <div>
        <input type="number" min="0" step="1" 
               id="<?php echo esc_attr($option_name); ?>" 
               name="oopspamantispam_ratelimit_settings[<?php echo esc_attr($option_name); ?>]" 
               value="<?php echo esc_attr($value); ?>" 
               placeholder="Example: 2"
               class="regular-text">
        <p class="description">
            <?php echo wp_kses(__('⏱️ <strong>Additional Control:</strong> Submissions faster than this will be marked as spam. Most humans take at least 2-3 seconds to fill out a form. Requires "Enable rate limiting" to be active.',  'oopspam-anti-spam'), array('strong' => array())); ?>
        </p>
    </div>
    <?php
}

function sanitize_positive_int($value) {
    $value = absint($value);
    return max(0, $value); // Ensure value is at least 0
}

/**
 * Whether the form plugin behind an `oopspam_is_*_activated` option is present.
 *
 * @param string $integration Option name suffix, e.g. "sure" or "wpregister".
 * @return bool True when the plugin is around, meaning its settings section renders.
 */
function oopspam_integration_is_detected($integration) {
    /*
     * The stored option suffix and the oopspamantispam_plugin_check() key differ
     * for three integrations, so the two naming schemes cannot be used
     * interchangeably:
     *
     *   nj         -> nf          Ninja Forms stores "nj" but is detected as "nf".
     *   wpregister -> wp-register WordPress default registration.
     *   wplogin    -> wp-register WordPress login protection rides on the same
     *                             section, so it is gated by the same check.
     *
     * These names are baked into saved options and the OOPSPAM_IS_*_ACTIVATED
     * constants, so they are mapped rather than renamed.
     */
    $detection_keys = array(
        'nj'         => 'nf',
        'wpregister' => 'wp-register',
        'wplogin'    => 'wp-register',
    );

    $detection_key = isset($detection_keys[$integration]) ? $detection_keys[$integration] : $integration;

    return oopspamantispam_plugin_check($detection_key);
}

function oopspam_sanitize_settings($input) {
    if (!is_array($input)) {
        $input = array();
    }

    // Get existing settings
    $existing_settings = get_option('oopspamantispam_settings');
    if (!is_array($existing_settings)) {
        $existing_settings = array();
    }

    // Preserve the API usage value
    if (isset($existing_settings['oopspam_api_key_usage'])) {
        $input['oopspam_api_key_usage'] = $existing_settings['oopspam_api_key_usage'];
    }

    /*
     * The settings API rebuilds the whole option array from the fields that were
     * posted, and an integration toggle is only rendered when its plugin is
     * detected. A plugin that is temporarily inactive - while it is being updated,
     * for example - would otherwise silently lose its "enabled" flag on save, so
     * carry those flags over.
     *
     * A toggle whose section *was* rendered is left exactly as posted: a missing
     * checkbox there means the user deliberately switched that integration off.
     */
    foreach ($existing_settings as $key => $value) {
        if (!preg_match('/^oopspam_is_(.+)_activated$/', $key, $matches)) {
            continue;
        }

        if (array_key_exists($key, $input)) {
            continue;
        }

        if (!oopspam_integration_is_detected($matches[1])) {
            $input[$key] = $value;
        }
    }

    return $input;
}

function oopspam_sanitize_misc_settings($input) {
    $sanitized = array();
    $input = is_array($input) ? $input : array();

    if (isset($input['oopspam_trust_proxy_headers'])) {
        $sanitized['oopspam_trust_proxy_headers'] = '1';
    }

    if (isset($input['oopspam_email_admin_on_not_spam'])) {
        $sanitized['oopspam_email_admin_on_not_spam'] = '1';
    }

    if (isset($input['oopspam_abilities_enabled'])) {
        $sanitized['oopspam_abilities_enabled'] = '1';
    }

    $allowed_frequencies = array('disabled', 'threshold', 'twicedaily', 'daily', 'weekly', 'monthly');
    $frequency = isset($input['oopspam_spam_report_frequency']) ? sanitize_key($input['oopspam_spam_report_frequency']) : 'disabled';
    $sanitized['oopspam_spam_report_frequency'] = in_array($frequency, $allowed_frequencies, true) ? $frequency : 'disabled';

    $sanitized['oopspam_spam_report_threshold_count'] = isset($input['oopspam_spam_report_threshold_count'])
        ? max(1, absint($input['oopspam_spam_report_threshold_count']))
        : 10;

    $emails = array();
    if (isset($input['oopspam_spam_report_email'])) {
        $emails = array_filter(array_map('sanitize_email', array_map('trim', explode(',', wp_unslash($input['oopspam_spam_report_email'])))));
    }
    $sanitized['oopspam_spam_report_email'] = implode(', ', $emails);

    $sanitized['oopspam_spam_report_subject'] = isset($input['oopspam_spam_report_subject'])
        ? sanitize_text_field(wp_unslash($input['oopspam_spam_report_subject']))
        : '';

    $timezone = isset($input['oopspam_entries_display_timezone']) ? sanitize_text_field(wp_unslash($input['oopspam_entries_display_timezone'])) : 'site';
    $allowed_timezones = timezone_identifiers_list();
    $sanitized['oopspam_entries_display_timezone'] = ($timezone === 'site' || in_array($timezone, $allowed_timezones, true)) ? $timezone : 'site';

    return $sanitized;
}

function oopspamantispam_settings_init()
{

    // Register settings
    register_setting('oopspamantispam-manual-moderation', 'manual_moderation_settings');
    register_setting('oopspamantispam-privacy-settings-group', 'oopspamantispam_privacy_settings');
    register_setting('oopspamantispam-ratelimit-settings-group', 'oopspamantispam_ratelimit_settings');
    register_setting('oopspamantispam-ipfiltering-settings-group', 'oopspamantispam_ipfiltering_settings');
    register_setting('oopspamantispam-misc-settings-group', 'oopspamantispam_misc_settings', 'oopspam_sanitize_misc_settings');
    register_setting('oopspamantispam-settings-group', 'oopspamantispam_settings', 'oopspam_sanitize_settings');


    add_settings_section('manual_moderation_section', 'Manual Moderation Settings', false, 'oopspamantispam-manual-moderation');
    add_settings_field('mm_blocked_emails', esc_html__('Blocked emails', 'oopspam-anti-spam'), 'manual_moderation_blockedemails_render', 'oopspamantispam-manual-moderation', 'manual_moderation_section');
    add_settings_field('mm_blocked_ips', esc_html__('Blocked IPs', 'oopspam-anti-spam'), 'manual_moderation_blockedips_render', 'oopspamantispam-manual-moderation', 'manual_moderation_section');
    add_settings_field('mm_blocked_keywords', esc_html__('Blocked keywords & phrases', 'oopspam-anti-spam'), 'manual_moderation_keywords_render', 'oopspamantispam-manual-moderation', 'manual_moderation_section');
    add_settings_field('mm_allowed_emails', esc_html__('Allowed emails', 'oopspam-anti-spam'), 'manual_moderation_allowedemails_render', 'oopspamantispam-manual-moderation', 'manual_moderation_section');
    add_settings_field('mm_allowed_ips', esc_html__('Allowed IPs', 'oopspam-anti-spam'), 'manual_moderation_allowedips_render', 'oopspamantispam-manual-moderation', 'manual_moderation_section');


    add_settings_section(
        'oopspam_privacy_settings_section',
        esc_html__('Privacy Settings',  'oopspam-anti-spam'),
        false,
        'oopspamantispam-privacy-settings-group'
    );

    add_settings_field(
        'oopspam_is_check_for_ip',
        esc_html__('Do not analyze IP addresses',  'oopspam-anti-spam'),
        'oopspam_is_check_for_ip_render',
        'oopspamantispam-privacy-settings-group',
        'oopspam_privacy_settings_section'
    );
    add_settings_field(
        'oopspam_is_check_for_email',
        esc_html__('Do not analyze Email addresses',  'oopspam-anti-spam'),
        'oopspam_is_check_for_email_render',
        'oopspamantispam-privacy-settings-group',
        'oopspam_privacy_settings_section'
    );
    add_settings_field(
        'oopspam_anonym_content',
        esc_html__('Remove sensitive information from messages',  'oopspam-anti-spam'),
        'oopspam_anonym_content_render',
        'oopspamantispam-privacy-settings-group',
        'oopspam_privacy_settings_section'
    );

    register_setting('oopspamantispam-settings-group', 'oopspamantispam_settings');

    // The country fields are only rendered when IP analysis is enabled. Saving the
    // General tab while they are hidden would overwrite the saved lists with NULL,
    // so they are only registered when they can actually be submitted.
    $country_privacy_options = get_option('oopspamantispam_privacy_settings');
    $country_fields_hidden = isset($country_privacy_options['oopspam_is_check_for_ip'])
        && ($country_privacy_options['oopspam_is_check_for_ip'] === true || $country_privacy_options['oopspam_is_check_for_ip'] === 'on');

    if (!$country_fields_hidden) {
        register_setting('oopspamantispam-settings-group', 'oopspam_countryallowlist');
        register_setting('oopspamantispam-settings-group', 'oopspam_countryblocklist');
        register_setting('oopspamantispam-settings-group', 'oopspam_country_always_allow');
    }

    register_setting('oopspamantispam-settings-group', 'oopspam_languageallowlist');
    register_setting('oopspamantispam-settings-group', 'oopspam_admin_emails');

    register_setting('oopspamantispam-cf7-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-nj-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-gf-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-el-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-el-atomic-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-ff-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-wpf-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-fable-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-give-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-wpregister-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-buddypress-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-woo-settings-group', 'oopspamantispam_settings', 'sanitize_oopspam_settings');
    register_setting('oopspamantispam-br-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-bricksforge-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-eform-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-wpbs-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-spectra-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-jfb-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-mbfs-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-ws-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-ts-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-pionet-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-kb-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-wpdis-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-mc4wp-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-mpoet-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-forminator-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-bd-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-bb-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-umember-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-mpress-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-happyforms-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-quform-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-avada-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-metform-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-acf-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-tnl-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-jform-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-pmp-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-sure-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-surecart-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-fluentcart-settings-group', 'oopspamantispam_settings');
    register_setting('oopspamantispam-superforms-settings-group', 'oopspamantispam_settings');

    // Add settings section
    add_settings_section(
        'oopspamantispam_ratelimit_section',
        'Rate Limiting Settings',
        'render_section_info',
        'oopspamantispam-ratelimit-settings-group'
    );

    // Start Register Rate Limit settings
    add_settings_field(
        'oopspam_is_rt_enabled',
        esc_html__('Enable rate limiting',  'oopspam-anti-spam'),
        'oopspam_is_rt_enabled_render',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section'
    );
    
    add_settings_field(
        'oopspamantispam_ratelimit_ip_limit',
        'Max Submissions per IP per Hour',
        'render_number_field',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section',
        ['label_for' => 'oopspamantispam_ratelimit_ip_limit']
    );
    
    add_settings_field(
        'oopspamantispam_ratelimit_email_limit',
        'Max Submissions per Email per Hour',
        'render_number_field',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section',
        ['label_for' => 'oopspamantispam_ratelimit_email_limit']
    );
    
    add_settings_field(
        'oopspamantispam_ratelimit_block_duration',
        'Block Duration (in hours)',
        'render_number_field',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section',
        ['label_for' => 'oopspamantispam_ratelimit_block_duration']
    );
    
    add_settings_field(
        'oopspamantispam_ratelimit_cleanup_duration',
        'Data Clean Up Frequency (in hours)',
        'render_number_field',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section',
        ['label_for' => 'oopspamantispam_ratelimit_cleanup_duration']
    );
    
    add_settings_field(
        'oopspamantispam_ratelimit_gclid_limit',
        'Restrict submissions per Google Ads lead',
        'render_oopspamantispam_ratelimit_gclid_limit',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section',
        ['label_for' => 'oopspamantispam_ratelimit_gclid_limit']
    );

    add_settings_field(
        'oopspamantispam_min_submission_time',
        'Minimum Time Between Page Load and Submission (in seconds)',
        'render_oopspam_min_submission_time_field',
        'oopspamantispam-ratelimit-settings-group',
        'oopspamantispam_ratelimit_section',
        ['label_for' => 'oopspamantispam_min_submission_time']
    );
    // End Register Rate Limit settings


    add_settings_section('oopspam_settings_section',
        esc_html__('oopspam - General Settings',  'oopspam-anti-spam'),
        false,
        'oopspamantispam-settings-group'
    );

    add_settings_field('oopspam_api_key_usage',
        esc_html__('Current usage',  'oopspam-anti-spam'),
        'oopspam_api_key_usage_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_api_key_source',
        esc_html__('I got my API Key from',  'oopspam-anti-spam'),
        'oopspam_api_key_source_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_api_key',
        esc_html__('My API Key',  'oopspam-anti-spam'),
        'oopspam_api_key_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_spam_score_threshold',
        esc_html__('Sensitivity level',  'oopspam-anti-spam'),
        'oopspam_spam_score_threshold_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_spam_movedspam_to_folder',
        esc_html__('Move spam comments to',  'oopspam-anti-spam'),
        'oopspam_spam_movedspam_to_folder_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_admin_emails',
        esc_html__('Admin emails',  'oopspam-anti-spam'),
        'oopspam_admin_emails_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );


    add_settings_field('oopspam_is_loggable',
    esc_html__('Log submissions to oopspam',  'oopspam-anti-spam'),
    'oopspam_is_loggable_render',
    'oopspamantispam-settings-group',
    'oopspam_settings_section'
    );

    add_settings_field('oopspam_disable_local_logging',
    esc_html__('Disable local logging',  'oopspam-anti-spam'),
    'oopspam_disable_local_logging_render',
    'oopspamantispam-settings-group',
    'oopspam_settings_section'
    );

    add_settings_field('oopspam_is_urls_allowed',
    esc_html__('Block messages containing URLs',  'oopspam-anti-spam'),
    'oopspam_is_urls_allowed_render',
    'oopspamantispam-settings-group',
    'oopspam_settings_section'
    );

    add_settings_field('oopspam_clear_spam_entries',
        esc_html__('Empty "Spam Entries" table every',  'oopspam-anti-spam'),
        'oopspam_clear_spam_entries_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_clear_ham_entries',
        esc_html__('Empty "Valid Entries" table every',  'oopspam-anti-spam'),
        'oopspam_clear_ham_entries_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_is_check_for_length',
        esc_html__('Consider short messages as spam',  'oopspam-anti-spam'),
        'oopspam_is_check_for_length_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    add_settings_field('oopspam_block_temp_email',
    esc_html__('Block disposable emails',  'oopspam-anti-spam'),
    'oopspam_block_temp_email_render',
    'oopspamantispam-settings-group',
    'oopspam_settings_section'
    );

    add_settings_field('oopspam_is_search_protection_on',
        esc_html__('Protect against internal search spam',  'oopspam-anti-spam'),
        'oopspam_is_search_protection_on_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    $privacy_options = get_option('oopspamantispam_privacy_settings');
    $isIPCheckingDisabled = isset($privacy_options['oopspam_is_check_for_ip']) && 
                           ($privacy_options['oopspam_is_check_for_ip'] === true || $privacy_options['oopspam_is_check_for_ip'] === 'on');

    if(!$isIPCheckingDisabled) {
        add_settings_field('oopspam_country_always_allow',
            wp_kses(__('Trusted Countries:',  'oopspam-anti-spam'), array()) . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            wp_kses(__('Submissions from these countries will always bypass spam checks. Use this for countries you fully trust.',  'oopspam-anti-spam'), array()) . 
            '</span></span>',
            'oopspam_country_always_allow_render',
            'oopspamantispam-settings-group',
            'oopspam_settings_section'
        );

        add_settings_field('oopspam_countryallowlist',
            wp_kses(__('Country Allowlist:',  'oopspam-anti-spam'), array()) . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            wp_kses(__('Only accept submissions from these countries. All other countries will be blocked.',  'oopspam-anti-spam'), array()) . 
            '</span></span>',
            'oopspam_countryallowlist_render',
            'oopspamantispam-settings-group',
            'oopspam_settings_section'
        );

        add_settings_field('oopspam_countryblocklist',
            wp_kses(__('Country Blocklist:',  'oopspam-anti-spam'), array()) . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            wp_kses(__('Reject submissions from these countries. All other countries will be allowed.',  'oopspam-anti-spam'), array()) . 
            '</span></span>',
            'oopspam_countryblocklist_render',
            'oopspamantispam-settings-group',
            'oopspam_settings_section'
        );
    }

    
    add_settings_field('oopspam_languageallowlist',
        wp_kses(__('Language Allowlist:',  'oopspam-anti-spam'), array()) . 
        '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
        wp_kses(__('Only process messages in these languages. Messages in other languages will be treated as spam.',  'oopspam-anti-spam'), array()) . 
        '</span></span>',
        'oopspam_languageallowlist_render',
        'oopspamantispam-settings-group',
        'oopspam_settings_section'
    );

    // Add this section after other general settings fields but before form-specific settings
    add_settings_section(
        'oopspam_vpn_cloud_section', 
        esc_html__('IP Filtering',  'oopspam-anti-spam'),
        false,
        'oopspamantispam-ipfiltering-settings-group'
    );

    add_settings_field(
        'oopspam_block_vpns',
        esc_html__('Block VPNs',  'oopspam-anti-spam'),
        'oopspam_block_vpns_render',
        'oopspamantispam-ipfiltering-settings-group',
        'oopspam_vpn_cloud_section'
    );

    add_settings_field(
        'oopspam_block_cloud_providers',
        esc_html__('Block Cloud Providers',  'oopspam-anti-spam'),
        'oopspam_block_cloud_providers_render',
        'oopspamantispam-ipfiltering-settings-group',
        'oopspam_vpn_cloud_section'
    );

    // Forminator settings section
    if (oopspamantispam_plugin_check('forminator') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_forminator_settings_section',
            esc_html__('Forminator',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-forminator-settings-group'
        );
        add_settings_field('oopspam_is_forminator_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_forminator_activated_render',
            'oopspamantispam-forminator-settings-group',
            'oopspam_forminator_settings_section'
        );

        add_settings_field('oopspam_forminator_spam_message',
            esc_html__('Forminator Spam Message',  'oopspam-anti-spam'),
            'oopspam_forminator_spam_message_render',
            'oopspamantispam-forminator-settings-group',
            'oopspam_forminator_settings_section'
        );

        add_settings_field('oopspam_forminator_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_forminator_content_field_render',
            'oopspamantispam-forminator-settings-group',
            'oopspam_forminator_settings_section'
        );
    }
    // Mailpoet settings section
    if (oopspamantispam_plugin_check('mpoet') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_mpoet_settings_section',
            esc_html__('MailPoet',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-mpoet-settings-group'
        );
        add_settings_field('oopspam_is_mpoet_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_mpoet_activated_render',
            'oopspamantispam-mpoet-settings-group',
            'oopspam_mpoet_settings_section'
        );

        add_settings_field('oopspam_mpoet_spam_message',
            esc_html__('MailPoet Spam Message',  'oopspam-anti-spam'),
            'oopspam_mpoet_spam_message_render',
            'oopspamantispam-mpoet-settings-group',
            'oopspam_mpoet_settings_section'
        );
    }

    // MC4WP settings section
    if (oopspamantispam_plugin_check('mc4wp') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_mc4wp_settings_section',
            esc_html__('MC4WP: Mailchimp for WordPress',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-mc4wp-settings-group'
        );
        add_settings_field('oopspam_is_mc4wp_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_mc4wp_activated_render',
            'oopspamantispam-mc4wp-settings-group',
            'oopspam_mc4wp_settings_section'
        );

        add_settings_field('oopspam_mc4wp_spam_message',
            esc_html__('Mailchimp Spam Message',  'oopspam-anti-spam'),
            'oopspam_mc4wp_spam_message_render',
            'oopspamantispam-mc4wp-settings-group',
            'oopspam_mc4wp_settings_section'
        );
    }

    // Tribulant Newsletters settings section
    if (oopspamantispam_plugin_check('tnl') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_tnl_settings_section',
            esc_html__('Newsletters by Tribulant',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-tnl-settings-group'
        );
        add_settings_field('oopspam_is_tnl_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_tnl_activated_render',
            'oopspamantispam-tnl-settings-group',
            'oopspam_tnl_settings_section'
        );

        add_settings_field('oopspam_tnl_spam_message',
            esc_html__('Newsletters by Tribulant Spam Message',  'oopspam-anti-spam'),
            'oopspam_tnl_spam_message_render',
            'oopspamantispam-tnl-settings-group',
            'oopspam_tnl_settings_section'
        );
    }

    // WPDiscuz settings section
    if (oopspamantispam_plugin_check('wpdis') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_wpdis_settings_section',
            esc_html__('WPDiscuz',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-wpdis-settings-group'
        );
        add_settings_field('oopspam_is_wpdis_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_wpdis_activated_render',
            'oopspamantispam-wpdis-settings-group',
            'oopspam_wpdis_settings_section'
        );

        add_settings_field('oopspam_wpdis_spam_message',
            esc_html__('WPDiscuz Spam Message',  'oopspam-anti-spam'),
            'oopspam_wpdis_spam_message_render',
            'oopspamantispam-wpdis-settings-group',
            'oopspam_wpdis_settings_section'
        );
    }
    // Kadence Form Block settings section
    if (oopspamantispam_plugin_check('kb') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_kb_settings_section',
            esc_html__('Kadence Form Block',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-kb-settings-group'
        );
        add_settings_field('oopspam_is_kb_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_kb_activated_render',
            'oopspamantispam-kb-settings-group',
            'oopspam_kb_settings_section'
        );

        add_settings_field('oopspam_kb_spam_message',
            esc_html__('Kadence Form Block Spam Message',  'oopspam-anti-spam'),
            'oopspam_kb_spam_message_render',
            'oopspamantispam-kb-settings-group',
            'oopspam_kb_settings_section'
        );
    }

    // Ninja Forms settings section
    if (oopspamantispam_plugin_check('nf') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_nj_settings_section',
            esc_html__('Ninja Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-nj-settings-group'
        );
        add_settings_field('oopspam_is_nj_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_nj_activated_render',
            'oopspamantispam-nj-settings-group',
            'oopspam_nj_settings_section'
        );

        add_settings_field('oopspam_nj_spam_message',
            esc_html__('Ninja Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_nj_spam_message_render',
            'oopspamantispam-nj-settings-group',
            'oopspam_nj_settings_section'
        );

        add_settings_field('oopspam_nj_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_nj_content_field_render',
            'oopspamantispam-nj-settings-group',
            'oopspam_nj_settings_section'
        );

        add_settings_field('oopspam_nj_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_nj_exclude_form_render',
        'oopspamantispam-nj-settings-group',
        'oopspam_nj_settings_section'
    );
    }

     // Piotnet Forms settings section
     if (oopspamantispam_plugin_check('pionet') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_pionet_settings_section',
            esc_html__('Piotnet Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-pionet-settings-group'
        );
        add_settings_field('oopspam_is_pionet_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_pionet_activated_render',
            'oopspamantispam-pionet-settings-group',
            'oopspam_pionet_settings_section'
        );

        add_settings_field('oopspam_pionet_spam_message',
            esc_html__('Pionet Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_pionet_spam_message_render',
            'oopspamantispam-pionet-settings-group',
            'oopspam_pionet_settings_section'
        );

        add_settings_field('oopspam_pionet_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_pionet_content_field_render',
            'oopspamantispam-pionet-settings-group',
            'oopspam_pionet_settings_section'
        );

        add_settings_field('oopspam_pionet_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_pionet_exclude_form_render',
        'oopspamantispam-pionet-settings-group',
        'oopspam_pionet_settings_section'
    );
    }

    // Toolset Forms settings section
    if (oopspamantispam_plugin_check('ts') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_ts_settings_section',
            esc_html__('Toolset Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-ts-settings-group'
        );
        add_settings_field('oopspam_is_ts_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_ts_activated_render',
            'oopspamantispam-ts-settings-group',
            'oopspam_ts_settings_section'
        );

        add_settings_field('oopspam_ts_spam_message',
            esc_html__('Toolset Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_ts_spam_message_render',
            'oopspamantispam-ts-settings-group',
            'oopspam_ts_settings_section'
        );
    }

    // Formidable Forms settings section
    if (oopspamantispam_plugin_check('fable') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_fable_settings_section',
            esc_html__('Formidable Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-fable-settings-group'
        );
        add_settings_field('oopspam_is_fable_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_fable_activated_render',
            'oopspamantispam-fable-settings-group',
            'oopspam_fable_settings_section'
        );

        add_settings_field('oopspam_fable_spam_message',
            esc_html__('Formidable Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_fable_spam_message_render',
            'oopspamantispam-fable-settings-group',
            'oopspam_fable_settings_section'
        );

        add_settings_field('oopspam_fable_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_fable_content_field_render',
            'oopspamantispam-fable-settings-group',
            'oopspam_fable_settings_section'
        );

        add_settings_field('oopspam_fable_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_fable_exclude_form_render',
        'oopspamantispam-fable-settings-group',
        'oopspam_fable_settings_section'
    );

    }

    // Gravity Forms settings section
    if (oopspamantispam_plugin_check('gf') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_gf_settings_section',
            esc_html__('Gravity Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-gf-settings-group'
        );
        add_settings_field('oopspam_is_gf_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_gf_activated_render',
            'oopspamantispam-gf-settings-group',
            'oopspam_gf_settings_section'
        );

        add_settings_field('oopspam_gf_spam_message',
            esc_html__('Gravity Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_gf_spam_message_render',
            'oopspamantispam-gf-settings-group',
            'oopspam_gf_settings_section'
        );

        add_settings_field('oopspam_gf_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_gf_content_field_render',
            'oopspamantispam-gf-settings-group',
            'oopspam_gf_settings_section'
        );
        add_settings_field('oopspam_gf_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_gf_exclude_form_render',
        'oopspamantispam-gf-settings-group',
        'oopspam_gf_settings_section'
    );
    }

    // Elementor Forms settings section
    if (oopspamantispam_plugin_check('el') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_el_settings_section',
            esc_html__('Elementor Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-el-settings-group'
        );
        add_settings_field('oopspam_is_el_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_el_activated_render',
            'oopspamantispam-el-settings-group',
            'oopspam_el_settings_section'
        );

        add_settings_field('oopspam_el_spam_message',
            esc_html__('Elementor Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_el_spam_message_render',
            'oopspamantispam-el-settings-group',
            'oopspam_el_settings_section'
        );

        add_settings_field('oopspam_el_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_el_content_field_render',
            'oopspamantispam-el-settings-group',
            'oopspam_el_settings_section'
        );

        add_settings_field('oopspam_el_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_el_exclude_form_render',
            'oopspamantispam-el-settings-group',
            'oopspam_el_settings_section'
        );
    }

    // Elementor Atomic Forms settings section
    if (oopspamantispam_plugin_check('el_atomic') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_el_atomic_settings_section',
            esc_html__('Elementor Atomic Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-el-atomic-settings-group'
        );
        add_settings_field('oopspam_is_el_atomic_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_el_atomic_activated_render',
            'oopspamantispam-el-atomic-settings-group',
            'oopspam_el_atomic_settings_section'
        );

        add_settings_field('oopspam_el_atomic_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_el_atomic_content_field_render',
            'oopspamantispam-el-atomic-settings-group',
            'oopspam_el_atomic_settings_section'
        );

        add_settings_field('oopspam_el_atomic_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_el_atomic_exclude_form_render',
            'oopspamantispam-el-atomic-settings-group',
            'oopspam_el_atomic_settings_section'
        );
    }

    // Brick Forms settings section
    if (oopspamantispam_plugin_check('br') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_br_settings_section',
            esc_html__('Bricks Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-br-settings-group'
        );
        add_settings_field('oopspam_is_br_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_br_activated_render',
            'oopspamantispam-br-settings-group',
            'oopspam_br_settings_section'
        );

        add_settings_field('oopspam_br_spam_message',
            esc_html__('Bricks Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_br_spam_message_render',
            'oopspamantispam-br-settings-group',
            'oopspam_br_settings_section'
        );

        add_settings_field('oopspam_br_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_br_content_field_render',
            'oopspamantispam-br-settings-group',
            'oopspam_br_settings_section'
        );

        add_settings_field('oopspam_br_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_br_exclude_form_render',
        'oopspamantispam-br-settings-group',
        'oopspam_br_settings_section'
    );
    }

    // Bricksforge Pro Forms settings section
    if (oopspamantispam_plugin_check('bricksforge') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_bricksforge_settings_section',
            esc_html__('Bricksforge Pro Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-bricksforge-settings-group'
        );
        add_settings_field('oopspam_is_bricksforge_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_bricksforge_activated_render',
            'oopspamantispam-bricksforge-settings-group',
            'oopspam_bricksforge_settings_section'
        );

        add_settings_field('oopspam_bricksforge_spam_message',
            esc_html__('Bricksforge Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_bricksforge_spam_message_render',
            'oopspamantispam-bricksforge-settings-group',
            'oopspam_bricksforge_settings_section'
        );

        add_settings_field('oopspam_bricksforge_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_bricksforge_content_field_render',
            'oopspamantispam-bricksforge-settings-group',
            'oopspam_bricksforge_settings_section'
        );

        add_settings_field('oopspam_bricksforge_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_bricksforge_exclude_form_render',
            'oopspamantispam-bricksforge-settings-group',
            'oopspam_bricksforge_settings_section'
        );
    }

    // eForm Form Builder settings section
    if (oopspamantispam_plugin_check('eform') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_eform_settings_section',
            esc_html__('eForm Form Builder',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-eform-settings-group'
        );
        add_settings_field('oopspam_is_eform_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_eform_activated_render',
            'oopspamantispam-eform-settings-group',
            'oopspam_eform_settings_section'
        );

        add_settings_field('oopspam_eform_spam_message',
            esc_html__('eForm Spam Message',  'oopspam-anti-spam'),
            'oopspam_eform_spam_message_render',
            'oopspamantispam-eform-settings-group',
            'oopspam_eform_settings_section'
        );

        add_settings_field('oopspam_eform_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_eform_content_field_render',
            'oopspamantispam-eform-settings-group',
            'oopspam_eform_settings_section'
        );

        add_settings_field('oopspam_eform_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_eform_exclude_form_render',
            'oopspamantispam-eform-settings-group',
            'oopspam_eform_settings_section'
        );
    }

    // WP Booking System settings section
    if (oopspamantispam_plugin_check('wpbs') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_wpbs_settings_section',
            esc_html__('WP Booking System',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-wpbs-settings-group'
        );
        add_settings_field('oopspam_is_wpbs_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_wpbs_activated_render',
            'oopspamantispam-wpbs-settings-group',
            'oopspam_wpbs_settings_section'
        );

        add_settings_field('oopspam_wpbs_spam_message',
            esc_html__('WP Booking System Spam Message',  'oopspam-anti-spam'),
            'oopspam_wpbs_spam_message_render',
            'oopspamantispam-wpbs-settings-group',
            'oopspam_wpbs_settings_section'
        );

        add_settings_field('oopspam_wpbs_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_wpbs_content_field_render',
            'oopspamantispam-wpbs-settings-group',
            'oopspam_wpbs_settings_section'
        );

        add_settings_field('oopspam_wpbs_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_wpbs_exclude_form_render',
            'oopspamantispam-wpbs-settings-group',
            'oopspam_wpbs_settings_section'
        );
    }

    // Spectra settings section
    if (oopspamantispam_plugin_check('spectra') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_spectra_settings_section',
            esc_html__('Spectra Forms and Spectra Pro Register',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-spectra-settings-group'
        );
        add_settings_field('oopspam_is_spectra_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_spectra_activated_render',
            'oopspamantispam-spectra-settings-group',
            'oopspam_spectra_settings_section'
        );

        add_settings_field('oopspam_spectra_spam_message',
            esc_html__('Spectra Spam Message',  'oopspam-anti-spam'),
            'oopspam_spectra_spam_message_render',
            'oopspamantispam-spectra-settings-group',
            'oopspam_spectra_settings_section'
        );

        add_settings_field('oopspam_spectra_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_spectra_content_field_render',
            'oopspamantispam-spectra-settings-group',
            'oopspam_spectra_settings_section'
        );

        add_settings_field('oopspam_spectra_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_spectra_exclude_form_render',
            'oopspamantispam-spectra-settings-group',
            'oopspam_spectra_settings_section'
        );
    }

    // JetFormBuilder settings section
    if (oopspamantispam_plugin_check('jfb') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_jfb_settings_section',
            esc_html__('JetFormBuilder',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-jfb-settings-group'
        );
        add_settings_field('oopspam_is_jfb_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_jfb_activated_render',
            'oopspamantispam-jfb-settings-group',
            'oopspam_jfb_settings_section'
        );

        add_settings_field('oopspam_jfb_spam_message',
            esc_html__('JetFormBuilder Spam Message',  'oopspam-anti-spam'),
            'oopspam_jfb_spam_message_render',
            'oopspamantispam-jfb-settings-group',
            'oopspam_jfb_settings_section'
        );

        add_settings_field('oopspam_jfb_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_jfb_content_field_render',
            'oopspamantispam-jfb-settings-group',
            'oopspam_jfb_settings_section'
        );

        add_settings_field('oopspam_jfb_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_jfb_exclude_form_render',
            'oopspamantispam-jfb-settings-group',
            'oopspam_jfb_settings_section'
        );
    }

    // Meta Box Frontend Submission settings section
    if (oopspamantispam_plugin_check('mbfs') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_mbfs_settings_section',
            esc_html__('Meta Box Frontend Submission',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-mbfs-settings-group'
        );
        add_settings_field('oopspam_is_mbfs_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_mbfs_activated_render',
            'oopspamantispam-mbfs-settings-group',
            'oopspam_mbfs_settings_section'
        );

        add_settings_field('oopspam_mbfs_spam_message',
            esc_html__('Meta Box Frontend Submission Spam Message',  'oopspam-anti-spam'),
            'oopspam_mbfs_spam_message_render',
            'oopspamantispam-mbfs-settings-group',
            'oopspam_mbfs_settings_section'
        );

        add_settings_field('oopspam_mbfs_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_mbfs_content_field_render',
            'oopspamantispam-mbfs-settings-group',
            'oopspam_mbfs_settings_section'
        );

        add_settings_field('oopspam_mbfs_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_mbfs_exclude_form_render',
            'oopspamantispam-mbfs-settings-group',
            'oopspam_mbfs_settings_section'
        );
    }

     // HappyForms settings section
    if (oopspamantispam_plugin_check('happyforms') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_happyforms_settings_section',
            esc_html__('HappyForms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-happyforms-settings-group'
        );
        add_settings_field('oopspam_is_happyforms_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_happyforms_activated_render',
            'oopspamantispam-happyforms-settings-group',
            'oopspam_happyforms_settings_section'
        );

        add_settings_field('oopspam_happyforms_spam_message',
        esc_html__('HappyForms Spam Message',  'oopspam-anti-spam'),
        'oopspam_happyforms_spam_message_render',
        'oopspamantispam-happyforms-settings-group',
        'oopspam_happyforms_settings_section'
    );

        add_settings_field('oopspam_happyforms_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_happyforms_exclude_form_render',
            'oopspamantispam-happyforms-settings-group',
            'oopspam_happyforms_settings_section'
        );
    }

    // WS Form settings section
    if (oopspamantispam_plugin_check('ws') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_ws_settings_section',
            esc_html__('WS Form',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-ws-settings-group'
        );
        add_settings_field('oopspam_is_ws_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_ws_activated_render',
            'oopspamantispam-ws-settings-group',
            'oopspam_ws_settings_section'
        );

        add_settings_field('oopspam_ws_spam_message',
        esc_html__('WS Form Spam Message',  'oopspam-anti-spam'),
        'oopspam_ws_spam_message_render',
        'oopspamantispam-ws-settings-group',
        'oopspam_ws_settings_section'
    );

        add_settings_field('oopspam_ws_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_ws_content_field_render',
            'oopspamantispam-ws-settings-group',
            'oopspam_ws_settings_section'
        );

        add_settings_field('oopspam_ws_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_ws_exclude_form_render',
            'oopspamantispam-ws-settings-group',
            'oopspam_ws_settings_section'
        );

        
    }

    // WPForms settings section
    if (oopspamantispam_plugin_check('wpf') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_wpf_settings_section',
            esc_html__('WPForms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-wpf-settings-group'
        );
        add_settings_field('oopspam_is_wpf_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_wpf_activated_render',
            'oopspamantispam-wpf-settings-group',
            'oopspam_wpf_settings_section'
        );

        add_settings_field('oopspam_wpf_spam_message',
            esc_html__('WPForms Spam Message',  'oopspam-anti-spam'),
            'oopspam_wpf_spam_message_render',
            'oopspamantispam-wpf-settings-group',
            'oopspam_wpf_settings_section'
        );

        add_settings_field('oopspam_wpf_content_field',
            esc_html__('The main content field (optional)',  'oopspam-anti-spam'),
            'oopspam_wpf_content_field_render',
            'oopspamantispam-wpf-settings-group',
            'oopspam_wpf_settings_section'
        );

        add_settings_field('oopspam_wpf_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_wpf_exclude_form_render',
            'oopspamantispam-wpf-settings-group',
            'oopspam_wpf_settings_section'
        );
    }

    /* Jetpack Form settings section starts */

function oopspam_is_jform_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
                <div>
                    <label for="jform_support">
                    <input class="oopspam-toggle" type="checkbox" id="jform_support" name="oopspamantispam_settings[oopspam_is_jform_activated]" value="1" <?php if (isset($options['oopspam_is_jform_activated']) && 1 == $options['oopspam_is_jform_activated']) {
        echo 'checked="checked"';
    }
    ?>/>
                    </label>
                </div>
            <?php
}

function oopspam_jform_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_jform_spam_message">
                    <input id="oopspam_jform_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_jform_spam_message]" value="<?php if (isset($options['oopspam_jform_spam_message'])) {
        esc_html_e($options['oopspam_jform_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Jetpack Form entry has been submitted. (e.g Our spam detection classified your donation as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}


/* Jetpack Form settings section ends */

    // Contact Form 7 settings section
    if (oopspamantispam_plugin_check('cf7') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_cf7_settings_section',
            esc_html__('Contact Form 7',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-cf7-settings-group'
        );
        add_settings_field('oopspam_is_cf7_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_cf7_activated_render',
            'oopspamantispam-cf7-settings-group',
            'oopspam_cf7_settings_section'
        );

        add_settings_field('oopspam_cf7_spam_message',
            esc_html__('Contact Form 7 Spam Message',  'oopspam-anti-spam'),
            'oopspam_cf7_spam_message_render',
            'oopspamantispam-cf7-settings-group',
            'oopspam_cf7_settings_section'
        );

        add_settings_field('oopspam_is_cf7_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_cf7_content_field_render',
            'oopspamantispam-cf7-settings-group',
            'oopspam_cf7_settings_section'
        );
    }

    // Jetpack Forms settings section
    if (oopspamantispam_plugin_check('jform') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_jform_settings_section',
            esc_html__('Jetpack Form',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-jform-settings-group'
        );
        add_settings_field('oopspam_is_jform_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_jform_activated_render',
            'oopspamantispam-jform-settings-group',
            'oopspam_jform_settings_section'
        );

        add_settings_field('oopspam_jform_spam_message',
            esc_html__('Jetpack Form Spam Message',  'oopspam-anti-spam'),
            'oopspam_jform_spam_message_render',
            'oopspamantispam-jform-settings-group',
            'oopspam_jform_settings_section'
        );
    }
    
    // Fluent Forms settings section
    if (oopspamantispam_plugin_check('ff') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_ff_settings_section',
            esc_html__('Fluent Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-ff-settings-group'
        );
        add_settings_field('oopspam_is_ff_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_ff_activated_render',
            'oopspamantispam-ff-settings-group',
            'oopspam_ff_settings_section'
        );

        add_settings_field('oopspam_ff_spam_message',
            esc_html__('Fluent Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_ff_spam_message_render',
            'oopspamantispam-ff-settings-group',
            'oopspam_ff_settings_section'
        );

        add_settings_field('oopspam_ff_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_ff_content_field_render',
            'oopspamantispam-ff-settings-group',
            'oopspam_ff_settings_section'
        );

        add_settings_field('oopspam_ff_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_ff_exclude_form_render',
        'oopspamantispam-ff-settings-group',
        'oopspam_ff_settings_section'
    );
    }

     // Breakdance form settings section
     if (oopspamantispam_plugin_check('bd') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_bd_settings_section',
            esc_html__('Breakdance Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-bd-settings-group');

        add_settings_field('oopspam_is_bd_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_bd_activated_render',
            'oopspamantispam-bd-settings-group',
            'oopspam_bd_settings_section'
        );

        add_settings_field('oopspam_bd_spam_message',
            esc_html__('Breakdance Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_bd_spam_message_render',
            'oopspamantispam-bd-settings-group',
            'oopspam_bd_settings_section'
        );

        add_settings_field('oopspam_bd_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_bd_content_field_render',
            'oopspamantispam-bd-settings-group',
            'oopspam_bd_settings_section'
        );

        add_settings_field('oopspam_bd_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_bd_exclude_form_render',
        'oopspamantispam-bd-settings-group',
        'oopspam_bd_settings_section'
    );
    }

     // Beaver Builder contact form settings section
     if (oopspamantispam_plugin_check('bb') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_bb_settings_section',
            esc_html__('Beaver Builder Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-bb-settings-group');

            add_settings_field('oopspam_is_bb_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_bb_activated_render',
            'oopspamantispam-bb-settings-group',
            'oopspam_bb_settings_section'
        );

    }

    // GiveWP settings section
    if (oopspamantispam_plugin_check('give') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_give_settings_section',
            esc_html__('GiveWP',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-give-settings-group'
        );
        add_settings_field('oopspam_is_give_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_give_activated_render',
            'oopspamantispam-give-settings-group',
            'oopspam_give_settings_section'
        );

        add_settings_field('oopspam_give_spam_message',
            esc_html__('GiveWP Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_give_spam_message_render',
            'oopspamantispam-give-settings-group',
            'oopspam_give_settings_section'
        );
    }

    // WordPress default forms settings section
    if (oopspamantispam_plugin_check('wp-register') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_wpregister_settings_section',
            esc_html__('WordPress Default Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-wpregister-settings-group'
        );
        add_settings_field('oopspam_is_wpregister_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_wpregister_activated_render',
            'oopspamantispam-wpregister-settings-group',
            'oopspam_wpregister_settings_section'
        );

        add_settings_field('oopspam_is_wplogin_activated',
            esc_html__('Protect WordPress Login Form',  'oopspam-anti-spam'),
            'oopspam_is_wplogin_activated_render',
            'oopspamantispam-wpregister-settings-group',
            'oopspam_wpregister_settings_section'
        );

        add_settings_field('oopspam_wpregister_spam_message',
            esc_html__('WordPress Default Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_wpregister_spam_message_render',
            'oopspamantispam-wpregister-settings-group',
            'oopspam_wpregister_settings_section'
        );
    }

    // BuddyPress settings section
    if (oopspamantispam_plugin_check('buddypress') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_buddypress_settings_section',
            esc_html__('BuddyPress Registration',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-buddypress-settings-group'
        );
        add_settings_field('oopspam_is_buddypress_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_buddypress_activated_render',
            'oopspamantispam-buddypress-settings-group',
            'oopspam_buddypress_settings_section'
        );

        add_settings_field('oopspam_buddypress_spam_message',
            esc_html__('BuddyPress Registration Spam Message',  'oopspam-anti-spam'),
            'oopspam_buddypress_spam_message_render',
            'oopspamantispam-buddypress-settings-group',
            'oopspam_buddypress_settings_section'
        );
    }

    // Ultimate Member settings section 
    if (oopspamantispam_plugin_check('umember') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_umember_settings_section',
            esc_html__('Ultimate Member Form',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-umember-settings-group'
        );
        add_settings_field('oopspam_is_umember_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_umember_activated_render',
            'oopspamantispam-umember-settings-group',
            'oopspam_umember_settings_section'
        );

        add_settings_field('oopspam_umember_spam_message',
            esc_html__('Ultimate Member Spam Message',  'oopspam-anti-spam'),
            'oopspam_umember_spam_message_render',
            'oopspamantispam-umember-settings-group',
            'oopspam_umember_settings_section'
        );
    }

     // Pro Membership Pro settings section 
     if (oopspamantispam_plugin_check('pmp') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_pmp_settings_section',
            esc_html__('Paid Memberships Pro',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-pmp-settings-group'
        );
        add_settings_field('oopspam_is_pmp_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_pmp_activated_render',
            'oopspamantispam-pmp-settings-group',
            'oopspam_pmp_settings_section'
        );

        add_settings_field('oopspam_pmp_spam_message',
            esc_html__('Paid Memberships Pro Spam Message',  'oopspam-anti-spam'),
            'oopspam_pmp_spam_message_render',
            'oopspamantispam-pmp-settings-group',
            'oopspam_pmp_settings_section'
        );
    }

    // Member Press settings section 
    if (oopspamantispam_plugin_check('mpress') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_mpress_settings_section',
            esc_html__('MemberPress',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-mpress-settings-group'
        );
        add_settings_field('oopspam_is_mpress_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_mpress_activated_render',
            'oopspamantispam-mpress-settings-group',
            'oopspam_mpress_settings_section'
        );

        add_settings_field('oopspam_mpress_spam_message',
            esc_html__('MemberPress Spam Message',  'oopspam-anti-spam'),
            'oopspam_mpress_spam_message_render',
            'oopspamantispam-mpress-settings-group',
            'oopspam_mpress_settings_section'
        );

        add_settings_field('oopspam_mpress_exclude_form',
        esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
        'oopspam_mpress_exclude_form_render',
        'oopspamantispam-mpress-settings-group',
        'oopspam_mpress_settings_section'
        );
    }

    // WooCommerce settings section
    if (oopspamantispam_plugin_check('woo') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_woo_settings_section',
            esc_html__('WooCommerce',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-woo-settings-group'
        );
        add_settings_field('oopspam_is_woo_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_woo_activated_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field('oopspam_woo_spam_message',
            esc_html__('WooCommerce Spam Order & Registration Message',  'oopspam-anti-spam'),
            'oopspam_woo_spam_message_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field('oopspam_woo_check_origin',
            esc_html__('Block orders from unknown origin',  'oopspam-anti-spam'),
            'oopspam_woo_check_origin_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_payment_methods',
            esc_html__('Payment methods to check origin',  'oopspam-anti-spam'),
            'oopspam_woo_payment_methods_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_min_session_pages',
            esc_html__('Minimum session page views',  'oopspam-anti-spam'),
            'oopspam_woo_min_session_pages_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_require_device_type',
            esc_html__('Require valid device type',  'oopspam-anti-spam'),
            'oopspam_woo_require_device_type_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_check_honeypot',
            esc_html__('Enable honeypot protection',  'oopspam-anti-spam'),
            'oopspam_woo_check_honeypot_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );
        
        add_settings_field(
            'oopspam_woo_disable_rest_checkout',
            esc_html__('Disable WooCommerce checkout via REST API',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('Do not use if you have third-party integrations (Amazon, etc). Blocks REST API checkout endpoints to prevent automated spam orders.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_disable_rest_checkout_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );
        
        add_settings_field(
            'oopspam_woo_block_order_total',
            esc_html__('Block orders with specific total amounts',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('Block orders with these exact total amounts (one per line). Useful as an additional spam protection method, especially when using older WooCommerce versions without Order Attribution features.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_block_order_total_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_block_billing_address',
            esc_html__('Block orders with specific billing addresses',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('Block orders that contain any of these billing addresses (one per line). Matches against the full billing address (address line 1 and 2 combined). Case-insensitive partial matching is used.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_block_billing_address_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_max_failed_payments',
            esc_html__('Max failed payment attempts per IP',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('Block checkout from an IP address after this many failed payment attempts within the time window. This helps prevent card testing attacks. Leave empty or set to 0 to disable.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_max_failed_payments_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_failed_payments_window',
            esc_html__('Failed payment time window (hours)',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('The time window (in hours) for counting failed payment attempts. Default is 24 hours.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_failed_payments_window_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_same_amount_threshold',
            esc_html__('Block repeated same-amount orders',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('Block an order if this many or more orders with the same total amount have been placed within the time window. This detects coordinated fraud patterns. Leave empty or set to 0 to disable.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_same_amount_threshold_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );

        add_settings_field(
            'oopspam_woo_same_amount_window',
            esc_html__('Same-amount order time window (hours)',  'oopspam-anti-spam') . 
            '<span class="oopspam-tooltip"><span class="dashicons dashicons-info-outline"></span><span class="tooltip-text">' . 
            esc_html__('The time window (in hours) for checking duplicate order amounts. Default is 1 hour.',  'oopspam-anti-spam') . 
            '</span></span>',
            'oopspam_woo_same_amount_window_render',
            'oopspamantispam-woo-settings-group',
            'oopspam_woo_settings_section'
        );
    }

    // SureCart settings section
    if (oopspamantispam_plugin_check('surecart') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_surecart_settings_section',
            esc_html__('SureCart',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-surecart-settings-group'
        );
        add_settings_field('oopspam_is_surecart_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_surecart_activated_render',
            'oopspamantispam-surecart-settings-group',
            'oopspam_surecart_settings_section'
        );

        add_settings_field('oopspam_surecart_spam_message',
            esc_html__('SureCart Spam Message',  'oopspam-anti-spam'),
            'oopspam_surecart_spam_message_render',
            'oopspamantispam-surecart-settings-group',
            'oopspam_surecart_settings_section'
        );

    }

    // FluentCart settings section
    if (oopspamantispam_plugin_check('fluentcart') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_fluentcart_settings_section',
            esc_html__('FluentCart',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-fluentcart-settings-group'
        );
        add_settings_field('oopspam_is_fluentcart_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_fluentcart_activated_render',
            'oopspamantispam-fluentcart-settings-group',
            'oopspam_fluentcart_settings_section'
        );

        add_settings_field('oopspam_fluentcart_spam_message',
            esc_html__('FluentCart Spam Message',  'oopspam-anti-spam'),
            'oopspam_fluentcart_spam_message_render',
            'oopspamantispam-fluentcart-settings-group',
            'oopspam_fluentcart_settings_section'
        );

    }

    // SureForms settings section
    if (oopspamantispam_plugin_check('sure') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_sure_settings_section',
            esc_html__('SureForms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-sure-settings-group'
        );
        add_settings_field('oopspam_is_sure_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_sure_activated_render',
            'oopspamantispam-sure-settings-group',
            'oopspam_sure_settings_section'
        );

        add_settings_field('oopspam_sure_spam_message',
            esc_html__('SureForms Spam Message',  'oopspam-anti-spam'),
            'oopspam_sure_spam_message_render',
            'oopspamantispam-sure-settings-group',
            'oopspam_sure_settings_section'
        );

        add_settings_field('oopspam_sure_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_sure_content_field_render',
            'oopspamantispam-sure-settings-group',
            'oopspam_sure_settings_section'
        );

        add_settings_field('oopspam_sure_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_sure_exclude_form_render',
            'oopspamantispam-sure-settings-group',
            'oopspam_sure_settings_section'
        );

    }

    // Super Forms settings section
    if (oopspamantispam_plugin_check('superforms') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_superforms_settings_section',
            esc_html__('Super Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-superforms-settings-group'
        );
        add_settings_field('oopspam_is_superforms_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_superforms_activated_render',
            'oopspamantispam-superforms-settings-group',
            'oopspam_superforms_settings_section'
        );

        add_settings_field('oopspam_superforms_spam_message',
            esc_html__('Super Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_superforms_spam_message_render',
            'oopspamantispam-superforms-settings-group',
            'oopspam_superforms_settings_section'
        );

        add_settings_field('oopspam_superforms_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_superforms_content_field_render',
            'oopspamantispam-superforms-settings-group',
            'oopspam_superforms_settings_section'
        );

        add_settings_field('oopspam_superforms_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_superforms_exclude_form_render',
            'oopspamantispam-superforms-settings-group',
            'oopspam_superforms_settings_section'
        );

    }

       // Quform settings section
    if (oopspamantispam_plugin_check('quform') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_quform_settings_section',
            esc_html__('Quform',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-quform-settings-group'
        );
        add_settings_field('oopspam_is_quform_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_quform_activated_render',
            'oopspamantispam-quform-settings-group',
            'oopspam_quform_settings_section'
        );

        add_settings_field('oopspam_quform_spam_message',
            esc_html__('Quform Spam Message',  'oopspam-anti-spam'),
            'oopspam_quform_spam_message_render',
            'oopspamantispam-quform-settings-group',
            'oopspam_quform_settings_section'
        );

        add_settings_field('oopspam_quform_content_field',
            esc_html__('The main content field Unique ID (optional)',  'oopspam-anti-spam'),
            'oopspam_quform_content_field_render',
            'oopspamantispam-quform-settings-group',
            'oopspam_quform_settings_section'
        );

        add_settings_field('oopspam_quform_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_quform_exclude_form_render',
            'oopspamantispam-quform-settings-group',
            'oopspam_quform_settings_section'
        );

    }

    // Add Contextual Detection settings section
    register_setting(
        'oopspamantispam-contextai-settings-group',
        'oopspamantispam_contextai_settings'
    );

    add_settings_section(
        'oopspam_contextai_section',
        esc_html__('Contextual Detection Settings',  'oopspam-anti-spam'),
        'render_contextai_section_info',
        'oopspamantispam-contextai-settings-group'
    );

    add_settings_field(
        'oopspam_is_contextai_enabled',
        esc_html__('Enable Contextual Detection',  'oopspam-anti-spam'),
        'oopspam_is_contextai_enabled_render',
        'oopspamantispam-contextai-settings-group',
        'oopspam_contextai_section'
    );

    add_settings_field(
        'oopspam_website_context',
        esc_html__('Website Context',  'oopspam-anti-spam'),
        'oopspam_website_context_render',
        'oopspamantispam-contextai-settings-group',
        'oopspam_contextai_section'
    );

    // Add Misc settings section
    add_settings_section(
        'oopspam_misc_settings_section',
        esc_html__('Miscellaneous Settings',  'oopspam-anti-spam'),
        'render_misc_section_info',
        'oopspamantispam-misc-settings-group'
    );

    add_settings_field(
        'oopspam_trust_proxy_headers',
        esc_html__('Trust proxy headers',  'oopspam-anti-spam'),
        'oopspam_trust_proxy_headers_render',
        'oopspamantispam-misc-settings-group',
        'oopspam_misc_settings_section'
    );

    add_settings_field(
        'oopspam_email_admin_on_not_spam',
        esc_html__('Email admin when marked as not spam',  'oopspam-anti-spam'),
        'oopspam_email_admin_on_not_spam_render',
        'oopspamantispam-misc-settings-group',
        'oopspam_misc_settings_section'
    );

    add_settings_field(
        'oopspam_abilities_enabled',
        esc_html__('Enable Abilities API (AI & automation)', 'oopspam-anti-spam'),
        'oopspam_abilities_enabled_render',
        'oopspamantispam-misc-settings-group',
        'oopspam_misc_settings_section'
    );

    add_settings_field(
        'oopspam_entries_display_timezone',
        esc_html__('Entries table timezone',  'oopspam-anti-spam'),
        'oopspam_entries_display_timezone_render',
        'oopspamantispam-misc-settings-group',
        'oopspam_misc_settings_section'
    );

    add_settings_field(
        'oopspam_spam_report',
        esc_html__('Spam Summary Report',  'oopspam-anti-spam'),
        'oopspam_spam_report_field_render',
        'oopspamantispam-misc-settings-group',
        'oopspam_misc_settings_section'
    );

    // Avada Forms settings section
    if (oopspamantispam_plugin_check('avada') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_avada_settings_section',
            esc_html__('Avada Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-avada-settings-group'
        );
        
        add_settings_field('oopspam_is_avada_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_avada_activated_render',
            'oopspamantispam-avada-settings-group',
            'oopspam_avada_settings_section'
        );

        add_settings_field('oopspam_avada_spam_message',
            esc_html__('Avada Forms Spam Message',  'oopspam-anti-spam'),
            'oopspam_avada_spam_message_render',
            'oopspamantispam-avada-settings-group',
            'oopspam_avada_settings_section'
        );

        add_settings_field('oopspam_avada_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_avada_content_field_render',
            'oopspamantispam-avada-settings-group',
            'oopspam_avada_settings_section'
        );

        add_settings_field('oopspam_avada_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_avada_exclude_form_render',
            'oopspamantispam-avada-settings-group',
            'oopspam_avada_settings_section'
        );
    }

    // Metform settings section
    if (oopspamantispam_plugin_check('metform') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_metform_settings_section',
            esc_html__('Metform',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-metform-settings-group'
        );
        
        add_settings_field('oopspam_is_metform_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_metform_activated_render',
            'oopspamantispam-metform-settings-group',
            'oopspam_metform_settings_section'
        );

        add_settings_field('oopspam_metform_spam_message',
            esc_html__('Metform Spam Message',  'oopspam-anti-spam'),
            'oopspam_metform_spam_message_render',
            'oopspamantispam-metform-settings-group',
            'oopspam_metform_settings_section'
        );

        add_settings_field('oopspam_metform_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_metform_content_field_render',
            'oopspamantispam-metform-settings-group',
            'oopspam_metform_settings_section'
        );

        add_settings_field('oopspam_metform_exclude_form',
            esc_html__("Don't protect these forms",  'oopspam-anti-spam'),
            'oopspam_metform_exclude_form_render',
            'oopspamantispam-metform-settings-group',
            'oopspam_metform_settings_section'
        );
    }

    // ACF settings section
    if (oopspamantispam_plugin_check('acf') && !empty(oopspamantispam_get_key())) {

        add_settings_section('oopspam_acf_settings_section',
            esc_html__('ACF Frontend Forms',  'oopspam-anti-spam'),
            false,
            'oopspamantispam-acf-settings-group'
        );
        
        add_settings_field('oopspam_is_acf_activated',
            esc_html__('Activate Spam Protection',  'oopspam-anti-spam'),
            'oopspam_is_acf_activated_render',
            'oopspamantispam-acf-settings-group',
            'oopspam_acf_settings_section'
        );

        add_settings_field('oopspam_acf_spam_message',
            esc_html__('ACF Spam Message',  'oopspam-anti-spam'),
            'oopspam_acf_spam_message_render',
            'oopspamantispam-acf-settings-group',
            'oopspam_acf_settings_section'
        );

        add_settings_field('oopspam_acf_content_field',
            esc_html__('Content field mapping (optional)',  'oopspam-anti-spam'),
            'oopspam_acf_content_field_render',
            'oopspamantispam-acf-settings-group',
            'oopspam_acf_settings_section'
        );
    }

}

function render_contextai_section_info() {
    echo '<p>Enable Contextual Detection to improve spam accuracy by analyzing form submissions based on your website’s purpose.</p>';
    echo '<p><strong>Use this feature ONLY if your forms include a required textarea field. It relies on message content to function properly.</strong></p>';
    echo '<p>When enabled, standard spam detection will be disabled. Only Contextual Detection will be used.</p>';    
}

function oopspam_is_contextai_enabled_render() {
    $options = get_option('oopspamantispam_contextai_settings');
    ?>
    <div>
        <label for="contextai_enabled">
            <input type="checkbox"  class="oopspam-toggle"
                   id="contextai_enabled" 
                   name="oopspamantispam_contextai_settings[oopspam_is_contextai_enabled]" 
                   <?php checked(!isset($options['oopspam_is_contextai_enabled']), false, true); ?>/>
        </label>
    </div>
    <?php
}

function oopspam_website_context_render() {
    $options = get_option('oopspamantispam_contextai_settings');
    $context = isset($options['oopspam_website_context']) ? $options['oopspam_website_context'] : '';
    ?>
    <div>
        <textarea 
            name="oopspamantispam_contextai_settings[oopspam_website_context]" 
            id="website_context"
            class="large-text"
            rows="3"
            maxlength="500"
            placeholder="Web Agency Website - Client messaging Agency about an active project
LEGITIMATE: project specs, timeline questions, design feedback, content delivery, revision requests, hosting/domain info, login credentials, launch dates, meeting scheduling, payment confirmations, support requests
SPAM: phishing links, fake invoices, off-platform payment requests, account verification scams, crypto offers, wire transfer requests, impersonation attempts, malware links"
        ><?php echo esc_textarea($context); ?></textarea>
        <p class="description">
            <?php echo esc_html__('Briefly describe your business. Tell us what you consider legitimate and what you consider spam.', 'oopspam-anti-spam'); ?>
        </p>
    </div>
    <?php
}

function render_misc_section_info() {
    echo '<p>Configure miscellaneous settings for advanced functionality.</p>';
}

function oopspam_trust_proxy_headers_render() {
    $options = get_option('oopspamantispam_misc_settings');
    $is_constant = defined('OOPSPAM_TRUST_PROXY_HEADERS');
    ?>
    <div>
        <label for="trust_proxy_headers">
            <input class="oopspam-toggle" type="checkbox" id="trust_proxy_headers" 
                   name="oopspamantispam_misc_settings[oopspam_trust_proxy_headers]"
                   <?php checked(isset($options['oopspam_trust_proxy_headers']), true, true); ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <p class="description"><?php echo esc_html__('Enable if your site is behind a CDN/proxy (Cloudflare, Sucuri, etc.) to get real visitor IP addresses. Only enable if you trust your proxy service.', 'oopspam-anti-spam'); ?></p>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php as OOPSPAM_TRUST_PROXY_HEADERS'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_email_admin_on_not_spam_render() {
    $options = get_option('oopspamantispam_misc_settings');
    ?>
    <div>
        <label for="email_admin_on_not_spam">
            <input class="oopspam-toggle" type="checkbox" id="email_admin_on_not_spam" 
                   name="oopspamantispam_misc_settings[oopspam_email_admin_on_not_spam]"
                   <?php checked(isset($options['oopspam_email_admin_on_not_spam']), true, true); ?>/>
            <p class="description"><?php echo esc_html__('Send an email notification to admin each time an entry is marked as "not spam". This helps you track false positives.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_abilities_enabled_render() {
    $options = get_option('oopspamantispam_misc_settings', array());

    $option_set   = isset($options['oopspam_abilities_enabled']);
    $force_value  = defined('OOPSPAM_ENABLE_ABILITIES') ? (bool) OOPSPAM_ENABLE_ABILITIES : null;
    $is_enabled   = (null !== $force_value) ? $force_value : $option_set;
    $forced       = (null !== $force_value);
    $api_available = function_exists('wp_register_ability');
    ?>
    <div>
        <label for="oopspam_abilities_enabled">
            <input class="oopspam-toggle" type="checkbox" id="oopspam_abilities_enabled"
                   name="oopspamantispam_misc_settings[oopspam_abilities_enabled]"
                   <?php checked($is_enabled, true, true); ?>
                   <?php echo $forced ? esc_attr('disabled') : ''; ?>/>
            <p class="description">
                <?php echo esc_html__('Let AI assistants and automation tools (for example, through the official WordPress MCP Adapter plugin) check submissions for spam, review and report what was blocked, and manage the blocked/allowed lists.', 'oopspam-anti-spam'); ?>
            </p>
        </label>
        <?php if (!$api_available): ?>
            <p class="description" style="color:#d63638;">
                <?php echo esc_html__('Requires WordPress 6.9 or newer. The Abilities API is not available on this site yet, so enabling this has no effect until WordPress is updated.', 'oopspam-anti-spam'); ?>
            </p>
        <?php elseif ($forced): ?>
            <p class="description">
                <?php echo esc_html__('Controlled by the OOPSPAM_ENABLE_ABILITIES constant in wp-config.php; this toggle is disabled.', 'oopspam-anti-spam'); ?>
            </p>
        <?php endif; ?>
    </div>
    <?php
}

function oopspam_entries_display_timezone_render() {
    $options = get_option('oopspamantispam_misc_settings', array());
    $selected_timezone = isset($options['oopspam_entries_display_timezone']) ? $options['oopspam_entries_display_timezone'] : 'site';
    $site_timezone = wp_timezone()->getName();
    $timezones = timezone_identifiers_list();
    ?>
    <div>
        <label for="oopspam_entries_display_timezone" class="screen-reader-text"><?php echo esc_html__('Entries table timezone', 'oopspam-anti-spam'); ?></label>
        <select id="oopspam_entries_display_timezone"
                name="oopspamantispam_misc_settings[oopspam_entries_display_timezone]"
            class="select regular-text"
            data-placeholder="<?php echo esc_attr__('Choose a timezone...', 'oopspam-anti-spam'); ?>"
            style="width: 600px; max-width: 100%;">
            <option value="site" <?php selected($selected_timezone, 'site'); ?>>
                <?php
                echo esc_html(sprintf(
                    /* translators: %s: WordPress site timezone identifier */
                    __('WordPress timezone (%s)', 'oopspam-anti-spam'),
                    $site_timezone
                ));
                ?>
            </option>
            <?php foreach ($timezones as $timezone) : ?>
                <option value="<?php echo esc_attr($timezone); ?>" <?php selected($selected_timezone, $timezone); ?>>
                    <?php echo esc_html(str_replace('_', ' ', $timezone)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description"><?php echo esc_html__('Used only for the Date column in the Form Entries and Spam Entries tables. Leave this on the WordPress timezone unless you need a different reporting timezone.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_api_key_render()
{
    $options = get_option('oopspamantispam_settings');
    $api_key = defined('OOPSPAM_API_KEY') ? OOPSPAM_API_KEY : (isset($options['oopspam_api_key']) ? $options['oopspam_api_key'] : '');
    $is_constant = defined('OOPSPAM_API_KEY');
    $plugin_key = isset($options['oopspam_api_key']) ? $options['oopspam_api_key'] : '';

    // A key may also be supplied by the core Connectors screen (WordPress 7.0+).
    // It is only used when no key is set here or via the constant.
    $connector_key = get_option(
        defined('OOPSPAM_CONNECTOR_API_KEY') ? OOPSPAM_CONNECTOR_API_KEY : 'oopspam_api_key',
        ''
    );
    $is_using_connector = !$is_constant && '' === $plugin_key && is_string($connector_key) && '' !== $connector_key;
    ?>
        <div class="api_key_section">
            <label for="oopspam_api_key">
                <input id="oopspam_api_key" type="password" name="oopspamantispam_settings[oopspam_api_key]" class="regular-text" value="<?php echo esc_attr($api_key); ?>" <?php echo $is_constant ? esc_attr('disabled') : ''; ?> />
                <button class="button button-secondary" type="button" id="toggleApiKey" style="margin-left: 5px;">Show</button>
                <?php if ($is_constant): ?>
                    <p class="description"><?php echo esc_html__('API key is defined in wp-config.php'); ?></p>
                <?php elseif ($is_using_connector): ?>
                    <p class="description" style="color:#1d2327;background:#f0f6fc;border-left:4px solid #72aee6;padding:6px 10px;">
                        <?php echo esc_html__('Your API key is set under Settings > Connectors. You can also add it here.', 'oopspam-anti-spam'); ?>
                    </p>
                <?php endif; ?>
            </label>
        </div>
        <script>
            document.getElementById('toggleApiKey').addEventListener('click', function () {
                var apiKeyField = document.getElementById('oopspam_api_key');
                if (apiKeyField.type === 'password') {
                    apiKeyField.type = 'text';
                    this.textContent = 'Hide';
                } else {
                    apiKeyField.type = 'password';
                    this.textContent = 'Show';
                }
            });
        </script>
    <?php
}


function oopspam_spam_score_threshold_render()
{
    $options = get_option('oopspamantispam_settings');
    $currentThreshold = (isset($options['oopspam_spam_score_threshold'])) ? (int) $options['oopspam_spam_score_threshold'] : 3;
    $isSmartAccuracyEnabled = isset($options['oopspam_smart_accuracy']) && 1 == $options['oopspam_smart_accuracy'];
    $isExtraScreeningEnabled = isset($options['oopspam_extra_screening']) && 1 == $options['oopspam_extra_screening'];
    // Mapping of threshold levels to words
    $thresholdDescriptions = [
        1 => 'Extremely strict',
        2 => 'Very strict',
        3 => 'Moderate (recommended)',
        4 => 'Slightly lenient',
        5 => 'Lenient',
        6 => 'Very lenient'
    ];
    // Get the corresponding description for the current threshold
    $currentDescription = isset($thresholdDescriptions[$currentThreshold]) ? $thresholdDescriptions[$currentThreshold] : $thresholdDescriptions[3];
    ?>
    <div class="spam_score_threshold_section">
        <label for="oopspam_spam_score_threshold">
            <p style="display: flex;
  justify-content: flex-start;
  align-items: center;">
                <input type="range" id="oopspam_spam_score_threshold" 
                    oninput="updateRangeText(this); updateRangeColor(this);" 
                    min="1" max="6" 
                    name="oopspamantispam_settings[oopspam_spam_score_threshold]" 
                    class="regular-text range-input" value="<?php echo esc_attr($currentThreshold) ?>" />
                <output style="padding-left: 10px;" id="range_text"><?php echo esc_html($currentDescription); ?></output>
            </p>
            <p class="description">
                <?php echo esc_html__('Adjust the spam detection sensitivity with this setting. For optimal results, we recommend selecting "Moderate (recommended).', 'oopspam-anti-spam'); ?>
            </p>
        </label>
        <div class="oopspam-experimental-settings">
            <label class="oopspam-experimental-option" for="oopspam_smart_accuracy">
                <input class="oopspam-toggle" type="checkbox" id="oopspam_smart_accuracy" name="oopspamantispam_settings[oopspam_smart_accuracy]" value="1" <?php checked($isSmartAccuracyEnabled); ?>/>
                <span>
                    <strong><?php echo esc_html__('Reduce False Positives', 'oopspam-anti-spam'); ?></strong>
                    <span class="oopspam-experimental-tag"><?php echo esc_html__('Beta', 'oopspam-anti-spam'); ?></span>
                    <span class="description"><?php echo esc_html__('Improves detection accuracy to reduce false positives, though some spam may be missed.', 'oopspam-anti-spam'); ?></span>
                </span>
            </label>
            <label class="oopspam-experimental-option" for="oopspam_extra_screening">
                <input class="oopspam-toggle" type="checkbox" id="oopspam_extra_screening" name="oopspamantispam_settings[oopspam_extra_screening]" value="1" <?php checked($isExtraScreeningEnabled); ?>/>
                <span>
                    <strong><?php echo esc_html__('Extra Screening', 'oopspam-anti-spam'); ?></strong>
                    <span class="description"><?php echo esc_html__('Applies additional checks for stricter spam filtering.', 'oopspam-anti-spam'); ?></span>
                </span>
            </label>
        </div>
    </div>
    
    <script>
        // Mapping for live update of range text description
        const thresholdDescriptions = {
            1: 'Extremely strict',
            2: 'Very strict',
            3: 'Moderate (recommended)',
            4: 'Slightly lenient',
            5: 'Lenient',
            6: 'Very lenient'
        };

        function updateRangeText(rangeInput) {
            var rangeTextOutput = document.getElementById('range_text');
            rangeTextOutput.value = thresholdDescriptions[rangeInput.value];

            // Send AJAX request to update cloud providers setting
            var value = parseInt(rangeInput.value);
            var enableCloudProviders = value >= 4;
            
            jQuery.post(ajaxurl, {
                action: 'update_cloud_providers_setting',
                nonce: '<?php echo esc_js(wp_create_nonce("oopspam_update_cloud_providers")); ?>',
                enable: enableCloudProviders
            });
        }

        function updateRangeColor(rangeInput) {
            var rangeElement = document.getElementById('oopspam_spam_score_threshold');
            var trackGradients = {
                1: 'linear-gradient(to right, red 0%, red 100%)',
                2: 'linear-gradient(to right, red 0%, rgba(255, 0, 0, 0.58) 100%)',
                3: 'linear-gradient(to right, rgba(255, 0, 0, 0.58) 0%, rgb(56, 239, 93) 100%)',
                4: 'linear-gradient(to right, rgba(0, 128, 0, 0.54) 0%, rgba(0, 128, 0, 0.76) 100%)',
                5: 'linear-gradient(to right, rgba(0, 128, 0, 0.76) 0%, rgb(0, 128, 0) 100%)',
                6: 'linear-gradient(to right, green 0%, green 100%)'
            };

            var value = parseInt(rangeInput.value);
            rangeElement.style.setProperty('--oopspam-range-track', trackGradients[value] || trackGradients[3]);
        }
    </script>
    <?php
}




function oopspam_clear_spam_entries_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                <label for="biweekly">  <input type="radio" name="oopspamantispam_settings[oopspam_clear_spam_entries]" id="biweekly" value="biweekly"  <?php checked("biweekly", isset($options["oopspam_clear_spam_entries"]) ? $options["oopspam_clear_spam_entries"] : false, true);?> />Two weeks  </label>
                <label for="month"> <input type="radio" name="oopspamantispam_settings[oopspam_clear_spam_entries]" id="month" value="monthly"   <?php checked("monthly", isset($options["oopspam_clear_spam_entries"]) ? $options["oopspam_clear_spam_entries"] : false, true);?> />Month</label>
            </div>
        <?php
}

function oopspam_clear_ham_entries_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                <label for="h-biweekly">  <input type="radio" name="oopspamantispam_settings[oopspam_clear_ham_entries]" id="h-biweekly" value="biweekly"  <?php checked("biweekly", isset($options["oopspam_clear_ham_entries"]) ? $options["oopspam_clear_ham_entries"] : false, true);?> />Two weeks  </label>
                <label for="h-month"> <input type="radio" name="oopspamantispam_settings[oopspam_clear_ham_entries]" id="h-month" value="monthly"   <?php checked("monthly", isset($options["oopspam_clear_ham_entries"]) ? $options["oopspam_clear_ham_entries"] : false, true);?> />Month</label>
                </>
            </div>
        <?php
}

function oopspam_spam_movedspam_to_folder_render()
{
    $options = get_option('oopspamantispam_settings');
    $currentFolder = (isset($options['oopspam_spam_movedspam_to_folder'])) ? $options['oopspam_spam_movedspam_to_folder'] : "spam";
    ?>
        <div class="oopspam_spam_movedspam_to_folder_section">
            <label for="move-spam-to-folder">
                <p>
                    <?php
$items = array("spam", "trash");
    echo "<select id='move-spam-to-folder' name='oopspamantispam_settings[oopspam_spam_movedspam_to_folder]'>";
    foreach ($items as $item) {
        $selected = ($currentFolder == $item) ? 'selected="selected"' : '';
        echo "<option value='" . esc_attr($item) . "' " . esc_attr($selected) . ">" . esc_html($item) . "</option>";
    }
    echo "</select>";
    ?>
                </p>
        </label>
    </div>
        <?php
}


function oopspam_is_check_for_length_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                <label for="short_text_support">
                <input class="oopspam-toggle" type="checkbox" id="short_text_support" name="oopspamantispam_settings[oopspam_is_check_for_length]"  <?php checked(!isset($options['oopspam_is_check_for_length']), false, true);?>/>
                <p class="description"><?php echo wp_kses(__('<strong>Important: </strong> Messages that are less than 20 characters in length, including blank messages, will be considered spam. Uncheck this setting if you have an optional (not required) message field in your forms.',  'oopspam-anti-spam'), array('strong' => array())); ?></p>

                </label>
            </div>
        <?php
}

function oopspam_block_temp_email_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                <label for="block_temp_email">
                <input class="oopspam-toggle" type="checkbox" id="block_temp_email" name="oopspamantispam_settings[oopspam_block_temp_email]"  <?php checked(!isset($options['oopspam_block_temp_email']), false, true);?>/>
                </label>
            </div>
        <?php
}

function oopspam_is_rt_enabled_render()
{
    $rtOptions = get_option('oopspamantispam_ratelimit_settings');
    ?>
            <div>
                <label for="rt_enabled">
                <input 
                    class="oopspam-toggle" 
                    type="checkbox" 
                    id="rt_enabled" 
                    name="oopspamantispam_ratelimit_settings[oopspam_is_rt_enabled]"
                    value="1"
                    <?php checked(!isset($rtOptions['oopspam_is_rt_enabled']), false, true);?> /> 
                </label>
            </div>
        <?php
}

function oopspam_is_loggable_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_ENABLE_REMOTE_LOGGING');
    ?>
    <div>
        <label for="loggable">
            <input class="oopspam-toggle" type="checkbox" id="loggable" 
                   name="oopspamantispam_settings[oopspam_is_loggable]"
                   <?php checked(!isset($options['oopspam_is_loggable']), false, true); ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <p class="description"><?php echo esc_html__('Allows you to view logs in the oopspam Dashboard', 'oopspam-anti-spam'); ?></p>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_disable_local_logging_render() {
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_DISABLE_LOCAL_LOGGING');
    ?>
            <div>
                <label for="local-loggable">
                <input class="oopspam-toggle" type="checkbox" id="local-loggable" 
                       name="oopspamantispam_settings[oopspam_disable_local_logging]"  
                       <?php checked(!isset($options['oopspam_disable_local_logging']), false, true); ?>
                       <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
                <p class="description"><?php echo esc_html__('Disables storing submissions in the Spam Entries and Valid Entries tables.', 'oopspam-anti-spam'); ?></p>
                <?php if ($is_constant): ?>
                    <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
                <?php endif; ?>
                </label>
            </div>
        <?php
}

function oopspam_is_urls_allowed_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                <label for="block_urls">
                <input class="oopspam-toggle" type="checkbox" id="block_urls" name="oopspamantispam_settings[oopspam_is_urls_allowed]"  <?php checked(!isset($options['oopspam_is_urls_allowed']), false, true);?>/>
                </label>
            </div>
        <?php
}


// display custom admin notice
function oopspam_custom_admin_notice()
{
    if (!get_option('over_rate_limit')) {
        return;
    }

    $screen = get_current_screen();
    $oopspam_pages = array(
        'wp_oopspam_settings_page',
        'wp_oopspam_frm_spam_entries',
        'wp_oopspam_frm_ham_entries',
    );

    // Check if we are on an oopspam plugin page,always show the notice here
    $is_oopspam_page = $screen && isset($_GET['page']) && in_array($_GET['page'], $oopspam_pages, true);

    // If not on an oopspam page, check if the user has dismissed it
    if (!$is_oopspam_page && get_option('oopspam_rate_limit_notice_dismissed', false)) {
        return;
    }

    $dismiss_nonce = wp_create_nonce('oopspam_dismiss_rate_limit');
    ?>
        <div class="notice notice-error" id="oopspam-rate-limit-notice" style="position: relative; clear: both;">
            <button type="button" id="oopspam-dismiss-rate-limit" class="notice-dismiss" title="<?php esc_attr_e('Dismiss this notice', 'oopspam-anti-spam'); ?>"><span class="screen-reader-text"><?php esc_html_e('Dismiss this notice.', 'oopspam-anti-spam'); ?></span></button>
            <h4>oopspam Anti-Spam</h4>
            <p><?php esc_html_e('Your API key exceeded your current plan\'s limit. The spam filtering functionality is disabled. Please upgrade to enable spam protection.', 'oopspam-anti-spam');?> </p>
            <p>
                   <?php esc_html_e("For the API key obtained through oopspam Dashboard visit:", 'oopspam-anti-spam');?> <a href="https://app.oopspam.com/" target="_blank">https://app.oopspam.com</a>.
                   </p>
                   <p>
                   <strong>
                   <?php esc_html_e("Note: This warning may appear immediately after entering your API key. It will be automatically dismissed once your website receives its first submission.", 'oopspam-anti-spam');?> 
    </strong> </p>

		<p><?php echo wp_kses(__('For any questions email us: <a href="mailto:contact@oopspam.com">contact@oopspam.com</a>',  'oopspam-anti-spam'), array('a' => array('href' => array()))); ?></p>
        </div>
        <script>
        (function(){
            var btn = document.getElementById('oopspam-dismiss-rate-limit');
            if (!btn) return;
            btn.addEventListener('click', function(){
                var xhr = new XMLHttpRequest();
                xhr.open('POST', '<?php echo esc_url(admin_url('admin-ajax.php')); ?>', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onload = function(){
                    if (xhr.status === 200) {
                        var notice = document.getElementById('oopspam-rate-limit-notice');
                        if (notice) notice.remove();
                    }
                };
                xhr.send('action=oopspam_dismiss_rate_limit_notice&nonce=<?php echo esc_js($dismiss_nonce); ?>');
            });
        })();
        </script>
        <?php
}

add_action('admin_notices', 'oopspam_custom_admin_notice');

// AJAX handler to persist dismissal of the rate limit notice
add_action('wp_ajax_oopspam_dismiss_rate_limit_notice', 'oopspam_dismiss_rate_limit_notice');
function oopspam_dismiss_rate_limit_notice() {
    if (!check_ajax_referer('oopspam_dismiss_rate_limit', 'nonce', false)) {
        wp_send_json_error('Invalid security token');
        return;
    }
    update_option('oopspam_rate_limit_notice_dismissed', true);
    wp_send_json_success();
}

/*
 * Admin notices that point out settings likely to cause false positives:
 * Trusted Countries, Rate Limiting on shops and settings that keep blocking
 * entries which are later marked as "not spam". Shown on the oopspam pages only,
 * dismissed per user, with a one click toggle where it is safe.
 */

add_action('admin_notices', 'oopspam_render_health_notices');

function oopspam_render_health_notices()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    // Match the page slug: the screen IDs are toplevel_page_wp_oopspam_settings_page
    // and admin_page_wp_oopspam_*.
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

    if (!in_array($page, array('wp_oopspam_settings_page', 'wp_oopspam_frm_spam_entries', 'wp_oopspam_frm_ham_entries'), true)) {
        return;
    }

    $shown  = false;
    $shown  = oopspam_health_notice_trusted_countries() || $shown;
    $shown  = oopspam_health_notice_rate_limiting() || $shown;
    $shown  = oopspam_health_notice_reported_reason() || $shown;
    $shown  = oopspam_health_notice_smart_accuracy_reported_spam() || $shown;

    if ($shown) {
        add_action('admin_footer', 'oopspam_health_notices_script');
    }
}

// Settings a notice is allowed to switch on and off: setting key => option + label.
function oopspam_health_notice_settings()
{
    return array(
        'oopspam_is_rt_enabled' => array(
            'option' => 'oopspamantispam_ratelimit_settings',
            'label'  => __('Rate Limiting', 'oopspam-anti-spam'),
        ),
        'oopspam_is_check_for_length' => array(
            'option' => 'oopspamantispam_settings',
            'label'  => __('Consider short messages as spam', 'oopspam-anti-spam'),
        ),
        'oopspam_is_urls_allowed' => array(
            'option' => 'oopspamantispam_settings',
            'label'  => __('Block messages containing URLs', 'oopspam-anti-spam'),
        ),
        'oopspam_is_contextai_enabled' => array(
            'option' => 'oopspamantispam_contextai_settings',
            'label'  => __('Contextual Detection', 'oopspam-anti-spam'),
        ),
        'oopspam_smart_accuracy' => array(
            'option' => 'oopspamantispam_settings',
            'label'  => __('Reduce False Positives', 'oopspam-anti-spam'),
        ),
        'oopspam_block_vpns' => array(
            'option' => 'oopspamantispam_ipfiltering_settings',
            'label'  => __('Block VPNs', 'oopspam-anti-spam'),
        ),
        'oopspam_block_cloud_providers' => array(
            'option' => 'oopspamantispam_ipfiltering_settings',
            'label'  => __('Block Cloud Providers', 'oopspam-anti-spam'),
        ),
    );
}

function oopspam_health_notice_is_dismissed($key)
{
    return (bool) get_user_meta(get_current_user_id(), 'oopspam_notice_dismissed_' . $key, true);
}

// Whether a plugin where visitors place orders is active.
function oopspam_health_notice_has_shop()
{
    foreach (array('woo', 'surecart', 'fluentcart', 'give') as $plugin) {
        if (oopspamantispam_plugin_check($plugin)) {
            return true;
        }
    }

    return false;
}

// Country codes as names, e.g. "🇺🇸 United States, 🇨🇦 Canada and 2 more".
function oopspam_health_notice_country_names($codes)
{
    $all   = oopspam_get_isocountries();
    $names = array();

    foreach ((array) $codes as $code) {
        $code = strtolower(trim((string) $code));

        if ('' !== $code) {
            $names[] = isset($all[$code]) ? $all[$code] : strtoupper($code);
        }
    }

    if (empty($names)) {
        return '';
    }

    $text  = implode(', ', array_slice($names, 0, 4));
    $extra = count($names) - 4;

    if ($extra > 0) {
        $text .= ' ' . sprintf(__('and %d more', 'oopspam-anti-spam'), $extra);
    }

    return $text;
}

function oopspam_health_notice_url($tab = 'general', $anchor = '')
{
    $url = admin_url('admin.php?page=wp_oopspam_settings_page&tab=' . $tab);

    return '' === $anchor ? $url : $url . '#' . $anchor;
}

// Trusted Countries always bypass the spam check.
function oopspam_health_notice_trusted_countries()
{
    $countries = array_filter((array) get_option('oopspam_country_always_allow', array()));

    if (empty($countries) || oopspam_health_notice_is_dismissed('trusted_countries')) {
        return false;
    }

    $names    = oopspam_health_notice_country_names($countries);
    $sentence = count($countries) > 1
        ? __('Submissions from %s are always allowed and never checked, so spam from those countries will get through.', 'oopspam-anti-spam')
        : __('Submissions from %s are always allowed and never checked, so spam from that country will get through.', 'oopspam-anti-spam');
    ?>
    <div class="notice notice-warning oopspam-health-notice" style="clear: both;" data-notice="trusted_countries">
        <h4><?php esc_html_e('Trusted Countries skip spam protection', 'oopspam-anti-spam'); ?></h4>
        <p><?php printf(esc_html($sentence), '<strong>' . esc_html($names) . '</strong>'); ?></p>
        <p><?php esc_html_e('If you start seeing spam from there, remove them from Trusted Countries and add them to the Country Allowlist instead. Only the countries you actually sell to will then be accepted.', 'oopspam-anti-spam'); ?></p>
        <p class="oopspam-health-notice-actions">
            <a class="button button-primary" href="<?php echo esc_url(oopspam_health_notice_url('general', 'allowcountry')); ?>"><?php esc_html_e('Use Country Allowlist', 'oopspam-anti-spam'); ?></a>
            <button type="button" class="button-link oopspam-health-notice-dismiss" style="margin-left: 8px;"><?php esc_html_e('Dismiss', 'oopspam-anti-spam'); ?></button>
        </p>
    </div>
    <?php

    return true;
}

// Rate Limiting on a shop blocks customers who click "place order" twice.
function oopspam_health_notice_rate_limiting()
{
    if (!oopspam_isRateLimitingEnabled() || !oopspam_health_notice_has_shop() || oopspam_health_notice_is_dismissed('rate_limiting_shop')) {
        return false;
    }

    $label = __('Rate Limiting', 'oopspam-anti-spam');
    ?>
    <div class="notice notice-warning oopspam-health-notice" style="clear: both;" data-notice="rate_limiting_shop">
        <h4><?php esc_html_e('Rate Limiting can block real customers', 'oopspam-anti-spam'); ?></h4>
        <p><?php esc_html_e('Rate Limiting blocks repeat submissions from the same IP address or email. Shoppers often click "Place order" more than once (slow checkout, retries, several tabs) and the second click gets blocked and logged as spam.', 'oopspam-anti-spam'); ?></p>
        <p><?php esc_html_e('We recommend turning Rate Limiting off while your shop takes orders.', 'oopspam-anti-spam'); ?></p>
        <p class="oopspam-health-notice-actions">
            <button type="button" class="button button-primary oopspam-health-notice-toggle"
                    data-setting="oopspam_is_rt_enabled" data-enable="0"
                    data-label-off="<?php echo esc_attr(sprintf(__('Turn off %s', 'oopspam-anti-spam'), $label)); ?>"
                    data-label-on="<?php echo esc_attr(sprintf(__('Turn on %s', 'oopspam-anti-spam'), $label)); ?>"><?php echo esc_html(sprintf(__('Turn off %s', 'oopspam-anti-spam'), $label)); ?></button>
            <button type="button" class="button-link oopspam-health-notice-dismiss" style="margin-left: 8px;"><?php esc_html_e('Dismiss', 'oopspam-anti-spam'); ?></button>
            <span class="oopspam-health-notice-status" aria-live="polite"></span>
        </p>
    </div>
    <?php

    return true;
}

// Recommend turning off the setting behind entries marked as "not spam".
function oopspam_health_notice_reported_reason()
{
    global $wpdb;

    $table = $wpdb->prefix . 'oopspam_frm_spam_entries';

    $reasons = $wpdb->get_results(
        "SELECT reason, COUNT(*) AS total
        FROM {$table}
        WHERE reported = 1 AND reason <> ''
            AND date > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)
        GROUP BY reason
        ORDER BY total DESC
        LIMIT 10"
    );

    foreach ((array) $reasons as $row) {
        $count  = (int) $row->total;
        $advice = oopspam_health_notice_reason_advice($row->reason);
        $key    = 'reason_' . md5($row->reason);

        if (empty($advice) || oopspam_health_notice_is_dismissed($key)) {
            continue;
        }

        // VPN and data center blocks are worth flagging on the first entry;
        // for anything else a repeated pattern is more convincing.
        $minimum = empty($advice['single']) ? 2 : 1;

        if ($count < $minimum) {
            continue;
        }

        $settings = oopspam_health_notice_settings();
        $setting  = isset($advice['setting'], $settings[$advice['setting']]) ? $settings[$advice['setting']] : array();
        $label    = empty($setting) ? '' : $setting['label'];

        // Only offer the toggle while the setting is still on: suggesting to
        // turn off something that is already off is just noise.
        $setting_key = isset($advice['setting']) ? $advice['setting'] : '';
        $values      = empty($setting) ? array() : get_option($setting['option'], array());
        $setting_on  = '' !== $setting_key && !empty($values[$setting_key]);

        // Nothing left to advise when that setting is already turned off.
        if ('' !== $setting_key && !$setting_on) {
            continue;
        }
        ?>
        <div class="notice notice-warning oopspam-health-notice" style="clear: both;" data-notice="<?php echo esc_attr($key); ?>">
            <h4>
                <?php
                printf(
                    /* translators: 1: number of entries, 2: block reason. */
                    esc_html(_n('%1$d entry you marked as not spam blocked due to: %2$s', '%1$d entries you marked as not spam blocked due to: %2$s', $count, 'oopspam-anti-spam')),
                    $count,
                    $row->reason
                );
                ?>
            </h4>
            <p><?php echo esc_html($advice['why']); ?></p>
            <p class="oopspam-health-notice-actions">
                <?php if ($setting_on) : ?>
                    <button type="button" class="button button-primary oopspam-health-notice-toggle"
                            data-setting="<?php echo esc_attr($advice['setting']); ?>" data-enable="0"
                            data-label-off="<?php echo esc_attr(sprintf(__('Turn off %s', 'oopspam-anti-spam'), $label)); ?>"
                            data-label-on="<?php echo esc_attr(sprintf(__('Turn on %s', 'oopspam-anti-spam'), $label)); ?>"><?php echo esc_html(sprintf(__('Turn off %s', 'oopspam-anti-spam'), $label)); ?></button>
                <?php endif; ?>
                <?php if (!empty($advice['link'])) : ?>
                    <a class="button" href="<?php echo esc_url(oopspam_health_notice_url($advice['link']['tab'], isset($advice['link']['anchor']) ? $advice['link']['anchor'] : '')); ?>"><?php echo esc_html($advice['link']['label']); ?></a>
                <?php endif; ?>
                <button type="button" class="button-link oopspam-health-notice-dismiss" style="margin-left: 8px;"><?php esc_html_e('Dismiss', 'oopspam-anti-spam'); ?></button>
                <span class="oopspam-health-notice-status" aria-live="polite"></span>
            </p>
        </div>
        <?php

        return true;
    }

    return false;
}

// "Reduce False Positives" is on and spam is still getting through.
function oopspam_health_notice_smart_accuracy_reported_spam()
{
    global $wpdb;

    $options = get_option('oopspamantispam_settings', array());

    if (empty($options['oopspam_smart_accuracy'])) {
        return false;
    }

    $key = 'smart_accuracy_reported_spam';

    if (oopspam_health_notice_is_dismissed($key)) {
        return false;
    }

    // Entries the admin reported as spam from the Valid Entries table: they
    // passed the check and were then flagged as spam (a false negative).
    $table = $wpdb->prefix . 'oopspam_frm_ham_entries';
    $count = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$table}
        WHERE reported = 1
            AND date > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)"
    );

    if ($count < 1) {
        return false;
    }

    $settings = oopspam_health_notice_settings();
    $label    = isset($settings['oopspam_smart_accuracy'])
        ? $settings['oopspam_smart_accuracy']['label']
        : __('Reduce False Positives', 'oopspam-anti-spam');
    ?>
    <div class="notice notice-warning oopspam-health-notice" style="clear: both;" data-notice="<?php echo esc_attr($key); ?>">

        <h4>
            <?php
            printf(
                /* translators: %d: number of entries. */
                esc_html__('%d entries you marked as spam were let through while "Reduce False Positives" is on', 'oopspam-anti-spam'),
                $count
            );
            ?>
        </h4>
        <p>
            <?php esc_html_e('This setting makes detection more lenient so genuine visitors are not blocked, which means some spam can get through. If these entries were real spam, turning it off restores the standard scoring.', 'oopspam-anti-spam'); ?>
        </p>
        <p class="oopspam-health-notice-actions">
            <button type="button" class="button button-primary oopspam-health-notice-toggle"
                    data-setting="oopspam_smart_accuracy" data-enable="0"
                    data-label-off="<?php echo esc_attr(sprintf(__('Turn off %s', 'oopspam-anti-spam'), $label)); ?>"
                    data-label-on="<?php echo esc_attr(sprintf(__('Turn on %s', 'oopspam-anti-spam'), $label)); ?>"><?php echo esc_html(sprintf(__('Turn off %s', 'oopspam-anti-spam'), $label)); ?></button>
            <a class="button" href="<?php echo esc_url(oopspam_health_notice_url('general', 'oopspam_smart_accuracy')); ?>"><?php esc_html_e('Review settings', 'oopspam-anti-spam'); ?></a>
            <button type="button" class="button-link oopspam-health-notice-dismiss" style="margin-left: 8px;"><?php esc_html_e('Dismiss', 'oopspam-anti-spam'); ?></button>
            <span class="oopspam-health-notice-status" aria-live="polite"></span>
        </p>
    </div>
    <?php

    return true;
}

// Setting to recommend for a stored block reason. Empty when nothing can be done.
function oopspam_health_notice_reason_advice($reason)
{
    $reason = trim((string) $reason);

    if (
        in_array($reason, array('Too many submissions from the IP address', 'Too many submissions from the email'), true)
        || 0 === strpos($reason, 'Submission too fast')
        || 0 === strpos($reason, 'Submission with this Google Ads lead')
    ) {
        return array(
            'setting' => 'oopspam_is_rt_enabled',
            'why'     => __('Rate Limiting blocks repeat submissions from the same IP address or email, which real visitors often send by accident.', 'oopspam-anti-spam'),
        );
    }

    if ('Consider short messages as spam setting' === $reason) {
        return array(
            'setting' => 'oopspam_is_check_for_length',
            'why'     => __('Messages shorter than 20 characters were blocked by this setting, and short messages are often genuine.', 'oopspam-anti-spam'),
        );
    }

    if ('A URL in the message' === $reason) {
        return array(
            'setting' => 'oopspam_is_urls_allowed',
            'why'     => __('Every message with a link was blocked, but real visitors often share links.', 'oopspam-anti-spam'),
        );
    }

    if (0 === strpos($reason, 'Contextual Content detection')) {
        return array(
            'setting' => 'oopspam_is_contextai_enabled',
            'why'     => __('Contextual Detection flagged these messages as spam, and it can be too strict for some topics.', 'oopspam-anti-spam'),
        );
    }

    if ('IP blocked: VPN' === $reason) {
        return array(
            'setting' => 'oopspam_block_vpns',
            'single'  => true,
            'why'     => __('Consider disabling IP Filtering → Block VPNs.', 'oopspam-anti-spam'),
            'link'    => array('tab' => 'ip_filtering', 'anchor' => 'block_vpns', 'label' => __('Review IP Filtering', 'oopspam-anti-spam')),
        );
    }

    if ('IP blocked: data center' === $reason) {
        return array(
            'setting' => 'oopspam_block_cloud_providers',
            'single'  => true,
            'why'     => __('Consider disabling IP Filtering → Block Cloud Providers.', 'oopspam-anti-spam'),
            'link'    => array('tab' => 'ip_filtering', 'anchor' => 'block_cloud_providers', 'label' => __('Review IP Filtering', 'oopspam-anti-spam')),
        );
    }

    $links = array(
        array(
            array('Blocked keyword', 'Blocked Email', 'Blocked IP'),
            'manual_moderation',
            '',
            __('These entries matched a blocked email, IP or keyword in your Manual Moderation lists.', 'oopspam-anti-spam'),
            __('Review Manual Moderation', 'oopspam-anti-spam'),
        ),
        array(array('Country not in Allowed Countries'), 'general', 'allowcountry', __('These visitors came from a country that is not in your Country Allowlist.', 'oopspam-anti-spam'), __('Review Country Allowlist', 'oopspam-anti-spam')),
        array(array('Country blocked'), 'general', 'blockcountry', __('These visitors came from a country that is in your Country Blocklist.', 'oopspam-anti-spam'), __('Review Country Blocklist', 'oopspam-anti-spam')),
        array(array('Language not allowed'), 'general', '', __('These messages were written in a language that is not in your Language Allowlist.', 'oopspam-anti-spam'), __('Review Language Allowlist', 'oopspam-anti-spam')),
        array(array('IP blocked'), 'ip_filtering', '', __('Blocking VPNs and cloud providers is a common cause, and real visitors use them too.', 'oopspam-anti-spam'), __('Review IP Filtering', 'oopspam-anti-spam')),
        array(array('Email blocked'), 'general', '', __('The email address was blocked by oopspam. Blocking disposable emails is a common cause, because some real visitors use them.', 'oopspam-anti-spam'), __('Review email settings', 'oopspam-anti-spam')),
    );

    foreach ($links as $link) {
        foreach ($link[0] as $prefix) {
            if (0 !== strpos($reason, $prefix)) {
                continue;
            }

            return array(
                'why'  => $link[3],
                'link' => array('tab' => $link[1], 'anchor' => $link[2], 'label' => $link[4]),
            );
        }
    }

    // Everything else ("High spam score", "Content identified as spam", ...)
    // comes from the API only, so there is no setting to recommend.
    return array();
}

function oopspam_health_notices_script()
{
    ?>
    <script>
    (function () {
        var ajaxUrl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
        var nonce = <?php echo wp_json_encode(wp_create_nonce('oopspam_notice_action')); ?>;

        function post(data) {
            var body = new URLSearchParams(data);
            body.set('nonce', nonce);

            return fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            }).then(function (response) {
                return response.json();
            });
        }

        document.addEventListener('click', function (event) {
            var notice = event.target.closest('.oopspam-health-notice');

            if (!notice) {
                return;
            }

            if (event.target.closest('.oopspam-health-notice-dismiss')) {
                post({ action: 'oopspam_notice_dismiss', notice: notice.getAttribute('data-notice') });
                notice.remove();
                return;
            }

            var button = event.target.closest('.oopspam-health-notice-toggle');

            if (!button) {
                return;
            }

            button.disabled = true;

            post({
                action: 'oopspam_notice_toggle_setting',
                setting: button.getAttribute('data-setting'),
                enable: button.getAttribute('data-enable')
            }).then(function (response) {
                button.disabled = false;

                if (!response || !response.success) {
                    return;
                }

                button.setAttribute('data-enable', response.data.enabled ? '0' : '1');
                button.textContent = response.data.enabled
                    ? button.getAttribute('data-label-off')
                    : button.getAttribute('data-label-on');

                var status = notice.querySelector('.oopspam-health-notice-status');

                if (status) {
                    status.textContent = ' ' + response.data.message;
                }
            });
        });
    })();
    </script>
    <?php
}

add_action('wp_ajax_oopspam_notice_dismiss', 'oopspam_notice_dismiss');
function oopspam_notice_dismiss()
{
    if (!check_ajax_referer('oopspam_notice_action', 'nonce', false) || !current_user_can('manage_options')) {
        wp_send_json_error('Invalid request', 403);
    }

    $notice = isset($_POST['notice']) ? sanitize_key(wp_unslash($_POST['notice'])) : '';

    if ('' === $notice) {
        wp_send_json_error('Invalid notice');
    }

    update_user_meta(get_current_user_id(), 'oopspam_notice_dismissed_' . $notice, 1);
    wp_send_json_success();
}

add_action('wp_ajax_oopspam_notice_toggle_setting', 'oopspam_notice_toggle_setting');
function oopspam_notice_toggle_setting()
{
    if (!check_ajax_referer('oopspam_notice_action', 'nonce', false) || !current_user_can('manage_options')) {
        wp_send_json_error('Invalid request', 403);
    }

    $setting  = isset($_POST['setting']) ? sanitize_key(wp_unslash($_POST['setting'])) : '';
    $settings = oopspam_health_notice_settings();

    if (!isset($settings[$setting])) {
        wp_send_json_error('Invalid setting');
    }

    // A setting is on when its key exists and off when the key is removed.
    $enable = !empty($_POST['enable']);
    $option = $settings[$setting]['option'];
    $values = get_option($option, array());

    if (!is_array($values)) {
        $values = array();
    }

    if ($enable) {
        $values[$setting] = '1';
    } else {
        unset($values[$setting]);
    }

    update_option($option, $values);

    wp_send_json_success(array(
        'enabled' => $enable,
        'message' => sprintf(
            $enable ? __('%s is now on.', 'oopspam-anti-spam') : __('%s is now off.', 'oopspam-anti-spam'),
            $settings[$setting]['label']
        ),
    ));
}

function oopspam_api_key_usage_render() {
    $options = get_option('oopspamantispam_settings');
    $usage = isset($options['oopspam_api_key_usage']) ? $options['oopspam_api_key_usage'] : "0/0";
    
    // Parse usage values
    list($remaining, $limit) = array_map('intval', explode('/', $usage));
    $used = $limit - $remaining;
    $percentage = $limit > 0 ? ($used / $limit) * 100 : 0;
    
    // Determine color based on usage percentage
    $bar_color = '#166239'; // Default WordPress blue
    if ($percentage >= 90) {
        $bar_color = '#d63638'; // Red for high usage
    } else if ($percentage >= 70) {
        $bar_color = '#dba617'; // Yellow for moderate usage
    }
    ?>
    <div class="oopspam-usage-stats">
        <div class="oopspam-usage-numbers">
            <span class="usage-label"><?php esc_html_e('API Calls Available:', 'oopspam-anti-spam'); ?></span>
            <span class="usage-value"><?php echo esc_html(number_format($remaining)); ?> / <?php echo esc_html(number_format($limit)); ?></span>
        </div>
        
        <div class="oopspam-usage-bar-container">
            <div class="oopspam-usage-bar" style="width: <?php echo esc_attr($percentage); ?>%; background-color: <?php echo esc_attr($bar_color); ?>"></div>
        </div>
        
        <p class="oopspam-usage-note description">
            <?php echo esc_html__('Usage updates automatically with new submissions. Changes to your plan limit will be reflected after the next submission.', 'oopspam-anti-spam'); ?>
            <a href="#" id="oopspam-refresh-usage" class="oopspam-refresh-link" title="<?php echo esc_attr__('Refresh usage data now', 'oopspam-anti-spam'); ?>">
                <span class="dashicons dashicons-update"></span>
                <?php echo esc_html__('Refresh', 'oopspam-anti-spam'); ?>
            </a>
        </p>
    </div>
    <?php
}

function oopspam_is_check_for_ip_render()
{
    $privacyOptions = get_option('oopspamantispam_privacy_settings');
    ?>
            <div>
                <label for="ip_check_support">
                <input class="oopspam-toggle" type="checkbox" id="ip_check_support" name="oopspamantispam_privacy_settings[oopspam_is_check_for_ip]"  <?php checked(!isset($privacyOptions['oopspam_is_check_for_ip']), false, true);?>/>
                <p class="description"><?php echo esc_html__('Turning on this setting may weaken the spam protection', 'oopspam-anti-spam'); ?></p>

                </label>
            </div>
        <?php
}

function oopspam_anonym_content_render()
{
    $privacyOptions = get_option('oopspamantispam_privacy_settings');
    ?>
            <div>
                <label for="anonym_content_support">
                <input class="oopspam-toggle" type="checkbox" id="anonym_content_support" name="oopspamantispam_privacy_settings[oopspam_anonym_content]"  <?php checked(!isset($privacyOptions['oopspam_anonym_content']), false ,true);?>/>
                <p class="description"><?php echo esc_html__('Before sending a message to oopspam for spam detection, try to remove Emails, Addresses, Phone Numbers.
It should be noted, however, that there is no guarantee that these data points will be accurately removed. Turning on this setting may weaken the spam protection', 'oopspam-anti-spam'); ?></p>

                </label>
            </div>
        <?php
}

function oopspam_is_check_for_email_render() {
    $privacyOptions = get_option('oopspamantispam_privacy_settings');
    ?>
            <div>
                <label for="email_check_support">
                <input class="oopspam-toggle" type="checkbox" id="email_check_support" name="oopspamantispam_privacy_settings[oopspam_is_check_for_email]"  <?php checked(!isset($privacyOptions['oopspam_is_check_for_email']), false, true);?>/>
                <p class="description"><?php echo esc_html__('Turning on this setting may weaken the spam protection', 'oopspam-anti-spam'); ?></p>

                </label>
            </div>
        <?php
}

function oopspam_is_search_protection_on_render() {
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                <label for="search_check_support">
                <input class="oopspam-toggle" type="checkbox" id="search_check_support" name="oopspamantispam_settings[oopspam_is_search_protection_on]"  <?php checked(!isset($options['oopspam_is_search_protection_on']), false, true);?>/>
                </label>
            </div>
        <?php
}

function oopspam_country_always_allow_render()
{
    $countryAlwaysAllowSetting = get_option('oopspam_country_always_allow');
    $countrylist = oopspam_get_isocountries();
    ?>

        <div id="alwaysallowcountry">
        <select class="select" data-placeholder="Choose a country..." name="oopspam_country_always_allow[]" multiple="true" style="width:600px;">
        <optgroup label="(de)select all countries">

            <?php
foreach ($countrylist as $key => $value) {
        print "<option value=\"" . esc_attr($key) . "\"";
        if (is_array($countryAlwaysAllowSetting) && in_array($key, $countryAlwaysAllowSetting)) {
            print " selected=\"selected\" ";
        }
        print ">" . esc_html($value) . "</option>\n";
}
            ?>
        </optgroup>
        </select>
        </div>
        <p class="description">
            <?php echo esc_html__('Highest priority: Submissions from these countries will always be allowed and bypass all spam checks.', 'oopspam-anti-spam'); ?>
        </p>
        <div id="oopspam-trusted-countries-alert" class="notice notice-warning inline" style="display: none;" role="status" aria-live="polite">
            <p>
                <?php echo esc_html__('Submissions from these countries will always bypass spam checks. Use this for countries you fully trust.', 'oopspam-anti-spam'); ?>
            </p>
            <p>
                <?php echo esc_html__('Generally, we don\'t recommend using this setting unless you are not receiving any spam from these countries.', 'oopspam-anti-spam'); ?>
            </p>
        </div>
<?php
}

function oopspam_countryallowlist_render()
{
    $countryallowlistSetting = get_option('oopspam_countryallowlist');
    $countrylist = oopspam_get_isocountries();
    ?>

        <div id="allowcountry">
        <select class="select" data-placeholder="Choose a country..." name="oopspam_countryallowlist[]" multiple="true" style="width:600px;">
        <optgroup label="(de)select all countries">

            <?php
foreach ($countrylist as $key => $value) {
        print "<option value=\"" . esc_attr($key) . "\"";
        if (is_array($countryallowlistSetting) && in_array($key, $countryallowlistSetting)) {
            print " selected=\"selected\" ";
        }
        print ">" . esc_html($value) . "</option>\n";
    }
    echo "</optgroup>";
    echo "                     </select>";

    ?>
        </div>
        <p class="description">
            <?php echo esc_html__('When countries are selected here, ONLY submissions from these countries will be processed. Leave empty to accept from all countries not in the blocklist.', 'oopspam-anti-spam'); ?>
        </p>
        <?php

}
function oopspam_admin_emails_render() {
    $adminEmailListSetting = get_option('oopspam_admin_emails', array());
    ?>

    <div id="admin-emails">
        <select id="admin-email-list" data-placeholder="Enter emails..." name="oopspam_admin_emails[]" multiple style="width:500px;">
            <?php
            if (is_array($adminEmailListSetting)) {
                foreach ($adminEmailListSetting as $email) {
                    echo '<option value="' . esc_attr($email) . '" selected="selected">' . esc_html($email) . '</option>';
                }
            }
            ?>
        </select>
    </div>
    <p class="description">
        <?php echo esc_html__('Send flagged spam entries to multiple email addresses from the Spam Entries table. Leave blank to use the email address set in the General -> Administration Email Address setting.', 'oopspam-anti-spam'); ?>
    </p>

    <?php
}


function oopspam_countryblocklist_render()
{
    $countryblocklistSetting = get_option('oopspam_countryblocklist');
    $countrylist = oopspam_get_isocountries();
    ?>
        <div id="blockcountry">
        <select class="select" data-placeholder="Choose a country..." name="oopspam_countryblocklist[]" multiple="true" style="width:600px;">
        <optgroup label="(de)select all countries">
            <?php
            foreach ($countrylist as $key => $value) {
                print "<option value=\"" . esc_attr($key) . "\"";
                if (is_array($countryblocklistSetting) && in_array($key, $countryblocklistSetting)) {
                    print " selected=\"selected\" ";
                }
                print ">" . esc_html($value) . "</option>\n";
            }
            echo "</optgroup>";
            echo "                     </select>";
            ?>
            <div style="padding-top:0.3em;">
                <button id="spam-countries" type="button" class="button button-secondary">Add China and Russia</button>
                <button id="african-countries" type="button" class="button button-secondary">Add countries in Africa</button>
                <button id="eu-countries" type="button" class="button button-secondary">Add countries in the EU</button>
            </div>
        </div>
        <p class="description">
            <?php echo esc_html__('Submissions from these countries will be rejected, unless they appear in the Trusted Countries list above.', 'oopspam-anti-spam'); ?>
        </p>
        <?php
}

function oopspam_api_key_source_render()
{

    $options = get_option('oopspamantispam_settings');

    ?>
        <div id="oopspam-api-key-source">
        <label for="oopspam_api_key_source_rapidapi"><input type="radio" id="oopspam_api_key_source_rapidapi" name="oopspamantispam_settings[oopspam_api_key_source]" value="RapidAPI" <?php checked("RapidAPI", isset($options["oopspam_api_key_source"]) ? $options["oopspam_api_key_source"] : false, true);?>>RapidAPI</label>
        <label for="oopspam_api_key_source_dashboard"><input type="radio" id="oopspam_api_key_source_dashboard" name="oopspamantispam_settings[oopspam_api_key_source]" value="OOPSpamDashboard" <?php checked("OOPSpamDashboard", isset($options["oopspam_api_key_source"]) ? $options["oopspam_api_key_source"] : false, true);?>>oopspam Dashboard</label>
        </div>
   <?php
}

function oopspam_languageallowlist_render()
{
    $languageallowlistSetting = get_option('oopspam_languageallowlist');
    $languagelist = oopspam_get_isolanguages();
    ?>

        <div>
        <select class="select" data-placeholder="Choose a language..." name="oopspam_languageallowlist[]" multiple="true" style="width:600px;">
        <optgroup label="(de)select all languages">

            <?php
foreach ($languagelist as $key => $value) {
        print "<option value=\"" . esc_attr($key) . "\"";
        if (is_array($languageallowlistSetting) && in_array($key, $languageallowlistSetting)) {
            print " selected=\"selected\" ";
        }
        print ">" . esc_html($value) . "</option>\n";
    }
    echo "</optgroup>";
    echo "                     </select>";

    ?>
        </div>
        <p class="description">
            <?php echo esc_html__('When languages are selected, only messages in these languages will be accepted. Leave empty to accept all languages.', 'oopspam-anti-spam'); ?>
        </p>
        <?php

}


/* Forminator UI settings section starts */

function oopspam_is_forminator_activated_render() {
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_FORMINATOR_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_FORMINATOR_ACTIVATED : (isset($options['oopspam_is_forminator_activated']) && 1 == $options['oopspam_is_forminator_activated']);
    ?>
    <div>
        <label for="forminator_support">
            <input class="oopspam-toggle" type="checkbox" id="forminator_support" 
                   name="oopspamantispam_settings[oopspam_is_forminator_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_forminator_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_forminator_spam_message">
                    <input id="oopspam_forminator_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_forminator_spam_message]" value="<?php if (isset($options['oopspam_forminator_spam_message'])) {
        esc_html_e($options['oopspam_forminator_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Forminator Form entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com).', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_forminator_content_field_render() {
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_forminator_content_field']) ? $options['oopspam_forminator_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="167">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="2,3,4">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_forminator_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Field ID pairs in the table above. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

/* Forminator UI settings section ends */

/* MC4WP UI settings section starts */

function oopspam_is_mc4wp_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_MC4WP_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_MC4WP_ACTIVATED : (isset($options['oopspam_is_mc4wp_activated']) && 1 == $options['oopspam_is_mc4wp_activated']);
    ?>
    <div>
        <label for="mc4wp_support">
            <input class="oopspam-toggle" type="checkbox" id="mc4wp_support" 
                   name="oopspamantispam_settings[oopspam_is_mc4wp_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_mc4wp_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_mc4wp_spam_message">
                    <input id="oopspam_mc4wp_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_mc4wp_spam_message]" value="<?php if (isset($options['oopspam_mc4wp_spam_message'])) {
        esc_html_e($options['oopspam_mc4wp_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam email has been submitted via Mailchimp form. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* MC4WP UI settings section ends */

/* Tribulant Newsletters UI settings section starts */

function oopspam_is_tnl_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_TNL_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_TNL_ACTIVATED : (isset($options['oopspam_is_tnl_activated']) && 1 == $options['oopspam_is_tnl_activated']);
    ?>
    <div>
        <label for="tnl_support">
            <input class="oopspam-toggle" type="checkbox" id="tnl_support" 
                   name="oopspamantispam_settings[oopspam_is_tnl_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_tnl_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_tnl_spam_message">
                    <input id="oopspam_tnl_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_tnl_spam_message]" value="<?php if (isset($options['oopspam_tnl_spam_message'])) {
        esc_html_e($options['oopspam_tnl_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam subscriber signup is blocked in Newsletters by Tribulant.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* Tribulant Newsletters UI settings section ends */

/* MailPoet UI settings section starts */

function oopspam_is_mpoet_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_MPOET_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_MPOET_ACTIVATED : (isset($options['oopspam_is_mpoet_activated']) && 1 == $options['oopspam_is_mpoet_activated']);
    ?>
    <div>
        <label for="mpoet_support">
            <input class="oopspam-toggle" type="checkbox" id="mpoet_support" 
                   name="oopspamantispam_settings[oopspam_is_mpoet_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_mpoet_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_mpoet_spam_message">
                    <input id="oopspam_mpoet_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_mpoet_spam_message]" value="<?php if (isset($options['oopspam_mpoet_spam_message'])) {
        esc_html_e($options['oopspam_mpoet_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam email has been submitted via MailPoet form. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* MailPoet UI settings section ends */

/* Discuz UI settings section starts */

function oopspam_is_wpdis_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WPDIS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WPDIS_ACTIVATED : (isset($options['oopspam_is_wpdis_activated']) && 1 == $options['oopspam_is_wpdis_activated']);
    ?>
    <div>
        <label for="wpdis_support">
            <input class="oopspam-toggle" type="checkbox" id="wpdis_support" 
                   name="oopspamantispam_settings[oopspam_is_wpdis_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_wpdis_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_wpdis_spam_message">
                    <input id="oopspam_wpdis_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_wpdis_spam_message]" value="<?php if (isset($options['oopspam_wpdis_spam_message'])) {
        esc_html_e($options['oopspam_wpdis_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam comment entry has been submitted via WPDiscuz comment system. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* Discuz UI settings section ends */

/* Kadence Block Form UI settings section starts */

function oopspam_is_kb_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_KB_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_KB_ACTIVATED : (isset($options['oopspam_is_kb_activated']) && 1 == $options['oopspam_is_kb_activated']);
    ?>
    <div>
        <label for="kb_support">
            <input class="oopspam-toggle" type="checkbox" id="kb_support" 
                   name="oopspamantispam_settings[oopspam_is_kb_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_kb_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_kb_spam_message">
                    <input id="oopspam_kb_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_kb_spam_message]" value="<?php if (isset($options['oopspam_kb_spam_message'])) {
        esc_html_e($options['oopspam_kb_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Kadence Form entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* Kadence Block Form settings section ends */

/* Ninja Forms UI settings section starts */

function oopspam_is_nj_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_NJ_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_NJ_ACTIVATED : (isset($options['oopspam_is_nj_activated']) && 1 == $options['oopspam_is_nj_activated']);
    ?>
    <div>
        <label for="nf_support">
            <input class="oopspam-toggle" type="checkbox" id="nf_support" 
                   name="oopspamantispam_settings[oopspam_is_nj_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_nj_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_nj_spam_message">
                    <input id="oopspam_nj_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_nj_spam_message]" value="<?php if (isset($options['oopspam_nj_spam_message'])) {
        esc_html_e($options['oopspam_nj_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Ninja Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_nj_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_nj_content_field">
                    <input id="oopspam_nj_content_field" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_nj_content_field]" value="<?php if (isset($options['oopspam_nj_content_field'])) {
        echo esc_html($options['oopspam_nj_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your Ninja Forms. If you have multiple textarea fields, specify the main content/message FIELD KEY here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field keys separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_nj_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_nj_exclude_form">
                    <input id="oopspam_nj_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_nj_exclude_form]" value="<?php if (isset($options['oopspam_nj_exclude_form'])) {
        echo esc_html($options['oopspam_nj_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Ninja Forms UI settings section ends */


/* Piotnet Forms UI settings section starts */

function oopspam_is_pionet_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_PIONET_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_PIONET_ACTIVATED : (isset($options['oopspam_is_pionet_activated']) && 1 == $options['oopspam_is_pionet_activated']);
    ?>
    <div>
        <label for="pionet_support">
            <input class="oopspam-toggle" type="checkbox" id="pionet_support" 
                   name="oopspamantispam_settings[oopspam_is_pionet_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_pionet_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_pionet_spam_message">
                    <input id="oopspam_pionet_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_pionet_spam_message]" value="<?php if (isset($options['oopspam_pionet_spam_message'])) {
        esc_html_e($options['oopspam_pionet_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Pionet Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_pionet_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_pionet_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_pionet_content_field]" value="<?php if (isset($options['oopspam_pionet_content_field'])) {
        echo esc_html($options['oopspam_pionet_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your Pionet Forms. If you have multiple textarea fields, specify the main content/message Field ID here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_pionet_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_pionet_exclude_form">
                    <input type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_pionet_exclude_form]" value="<?php if (isset($options['oopspam_pionet_exclude_form'])) {
        echo esc_html($options['oopspam_pionet_exclude_form']);
    }
    ?>">
                </div>
            <?php
}

/* Piotnet Forms UI settings section ends */

/* Toolset Forms UI settings section starts */

function oopspam_is_ts_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_TS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_TS_ACTIVATED : (isset($options['oopspam_is_ts_activated']) && 1 == $options['oopspam_is_ts_activated']);
    ?>
    <div>
        <label for="ts_support">
            <input class="oopspam-toggle" type="checkbox" id="ts_support" 
                   name="oopspamantispam_settings[oopspam_is_ts_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_ts_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_ts_spam_message">
                    <input id="oopspam_ts_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_ts_spam_message]" value="<?php if (isset($options['oopspam_ts_spam_message'])) {
        esc_html_e($options['oopspam_ts_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Toolset Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* Toolset Forms UI settings section ends */

/* Formidable Forms UI settings section starts */

function oopspam_is_fable_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_FABLE_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_FABLE_ACTIVATED : (isset($options['oopspam_is_fable_activated']) && 1 == $options['oopspam_is_fable_activated']);
    ?>
    <div>
        <label for="fable_support">
            <input class="oopspam-toggle" type="checkbox" id="fable_support" 
                   name="oopspamantispam_settings[oopspam_is_fable_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_fable_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_fable_spam_message">
                    <input id="oopspam_fable_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_fable_spam_message]" value="<?php if (isset($options['oopspam_fable_spam_message'])) {
        esc_html_e($options['oopspam_fable_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Formidable Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_fable_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_fable_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_fable_content_field]" value="<?php if (isset($options['oopspam_fable_content_field'])) {
        echo esc_html($options['oopspam_fable_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your Formidable Forms. If you have multiple textarea fields, specify the main content/message field ID here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_fable_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_fable_exclude_form">
                    <input type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_fable_exclude_form]" value="<?php if (isset($options['oopspam_fable_exclude_form'])) {
        echo esc_html($options['oopspam_fable_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Formidable Forms settings section ends */

/* Gravity Forms UI settings section starts */

function oopspam_is_gf_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_GF_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_GF_ACTIVATED : (isset($options['oopspam_is_gf_activated']) && 1 == $options['oopspam_is_gf_activated']);
    ?>
    <div>
        <label for="gf_support">
            <input class="oopspam-toggle" type="checkbox" id="gf_support" 
                   name="oopspamantispam_settings[oopspam_is_gf_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_gf_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_gf_spam_message">
                    <input id="oopspam_gf_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_gf_spam_message]" value="<?php if (isset($options['oopspam_gf_spam_message'])) {
        esc_html_e($options['oopspam_gf_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Gravity Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_gf_content_field_render() {
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_gf_content_field']) ? $options['oopspam_gf_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="167">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="2,3,4">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_gf_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Field ID pairs in the table above. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_gf_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_gf_exclude_form">
                    <input placeholder="Enter form IDs (e.g 1,5,2 or 5)" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_gf_exclude_form]" value="<?php if (isset($options['oopspam_gf_exclude_form'])) {
        echo esc_html($options['oopspam_gf_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Gravity Forms UI settings section ends */

/* Elementor Forms UI settings section starts */

function oopspam_is_el_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_EL_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_EL_ACTIVATED : (isset($options['oopspam_is_el_activated']) && 1 == $options['oopspam_is_el_activated']);
    ?>
    <div>
        <label for="el_support">
            <input class="oopspam-toggle" type="checkbox" id="el_support" 
                   name="oopspamantispam_settings[oopspam_is_el_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_el_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_el_spam_message">
                    <input id="oopspam_el_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_el_spam_message]" value="<?php if (isset($options['oopspam_el_spam_message'])) {
        esc_html_e($options['oopspam_el_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Elementor Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_el_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_el_content_field']) ? $options['oopspam_el_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form Name:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="167">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="2,3,4">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form Name</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_el_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form Name and Field ID pairs in the table above. If multiple Field IDs are provided for a Form Name, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_el_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_el_exclude_form">
                    <input id="oopspam_el_exclude_form" type="text" placeholder="Enter form names (e.g Sales Form, Contact Us or Sales Form)" class="regular-text" name="oopspamantispam_settings[oopspam_el_exclude_form]" value="<?php if (isset($options['oopspam_el_exclude_form'])) {
        echo esc_html($options['oopspam_el_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Elementor Forms UI settings section ends */

/* Elementor Atomic Forms UI settings section starts */

function oopspam_is_el_atomic_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_EL_ATOMIC_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_EL_ATOMIC_ACTIVATED : (isset($options['oopspam_is_el_atomic_activated']) && 1 == $options['oopspam_is_el_atomic_activated']);
    ?>
    <div>
        <label for="el_atomic_support">
            <input class="oopspam-toggle" type="checkbox" id="el_atomic_support" 
                   name="oopspamantispam_settings[oopspam_is_el_atomic_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_el_atomic_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_el_atomic_content_field']) ? $options['oopspam_el_atomic_content_field'] : '[]';
    $formData = json_decode($formDataJson, true);
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form Name:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="Atomic Contact Form">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="message,email">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form Name</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_el_atomic_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Atomic Form Name and Field ID pairs in the table above. If multiple Field IDs are provided for a Form Name, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_el_atomic_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_el_atomic_exclude_form">
                    <input id="oopspam_el_atomic_exclude_form" type="text" placeholder="Enter Atomic Form names (e.g Sales Form, Contact Us)" class="regular-text" name="oopspamantispam_settings[oopspam_el_atomic_exclude_form]" value="<?php if (isset($options['oopspam_el_atomic_exclude_form'])) {
        echo esc_html($options['oopspam_el_atomic_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Elementor Atomic Forms UI settings section ends */

/* Bricks Forms UI settings section starts */

function oopspam_is_br_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_BR_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_BR_ACTIVATED : (isset($options['oopspam_is_br_activated']) && 1 == $options['oopspam_is_br_activated']);
    ?>
    <div>
        <label for="br_support">
            <input class="oopspam-toggle" type="checkbox" id="br_support" 
                   name="oopspamantispam_settings[oopspam_is_br_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_br_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_br_spam_message">
                  <input id="oopspam_br_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_br_spam_message]" value="<?php if (isset($options['oopspam_br_spam_message'])) {
        esc_html_e($options['oopspam_br_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Bricks Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

function oopspam_br_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_br_content_field">
                  <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_br_content_field]" value="<?php if (isset($options['oopspam_br_content_field'])) {
        echo esc_html($options['oopspam_br_content_field']);
    }
    ?>">
                      <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your Bricks forms. If you have multiple textarea fields, specify the main content/message field ID here.', 'oopspam-anti-spam'); ?></p>
                      <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

function oopspam_br_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_br_exclude_form">
                  <input type="text" placeholder="Enter form name (e.g ibptlm, jrmxxf or ibptlm)" class="regular-text" name="oopspamantispam_settings[oopspam_br_exclude_form]" value="<?php if (isset($options['oopspam_br_exclude_form'])) {
        echo esc_html($options['oopspam_br_exclude_form']);
    }
    ?>">
                      </label>
              </div>
          <?php
}

/* Bricks Forms UI settings section ends */

/* Bricksforge Pro Forms UI settings section starts */

function oopspam_is_bricksforge_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_BRICKSFORGE_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_BRICKSFORGE_ACTIVATED : (isset($options['oopspam_is_bricksforge_activated']) && 1 == $options['oopspam_is_bricksforge_activated']);
    ?>
    <div>
        <label for="bricksforge_support">
            <input class="oopspam-toggle" type="checkbox" id="bricksforge_support"
                   name="oopspamantispam_settings[oopspam_is_bricksforge_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php', 'oopspam-anti-spam'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_bricksforge_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_bricksforge_spam_message">
                  <input id="oopspam_bricksforge_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_bricksforge_spam_message]" value="<?php echo isset($options['oopspam_bricksforge_spam_message']) ? esc_attr($options['oopspam_bricksforge_spam_message']) : ''; ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Bricksforge Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

function oopspam_bricksforge_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_bricksforge_content_field">
                  <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_bricksforge_content_field]" value="<?php echo isset($options['oopspam_bricksforge_content_field']) ? esc_attr($options['oopspam_bricksforge_content_field']) : ''; ?>">
                      <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your Bricksforge forms. If you have multiple textarea fields, specify the main content/message field ID here.', 'oopspam-anti-spam'); ?></p>
                      <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

function oopspam_bricksforge_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_bricksforge_exclude_form">
                  <input type="text" placeholder="Enter form ID (e.g abc123)" class="regular-text" name="oopspamantispam_settings[oopspam_bricksforge_exclude_form]" value="<?php echo isset($options['oopspam_bricksforge_exclude_form']) ? esc_attr($options['oopspam_bricksforge_exclude_form']) : ''; ?>">
                      <p class="description"><?php echo esc_html__('Enter the Bricksforge form element ID(s) separated by commas to skip spam protection.', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* Bricksforge Pro Forms UI settings section ends */

/* eForm Form Builder UI settings section starts */

function oopspam_is_eform_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_EFORM_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_EFORM_ACTIVATED : (isset($options['oopspam_is_eform_activated']) && 1 == $options['oopspam_is_eform_activated']);
    ?>
    <div>
        <label for="eform_support">
            <input class="oopspam-toggle" type="checkbox" id="eform_support"
                   name="oopspamantispam_settings[oopspam_is_eform_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php', 'oopspam-anti-spam'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_eform_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_eform_spam_message">
                  <input id="oopspam_eform_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_eform_spam_message]" value="<?php echo isset($options['oopspam_eform_spam_message']) ? esc_attr($options['oopspam_eform_spam_message']) : ''; ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam eForm entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

function oopspam_eform_content_field_render()
{
    $options      = get_option('oopspamantispam_settings');
    $decoded_data = isset($options['oopspam_eform_content_field']) ? $options['oopspam_eform_content_field'] : array();
    // Settings import / WP-CLI can store the already-decoded array.
    if (is_string($decoded_data)) {
        $decoded_data = json_decode($decoded_data, true);
    }
    if (!is_array($decoded_data)) {
        $decoded_data = array();
    }
    ?>
    <div>
        <label for="formIdInput"><?php echo esc_html__('Form ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="formIdInput" name="formIdInput" placeholder="1">
        <label for="fieldIdInput"><?php echo esc_html__('Field ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="0,1">
        <button type="button" onclick="addData(this)"><?php echo esc_html__('Add Pair', 'oopspam-anti-spam'); ?></button>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Form ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Field ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Action', 'oopspam-anti-spam'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($decoded_data as $entry) : ?>
                    <?php
                    if (!is_array($entry) || !isset($entry['formId'], $entry['fieldId'])) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                        <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                        <td><button type="button" onclick="deleteRow(this)"><?php echo esc_html__('Delete', 'oopspam-anti-spam'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_eform_content_field]" id="formDataInput" value="<?php echo esc_attr(wp_json_encode($decoded_data)); ?>">
        <p class="description"><?php echo esc_html__('By default, oopspam checks every free-text field of your eForm forms. To limit the check to a specific form, add its Form ID and the Field IDs that hold your message.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('A Field ID is the position of the text field in the form, starting at 0 (e.g. 0,1). If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_eform_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_eform_exclude_form">
                  <input type="text" placeholder="Enter form ID(s)" class="regular-text" name="oopspamantispam_settings[oopspam_eform_exclude_form]" value="<?php echo isset($options['oopspam_eform_exclude_form']) ? esc_attr($options['oopspam_eform_exclude_form']) : ''; ?>">
                      <p class="description"><?php echo esc_html__('Enter the eForm form ID(s) separated by commas to skip spam protection.', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* eForm Form Builder UI settings section ends */

/* WP Booking System UI settings section starts */

function oopspam_is_wpbs_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WPBS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WPBS_ACTIVATED : (isset($options['oopspam_is_wpbs_activated']) && 1 == $options['oopspam_is_wpbs_activated']);
    ?>
    <div>
        <label for="wpbs_support">
            <input class="oopspam-toggle" type="checkbox" id="wpbs_support"
                   name="oopspamantispam_settings[oopspam_is_wpbs_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php', 'oopspam-anti-spam'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_wpbs_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_wpbs_spam_message">
            <input id="oopspam_wpbs_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_wpbs_spam_message]" value="<?php echo isset($options['oopspam_wpbs_spam_message']) ? esc_attr($options['oopspam_wpbs_spam_message']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter a short message to display when a spam WP Booking System booking has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_wpbs_content_field_render()
{
    $options      = get_option('oopspamantispam_settings');
    $decoded_data = isset($options['oopspam_wpbs_content_field']) ? $options['oopspam_wpbs_content_field'] : array();
    // Settings import / WP-CLI can store the already-decoded array.
    if (is_string($decoded_data)) {
        $decoded_data = json_decode($decoded_data, true);
    }
    if (!is_array($decoded_data)) {
        $decoded_data = array();
    }
    ?>
    <div>
        <label for="formIdInput"><?php echo esc_html__('Form ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="formIdInput" name="formIdInput" placeholder="1">
        <label for="fieldIdInput"><?php echo esc_html__('Field ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="1,2">
        <button type="button" onclick="addData(this)"><?php echo esc_html__('Add Pair', 'oopspam-anti-spam'); ?></button>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Form ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Field ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Action', 'oopspam-anti-spam'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($decoded_data as $entry) : ?>
                    <?php
                    if (!is_array($entry) || !isset($entry['formId'], $entry['fieldId'])) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                        <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                        <td><button type="button" onclick="deleteRow(this)"><?php echo esc_html__('Delete', 'oopspam-anti-spam'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_wpbs_content_field]" id="formDataInput" value="<?php echo esc_attr(wp_json_encode($decoded_data)); ?>">
        <p class="description"><?php echo esc_html__('By default, oopspam checks the textarea and text fields of your booking forms. To limit the check to a specific form, add its Form ID and the Field IDs that hold your message.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('The Field ID is the number shown next to the field in the form builder. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_wpbs_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_wpbs_exclude_form">
            <input type="text" placeholder="Enter form ID(s)" class="regular-text" name="oopspamantispam_settings[oopspam_wpbs_exclude_form]" value="<?php echo isset($options['oopspam_wpbs_exclude_form']) ? esc_attr($options['oopspam_wpbs_exclude_form']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter the WP Booking System form ID(s) separated by commas to skip spam protection.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* WP Booking System UI settings section ends */

/* Spectra UI settings section starts */

function oopspam_is_spectra_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_SPECTRA_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_SPECTRA_ACTIVATED : (isset($options['oopspam_is_spectra_activated']) && 1 == $options['oopspam_is_spectra_activated']);
    ?>
    <div>
        <label for="spectra_support">
            <input class="oopspam-toggle" type="checkbox" id="spectra_support"
                   name="oopspamantispam_settings[oopspam_is_spectra_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php', 'oopspam-anti-spam'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_spectra_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_spectra_spam_message">
            <input id="oopspam_spectra_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_spectra_spam_message]" value="<?php echo isset($options['oopspam_spectra_spam_message']) ? esc_attr($options['oopspam_spectra_spam_message']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter a short message to display when a spam submission has been blocked. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
            <p class="description"><?php echo esc_html__('Note: the Spectra Forms block always displays its own "failure message" instead, which you can edit in the block settings.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_spectra_content_field_render()
{
    $options      = get_option('oopspamantispam_settings');
    $decoded_data = isset($options['oopspam_spectra_content_field']) ? $options['oopspam_spectra_content_field'] : array();
    // Settings import / WP-CLI can store the already-decoded array.
    if (is_string($decoded_data)) {
        $decoded_data = json_decode($decoded_data, true);
    }
    if (!is_array($decoded_data)) {
        $decoded_data = array();
    }
    ?>
    <div>
        <label for="formIdInput"><?php echo esc_html__('Form ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="formIdInput" name="formIdInput" placeholder="123">
        <label for="fieldIdInput"><?php echo esc_html__('Field ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="Message">
        <button type="button" onclick="addData(this)"><?php echo esc_html__('Add Pair', 'oopspam-anti-spam'); ?></button>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Form ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Field ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Action', 'oopspam-anti-spam'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($decoded_data as $entry) : ?>
                    <?php
                    if (!is_array($entry) || !isset($entry['formId'], $entry['fieldId'])) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                        <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                        <td><button type="button" onclick="deleteRow(this)"><?php echo esc_html__('Delete', 'oopspam-anti-spam'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_spectra_content_field]" id="formDataInput" value="<?php echo esc_attr(wp_json_encode($decoded_data)); ?>">
        <p class="description"><?php echo esc_html__('Applies to the Spectra Forms block. By default, oopspam checks every field of the form. To limit the check to a specific form, add its Form ID and the Field IDs that hold your message.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('Form ID is the ID of the page holding the form, and the Field ID is the field label as shown in the form builder (e.g. Message). If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_spectra_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_spectra_exclude_form">
            <input type="text" placeholder="Enter form ID(s)" class="regular-text" name="oopspamantispam_settings[oopspam_spectra_exclude_form]" value="<?php echo isset($options['oopspam_spectra_exclude_form']) ? esc_attr($options['oopspam_spectra_exclude_form']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter the ID(s) of the page(s) holding the form, separated by commas, to skip spam protection.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* Spectra UI settings section ends */

/* JetFormBuilder UI settings section starts */

function oopspam_is_jfb_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_JFB_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_JFB_ACTIVATED : (isset($options['oopspam_is_jfb_activated']) && 1 == $options['oopspam_is_jfb_activated']);
    ?>
    <div>
        <label for="jfb_support">
            <input class="oopspam-toggle" type="checkbox" id="jfb_support"
                   name="oopspamantispam_settings[oopspam_is_jfb_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php', 'oopspam-anti-spam'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_jfb_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_jfb_spam_message">
            <input id="oopspam_jfb_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_jfb_spam_message]" value="<?php echo isset($options['oopspam_jfb_spam_message']) ? esc_attr($options['oopspam_jfb_spam_message']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter a short message to display when a spam JetFormBuilder submission has been blocked. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_jfb_content_field_render()
{
    $options      = get_option('oopspamantispam_settings');
    $decoded_data = isset($options['oopspam_jfb_content_field']) ? $options['oopspam_jfb_content_field'] : array();
    // Settings import / WP-CLI can store the already-decoded array.
    if (is_string($decoded_data)) {
        $decoded_data = json_decode($decoded_data, true);
    }
    if (!is_array($decoded_data)) {
        $decoded_data = array();
    }
    ?>
    <div>
        <label for="formIdInput"><?php echo esc_html__('Form ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="formIdInput" name="formIdInput" placeholder="123">
        <label for="fieldIdInput"><?php echo esc_html__('Field ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="message">
        <button type="button" onclick="addData(this)"><?php echo esc_html__('Add Pair', 'oopspam-anti-spam'); ?></button>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Form ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Field ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Action', 'oopspam-anti-spam'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($decoded_data as $entry) : ?>
                    <?php
                    if (!is_array($entry) || !isset($entry['formId'], $entry['fieldId'])) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                        <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                        <td><button type="button" onclick="deleteRow(this)"><?php echo esc_html__('Delete', 'oopspam-anti-spam'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_jfb_content_field]" id="formDataInput" value="<?php echo esc_attr(wp_json_encode($decoded_data)); ?>">
        <p class="description"><?php echo esc_html__('By default, oopspam checks every field of the form. To limit the check to a specific form, add its Form ID and the Field IDs that hold your message.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('A Field ID is the field name as set in the JetFormBuilder form, e.g. message. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_jfb_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_jfb_exclude_form">
            <input type="text" placeholder="Enter form ID(s)" class="regular-text" name="oopspamantispam_settings[oopspam_jfb_exclude_form]" value="<?php echo isset($options['oopspam_jfb_exclude_form']) ? esc_attr($options['oopspam_jfb_exclude_form']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter the JetFormBuilder form ID(s) separated by commas to skip spam protection.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* JetFormBuilder UI settings section ends */

/* Meta Box Frontend Submission UI settings section starts */

function oopspam_is_mbfs_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_MBFS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_MBFS_ACTIVATED : (isset($options['oopspam_is_mbfs_activated']) && 1 == $options['oopspam_is_mbfs_activated']);
    ?>
    <div>
        <label for="mbfs_support">
            <input class="oopspam-toggle" type="checkbox" id="mbfs_support"
                   name="oopspamantispam_settings[oopspam_is_mbfs_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php', 'oopspam-anti-spam'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_mbfs_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_mbfs_spam_message">
            <input id="oopspam_mbfs_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_mbfs_spam_message]" value="<?php echo isset($options['oopspam_mbfs_spam_message']) ? esc_attr($options['oopspam_mbfs_spam_message']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Message shown in place of the form when a spam Meta Box Frontend Submission entry is blocked. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_mbfs_content_field_render()
{
    $options      = get_option('oopspamantispam_settings');
    $decoded_data = isset($options['oopspam_mbfs_content_field']) ? $options['oopspam_mbfs_content_field'] : array();
    // Settings import / WP-CLI can store the already-decoded array.
    if (is_string($decoded_data)) {
        $decoded_data = json_decode($decoded_data, true);
    }
    if (!is_array($decoded_data)) {
        $decoded_data = array();
    }
    ?>
    <div>
        <label for="formIdInput"><?php echo esc_html__('Form ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="formIdInput" name="formIdInput" placeholder="metabox-form">
        <label for="fieldIdInput"><?php echo esc_html__('Field ID:', 'oopspam-anti-spam'); ?></label>
        <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="message">
        <button type="button" onclick="addData(this)"><?php echo esc_html__('Add Pair', 'oopspam-anti-spam'); ?></button>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Form ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Field ID', 'oopspam-anti-spam'); ?></th>
                    <th><?php echo esc_html__('Action', 'oopspam-anti-spam'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($decoded_data as $entry) : ?>
                    <?php
                    if (!is_array($entry) || !isset($entry['formId'], $entry['fieldId'])) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                        <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                        <td><button type="button" onclick="deleteRow(this)"><?php echo esc_html__('Delete', 'oopspam-anti-spam'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_mbfs_content_field]" id="formDataInput" value="<?php echo esc_attr(wp_json_encode($decoded_data)); ?>">
        <p class="description"><?php echo esc_html__('By default, oopspam checks every text field of the form. To limit the check to a specific form, add its Form ID and the Field IDs that hold your message.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('A Form ID is the meta box ID used in the shortcode, e.g. metabox-form. A Field ID is the field ID in Meta Box Builder, e.g. message. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_mbfs_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_mbfs_exclude_form">
            <input type="text" placeholder="Enter form ID(s)" class="regular-text" name="oopspamantispam_settings[oopspam_mbfs_exclude_form]" value="<?php echo isset($options['oopspam_mbfs_exclude_form']) ? esc_attr($options['oopspam_mbfs_exclude_form']) : ''; ?>">
            <p class="description"><?php echo esc_html__('Enter the Meta Box meta box ID(s) separated by commas to skip spam protection.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* Meta Box Frontend Submission UI settings section ends */

/* HappyForms UI settings section starts */

function oopspam_is_happyforms_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_HAPPYFORMS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_HAPPYFORMS_ACTIVATED : (isset($options['oopspam_is_happyforms_activated']) && 1 == $options['oopspam_is_happyforms_activated']);
    ?>
    <div>
        <label for="happyforms_support">
            <input class="oopspam-toggle" type="checkbox" id="happyforms_support" 
                   name="oopspamantispam_settings[oopspam_is_happyforms_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_happyforms_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
       <div>
               <label for="oopspam_happyforms_exclude_form">
               <input id="oopspam_happyforms_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_happyforms_exclude_form]" value="<?php if (isset($options['oopspam_happyforms_exclude_form'])) {
        echo esc_html($options['oopspam_happyforms_exclude_form']);
    }
    ?>">
                   </label>
           </div>
       <?php
}

function oopspam_happyforms_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_happyforms_spam_message">
                  <input id="oopspam_happyforms_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_happyforms_spam_message]" value="<?php if (isset($options['oopspam_happyforms_spam_message'])) {
        esc_html_e($options['oopspam_happyforms_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam HappyForms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* HappyForms UI settings section ends */

/* WS Form UI settings section starts */

function oopspam_is_ws_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WS_ACTIVATED : (isset($options['oopspam_is_ws_activated']) && 1 == $options['oopspam_is_ws_activated']);
    ?>
    <div>
        <label for="ws_support">
            <input class="oopspam-toggle" type="checkbox" id="ws_support" 
                   name="oopspamantispam_settings[oopspam_is_ws_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_ws_content_field_render() {
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_ws_content_field']) ? $options['oopspam_ws_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="167">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="2,3,4">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_ws_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Field ID pairs in the table above. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_ws_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
       <div>
               <label for="oopspam_ws_exclude_form">
               <input id="oopspam_ws_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_ws_exclude_form]" value="<?php if (isset($options['oopspam_ws_exclude_form'])) {
        echo esc_html($options['oopspam_ws_exclude_form']);
    }
    ?>">
                   </label>
           </div>
       <?php
}

function oopspam_ws_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_ws_spam_message">
                  <input id="oopspam_ws_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_ws_spam_message]" value="<?php if (isset($options['oopspam_ws_spam_message'])) {
        esc_html_e($options['oopspam_ws_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam WS Form entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* WS Form UI settings section ends */

/* SureForms UI settings section starts */

function oopspam_is_sure_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_SURE_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_SURE_ACTIVATED : (isset($options['oopspam_is_sure_activated']) && 1 == $options['oopspam_is_sure_activated']);
    ?>
    <div>
        <label for="sure_support">
            <input class="oopspam-toggle" type="checkbox" id="sure_support" 
                   name="oopspamantispam_settings[oopspam_is_sure_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_sure_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_sure_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_sure_content_field]" value="<?php if (isset($options['oopspam_sure_content_field'])) {
        echo esc_html($options['oopspam_sure_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your SureForms. If you have multiple textarea fields, specify the main content/message field ID here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_sure_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
       <div>
               <label for="oopspam_sure_exclude_form">
               <input id="oopspam_sure_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_sure_exclude_form]" value="<?php if (isset($options['oopspam_sure_exclude_form'])) {
        echo esc_html($options['oopspam_sure_exclude_form']);
    }
    ?>">
                   </label>
           </div>
       <?php
}

function oopspam_sure_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_sure_spam_message">
                  <input id="oopspam_sure_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_sure_spam_message]" value="<?php if (isset($options['oopspam_sure_spam_message'])) {
        esc_html_e($options['oopspam_sure_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam SureForms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* SureForms UI settings section ends */

/* Super Forms UI settings section starts */

function oopspam_is_superforms_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_SUPERFORMS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_SUPERFORMS_ACTIVATED : (isset($options['oopspam_is_superforms_activated']) && 1 == $options['oopspam_is_superforms_activated']);
    ?>
    <div>
        <label for="superforms_support">
            <input class="oopspam-toggle" type="checkbox" id="superforms_support" 
                   name="oopspamantispam_settings[oopspam_is_superforms_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_superforms_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_superforms_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_superforms_content_field]" value="<?php if (isset($options['oopspam_superforms_content_field'])) {
        echo esc_html($options['oopspam_superforms_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea/content field in your Super Forms. If you have multiple such fields, specify the main content/message field name here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field names separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_superforms_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
       <div>
               <label for="oopspam_superforms_exclude_form">
               <input id="oopspam_superforms_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_superforms_exclude_form]" value="<?php if (isset($options['oopspam_superforms_exclude_form'])) {
        echo esc_html($options['oopspam_superforms_exclude_form']);
    }
    ?>">
                   </label>
           </div>
       <?php
}

function oopspam_superforms_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_superforms_spam_message">
                  <input id="oopspam_superforms_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_superforms_spam_message]" value="<?php if (isset($options['oopspam_superforms_spam_message'])) {
        esc_html_e($options['oopspam_superforms_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Super Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* Super Forms UI settings section ends */

/* QuForm UI settings section starts */

function oopspam_is_quform_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_QUFORM_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_QUFORM_ACTIVATED : (isset($options['oopspam_is_quform_activated']) && 1 == $options['oopspam_is_quform_activated']);
    ?>
    <div>
        <label for="quform_support">
            <input class="oopspam-toggle" type="checkbox" id="quform_support" 
                   name="oopspamantispam_settings[oopspam_is_quform_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_quform_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_quform_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_quform_content_field]" value="<?php if (isset($options['oopspam_quform_content_field'])) {
        echo esc_html($options['oopspam_quform_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your QuForms. If you have multiple textarea fields, specify the main content/message Unique ID here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_quform_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
       <div>
               <label for="oopspam_quform_exclude_form">
               <input id="oopspam_quform_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_quform_exclude_form]" value="<?php if (isset($options['oopspam_quform_exclude_form'])) {
        echo esc_html($options['oopspam_quform_exclude_form']);
    }
    ?>">
                   </label>
           </div>
       <?php
}

function oopspam_quform_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_quform_spam_message">
                  <input id="oopspam_quform_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_quform_spam_message]" value="<?php if (isset($options['oopspam_quform_spam_message'])) {
        esc_html_e($options['oopspam_quform_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam QuForms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* QuForm UI settings section ends */

/* SureCart UI settings section starts */

function oopspam_is_surecart_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_SURECART_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_SURECART_ACTIVATED : (isset($options['oopspam_is_surecart_activated']) && 1 == $options['oopspam_is_surecart_activated']);
    ?>
    <div>
        <label for="surecart_support">
            <input class="oopspam-toggle" type="checkbox" id="surecart_support" 
                   name="oopspamantispam_settings[oopspam_is_surecart_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}


function oopspam_surecart_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_surecart_spam_message">
                  <input id="oopspam_surecart_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_surecart_spam_message]" value="<?php if (isset($options['oopspam_surecart_spam_message'])) {
        esc_html_e($options['oopspam_surecart_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam SureCart order has been submitted. (e.g Our spam detection classified your order as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* SureCart UI settings section ends */

/* FluentCart UI settings section starts */

function oopspam_is_fluentcart_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_FLUENTCART_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_FLUENTCART_ACTIVATED : (isset($options['oopspam_is_fluentcart_activated']) && 1 == $options['oopspam_is_fluentcart_activated']);
    ?>
    <div>
        <label for="fluentcart_support">
            <input class="oopspam-toggle" type="checkbox" id="fluentcart_support" 
                   name="oopspamantispam_settings[oopspam_is_fluentcart_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}


function oopspam_fluentcart_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_fluentcart_spam_message">
                  <input id="oopspam_fluentcart_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_fluentcart_spam_message]" value="<?php if (isset($options['oopspam_fluentcart_spam_message'])) {
        esc_html_e($options['oopspam_fluentcart_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam FluentCart order has been submitted. (e.g Our spam detection classified your order as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}

/* FluentCart UI settings section ends */

/* WPForms  settings section starts */

function oopspam_is_wpf_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WPF_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WPF_ACTIVATED : (isset($options['oopspam_is_wpf_activated']) && 1 == $options['oopspam_is_wpf_activated']);
    ?>
    <div>
        <label for="wpf_support">
            <input class="oopspam-toggle" type="checkbox" id="wpf_support" 
                   name="oopspamantispam_settings[oopspam_is_wpf_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_wpf_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
          <div>
                  <label for="oopspam_wpf_spam_message">
                  <input id="oopspam_wpf_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_wpf_spam_message]" value="<?php if (isset($options['oopspam_wpf_spam_message'])) {
        esc_html_e($options['oopspam_wpf_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                      <p class="description"><?php echo esc_html__('Enter a short message to display when a spam WPForms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                      </label>
              </div>
          <?php
}


function oopspam_wpf_content_field_render() {
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_wpf_content_field']) ? $options['oopspam_wpf_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="167">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="2,3,4">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_wpf_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Field ID pairs in the table above. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_wpf_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_wpf_exclude_form">
                    <input placeholder="Enter form IDs (e.g 1,5,2 or 5)" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_wpf_exclude_form]" value="<?php if (isset($options['oopspam_wpf_exclude_form'])) {
        echo esc_html($options['oopspam_wpf_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* WPForms settings section ends */

/* Fluent Forms settings section starts */

function oopspam_is_ff_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_FF_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_FF_ACTIVATED : (isset($options['oopspam_is_ff_activated']) && 1 == $options['oopspam_is_ff_activated']);
    ?>
    <div>
        <label for="ff_support">
            <input class="oopspam-toggle" type="checkbox" id="ff_support" 
                   name="oopspamantispam_settings[oopspam_is_ff_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_ff_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_ff_spam_message">
                    <input id="oopspam_ff_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_ff_spam_message]" value="<?php if (isset($options['oopspam_ff_spam_message'])) {
        esc_html_e($options['oopspam_ff_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Fluent Forms entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}


function oopspam_ff_content_field_render() {
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_ff_content_field']) ? $options['oopspam_ff_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="167">
            <label for="fieldIdInput">Name Attribute:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="2,3,4">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Name Attribute</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_ff_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Name Attribute pairs in the table above. If multiple Field Names are provided for a Name Attribute, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}



function oopspam_ff_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_ff_exclude_form">
                    <input id="oopspam_ff_exclude_form" placeholder="Enter form IDs (e.g 1,5,2 or 5)" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_ff_exclude_form]" value="<?php if (isset($options['oopspam_ff_exclude_form'])) {
        echo esc_html($options['oopspam_ff_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Fluent Forms settings section ends */

/* Breakdance Forms settings section starts */

function oopspam_is_bd_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_BD_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_BD_ACTIVATED : (isset($options['oopspam_is_bd_activated']) && 1 == $options['oopspam_is_bd_activated']);
    ?>
    <div>
        <label for="bd_support">
            <input class="oopspam-toggle" type="checkbox" id="bd_support" 
                   name="oopspamantispam_settings[oopspam_is_bd_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_bd_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_bd_spam_message">
                    <input id="oopspam_bd_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_bd_spam_message]" value="<?php if (isset($options['oopspam_bd_spam_message'])) {
        esc_html_e($options['oopspam_bd_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Breakdance Forms entry has been submitted. The message will only be displayed to an admin.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_bd_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_bd_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_bd_content_field]" value="<?php if (isset($options['oopspam_bd_content_field'])) {
        echo esc_html($options['oopspam_bd_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field in your Breakdance Forms. If you have multiple textarea fields, specify the main content/message field ID here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field ids separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_bd_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_bd_exclude_form">
                    <input type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_bd_exclude_form]" value="<?php if (isset($options['oopspam_bd_exclude_form'])) {
        echo esc_html($options['oopspam_bd_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* Breakdance Forms settings section ends */

/* Beaver Builder Forms settings section starts */

function oopspam_is_bb_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_BB_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_BB_ACTIVATED : (isset($options['oopspam_is_bb_activated']) && 1 == $options['oopspam_is_bb_activated']);
    ?>
    <div>
        <label for="bb_support">
            <input class="oopspam-toggle" type="checkbox" id="bb_support" 
                   name="oopspamantispam_settings[oopspam_is_bb_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

/* Beaver Builder Forms settings section ends */

/* Contact Form 7 settings section starts */

function oopspam_is_cf7_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_CF7_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_CF7_ACTIVATED : (isset($options['oopspam_is_cf7_activated']) && 1 == $options['oopspam_is_cf7_activated']);
    ?>
    <div>
        <label for="cf7_support">
            <input class="oopspam-toggle" type="checkbox" id="cf7_support" 
                   name="oopspamantispam_settings[oopspam_is_cf7_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_cf7_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_cf7_spam_message">
                    <input id="oopspam_cf7_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_cf7_spam_message]" value="<?php if (isset($options['oopspam_cf7_spam_message'])) {
        esc_html_e($options['oopspam_cf7_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Contact Form 7 entry has been submitted. (e.g Our spam detection classified your donation as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_cf7_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_is_cf7_content_field">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_is_cf7_content_field]" value="<?php if (isset($options['oopspam_is_cf7_content_field'])) {
        echo esc_html($options['oopspam_is_cf7_content_field']);
    }
    ?>">
                        <p class="description"><?php echo esc_html__('By default, oopspam looks for a textarea field with "your_message" name in your CF7 form. If you have multiple textarea fields, specify the main content/message field name here.', 'oopspam-anti-spam'); ?></p>
                        <p class="description"><?php echo esc_html__('Have multiple forms? Enter the message field names separated by commas.', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}


/* Contact Form 7 settings section ends */

/* GiveWP settings section starts */

function oopspam_is_give_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_GIVE_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_GIVE_ACTIVATED : (isset($options['oopspam_is_give_activated']) && 1 == $options['oopspam_is_give_activated']);
    ?>
    <div>
        <label for="give_support">
            <input class="oopspam-toggle" type="checkbox" id="give_support" 
                   name="oopspamantispam_settings[oopspam_is_give_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_give_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_give_spam_message">
                    <input id="oopspam_give_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_give_spam_message]" value="<?php if (isset($options['oopspam_give_spam_message'])) {
        esc_html_e($options['oopspam_give_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam GiveWP Forms entry has been submitted. (e.g Our spam detection classified your donation as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* GiveWP settings section ends */

/* WooCommerce settings section starts */

function oopspam_is_woo_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WOO_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WOO_ACTIVATED : (isset($options['oopspam_is_woo_activated']) && 1 == $options['oopspam_is_woo_activated']);
    ?>
    <div>
        <label for="woo_support">
            <input class="oopspam-toggle" type="checkbox" id="woo_support" 
                   name="oopspamantispam_settings[oopspam_is_woo_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_woo_payment_methods_render() {
    $options = get_option('oopspamantispam_settings');
    $payment_methods = isset($options['oopspam_woo_payment_methods']) ? $options['oopspam_woo_payment_methods'] : '';
    ?>
    <details>
        <summary><?php echo esc_html__('Specify payment methods', 'oopspam-anti-spam'); ?></summary>
        <div style="margin-top: 10px;">
            <textarea name="oopspamantispam_settings[oopspam_woo_payment_methods]" 
                    placeholder="paypal&#10;stripe&#10;credit"  
                    rows="5" 
                    cols="50" 
                    class="large-text code"><?php echo esc_textarea($payment_methods); ?></textarea>
            <p class="description">
                <?php echo esc_html__('One payment method per line. Origin check will only apply to orders using these payment methods. Leave empty to check all methods.', 'oopspam-anti-spam'); ?>
            </p>
        </div>
    </details>
    <?php
}

function sanitize_oopspam_settings($input) {
    if (isset($input['oopspam_woo_payment_methods'])) {
        // Sanitize textarea - remove any HTML tags and preserve line breaks
        $input['oopspam_woo_payment_methods'] = sanitize_textarea_field($input['oopspam_woo_payment_methods']);
    }
    return $input;
}

function oopspam_woo_check_origin_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
                <div>
                    <label for="woo_order_origin">
                    <input class="oopspam-toggle" type="checkbox" id="woo_order_origin" name="oopspamantispam_settings[oopspam_woo_check_origin]" value="1" <?php if (isset($options['oopspam_woo_check_origin']) && 1 == $options['oopspam_woo_check_origin']) {
        echo 'checked="checked"';
    }
    ?>/>
                     <p class="description"><?php echo esc_html__('Enable this setting if all your legitimate orders have a proper origin that is not "Unknown." The "Order Attribution" feature must be enabled in WooCommerce (Settings → Advanced → Features).', 'oopspam-anti-spam'); ?></p>
                     <p class="description"><?php echo esc_html__('Avoid using this feature if you place orders via the API.', 'oopspam-anti-spam'); ?></p>
                    </label>
                </div>
            <?php
}

function oopspam_woo_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_woo_spam_message">
                    <input type="text" class="regular-text" name="oopspamantispam_settings[oopspam_woo_spam_message]" value="<?php if (isset($options['oopspam_woo_spam_message'])) {
        esc_html_e($options['oopspam_woo_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam order has been submitted in your WooCommerce store. (e.g Our spam detection classified your order as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_woo_check_honeypot_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_honeypot">
            <input class="oopspam-toggle" type="checkbox" id="woo_honeypot" 
                   name="oopspamantispam_settings[oopspam_woo_check_honeypot]" 
                   value="1" <?php checked(isset($options['oopspam_woo_check_honeypot']) && $options['oopspam_woo_check_honeypot'] == 1); ?>/>
        </label>
    </div>
    <?php
}

function oopspam_woo_disable_rest_checkout_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_disable_rest_checkout">
            <input class="oopspam-toggle" type="checkbox" id="woo_disable_rest_checkout" 
                   name="oopspamantispam_settings[oopspam_woo_disable_rest_checkout]" 
                   value="1" <?php checked(isset($options['oopspam_woo_disable_rest_checkout']) && $options['oopspam_woo_disable_rest_checkout'] == 1); ?>/>
        </label>
    </div>
    <?php
}

function oopspam_woo_min_session_pages_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_min_session_pages">
            <input type="number" min="0" id="woo_min_session_pages" 
                   name="oopspamantispam_settings[oopspam_woo_min_session_pages]" 
                   value="<?php echo isset($options['oopspam_woo_min_session_pages']) && $options['oopspam_woo_min_session_pages'] !== '' ? esc_attr($options['oopspam_woo_min_session_pages']) : ''; ?>" 
                   placeholder="0"/>
            <p class="description"><?php echo esc_html__('Set the minimum number of unique pages a customer must view before placing an order. Leave empty or set to 0 to disable this check. This helps prevent automated bots that don\'t browse your site before checkout.', 'oopspam-anti-spam'); ?></p>
            <p class="description"><?php echo esc_html__('Note: Requires WooCommerce Order Attribution to be enabled.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_require_device_type_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_require_device_type">
            <input class="oopspam-toggle" type="checkbox" id="woo_require_device_type" 
                   name="oopspamantispam_settings[oopspam_woo_require_device_type]" 
                   value="1" <?php checked(isset($options['oopspam_woo_require_device_type']) && $options['oopspam_woo_require_device_type'] == 1); ?>/>
            <p class="description"><?php echo esc_html__('Block orders that don\'t have a valid device type. This helps prevent orders from bots that don\'t properly identify their device.', 'oopspam-anti-spam'); ?></p>
            <p class="description"><?php echo esc_html__('Note: Requires WooCommerce Order Attribution to be enabled.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_block_order_total_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_block_order_total">
            <textarea id="woo_block_order_total" 
                      name="oopspamantispam_settings[oopspam_woo_block_order_total]" 
                      rows="5" 
                      cols="30" 
                      placeholder="5.95&#10;19.99&#10;29.95"><?php echo isset($options['oopspam_woo_block_order_total']) && $options['oopspam_woo_block_order_total'] !== '' ? esc_textarea($options['oopspam_woo_block_order_total']) : ''; ?></textarea>
            <p class="description"><?php echo esc_html__('Enter amounts (one per line) to automatically block orders with those exact totals. Leave empty to disable this check.', 'oopspam-anti-spam'); ?></p>
            <p class="description"><?php echo esc_html__('Example: Enter multiple amounts like 5.95, 19.99, 29.95 each on a separate line.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_block_billing_address_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_block_billing_address">
            <textarea id="woo_block_billing_address" 
                      name="oopspamantispam_settings[oopspam_woo_block_billing_address]" 
                      rows="5" 
                      cols="30" 
                      placeholder="123 Fake Street&#10;456 Spam Avenue, Suite 100&#10;PO Box 999"><?php echo isset($options['oopspam_woo_block_billing_address']) && $options['oopspam_woo_block_billing_address'] !== '' ? esc_textarea($options['oopspam_woo_block_billing_address']) : ''; ?></textarea>
            <p class="description"><?php echo esc_html__('Enter billing addresses to block (one per line). Orders with a billing address containing any of these values will be blocked. Matching is case-insensitive.', 'oopspam-anti-spam'); ?></p>
            <p class="description"><?php echo esc_html__('Example: Enter "123 Fake Street" to block any order whose billing address contains that text.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_max_failed_payments_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_max_failed_payments">
            <input type="number" min="0" step="1" id="woo_max_failed_payments" 
                   name="oopspamantispam_settings[oopspam_woo_max_failed_payments]" 
                   value="<?php echo isset($options['oopspam_woo_max_failed_payments']) && $options['oopspam_woo_max_failed_payments'] !== '' ? esc_attr($options['oopspam_woo_max_failed_payments']) : ''; ?>" 
                   placeholder="0"/>
            <p class="description"><?php echo esc_html__('Set the maximum number of failed payment attempts allowed per IP before blocking checkout. Leave empty or set to 0 to disable. Recommended: 3-5.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_failed_payments_window_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_failed_payments_window">
            <input type="number" min="1" step="1" id="woo_failed_payments_window" 
                   name="oopspamantispam_settings[oopspam_woo_failed_payments_window]" 
                   value="<?php echo isset($options['oopspam_woo_failed_payments_window']) && $options['oopspam_woo_failed_payments_window'] !== '' ? esc_attr($options['oopspam_woo_failed_payments_window']) : ''; ?>" 
                   placeholder="24"/>
            <p class="description"><?php echo esc_html__('Time window in hours to count failed payment attempts. Default: 24 hours.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_same_amount_threshold_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_same_amount_threshold">
            <input type="number" min="0" step="1" id="woo_same_amount_threshold" 
                   name="oopspamantispam_settings[oopspam_woo_same_amount_threshold]" 
                   value="<?php echo isset($options['oopspam_woo_same_amount_threshold']) && $options['oopspam_woo_same_amount_threshold'] !== '' ? esc_attr($options['oopspam_woo_same_amount_threshold']) : ''; ?>" 
                   placeholder="0"/>
            <p class="description"><?php echo esc_html__('Block orders when this many orders with the same total amount have been placed within the time window. Helps detect coordinated fraud. Leave empty or set to 0 to disable. Recommended: 3-5.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_woo_same_amount_window_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="woo_same_amount_window">
            <input type="number" min="1" step="1" id="woo_same_amount_window" 
                   name="oopspamantispam_settings[oopspam_woo_same_amount_window]" 
                   value="<?php echo isset($options['oopspam_woo_same_amount_window']) && $options['oopspam_woo_same_amount_window'] !== '' ? esc_attr($options['oopspam_woo_same_amount_window']) : ''; ?>" 
                   placeholder="1"/>
            <p class="description"><?php echo esc_html__('Time window in hours for checking duplicate order amounts. Default: 1 hour.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* WooCommerce settings section ends */

/* WordPress default forms settings section starts */

function oopspam_is_wpregister_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WPREGISTER_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WPREGISTER_ACTIVATED : (isset($options['oopspam_is_wpregister_activated']) && 1 == $options['oopspam_is_wpregister_activated']);
    ?>
    <div>
        <label for="wpregister_support">
            <input class="oopspam-toggle" type="checkbox" id="wpregister_support" 
                   name="oopspamantispam_settings[oopspam_is_wpregister_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_is_wplogin_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_WPLOGIN_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_WPLOGIN_ACTIVATED : (isset($options['oopspam_is_wplogin_activated']) && 1 == $options['oopspam_is_wplogin_activated']);
    ?>
    <div>
        <label for="wplogin_support">
            <input class="oopspam-toggle" type="checkbox" id="wplogin_support"
                   name="oopspamantispam_settings[oopspam_is_wplogin_activated]"
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?>
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
        </label>
        <p class="description"><?php echo esc_html__('Optional. Enable spam protection on the default WordPress login form. Note: you may be locked out if you log in from a new location, VPN, mobile network, or proxy whose IP address is blocked or has a poor reputation.', 'oopspam-anti-spam'); ?></p>
        <?php if ($is_constant): ?>
            <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function oopspam_wpregister_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_wpregister_spam_message">
                    <input id="oopspam_wpregister_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_wpregister_spam_message]" value="<?php if (isset($options['oopspam_wpregister_spam_message'])) {
        esc_html_e($options['oopspam_wpregister_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam WordPress login, registration, or lost-password request is blocked. (e.g Our spam detection classified your request as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* WordPress default forms settings section ends */

/* BuddyPress settings section starts */

function oopspam_is_buddypress_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_BUDDYPRESS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_BUDDYPRESS_ACTIVATED : (isset($options['oopspam_is_buddypress_activated']) && 1 == $options['oopspam_is_buddypress_activated']);
    ?>
    <div>
        <label for="buddypress_support">
            <input class="oopspam-toggle" type="checkbox" id="buddypress_support" 
                   name="oopspamantispam_settings[oopspam_is_buddypress_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_buddypress_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_buddypress_spam_message">
                    <input id="oopspam_buddypress_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_buddypress_spam_message]" value="<?php if (isset($options['oopspam_buddypress_spam_message'])) {
        esc_html_e($options['oopspam_buddypress_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam BuddyPress registration has been submitted. (e.g Our spam detection classified your registration as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* BuddyPress settings section ends */

/* Ultimate Member settings starts */

function oopspam_is_umember_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_UMEMBER_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_UMEMBER_ACTIVATED : (isset($options['oopspam_is_umember_activated']) && 1 == $options['oopspam_is_umember_activated']);
    ?>
    <div>
        <label for="umember_support">
            <input class="oopspam-toggle" type="checkbox" id="umember_support" 
                   name="oopspamantispam_settings[oopspam_is_umember_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_umember_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_umember_spam_message">
                    <input id="oopspam_umember_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_umember_spam_message]" value="<?php if (isset($options['oopspam_umember_spam_message'])) {
        esc_html_e($options['oopspam_umember_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Ultimate Member Form entry has been submitted. (e.g Our spam detection classified your registration as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* Ultimate Member settings section ends */

/* Pro Membership Pro settings starts */

function oopspam_is_pmp_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_PMP_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_PMP_ACTIVATED : (isset($options['oopspam_is_pmp_activated']) && 1 == $options['oopspam_is_pmp_activated']);
    ?>
    <div>
        <label for="pmp_support">
            <input class="oopspam-toggle" type="checkbox" id="pmp_support" 
                   name="oopspamantispam_settings[oopspam_is_pmp_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_pmp_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_pmp_spam_message">
                    <input id="oopspam_pmp_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_pmp_spam_message]" value="<?php if (isset($options['oopspam_pmp_spam_message'])) {
        esc_html_e($options['oopspam_pmp_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Pro Membership Pro checkout from entry has been submitted. (e.g Our spam detection classified your registration as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

/* Pro Membership Pro settings section ends */


/* MemberPress settings starts */

function oopspam_is_mpress_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_MPRESS_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_MPRESS_ACTIVATED : (isset($options['oopspam_is_mpress_activated']) && 1 == $options['oopspam_is_mpress_activated']);
    ?>
    <div>
        <label for="mpress_support">
            <input class="oopspam-toggle" type="checkbox" id="mpress_support" 
                   name="oopspamantispam_settings[oopspam_is_mpress_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_mpress_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_mpress_spam_message">
                    <input id="oopspam_mpress_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_mpress_spam_message]" value="<?php if (isset($options['oopspam_mpress_spam_message'])) {
        esc_html_e($options['oopspam_mpress_spam_message'], "oopspam-anti-spam");
    }
    ?>">
                        <p class="description"><?php echo esc_html__('Enter a short message to display when a spam MemberPress Membership form entry has been submitted. (e.g Our spam detection classified your registration as spam. Please contact via name@example.com)', 'oopspam-anti-spam'); ?></p>
                        </label>
                </div>
            <?php
}

function oopspam_mpress_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
            <div>
                    <label for="oopspam_mpress_exclude_form">
                    <input id="oopspam_mpress_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_mpress_exclude_form]" value="<?php if (isset($options['oopspam_mpress_exclude_form'])) {
        echo esc_html($options['oopspam_mpress_exclude_form']);
    }
    ?>">
                        </label>
                </div>
            <?php
}

/* MemberPress settings section ends */

/* Avada Forms UI settings section starts */

function oopspam_is_avada_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_AVADA_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_AVADA_ACTIVATED : (isset($options['oopspam_is_avada_activated']) && 1 == $options['oopspam_is_avada_activated']);
    ?>
    <div>
        <label for="avada_support">
            <input class="oopspam-toggle" type="checkbox" id="avada_support" 
                   name="oopspamantispam_settings[oopspam_is_avada_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_avada_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_avada_spam_message">
            <input id="oopspam_avada_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_avada_spam_message]" value="<?php if (isset($options['oopspam_avada_spam_message'])) {
        esc_html_e($options['oopspam_avada_spam_message'], "oopspam-anti-spam");
    } ?>">
            <p class="description"><?php echo esc_html__('Not supported yet. Enter a short message to display when a spam Avada Form entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com).', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_avada_content_field_render() {
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_avada_content_field']) ? $options['oopspam_avada_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="1">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="message">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_avada_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Field ID pairs in the table above. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_avada_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_avada_exclude_form">
            <input id="oopspam_avada_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_avada_exclude_form]" value="<?php if (isset($options['oopspam_avada_exclude_form'])) {
        echo esc_html($options['oopspam_avada_exclude_form']);
    } ?>">
            <p class="description"><?php echo esc_html__('Exclude forms from spam protection by entering form IDs separated by commas.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* Avada Forms UI settings section ends */

/* Metform UI settings section starts */

function oopspam_is_metform_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_METFORM_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_METFORM_ACTIVATED : (isset($options['oopspam_is_metform_activated']) && 1 == $options['oopspam_is_metform_activated']);
    ?>
    <div>
        <label for="metform_support">
            <input class="oopspam-toggle" type="checkbox" id="metform_support" 
                   name="oopspamantispam_settings[oopspam_is_metform_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_metform_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_metform_spam_message">
            <input id="oopspam_metform_spam_message" type="text" class="regular-text" name="oopspamantispam_settings[oopspam_metform_spam_message]" value="<?php if (isset($options['oopspam_metform_spam_message'])) {
        esc_html_e($options['oopspam_metform_spam_message'], "oopspam-anti-spam");
    } ?>">
            <p class="description"><?php echo esc_html__('Enter a short message to display when a spam Metform entry has been submitted. (e.g Our spam detection classified your submission as spam. Please contact via name@example.com).', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_metform_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_metform_content_field']) ? $options['oopspam_metform_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Form ID:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="1">
            <label for="fieldIdInput">Field ID:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="message">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Form ID</th>
                    <th>Field ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $key => $entry) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($entry['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($entry['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_metform_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Form ID and Field ID pairs in the table above. If multiple Field IDs are provided for a Form ID, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

function oopspam_metform_exclude_form_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <div>
        <label for="oopspam_metform_exclude_form">
            <input id="oopspam_metform_exclude_form" type="text" placeholder="Enter form IDs (e.g 1,5,2 or 5)" class="regular-text" name="oopspamantispam_settings[oopspam_metform_exclude_form]" value="<?php if (isset($options['oopspam_metform_exclude_form'])) {
        echo esc_html($options['oopspam_metform_exclude_form']);
    } ?>">
            <p class="description"><?php echo esc_html__('Exclude forms from spam protection by entering form IDs separated by commas.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

/* Metform UI settings section ends */

/* ACF UI settings section starts */

function oopspam_is_acf_activated_render()
{
    $options = get_option('oopspamantispam_settings');
    $is_constant = defined('OOPSPAM_IS_ACF_ACTIVATED');
    $is_activated = $is_constant ? OOPSPAM_IS_ACF_ACTIVATED : (isset($options['oopspam_is_acf_activated']) && 1 == $options['oopspam_is_acf_activated']);
    ?>
    <div>
        <label for="acf_support">
            <input class="oopspam-toggle" type="checkbox" id="acf_support" 
                   name="oopspamantispam_settings[oopspam_is_acf_activated]" 
                   value="1" <?php echo $is_activated ? esc_attr('checked="checked"') : ''; ?> 
                   <?php echo $is_constant ? esc_attr('disabled') : ''; ?>/>
            <?php if ($is_constant): ?>
                <p class="description"><?php echo esc_html__('This setting is defined in wp-config.php'); ?></p>
            <?php endif; ?>
        </label>
    </div>
    <?php
}

function oopspam_acf_spam_message_render()
{
    $options = get_option('oopspamantispam_settings');
    ?>
    <input class="regular-text" type='text' name='oopspamantispam_settings[oopspam_acf_spam_message]' value='<?php echo isset($options['oopspam_acf_spam_message']) ? $options['oopspam_acf_spam_message'] : esc_attr__('Your submission has been flagged as spam.', 'oopspam-anti-spam'); ?>'>
    <p class="description"><?php esc_html_e('Message shown when ACF form submission is flagged as spam.', 'oopspam-anti-spam'); ?></p>
    <?php
}

function oopspam_acf_content_field_render()
{
    $options = get_option('oopspamantispam_settings');
    $formDataJson = isset($options['oopspam_acf_content_field']) ? $options['oopspam_acf_content_field'] : '[]';
    $formData = json_decode($formDataJson, true); // Decode JSON data into PHP array
    ?>
    <div>
        <form id="formData">
            <label for="formIdInput">Page ID or Title:</label>
            <input type="text" id="formIdInput" name="formIdInput" placeholder="123 or Contact Us">
            <label for="fieldIdInput">Field Keys:</label>
            <input type="text" id="fieldIdInput" name="fieldIdInput" placeholder="field_123abc,field_456def">
            <button type="button" onclick="addData(this)">Add Pair</button>
        </form>
        <table id="savedFormData">
            <thead>
                <tr>
                    <th>Page ID/Title</th>
                    <th>Field Keys</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (is_array($formData)) : ?>
                    <?php foreach ($formData as $data) : ?>
                        <tr>
                            <td contenteditable="true"><?php echo esc_html($data['formId']); ?></td>
                            <td contenteditable="true"><?php echo esc_html($data['fieldId']); ?></td>
                            <td><button type="button" onclick="deleteRow(this)">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <input type="hidden" name="oopspamantispam_settings[oopspam_acf_content_field]" id="formDataInput" value="<?php echo esc_attr(json_encode($formData)); ?>">
        <p class="description"><?php echo esc_html__('Enter the Page ID or Page Title and ACF Field Keys pairs in the table above. If multiple Field Keys are provided, their values will be joined together.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('Use either the page ID (e.g., "123") or page title (e.g., "Contact Us") where the ACF form appears.', 'oopspam-anti-spam'); ?></p>
        <p class="description"><?php echo esc_html__('Use ACF field keys like field_123abc (found in ACF admin or by inspecting form HTML).', 'oopspam-anti-spam'); ?></p>
    </div>
    <?php
}

/* ACF UI settings section ends */


function oopspamantispam_options_page()
{
    ?>
    <div style="display:flex; flex-direction:row; justify-content:space-around;">
        <p>Contact support via <a href="mailto:contact@oopspam.com">contact@oopspam.com</a> </p>
        <p>Need help with the plugin? <a href="https://wordpress.org/support/plugin/oopspam-anti-spam/">WordPress Plugin Support Forum</a> </p>
        <p><a href="https://wordpress.org/support/plugin/oopspam-anti-spam/reviews/#new-post">Support us with a review ♥️</a></p>
    </div>
    <?php
    // OOPVulns Vulnerability Scanner promotion notice
    $oopvulns_active = is_plugin_active('oopvulns-vulnerability-scanner/oopspam-vulnerability-scanner.php');
    $oopvulns_dismissed = get_option('oopspam_oopvulns_notice_dismissed', false);
    if (!$oopvulns_active && !$oopvulns_dismissed) :
        $oopvulns_nonce = wp_create_nonce('oopspam_dismiss_oopvulns');
    ?>
    <div id="oopspam-oopvulns-notice" style="background: linear-gradient(135deg, #FBF6ED 0%, #ffffff 100%); border: 1px solid rgba(252, 221, 86, 0.4); border-left: 4px solid #FCDD56; padding: 16px 20px; margin: 15px 0; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; gap: 16px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);">
        <div style="display: flex; align-items: center; gap: 14px; flex: 1;">
            <span style="font-size: 26px; line-height: 1;">✨</span>
            <div>
                <strong style="font-size: 14px; color: #000000;">OOPVulns – Vulnerability Scanner</strong> <?php esc_html_e('is officially out on WordPress.org.', 'oopspam-anti-spam'); ?><br>
                <span style="color: #666666; font-size: 13px;"><?php esc_html_e('Scan your WordPress core, plugins, and themes for known vulnerabilities. Free for all oopspam customers.', 'oopspam-anti-spam'); ?></span>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
            <a href="<?php echo esc_url(admin_url('plugin-install.php?s=oopvulns+vulnerability+scanner&tab=search&type=term')); ?>" style="background: #000000; color: #FCDD56; border: 1px solid #000000; border-radius: 8px; padding: 8px 18px; font-weight: 600; font-size: 13px; text-decoration: none; white-space: nowrap; display: inline-block; transition: all 0.25s ease; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);"><?php esc_html_e('Install the plugin', 'oopspam-anti-spam'); ?></a>
            <button type="button" id="oopspam-dismiss-oopvulns" style="background: none; border: none; cursor: pointer; color: #666666; font-size: 20px; line-height: 1; padding: 4px; transition: color 0.2s ease;" title="<?php esc_attr_e('Dismiss this notice', 'oopspam-anti-spam'); ?>" onmouseover="this.style.color='#000000'" onmouseout="this.style.color='#666666'">&times;</button>
        </div>
    </div>
    <script>
    (function(){
        document.getElementById('oopspam-dismiss-oopvulns').addEventListener('click', function(){
            document.getElementById('oopspam-oopvulns-notice').style.display = 'none';
            var xhr = new XMLHttpRequest();
            xhr.open('POST', ajaxurl);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send('action=oopspam_dismiss_oopvulns_notice&nonce=<?php echo esc_js($oopvulns_nonce); ?>');
        });
    })();
    </script>
    <?php endif; ?>
    <?php
    
    $options = get_option('oopspamantispam_settings');
    $api_key = defined('OOPSPAM_API_KEY') ? OOPSPAM_API_KEY : (isset($options['oopspam_api_key']) ? $options['oopspam_api_key'] : '');

    // Check if user manually requested the wizard
    $start_wizard = isset($_GET['start_wizard']) && $_GET['start_wizard'] == 1;
    
    // If API key is not set or user manually requested the wizard, redirect to setup wizard
    if (empty($api_key) || $start_wizard) {
        // Prevent redirect loops by checking if we're already coming from the wizard or have a redirect flag
        $from_wizard = isset($_GET['from_wizard']) && $_GET['from_wizard'] == 1;
        $redirect_flag = get_transient('oopspam_options_redirect');
        
        if (!$from_wizard && !$redirect_flag) {
            // Set a transient to prevent multiple redirects
            set_transient('oopspam_options_redirect', true, 30);
            // Redirect to setup wizard
            wp_safe_redirect(admin_url('admin.php?page=oopspam_setup_wizard'));
            exit;
        }
    }
    ?>
    
    <hr/><br/>
    <?php
    ?>
<?php
$active_tab = isset( $_GET[ 'tab' ] ) ? $_GET[ 'tab' ] : 'general';

if( isset( $_GET[ 'tab' ] ) ) {

	$active_tab = $_GET[ 'tab' ];

}

?>

<h2 class="nav-tab-wrapper">
        <a href="?page=wp_oopspam_settings_page&tab=general" class="nav-tab <?php echo esc_attr($active_tab == 'general' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'general' ? ' aria-current="page"' : ''; ?>>General</a>
        <a href="?page=wp_oopspam_settings_page&tab=privacy" class="nav-tab <?php echo esc_attr($active_tab == 'privacy' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'privacy' ? ' aria-current="page"' : ''; ?>>Privacy</a>
        <a href="?page=wp_oopspam_settings_page&tab=manual_moderation" class="nav-tab <?php echo esc_attr($active_tab == 'manual_moderation' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'manual_moderation' ? ' aria-current="page"' : ''; ?>>Manual Moderation</a>
        <a href="?page=wp_oopspam_settings_page&tab=rate_limiting" class="nav-tab <?php echo esc_attr($active_tab == 'rate_limiting' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'rate_limiting' ? ' aria-current="page"' : ''; ?>>Rate Limiting</a>
        <a href="?page=wp_oopspam_settings_page&tab=ip_filtering" class="nav-tab <?php echo esc_attr($active_tab == 'ip_filtering' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'ip_filtering' ? ' aria-current="page"' : ''; ?>>IP Filtering</a>
        <a href="?page=wp_oopspam_settings_page&tab=contextai" class="nav-tab <?php echo esc_attr($active_tab == 'contextai' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'contextai' ? ' aria-current="page"' : ''; ?>>Contextual Detection</a>
        <a href="?page=wp_oopspam_settings_page&tab=misc" class="nav-tab <?php echo esc_attr($active_tab == 'misc' ? 'nav-tab-active' : ''); ?>"<?php echo $active_tab == 'misc' ? ' aria-current="page"' : ''; ?>>Misc</a>
    </h2>

        <form action='options.php' method='post'>
            
        <?php
               if ($active_tab == 'manual_moderation') {
                settings_fields('oopspamantispam-manual-moderation');
                do_settings_sections('oopspamantispam-manual-moderation');
            } elseif ($active_tab == 'privacy') {
                settings_fields('oopspamantispam-privacy-settings-group');
                do_settings_sections('oopspamantispam-privacy-settings-group');
            } elseif ($active_tab == 'rate_limiting') {
                settings_fields('oopspamantispam-ratelimit-settings-group');
                do_settings_sections('oopspamantispam-ratelimit-settings-group');
            } elseif ($active_tab == 'ip_filtering') {
                settings_fields('oopspamantispam-ipfiltering-settings-group');
                do_settings_sections('oopspamantispam-ipfiltering-settings-group');
            } elseif ($active_tab == 'misc') {
                settings_fields('oopspamantispam-misc-settings-group');
                do_settings_sections('oopspamantispam-misc-settings-group');
            } elseif ($active_tab == 'contextai') {
                settings_fields('oopspamantispam-contextai-settings-group');
                do_settings_sections('oopspamantispam-contextai-settings-group');
            } else {
           
                settings_fields('oopspamantispam-settings-group');
                    do_settings_sections('oopspamantispam-settings-group');
                    ?>
                            <div class="ninja-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-nj-settings-group');
                    ?>
                            </div>
                            <div class="elementor-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-el-settings-group');
                    ?>
                            </div>
                            <div class="elementor-atomic-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-el-atomic-settings-group');
                    ?>
                            </div>
                            <div class="bricks-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-br-settings-group');
                    ?>
                            </div>
                            <div class="bricksforge-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-bricksforge-settings-group');
                    ?>
                            </div>
                            <div class="eform form-setting">
                            <?php
                do_settings_sections('oopspamantispam-eform-settings-group');
                    ?>
                            </div>
                            <div class="wpbs form-setting">
                            <?php
                do_settings_sections('oopspamantispam-wpbs-settings-group');
                    ?>
                            </div>
                            <div class="spectra form-setting">
                            <?php
                do_settings_sections('oopspamantispam-spectra-settings-group');
                    ?>
                            </div>
                            <div class="jfb form-setting">
                            <?php
                do_settings_sections('oopspamantispam-jfb-settings-group');
                    ?>
                            </div>
                            <div class="mbfs form-setting">
                            <?php
                do_settings_sections('oopspamantispam-mbfs-settings-group');
                    ?>
                            </div>
                            <div class="gravity-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-gf-settings-group');
                    ?>
                            </div>
                            <div class="fluent-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-ff-settings-group');
                    ?>
                            </div>
                            <div class="breakdance-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-bd-settings-group');
                    ?>
                            </div>
                            <div class="cf7 form-setting">
                            <?php
                do_settings_sections('oopspamantispam-cf7-settings-group');
                    ?>
                            </div>
                            <div class="jform form-setting">
                            <?php
                do_settings_sections('oopspamantispam-jform-settings-group');
                    ?>
                            </div>
                            <div class="wpforms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-wpf-settings-group');
                    ?>
                            </div>
                            <div class="fable form-setting">
                            <?php
                do_settings_sections('oopspamantispam-fable-settings-group');
                    ?>
                            </div>
                            <div class="give form-setting">
                            <?php
                do_settings_sections('oopspamantispam-give-settings-group');
                    ?>
                            </div>
                            <div class="woo form-setting">
                            <?php
                do_settings_sections('oopspamantispam-woo-settings-group');
                    ?>
                            </div>
                            <div class="wpregister form-setting">
                            <?php
                do_settings_sections('oopspamantispam-wpregister-settings-group');
                    ?>
                            </div>
                            <div class="oopspam-buddypress form-setting">
                            <?php
                do_settings_sections('oopspamantispam-buddypress-settings-group');
                    ?>
                            </div>
                            <div class="ws-form form-setting">
                            <?php
                do_settings_sections('oopspamantispam-ws-settings-group');
                    ?>
                            </div>
                            <div class="ts-form form-setting">
                            <?php
                do_settings_sections('oopspamantispam-ts-settings-group');
                    ?>
                            </div>
                            <div class="pionet-form form-setting">
                            <?php
                do_settings_sections('oopspamantispam-pionet-settings-group');
                    ?>
                            </div>
                            <div class="kb-form form-setting">
                            <?php
                do_settings_sections('oopspamantispam-kb-settings-group');
                    ?>
                            </div>
                            <div class="wpdiscuz form-setting">
                            <?php
                do_settings_sections('oopspamantispam-wpdis-settings-group');
                    ?>
                            </div>
                            <div class="mc4wp form-setting">
                            <?php
                do_settings_sections('oopspamantispam-mc4wp-settings-group');
                    ?>
                            </div>
                            <div class="tnl form-setting">
                            <?php
                do_settings_sections('oopspamantispam-tnl-settings-group');
                    ?>
                            </div>
                            <div class="mpoet form-setting">
                            <?php
                do_settings_sections('oopspamantispam-mpoet-settings-group');
                    ?>
                            </div>
                            <div class="bb-forms form-setting">
                            <?php
                do_settings_sections('oopspamantispam-bb-settings-group');
                    ?>
                            </div>
                            <div class="forminator form-setting">
                            <?php
                do_settings_sections('oopspamantispam-forminator-settings-group');
                    ?>
                            </div>
                            <div class="umember form-setting">
                            <?php
                do_settings_sections('oopspamantispam-umember-settings-group');
                    ?>
                    </div>
                    <div class="pmp form-setting">
                            <?php
                do_settings_sections('oopspamantispam-pmp-settings-group');
                    ?>
                    </div>
                    <div class="mpress form-setting">
                            <?php
                do_settings_sections('oopspamantispam-mpress-settings-group');
                    ?>
                    </div>
                    <div class="sure-forms form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-sure-settings-group');
                    ?>
                    </div>
                    <div class="surecart form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-surecart-settings-group');
                    ?>
                    </div>
                    <div class="fluentcart form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-fluentcart-settings-group');
                    ?>
                    </div>
                    <div class="superforms form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-superforms-settings-group');
                    ?>
                    </div>
                    <div class="quform form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-quform-settings-group');
                    ?>
                    </div>
                     <div class="happyforms form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-happyforms-settings-group');
                    ?>
                    </div>
                     <div class="metforms form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-metform-settings-group');
                    ?>
                    </div>
                    <div class="acf-forms form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-acf-settings-group');
                    ?>
                    </div>
                    <div class="avada-forms form-setting">
                    <?php
                    do_settings_sections('oopspamantispam-avada-settings-group');
                    ?>
                    </div>
                    <?php
        }
        ?>
        <?php submit_button(); ?>
        </form>

    <script>
    jQuery(document).ready(function($) {
        $('#oopspam-refresh-usage').on('click', function(e) {
            e.preventDefault();
            
            var $this = $(this);
            var $icon = $this.find('.dashicons');
            
            // Add loading state
            $this.addClass('loading');
            $icon.addClass('oopspam-spin');
            
            // Make AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'oopspam_refresh_usage',
                    nonce: '<?php echo esc_js(wp_create_nonce("oopspam_refresh_usage")); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        // Reload the page to show updated usage
                        location.reload();
                    } else {
                        alert('Error refreshing usage: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function() {
                    alert('Error connecting to server. Please try again.');
                },
                complete: function() {
                    // Remove loading state
                    $this.removeClass('loading');
                    $icon.removeClass('oopspam-spin');
                }
            });
        });
    });
    </script>
    
    <?php
}

function oopspam_block_vpns_render()
{
    $options = get_option('oopspamantispam_ipfiltering_settings');
    ?>
    <div>
        <label for="block_vpns">
            <input class="oopspam-toggle" type="checkbox" id="block_vpns" 
                   name="oopspamantispam_ipfiltering_settings[oopspam_block_vpns]"  <?php checked(!isset($options['oopspam_block_vpns']), false, true); ?>/>
            <p class="description"><?php echo esc_html__('Block submissions from known VPN services.', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_block_cloud_providers_render()
{
    $options = get_option('oopspamantispam_ipfiltering_settings');
    ?>
    <div>
        <label for="block_cloud_providers">
            <input class="oopspam-toggle" type="checkbox" id="block_cloud_providers" 
                   name="oopspamantispam_ipfiltering_settings[oopspam_block_cloud_providers]"  <?php checked(!isset($options['oopspam_block_cloud_providers']), false, true); ?>/>
            <p class="description"><?php echo esc_html__('Block submissions from over 2000+ known cloud provider IPs (AWS, Google Cloud, Azure, etc).', 'oopspam-anti-spam'); ?></p>
        </label>
    </div>
    <?php
}

function oopspam_handle_usage_refresh() {

    // Verify nonce for security
    if (!check_ajax_referer('oopspam_refresh_usage', 'nonce', false)) {
        wp_send_json_error('Invalid security token');
        return;
    }

    // Check user permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
        return;
    }

    // Include the API class
    require_once dirname(__FILE__) . '/OOPSpamAPI.php';
    
    // Get API settings
    $options = get_option('oopspamantispam_settings');
    $apiKey = defined('OOPSPAM_API_KEY') ? OOPSPAM_API_KEY : (isset($options['oopspam_api_key']) ? $options['oopspam_api_key'] : '');
    
    if (empty($apiKey)) {
        wp_send_json_error('API key not configured');
        return;
    }

    try {
        // Initialize API with minimal settings to avoid interference from user configuration
        $OOPSpamAPI = new \OOPSPAM\API\OOPSpamAPI($apiKey, false, false, false, false, false);
        
        // Make simplified API call with only required data: content="Verify" and checkForLength=false
        $result = $OOPSpamAPI->SpamDetection("Verify", "", "", array(), array(), array());

        // Check if API call was successful
        if (is_wp_error($result)) {
            wp_send_json_error('API call failed: ' . $result->get_error_message());
            return;
        }

        $response_code = wp_remote_retrieve_response_code($result);
        if ($response_code === 200 || $response_code === 201) {
            // API call was successful, usage data was automatically updated by getAPIUsage()
            update_option('over_rate_limit', false);
            delete_option('oopspam_rate_limit_notice_dismissed');
            wp_send_json_success('Usage updated successfully');
        } else {
            $response_body = wp_remote_retrieve_body($result);
            update_option('over_rate_limit', true);
            delete_option('oopspam_rate_limit_notice_dismissed');
            // Check for invalid API key error
            if ($response_code === 403 && strpos($response_body, 'API_KEY_INVALID') !== false) {
                wp_send_json_error('Invalid API key. Please check your API key and paste it again. Note: Password managers may interfere when pasting the key.');
            } else {
                wp_send_json_error('API returned error code ' . $response_code . ': ' . $response_body);
            }
        }
    } catch (Exception $e) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('OOPSpam usage refresh error: ' . $e->getMessage());
        }
        wp_send_json_error('Failed to refresh usage data');
    }
}

// Register AJAX handler for usage refresh
add_action('wp_ajax_oopspam_refresh_usage', 'oopspam_handle_usage_refresh');

// ============================================================
// Spam Summary Report Feature
// ============================================================

function oopspam_spam_report_field_render() {
    $options = get_option('oopspamantispam_misc_settings', array());
    $frequency       = isset($options['oopspam_spam_report_frequency']) ? $options['oopspam_spam_report_frequency'] : 'disabled';
    $email           = isset($options['oopspam_spam_report_email']) ? $options['oopspam_spam_report_email'] : get_option('admin_email');
    $subject         = isset($options['oopspam_spam_report_subject']) ? $options['oopspam_spam_report_subject'] : 'Your spam report for {{site_name}}';
    $threshold_count = isset($options['oopspam_spam_report_threshold_count']) ? $options['oopspam_spam_report_threshold_count'] : 10;
    ?>
    <div>
        <p class="description"><?php echo esc_html__('Know when entries are flagged as spam. When enabled, this feature will send an automated spam report giving you a summary of recent spam entries. If no spam entries have been submitted, no report will be sent.', 'oopspam-anti-spam'); ?></p>

        <p style="margin-top: 12px;"><strong><?php echo esc_html__('Report Frequency', 'oopspam-anti-spam'); ?></strong></p>
        <p class="description"><?php echo esc_html__('How frequently should Spam Summary Reports be sent?', 'oopspam-anti-spam'); ?></p>
        <fieldset style="margin-top: 8px;">
                <label style="display: block; margin-bottom: 8px;">
                    <input type="radio" name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]" value="disabled" <?php checked($frequency, 'disabled'); ?> />
                    <?php echo esc_html__('Disabled', 'oopspam-anti-spam'); ?>
                </label>
                <label style="display: block; margin-bottom: 8px;">
                    <input type="radio" name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]" value="threshold" <?php checked($frequency, 'threshold'); ?> />
                    <?php echo esc_html__('Threshold-Based', 'oopspam-anti-spam'); ?>
                </label>
                <label style="display: block; margin-bottom: 8px;">
                    <input type="radio" name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]" value="twicedaily" <?php checked($frequency, 'twicedaily'); ?> />
                    <?php echo esc_html__('Twice Daily', 'oopspam-anti-spam'); ?>
                </label>
                <label style="display: block; margin-bottom: 8px;">
                    <input type="radio" name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]" value="daily" <?php checked($frequency, 'daily'); ?> />
                    <?php echo esc_html__('Daily', 'oopspam-anti-spam'); ?>
                </label>
                <label style="display: block; margin-bottom: 8px;">
                    <input type="radio" name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]" value="weekly" <?php checked($frequency, 'weekly'); ?> />
                    <?php echo esc_html__('Weekly', 'oopspam-anti-spam'); ?>
                </label>
                <label style="display: block; margin-bottom: 8px;">
                    <input type="radio" name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]" value="monthly" <?php checked($frequency, 'monthly'); ?> />
                    <?php echo esc_html__('Monthly', 'oopspam-anti-spam'); ?>
                </label>
        </fieldset>

        <div id="oopspam-threshold-count-wrapper" style="margin-top: 15px; padding: 12px; background: #FBF6ED; border: 1px solid #F2E4C8; border-left: 4px solid #FCDD56; border-radius: 8px; color: #1d2327; <?php echo $frequency !== 'threshold' ? 'display:none;' : ''; ?>">
                <label for="oopspam_spam_report_threshold_count">
                    <strong><?php echo esc_html__('Send report after this many spam entries:', 'oopspam-anti-spam'); ?></strong>
                </label>
                <br/>
                <input type="number" min="1" step="1"
                       id="oopspam_spam_report_threshold_count"
                       name="oopspamantispam_misc_settings[oopspam_spam_report_threshold_count]"
                       value="<?php echo esc_attr($threshold_count); ?>"
                       placeholder="10"
                       class="small-text"
                   style="margin-top: 6px; border-color: #d9c997;" />
            <p class="description" style="color: #5f6368;"><?php echo esc_html__('A report will be sent once the spam entry count reaches this number since the last report.', 'oopspam-anti-spam'); ?></p>
        </div>

        <p style="margin-top: 16px;"><strong><?php echo esc_html__('Email Address(es)', 'oopspam-anti-spam'); ?></strong> <span style="color: #d63638;">(<?php echo esc_html__('Required', 'oopspam-anti-spam'); ?>)</span></p>
        <p  style="margin-bottom: 16px;" class="description"><?php echo esc_html__('Send spam report to these email addresses. Separate multiple addresses with commas.', 'oopspam-anti-spam'); ?></p>
        <input type="text"
               name="oopspamantispam_misc_settings[oopspam_spam_report_email]"
               value="<?php echo esc_attr($email); ?>"
               placeholder="admin@example.com, manager@example.com"
               class="regular-text" />

        <p style="margin-top: 12px; margin-bottom: 16px;"><strong><?php echo esc_html__('Email Subject', 'oopspam-anti-spam'); ?></strong> <span style="color: #d63638;">(<?php echo esc_html__('Required', 'oopspam-anti-spam'); ?>)</span></p>
        <input type="text"
               name="oopspamantispam_misc_settings[oopspam_spam_report_subject]"
               value="<?php echo esc_attr($subject); ?>"
               class="regular-text" />
        <p class="description"><?php echo esc_html__('Available placeholders: {{site_name}} — your site name, {{total_spam_count}} — total spam entries since the last report.', 'oopspam-anti-spam'); ?></p>

        <div style="margin-top: 15px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <button type="button" id="oopspam-send-test-email" class="button button-secondary">
                <?php echo esc_html__('Send Test Email', 'oopspam-anti-spam'); ?>
            </button>
            <span id="oopspam-spam-report-status" style="margin-left: 5px;"></span>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        // Toggle threshold count field visibility
        $('input[name="oopspamantispam_misc_settings[oopspam_spam_report_frequency]"]').on('change', function() {
            if ($(this).val() === 'threshold') {
                $('#oopspam-threshold-count-wrapper').slideDown();
            } else {
                $('#oopspam-threshold-count-wrapper').slideUp();
            }
        });

        // Send test email
        $('#oopspam-send-test-email').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $status = $('#oopspam-spam-report-status');
            var emailField = $('input[name="oopspamantispam_misc_settings[oopspam_spam_report_email]"]');
            var email = emailField.val();

            if (!email) {
                $status.html('<span style="color: #d63638;"><?php echo esc_js(__('Please enter an email address.', 'oopspam-anti-spam')); ?></span>');
                return;
            }

            $btn.prop('disabled', true).text('<?php echo esc_js(__('Sending...', 'oopspam-anti-spam')); ?>');
            $status.html('');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'oopspam_send_test_spam_report',
                    nonce: '<?php echo esc_js(wp_create_nonce('oopspam_send_test_spam_report')); ?>',
                    email: email
                },
                success: function(response) {
                    if (response.success) {
                        $status.html('<span style="color: #00a32a;">&#10003; ' + response.data + '</span>');
                    } else {
                        $status.html('<span style="color: #d63638;">' + response.data + '</span>');
                    }
                },
                error: function() {
                    $status.html('<span style="color: #d63638;"><?php echo esc_js(__('Error connecting to server.', 'oopspam-anti-spam')); ?></span>');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('<?php echo esc_js(__('Send Test Email', 'oopspam-anti-spam')); ?>');
                }
            });
        });
    });
    </script>
    <?php
}

// AJAX handler for sending test Spam Summary Report
function oopspam_handle_send_test_spam_report() {
    if (!check_ajax_referer('oopspam_send_test_spam_report', 'nonce', false)) {
        wp_send_json_error(__('Invalid security token.', 'oopspam-anti-spam'));
        return;
    }

    if (!current_user_can('manage_options')) {
        wp_send_json_error(__('Insufficient permissions.', 'oopspam-anti-spam'));
        return;
    }

    $raw_emails = isset($_POST['email']) ? sanitize_text_field(wp_unslash($_POST['email'])) : '';
    $emails = array_filter(array_map(function($e) {
        return sanitize_email(trim($e));
    }, explode(',', $raw_emails)));

    if (empty($emails)) {
        wp_send_json_error(__('Please provide at least one valid email address.', 'oopspam-anti-spam'));
        return;
    }

    $options = get_option('oopspamantispam_misc_settings', array());
    $subject_template = isset($options['oopspam_spam_report_subject']) && !empty($options['oopspam_spam_report_subject'])
        ? $options['oopspam_spam_report_subject']
        : 'Your spam report for {{site_name}}';

    $result  = oopspam_build_spam_report_email(true);
    $html    = $result['html'];
    $subject = str_replace(
        array('{{site_name}}', '{{total_spam_count}}'),
        array(get_bloginfo('name'), $result['total_spam']),
        $subject_template
    );
    $subject = '[TEST] ' . $subject;
    $headers = array('Content-Type: text/html; charset=UTF-8');

    $sent = wp_mail($emails, $subject, $html, $headers);

    if ($sent) {
        wp_send_json_success(__('Test email sent successfully!', 'oopspam-anti-spam'));
    } else {
        wp_send_json_error(__('Failed to send test email. Please check your server mail configuration.', 'oopspam-anti-spam'));
    }
}
add_action('wp_ajax_oopspam_send_test_spam_report', 'oopspam_handle_send_test_spam_report');

/*
 * The Spam Summary Report sender and its cron scheduling now live in
 * include/helpers.php. This file is only loaded inside admin requests
 * (see the is_admin() guard in oopspam-antispam.php), but WordPress runs cron
 * events from wp-cron.php, where is_admin() is false - which is why the
 * scheduled report fired with no registered callback and never sent anything.
 */

/**
 * Handle the settings export download (Tools tab).
 *
 * @return void
 */
function oopspam_handle_export_settings() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Insufficient permissions.', 'oopspam-anti-spam'));
    }

    if (!isset($_GET['nonce']) || !wp_verify_nonce(sanitize_key(wp_unslash($_GET['nonce'])), 'oopspam_export_settings')) {
        wp_die(esc_html__('Invalid security token.', 'oopspam-anti-spam'));
    }

    $payload = OOPSpam_Settings_Transfer::build_export();
    $json    = wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if (false === $json) {
        wp_die(esc_html__('Could not encode the settings.', 'oopspam-anti-spam'));
    }

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="oopspam-settings-' . gmdate('Y-m-d') . '.json"');
    header('Content-Length: ' . strlen($json));

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
    echo $json;
    exit;
}

/**
 * Handle the settings import POST (Tools tab).
 *
 * @return void
 */
function oopspam_handle_import_settings() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Insufficient permissions.', 'oopspam-anti-spam'));
    }

    check_admin_referer('oopspam_import_settings', 'oopspam_import_nonce');

    $replace = !empty($_POST['oopspam_import_replace']);
    $raw     = '';

    // 1. Uploaded JSON file.
    if (!empty($_FILES['oopspam_import_file']['tmp_name']) && is_uploaded_file($_FILES['oopspam_import_file']['tmp_name'])) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading an uploaded temp file.
        $raw = file_get_contents($_FILES['oopspam_import_file']['tmp_name']);
    }

    // 2. Pasted JSON in the textarea.
    if ('' === $raw && isset($_POST['oopspam_import_json'])) {
        $raw = wp_unslash((string) $_POST['oopspam_import_json']);
    }

    $data = json_decode($raw, true);

    $redirect = admin_url('admin.php?page=wp_oopspam_settings_tools_page');

    if (null === $data || !OOPSpam_Settings_Transfer::is_valid_export($data)) {
        wp_safe_redirect(add_query_arg('oopspam_import', 'invalid', $redirect));
        exit;
    }

    $result = OOPSpam_Settings_Transfer::import($data, $replace);

    if ($result['errors']) {
        wp_safe_redirect(add_query_arg('oopspam_import', 'error', $redirect));
    } else {
        wp_safe_redirect(add_query_arg('oopspam_import', 'success', $redirect));
    }
    exit;
}

/**
 * Render the Tools page (import / export / WP-CLI help).
 *
 * @return void
 */
function oopspamantispam_tools_tab_render() {
    $export_url = wp_nonce_url(admin_url('admin-post.php?action=oopspam_export_settings'), 'oopspam_export_settings', 'nonce');

    $notice_type = isset($_GET['oopspam_import']) ? sanitize_key(wp_unslash($_GET['oopspam_import'])) : '';

    ?>
    <div class="wrap">
        <?php if ('success' === $notice_type) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('OOPSpam settings imported successfully.', 'oopspam-anti-spam'); ?></p>
            </div>
        <?php elseif ('invalid' === $notice_type) : ?>
            <div class="notice notice-error is-dismissible">
                <p><?php esc_html_e('The file does not contain a valid OOPSpam settings export. Please export the settings from the source site and try again.', 'oopspam-anti-spam'); ?></p>
            </div>
        <?php elseif ('error' === $notice_type) : ?>
            <div class="notice notice-error is-dismissible">
                <p><?php esc_html_e('Some settings could not be imported. Please check the values and try again.', 'oopspam-anti-spam'); ?></p>
            </div>
        <?php endif; ?>

        <h2><?php esc_html_e('Import / Export Settings', 'oopspam-anti-spam'); ?></h2>
        <p><?php esc_html_e('Move your OOPSpam configuration between sites, or manage it from the command line with WP-CLI.', 'oopspam-anti-spam'); ?></p>

        <div class="card" style="max-width: 900px;">
            <h3><?php esc_html_e('Export Settings', 'oopspam-anti-spam'); ?></h3>
            <p>
                <?php esc_html_e('Download a JSON file containing all of this site\'s OOPSpam settings, including the API key, country/language filters, manual moderation lists, and rate limiting configuration. You can import this file on another site.', 'oopspam-anti-spam'); ?>
            </p>
            <p>
                <a class="button button-primary" href="<?php echo esc_url($export_url); ?>">
                    <?php esc_html_e('Download Settings', 'oopspam-anti-spam'); ?>
                </a>
            </p>
            <p class="description">
                <?php esc_html_e('The exported file contains your API key. Store it securely and delete it after moving it to the destination site.', 'oopspam-anti-spam'); ?>
            </p>
        </div>

        <div class="card" style="max-width: 900px;">
            <h3><?php esc_html_e('Import Settings', 'oopspam-anti-spam'); ?></h3>
            <p>
                <?php esc_html_e('Import settings from a JSON file exported from another site (or from the WP-CLI export command).', 'oopspam-anti-spam'); ?>
            </p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                <?php wp_nonce_field('oopspam_import_settings', 'oopspam_import_nonce'); ?>
                <input type="hidden" name="action" value="oopspam_import_settings" />

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="oopspam_import_file"><?php esc_html_e('Upload file', 'oopspam-anti-spam'); ?></label>
                        </th>
                        <td>
                            <input type="file" id="oopspam_import_file" name="oopspam_import_file" accept="application/json,.json" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="oopspam_import_json"><?php esc_html_e('…or paste JSON', 'oopspam-anti-spam'); ?></label>
                        </th>
                        <td>
                            <textarea id="oopspam_import_json" name="oopspam_import_json" class="large-text code" rows="8" placeholder='{"plugin":"oopspam-anti-spam","settings":{...}}'></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Import mode', 'oopspam-anti-spam'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="oopspam_import_replace" value="1" />
                                <?php esc_html_e('Replace existing settings entirely', 'oopspam-anti-spam'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('When unchecked (default), current settings are kept and imported values override them. When checked, each imported option replaces the current one completely.', 'oopspam-anti-spam'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <p>
                    <?php submit_button(esc_html__('Import Settings', 'oopspam-anti-spam'), 'primary', 'oopspam_import_submit', false); ?>
                </p>
            </form>
        </div>

        <div class="card" style="max-width: 900px;">
            <h3><?php esc_html_e('WP-CLI', 'oopspam-anti-spam'); ?></h3>
            <p>
                <?php esc_html_e('The plugin ships with WP-CLI commands so you can read, change, export, and import settings from the command line.', 'oopspam-anti-spam'); ?>
            </p>
            <ul style="list-style: disc; padding-left: 20px;">
                <li><code>wp oopspam status</code> – <?php esc_html_e('show plugin configuration status', 'oopspam-anti-spam'); ?></li>
                <li><code>wp oopspam get</code> – <?php esc_html_e('print all settings', 'oopspam-anti-spam'); ?></li>
                <li><code>wp oopspam get oopspamantispam_settings.oopspam_api_key</code> – <?php esc_html_e('read one setting', 'oopspam-anti-spam'); ?></li>
                <li><code>wp oopspam set &lt;setting&gt; &lt;value&gt;</code> – <?php esc_html_e('change one setting', 'oopspam-anti-spam'); ?></li>
                <li><code>wp oopspam export settings.json</code> – <?php esc_html_e('export settings to a file', 'oopspam-anti-spam'); ?></li>
                <li><code>wp oopspam import settings.json</code> – <?php esc_html_e('import settings from a file', 'oopspam-anti-spam'); ?></li>
                <li><code>wp oopspam set-many '{"key":"value"}' --all-sites</code> – <?php esc_html_e('bulk-apply settings across a multisite network', 'oopspam-anti-spam'); ?></li>
            </ul>
            <p class="description">
                <?php esc_html_e('See the plugin readme or run "wp help oopspam" for the full command reference.', 'oopspam-anti-spam'); ?>
            </p>
        </div>
    </div>
    <?php
}