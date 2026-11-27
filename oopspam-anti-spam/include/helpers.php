<?php

function oopspam_get_entries_display_timezone() {
    $options = get_option('oopspamantispam_misc_settings', array());
    $timezone = isset($options['oopspam_entries_display_timezone']) ? $options['oopspam_entries_display_timezone'] : 'site';

    if ($timezone === 'site') {
        return 'site';
    }

    return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'site';
}

function oopspam_get_entries_display_timezone_object() {
    $timezone = oopspam_get_entries_display_timezone();

    if ($timezone === 'site') {
        return wp_timezone();
    }

    try {
        return new DateTimeZone($timezone);
    } catch (Exception $exception) {
        return wp_timezone();
    }
}

/**
 *
 * The SET is only executed once per request (static flag).
 */
function oopspam_ensure_mysql_utc_timezone() {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->query("SET time_zone = '+00:00'");
    $ensured = true;
}

function oopspam_format_entry_datetime($datetime) {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return '';
    }

   
    $source_timezone = new DateTimeZone('UTC');
    $display_timezone = oopspam_get_entries_display_timezone_object();
    $format = trim(get_option('date_format') . ' ' . get_option('time_format'));

    if ($format === '') {
        $format = 'Y-m-d H:i:s';
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $datetime, $source_timezone);

    if (!$date instanceof DateTimeImmutable) {
        try {
            $date = new DateTimeImmutable($datetime, $source_timezone);
        } catch (Exception $exception) {
            return '';
        }
    }

    return wp_date($format, $date->getTimestamp(), $display_timezone);
}

function oopspam_get_entries_display_timezone_label() {
    $timezone = oopspam_get_entries_display_timezone();

    if ($timezone === 'site') {
        $site_timezone_name = wp_timezone()->getName();

        return sprintf(
            /* translators: %s: site timezone identifier */
            __('WordPress timezone (%s)', 'oopspam-anti-spam'),
            $site_timezone_name
        );
    }

    return $timezone;
}

/**
 * Validate that a string is a properly formatted date (Y-m-d).
 *
 * @param string $date Date string to validate.
 * @return bool True if valid Y-m-d format, false otherwise.
 */
function oopspam_is_valid_date($date) {
    if (empty($date)) {
        return false;
    }
    $d = \DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Convert a date filter value (Y-m-d) from the display timezone to a UTC datetime string.
 *
 * The entries table stores dates as MySQL TIMESTAMP (UTC internally), and queries
 * run with the MySQL session time_zone set to UTC. Date filter inputs from the user
 * represent dates in the display timezone, so they must be converted to UTC before
 * being used in SQL WHERE comparisons.
 *
 * @param string $date_string Date in Y-m-d format (from the date picker).
 * @param string $time_suffix Time portion to append, e.g. '00:00:00' or '23:59:59'.
 * @return string Datetime string in UTC (Y-m-d H:i:s), suitable for SQL comparison.
 */
function oopspam_convert_date_filter_to_utc($date_string, $time_suffix) {
    if (empty($date_string)) {
        return '';
    }

    $display_timezone = oopspam_get_entries_display_timezone_object();

    try {
        $date = new DateTime($date_string . ' ' . $time_suffix, $display_timezone);
        $date->setTimezone(new DateTimeZone('UTC'));
        return $date->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        // Fall back to the raw concatenation if timezone conversion fails.
        return $date_string . ' ' . $time_suffix;
    }
}

function oopspamantispam_plugin_check($plugin)
{
    $result = false;
    switch ($plugin) {
        case 'nf':
            if (is_plugin_active('ninja-forms/ninja-forms.php')) {
                $result = true;
            }
            break;
        case 'cf7':
            if (is_plugin_active('contact-form-7/wp-contact-form-7.php')) {
                $result = true;
            }
            break;
        case 'gf':
            if (is_plugin_active('gravityforms/gravityforms.php')) {
                $result = true;
            }
            break;
        case 'el':
            if (is_plugin_active('elementor-pro/elementor-pro.php')) {
                $result = true;
            }
            break;
        case 'el_atomic':
            if (is_plugin_active('elementor-pro/elementor-pro.php')) {
                $result = true;
            }
            break;
        case 'br':
            $theme = wp_get_theme(); // gets the current theme
            if ('Bricks' == $theme->name || 'Bricks' == $theme->parent_theme) {
                $result = true;
            }
            break;
        case 'bricksforge':
            if (is_plugin_active('bricksforge/plugin.php') || class_exists('\Bricksforge\ProForms\Actions\Init')) {
                $result = true;
            }
            break;
        case 'eform':
            if (defined('IPT_EFORM_ABSPATH') || class_exists('IPT_FSQm_Form_Elements_Data')) {
                $result = true;
            }
            break;
        case 'wpbs':
            if (defined('WPBS_VERSION') || class_exists('WPBS_Form_Validator') || is_plugin_active('wp-booking-system-premium/index.php')) {
                $result = true;
            }
            break;
        case 'spectra':
            if (defined('UAGB_FILE') || defined('SPECTRA_PRO_VER') || class_exists('UAGB_Forms')) {
                $result = true;
            }
            break;
        case 'jfb':
            if (defined('JET_FORM_BUILDER_PATH') || function_exists('jet_fb_handler')) {
                $result = true;
            }
            break;
        case 'mbfs':
            if (defined('MBFS_VER') || class_exists('MBFS\Form')) {
                $result = true;
            }
            break;
        case 'ff':
            if (is_plugin_active('fluentformpro/fluentformpro.php') || is_plugin_active('fluentform/fluentform.php')) {
                $result = true;
            }
            break;
        case 'ws':
            if (is_plugin_active('ws-form-pro/ws-form.php') || is_plugin_active('ws-form/ws-form.php')) {
                $result = true;
            }
            break;
        case 'wpf':
            if (is_plugin_active('wpforms/wpforms.php') || is_plugin_active('wpforms-lite/wpforms.php')) {
                $result = true;
            }
            break;
        case 'fable':
            if (is_plugin_active('formidable/formidable.php') || is_plugin_active('formidable-pro/formidable-pro.php')) {
                $result = true;
            }
            break;
        case 'give':
            if (is_plugin_active('give/give.php')) {
                $result = true;
            }
            break;
        case 'wp-register':
            if (get_option('users_can_register')) {
                $result = true;
            }
            break;
        case 'woo':
            if (is_plugin_active('woocommerce/woocommerce.php')) {
                $result = true;
            }
            break;
        case 'ts':
            if (is_plugin_active('cred-frontend-editor/plugin.php')) {
                $result = true;
            }
            break;
        case 'pionet':
            if (is_plugin_active('piotnetforms-pro/piotnetforms-pro.php') || is_plugin_active('piotnetforms/piotnetforms.php')) {
                $result = true;
            }
            break;
        case 'kb':
            if (is_plugin_active('kadence-blocks/kadence-blocks.php') || is_plugin_active('kadence-blocks-pro/kadence-blocks-pro.php')) {
                $result = true;
            }
            break;
        case 'wpdis':
                if (is_plugin_active('wpdiscuz/class.WpdiscuzCore.php')) {
                    $result = true;
                }
            break;
        case 'mpoet':
                if (is_plugin_active('mailpoet/mailpoet.php')) {
                    $result = true;
                }
            break;
            case 'forminator':
                if (is_plugin_active('forminator/forminator.php')) {
                    $result = true;
                }
            break;
            case 'bd':
                if (function_exists('\Breakdance\Forms\Actions\registerAction') && class_exists('\Breakdance\Forms\Actions\Action')) {
                    $result = true;
                }
            break;
            case 'bb':
                if (is_plugin_active('bb-plugin/fl-builder.php')) {
                    $result = true;
                }
            break;
            case 'umember':
                if (is_plugin_active('ultimate-member/ultimate-member.php')) {
                    $result = true;
                }
            break;
            case 'mpress':
                if (is_plugin_active('memberpress/memberpress.php')) {
                    $result = true;
                }
            break;
            case 'pmp':
                if (is_plugin_active('paid-memberships-pro/paid-memberships-pro.php')) {
                    $result = true;
                }
            break;
            case 'jform':
                if (is_plugin_active('jetpack/jetpack.php')) {
                    $result = true;
                }
            break;
            case 'mc4wp':
                if (is_plugin_active('mailchimp-for-wp/mailchimp-for-wp.php')) {
                    $result = true;
                }
            break;
            case 'tnl':
                if (is_plugin_active('wp-mailinglist/wp-mailinglist.php') || is_plugin_active('newsletters-lite/wp-mailinglist.php')) {
                    $result = true;
                }
            break;
            case 'sure':
                if (is_plugin_active('sureforms/sureforms.php')) {
                    $result = true;
                }
            break;
            case 'surecart':
                if (is_plugin_active('surecart/surecart.php')) {
                    $result = true;
                }
            break;
            case 'fluentcart':
                if (is_plugin_active('fluent-cart/fluent-cart.php')) {
                    $result = true;
                }
            break;
            case 'quform':
                if (is_plugin_active('quform/quform.php')) {
                    $result = true;
                }
            break;
            case 'happyforms':
                if (is_plugin_active('happyforms-upgrade/happyforms-upgrade.php')) {
                    $result = true;
                }
            break;
            case 'buddypress':
                if (is_plugin_active('buddypress/bp-loader.php') || function_exists('buddypress')) {
                    $result = true;
                }
            break;
            case 'avada':
                $theme = wp_get_theme(); // gets the current theme
                if ('Avada' == $theme->name || 'Avada' == $theme->parent_theme) {
                    $result = true;
                }
            break;
            case 'metform':
                if (is_plugin_active('metform/metform.php')) {
                    $result = true;
                }
            break;
            case 'acf':
                if (is_plugin_active('advanced-custom-fields/acf.php') || is_plugin_active('advanced-custom-fields-pro/acf.php')) {
                    $result = true;
                }
            break;
            case 'superforms':
                if (is_plugin_active('super-forms/super-forms.php')) {
                    $result = true;
                }
            break;
    }

    return $result;
}

function oopspam_is_spamprotection_enabled($form_builder) {
    $options = get_option('oopspamantispam_settings');
    $wp_config_constants = array(
        'forminator' => 'OOPSPAM_IS_FORMINATOR_ACTIVATED',
        'mpoet' => 'OOPSPAM_IS_MPOET_ACTIVATED',
        'mc4wp' => 'OOPSPAM_IS_MC4WP_ACTIVATED',
        'tnl' => 'OOPSPAM_IS_TNL_ACTIVATED',
        'wpdis' => 'OOPSPAM_IS_WPDIS_ACTIVATED',
        'kb' => 'OOPSPAM_IS_KB_ACTIVATED',
        'nj' => 'OOPSPAM_IS_NJ_ACTIVATED',
        'pionet' => 'OOPSPAM_IS_PIONET_ACTIVATED',
        'ts' => 'OOPSPAM_IS_TS_ACTIVATED',
        'fable' => 'OOPSPAM_IS_FABLE_ACTIVATED',
        'gf' => 'OOPSPAM_IS_GF_ACTIVATED',
        'el' => 'OOPSPAM_IS_EL_ACTIVATED',
        'el_atomic' => 'OOPSPAM_IS_EL_ATOMIC_ACTIVATED',
        'bd' => 'OOPSPAM_IS_BD_ACTIVATED',
        'br' => 'OOPSPAM_IS_BR_ACTIVATED',
        'bricksforge' => 'OOPSPAM_IS_BRICKSFORGE_ACTIVATED',
        'eform' => 'OOPSPAM_IS_EFORM_ACTIVATED',
        'wpbs' => 'OOPSPAM_IS_WPBS_ACTIVATED',
        'spectra' => 'OOPSPAM_IS_SPECTRA_ACTIVATED',
        'jfb' => 'OOPSPAM_IS_JFB_ACTIVATED',
        'mbfs' => 'OOPSPAM_IS_MBFS_ACTIVATED',
        'ws' => 'OOPSPAM_IS_WS_ACTIVATED',
        'wpf' => 'OOPSPAM_IS_WPF_ACTIVATED',
        'ff' => 'OOPSPAM_IS_FF_ACTIVATED',
        'cf7' => 'OOPSPAM_IS_CF7_ACTIVATED',
        'give' => 'OOPSPAM_IS_GIVE_ACTIVATED',
        'wpregister' => 'OOPSPAM_IS_WPREGISTER_ACTIVATED',
        'woo' => 'OOPSPAM_IS_WOO_ACTIVATED',
        'bb' => 'OOPSPAM_IS_BB_ACTIVATED',
        'umember' => 'OOPSPAM_IS_UMEMBER_ACTIVATED',
        'pmp' => 'OOPSPAM_IS_PMP_ACTIVATED',
        'mpress' => 'OOPSPAM_IS_MPRESS_ACTIVATED',
        'sure' => 'OOPSPAM_IS_SURE_ACTIVATED',
        'surecart' => 'OOPSPAM_IS_SURECART_ACTIVATED',
        'fluentcart' => 'OOPSPAM_IS_FLUENTCART_ACTIVATED',
        'jform' => 'OOPSPAM_IS_JFORM_ACTIVATED',
        'quform' => 'OOPSPAM_IS_QUFORM_ACTIVATED',
        'happyforms' => 'OOPSPAM_IS_HAPPYFORMS_ACTIVATED',
        'buddypress' => 'OOPSPAM_IS_BUDDYPRESS_ACTIVATED',
        'avada' => 'OOPSPAM_IS_AVADA_ACTIVATED',
        'metform' => 'OOPSPAM_IS_METFORM_ACTIVATED',
        'acf' => 'OOPSPAM_IS_ACF_ACTIVATED',
        'superforms' => 'OOPSPAM_IS_SUPERFORMS_ACTIVATED'
    );

    // Check if there's a constant defined for this form builder
    if (isset($wp_config_constants[$form_builder]) && defined($wp_config_constants[$form_builder])) {
        return constant($wp_config_constants[$form_builder]);
    }

    // Map form builder to option name
    $option_map = array(
        'forminator' => 'oopspam_is_forminator_activated',
        'mpoet' => 'oopspam_is_mpoet_activated',
        'mc4wp' => 'oopspam_is_mc4wp_activated',
        'tnl' => 'oopspam_is_tnl_activated',
        'wpdis' => 'oopspam_is_wpdis_activated',
        'kb' => 'oopspam_is_kb_activated',
        'nj' => 'oopspam_is_nj_activated',
        'pionet' => 'oopspam_is_pionet_activated',
        'ts' => 'oopspam_is_ts_activated',
        'fable' => 'oopspam_is_fable_activated',
        'gf' => 'oopspam_is_gf_activated',
        'el' => 'oopspam_is_el_activated',
        'el_atomic' => 'oopspam_is_el_atomic_activated',
        'bd' => 'oopspam_is_bd_activated',
        'br' => 'oopspam_is_br_activated',
        'bricksforge' => 'oopspam_is_bricksforge_activated',
        'eform' => 'oopspam_is_eform_activated',
        'wpbs' => 'oopspam_is_wpbs_activated',
        'spectra' => 'oopspam_is_spectra_activated',
        'jfb' => 'oopspam_is_jfb_activated',
        'mbfs' => 'oopspam_is_mbfs_activated',
        'ws' => 'oopspam_is_ws_activated',
        'wpf' => 'oopspam_is_wpf_activated',
        'ff' => 'oopspam_is_ff_activated',
        'cf7' => 'oopspam_is_cf7_activated',
        'give' => 'oopspam_is_give_activated',
        'wpregister' => 'oopspam_is_wpregister_activated',
        'woo' => 'oopspam_is_woo_activated',
        'bb' => 'oopspam_is_bb_activated',
        'umember' => 'oopspam_is_umember_activated',
        'pmp' => 'oopspam_is_pmp_activated',
        'mpress' => 'oopspam_is_mpress_activated',
        'sure' => 'oopspam_is_sure_activated',
        'surecart' => 'oopspam_is_surecart_activated',
        'fluentcart' => 'oopspam_is_fluentcart_activated',
        'jform' => 'oopspam_is_jform_activated',
        'quform' => 'oopspam_is_quform_activated',
        'happyforms' => 'oopspam_is_happyforms_activated',
        'buddypress' => 'oopspam_is_buddypress_activated',
        'avada' => 'oopspam_is_avada_activated',
        'metform' => 'oopspam_is_metform_activated',
        'acf' => 'oopspam_is_acf_activated',
        'superforms' => 'oopspam_is_superforms_activated'
    );

    $option_name = isset($option_map[$form_builder]) ? $option_map[$form_builder] : $form_builder;
    return isset($options[$option_name]) && $options[$option_name];
}

// Option name used by the core "Connectors" screen (WordPress 7.0+) to store the oopspam API key.
if (!defined('OOPSPAM_CONNECTOR_API_KEY')) {
    define('OOPSPAM_CONNECTOR_API_KEY', 'oopspam_api_key');
}

function oopspamantispam_get_key() {
    // 1) Highest priority: constant defined in wp-config.php.
    if (defined('OOPSPAM_API_KEY')) {
        return OOPSPAM_API_KEY;
    }

    // 2) oopspam settings page.
    $options = get_option('oopspamantispam_settings');
    if (isset($options['oopspam_api_key']) && '' !== $options['oopspam_api_key']) {
        return $options['oopspam_api_key'];
    }

    // 3) Low priority fallback: key saved on the core Connectors screen
    //    (Settings > Connectors, WordPress 7.0+), registered by oopspam-connectors.php.
    $connector_key = get_option(OOPSPAM_CONNECTOR_API_KEY, '');
    if (is_string($connector_key) && '' !== $connector_key) {
        return $connector_key;
    }

    return '';
}

function oopspamantispam_get_spamscore_threshold()
{
    $options = get_option('oopspamantispam_settings');
    $currentThreshold = (isset($options['oopspam_spam_score_threshold'])) ? (int) $options['oopspam_spam_score_threshold'] : 3;
    return $currentThreshold;
}

function oopspamantispam_get_folder_for_spam()
{
    $options = get_option('oopspamantispam_settings');
    $currentFolder = (isset($options['oopspam_spam_movedspam_to_folder'])) ? $options['oopspam_spam_movedspam_to_folder'] : "spam";
    return $currentFolder;
}

function oopspamantispam_checkIfValidKey()
{
    $apiKey = oopspamantispam_get_key();
    if (empty($apiKey)) {
        return false;
    }
    return $apiKey;
}

function oopspamantispam_get_ip() {
    $privacyOptions = get_option('oopspamantispam_privacy_settings');
    
    $ipaddress = '';
    // When oopspam_is_check_for_ip is enabled, we should NOT capture IP addresses for privacy
    // Check for both string "on" (from checkbox) and boolean true
    if (isset($privacyOptions['oopspam_is_check_for_ip']) && 
        ($privacyOptions['oopspam_is_check_for_ip'] === true || $privacyOptions['oopspam_is_check_for_ip'] === 'on')) {
        return '';
    }
    
    // Get the actual remote address first
    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // Only trust proxy headers if explicitly configured to do so
    $trust_proxy_headers = false;
    
    // Check wp-config.php constant first (takes precedence)
    if (defined('OOPSPAM_TRUST_PROXY_HEADERS')) {
        $trust_proxy_headers = OOPSPAM_TRUST_PROXY_HEADERS;
    } else {
        // Check UI setting
        $misc_options = get_option('oopspamantispam_misc_settings');
        $trust_proxy_headers = isset($misc_options['oopspam_trust_proxy_headers']);
    }
    
    if ($trust_proxy_headers) {
        $headers = [
            'HTTP_CF_CONNECTING_IP',    // Cloudflare
            'HTTP_X_SUCURI_CLIENTIP',   // Sucuri
            'HTTP_TRUE_CLIENT_IP',      // Cloudflare Enterprise / Akamai
            'HTTP_FASTLY_CLIENT_IP',    // Fastly
            'HTTP_X_REAL_IP',           // Nginx proxy / Generic
            'HTTP_X_CLUSTER_CLIENT_IP', // Rackspace / Riverbed
            'HTTP_X_FORWARDED_FOR',     // Most proxies (AWS, Azure, etc.)
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_CLIENT_IP'
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ipaddress = $_SERVER[$header];
                break;
            }
        }
    }
    
    // Always fall back to REMOTE_ADDR if no proxy headers or not configured to trust them
    if (empty($ipaddress)) {
        $ipaddress = $remote_addr;
    }
    
    // If IP is a comma-separated list, get the first one
    if (strpos($ipaddress, ',') !== false) {
        $ipaddress = trim(explode(',', $ipaddress)[0]);
    }
    
    // Validate IP address
    if (!filter_var($ipaddress, FILTER_VALIDATE_IP)) {
        $ipaddress = '::1'; // localhost IPv6
    }
    
    return $ipaddress;
}

/** Normalise a country code to lowercase ISO alpha-2, or '' when unknown. */
function oopspam_normalize_country_code($code)
{
    if (!is_string($code)) {
        return '';
    }

    $code = strtolower(trim($code));

    if (!preg_match('/^[a-z]{2}$/', $code)) {
        return '';
    }

    if (in_array($code, array('xx', 't1'), true)) {
        return '';
    }

    return $code;
}

/** Remember the country the API reported for the entry being logged. */
function oopspam_set_last_country_code($code)
{
    $GLOBALS['oopspam_last_country_code'] = oopspam_normalize_country_code($code);
}

/** Country the API reported for the entry being logged, or ''. */
function oopspam_get_last_country_code()
{
    return isset($GLOBALS['oopspam_last_country_code']) ? $GLOBALS['oopspam_last_country_code'] : '';
}

/** Country reported by the CDN for the current request, or ''. */
function oopspam_request_country_code()
{
    if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
        return oopspam_normalize_country_code(wp_unslash($_SERVER['HTTP_CF_IPCOUNTRY']));
    }

    return '';
}

/** Resolve an IP's country locally: CDN header, filter, then stored entries. */
function oopspam_get_country_code_for_ip($ip)
{
    $ip = trim((string) $ip);

    if ('' === $ip) {
        return '';
    }

    // Private and reserved addresses have no country.
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return '';
    }

    if ($ip === oopspamantispam_get_ip()) {
        $request_country = oopspam_request_country_code();

        if ('' !== $request_country) {
            return $request_country;
        }
    }

    $cache_key = 'oopspam_geo_' . md5($ip);
    $cached = get_transient($cache_key);

    if (is_string($cached)) {
        return $cached; // An empty string is a cached miss.
    }

    /** Filters the resolved country so sites can plug in a local GeoIP database. */
    $code = oopspam_normalize_country_code(apply_filters('oopspam_geo_country_code', '', $ip));

    if ('' === $code) {
        $code = oopspam_get_stored_country_for_ip($ip);
    }

    set_transient($cache_key, $code, '' === $code ? HOUR_IN_SECONDS : 30 * DAY_IN_SECONDS);

    return $code;
}

/** Last country stored for this IP by an earlier submission. */
function oopspam_get_stored_country_for_ip($ip)
{
    $ip = trim((string) $ip);

    if ('' === $ip) {
        return '';
    }

    global $wpdb;

    $tables = array(
        $wpdb->prefix . 'oopspam_frm_spam_entries',
        $wpdb->prefix . 'oopspam_frm_ham_entries',
    );

    // Column may not exist yet if dbDelta has not run; never error out.
    $suppress = $wpdb->suppress_errors(true);

    foreach ($tables as $table) {
        $code = $wpdb->get_var($wpdb->prepare(
            "SELECT country FROM " . esc_sql($table) . " WHERE ip = %s AND country IS NOT NULL AND country <> '' ORDER BY id DESC LIMIT 1",
            $ip
        ));

        if (is_string($code) && '' !== $code) {
            $wpdb->suppress_errors($suppress);

            return oopspam_normalize_country_code($code);
        }
    }

    $wpdb->suppress_errors($suppress);

    return '';
}

/** Country code to store with an entry. */
function oopspam_entry_country_code($frmEntry)
{
    if (isset($frmEntry['Country'])) {
        $code = oopspam_normalize_country_code($frmEntry['Country']);

        if ('' !== $code) {
            return $code;
        }
    }

    $code = oopspam_get_last_country_code();

    if ('' !== $code) {
        return $code;
    }

    return oopspam_request_country_code();
}

function oopspam_store_spam_submission($frmEntry, $reason)
{
    // Check if constant is defined in wp-config.php
    if (defined('OOPSPAM_DISABLE_LOCAL_LOGGING')) {
        if (OOPSPAM_DISABLE_LOCAL_LOGGING) {
            return;
        }
    } else {
        // Fallback to settings option
        $options = get_option('oopspamantispam_settings');
        if (isset($options['oopspam_disable_local_logging'])) {
            return;
        }
    }
    global $wpdb;
    $table_name = $wpdb->prefix . 'oopspam_frm_spam_entries';
    
    // Enrich raw entry with HTTP headers and request metadata
    $extra_metadata = isset($frmEntry["OrderMetadata"]) ? $frmEntry["OrderMetadata"] : array();
    $enriched_raw_entry = oopspam_enrich_raw_entry($frmEntry["RawEntry"], $extra_metadata);
    $sanitized_form_id = isset($frmEntry["FormId"]) ? sanitize_text_field(wp_unslash((string) $frmEntry["FormId"])) : '';
    
    $data = array(
        'message' => $frmEntry["Message"],
        'ip' => $frmEntry["IP"],
        'country' => oopspam_entry_country_code($frmEntry),
        'email' => $frmEntry["Email"],
        'score' => $frmEntry["Score"],
        'raw_entry' => $enriched_raw_entry,
        'form_id' => $sanitized_form_id,
        'reason' => $reason,
        'date' => current_time('mysql', true)
    );
    $format = array('%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s');
    $wpdb->insert($table_name, $data, $format);

    // Check threshold-based spam report and send immediately if threshold is met
    oopspam_maybe_send_threshold_spam_report();
}

/**
 * Build the HTML content for the Spam Summary Report.
 */
function oopspam_build_spam_report_email($is_test = false) {
    global $wpdb;
    
    // Ensure MySQL returns TIMESTAMP values in UTC
    oopspam_ensure_mysql_utc_timezone();
    
    $table_name = $wpdb->prefix . 'oopspam_frm_spam_entries';
    $site_name = get_bloginfo('name');
    $site_url = get_bloginfo('url');

    if ($is_test) {
        // Use sample data for test emails
        $total_spam = 42;
        $entries = array(
            (object) array('email' => 'spammer@example.com', 'ip' => '192.168.1.100', 'message' => 'Hi, I want to offer you a great deal on pharmaceuticals...', 'reason' => 'Spam score too high', 'date' => current_time('mysql')),
            (object) array('email' => 'bot@test.com', 'ip' => '10.0.0.1', 'message' => 'Click here to win a prize!', 'reason' => 'Blocked keyword', 'date' => date('Y-m-d H:i:s', strtotime('-1 hour'))),
            (object) array('email' => 'fake@domain.net', 'ip' => '172.16.0.5', 'message' => '', 'reason' => 'Rate limited', 'date' => date('Y-m-d H:i:s', strtotime('-3 hours'))),
        );
    } else {
        $last_sent = oopspam_spam_report_last_sent();
        $total_spam = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM " . esc_sql($table_name) . " WHERE date > %s",
            $last_sent
        ));
        $entries = $wpdb->get_results($wpdb->prepare(
            "SELECT email, ip, message, reason, date FROM " . esc_sql($table_name) . " WHERE date > %s ORDER BY date DESC LIMIT 10",
            $last_sent
        ));
    }

    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"></head>
    <body style="margin:0; padding:0; background-color:#f2f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f2f4f6; padding:40px 0;">
            <tr><td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#1d2327; padding:24px 30px;">
                            <h1 style="color:#ffffff; margin:0; font-size:22px;">
                                <?php echo $is_test ? '🧪 ' : ''; ?><?php echo esc_html__('Spam Report', 'oopspam-anti-spam'); ?>
                            </h1>
                            <p style="color:#a7aaad; margin:6px 0 0; font-size:14px;"><?php echo esc_html($site_name); ?></p>
                        </td>
                    </tr>
                    <!-- Summary -->
                    <tr>
                        <td style="padding:30px;">
                            <?php if ($is_test): ?>
                            <div style="background-color:#fcf0e3; border-left:4px solid #dba617; padding:12px 16px; margin-bottom:20px; border-radius:0 4px 4px 0;">
                                <strong><?php echo esc_html__('This is a test email.', 'oopspam-anti-spam'); ?></strong> 
                                <?php echo esc_html__('The data below is sample data for preview purposes.', 'oopspam-anti-spam'); ?>
                            </div>
                            <?php endif; ?>

                            <div style="background-color:#fafafa; border-radius:6px; padding:20px; text-align:center; margin-bottom:24px;">
                                <p style="margin:0; font-size:14px; color:#646970;"><?php echo esc_html__('Total Spam Entries', 'oopspam-anti-spam'); ?></p>
                                <p style="margin:8px 0 0; font-size:36px; font-weight:bold; color:#d63638;"><?php echo esc_html($total_spam); ?></p>
                            </div>

                            <?php if (!empty($entries)): ?>
                            <h3 style="margin:0 0 12px; font-size:16px; color:#1d2327;"><?php echo esc_html__('Recent Spam Entries', 'oopspam-anti-spam'); ?></h3>
                            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:13px;">
                                <thead>
                                    <tr style="background-color:#f0f0f1;">
                                        <th style="text-align:left; padding:10px; border-bottom:2px solid #c3c4c7;"><?php echo esc_html__('Email', 'oopspam-anti-spam'); ?></th>
                                        <th style="text-align:left; padding:10px; border-bottom:2px solid #c3c4c7;"><?php echo esc_html__('IP', 'oopspam-anti-spam'); ?></th>
                                        <th style="text-align:left; padding:10px; border-bottom:2px solid #c3c4c7;"><?php echo esc_html__('Message', 'oopspam-anti-spam'); ?></th>
                                        <th style="text-align:left; padding:10px; border-bottom:2px solid #c3c4c7;"><?php echo esc_html__('Reason', 'oopspam-anti-spam'); ?></th>
                                        <th style="text-align:left; padding:10px; border-bottom:2px solid #c3c4c7;"><?php echo esc_html__('Date', 'oopspam-anti-spam'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($entries as $entry):
                                        $msg = isset($entry->message) ? trim($entry->message) : '';
                                        if ($msg === '') {
                                            $msg_display = '—';
                                        } elseif (function_exists('mb_strlen') && function_exists('mb_substr')) {
                                            $msg_display = mb_strlen($msg) > 100 ? mb_substr($msg, 0, 100) . '…' : $msg;
                                        } else {
                                            // mbstring unavailable: fall back to byte-based functions.
                                            $msg_display = strlen($msg) > 100 ? substr($msg, 0, 100) . '…' : $msg;
                                        }
                                        $formatted_entry_date = oopspam_format_entry_datetime($entry->date);
                                    ?>
                                    <tr>
                                        <td style="padding:10px; border-bottom:1px solid #e0e0e0;"><?php echo esc_html($entry->email ?: '—'); ?></td>
                                        <td style="padding:10px; border-bottom:1px solid #e0e0e0;"><?php echo esc_html($entry->ip ?: '—'); ?></td>
                                        <td style="padding:10px; border-bottom:1px solid #e0e0e0; color:#646970;"><?php echo esc_html($msg_display); ?></td>
                                        <td style="padding:10px; border-bottom:1px solid #e0e0e0;"><?php echo esc_html($entry->reason ?: '—'); ?></td>
                                        <td style="padding:10px; border-bottom:1px solid #e0e0e0; white-space:nowrap;"><?php echo esc_html($formatted_entry_date); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if ($total_spam > 10 && !$is_test): ?>
                            <p style="color:#646970; font-size:13px; margin-top:10px;">
                                <?php echo sprintf(esc_html__('Showing 10 of %d entries. View all entries in your WordPress dashboard.', 'oopspam-anti-spam'), $total_spam); ?>
                            </p>
                            <?php endif; ?>
                            <?php else: ?>
                            <p style="color:#646970;"><?php echo esc_html__('No spam entries found for this period.', 'oopspam-anti-spam'); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f0f0f1; padding:20px 30px; text-align:center;">
                            <p style="margin:0; font-size:13px; color:#646970;">
                                <?php echo sprintf(
                                    esc_html__('This report was generated by oopspam Anti-Spam on %s', 'oopspam-anti-spam'),
                                    '<a href="' . esc_url($site_url) . '" style="color:#2271b1;">' . esc_html($site_name) . '</a>'
                                ); ?>
                            </p>
                            <p style="margin:8px 0 0; font-size:12px; color:#a7aaad;">
                                <?php echo esc_html__('To change report settings, go to oopspam Anti-Spam > Misc in your WordPress dashboard.', 'oopspam-anti-spam'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </td></tr>
        </table>
    </body>
    </html>
    <?php
    return array(
        'html'        => ob_get_clean(),
        'total_spam'  => $total_spam,
    );
}

/**
 * Check if threshold-based spam report should be sent immediately.
 * Called after each spam entry is stored.
 */
function oopspam_maybe_send_threshold_spam_report() {
    $options = get_option('oopspamantispam_misc_settings', array());
    $frequency = isset($options['oopspam_spam_report_frequency']) ? $options['oopspam_spam_report_frequency'] : 'disabled';

    if ($frequency !== 'threshold') {
        return;
    }

    $raw_emails = isset($options['oopspam_spam_report_email']) ? $options['oopspam_spam_report_email'] : '';
    $emails = array_filter(array_map(function($e) {
        return sanitize_email(trim($e));
    }, explode(',', $raw_emails)));

    if (empty($emails)) {
        return;
    }

    $threshold = isset($options['oopspam_spam_report_threshold_count']) ? (int) $options['oopspam_spam_report_threshold_count'] : 10;
    $threshold = max(1, $threshold);

    // Use a dedicated counter for threshold mode so the count resets after each sent report.
    $current_count = (int) get_option('oopspam_spam_report_threshold_counter', 0);
    $current_count++;

    if ($current_count < $threshold) {
        update_option('oopspam_spam_report_threshold_counter', $current_count, false);
        return;
    }

        $subject_template = isset($options['oopspam_spam_report_subject']) && !empty($options['oopspam_spam_report_subject'])
            ? $options['oopspam_spam_report_subject']
            : 'Your spam report for {{site_name}}';

        $result  = oopspam_build_spam_report_email(false);
        $html    = $result['html'];
        $subject = str_replace(
            array('{{site_name}}', '{{total_spam_count}}'),
            array(get_bloginfo('name'), $result['total_spam']),
            $subject_template
        );
        $headers = array('Content-Type: text/html; charset=UTF-8');

    $sent = wp_mail($emails, $subject, $html, $headers);

    if ($sent) {
        oopspam_spam_report_mark_sent();
        update_option('oopspam_spam_report_threshold_counter', 0, false);
    } else {
        // Preserve current count to retry sending on the next submission.
        update_option('oopspam_spam_report_threshold_counter', $current_count, false);
    }
}

function oopspam_store_ham_submission($frmEntry)
{
    // Check if constant is defined in wp-config.php
    if (defined('OOPSPAM_DISABLE_LOCAL_LOGGING')) {
        if (OOPSPAM_DISABLE_LOCAL_LOGGING) {
            return;
        }
    } else {
        // Fallback to settings option
        $options = get_option('oopspamantispam_settings');
        if (isset($options['oopspam_disable_local_logging'])) {
            return;
        }
    }


    global $wpdb;

    $gclid = oopspam_get_gclid_from_url();
    
    // Enrich raw entry with HTTP headers and request metadata
    $extra_metadata = isset($frmEntry["OrderMetadata"]) ? $frmEntry["OrderMetadata"] : array();
    $enriched_raw_entry = oopspam_enrich_raw_entry($frmEntry["RawEntry"], $extra_metadata);
    $sanitized_form_id = isset($frmEntry["FormId"]) ? sanitize_text_field(wp_unslash((string) $frmEntry["FormId"])) : '';

    $table_name = $wpdb->prefix . 'oopspam_frm_ham_entries';
    $data = array(
        'message' => $frmEntry["Message"],
        'ip' => $frmEntry["IP"],
        'country' => oopspam_entry_country_code($frmEntry),
        'email' => $frmEntry["Email"],
        'score' => $frmEntry["Score"],
        'raw_entry' => $enriched_raw_entry,
        'form_id' => $sanitized_form_id,
        'gclid' => $gclid,
        'date' => current_time('mysql', true)
    );
    $format = array('%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s');
    $wpdb->insert($table_name, $data, $format);

}

function oopspam_get_gclid_from_url() {
    $referer_url = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    if (!empty($referer_url)) {
        $url_parts = wp_parse_url($referer_url);
        if (!empty($url_parts['query'])) {
            parse_str($url_parts['query'], $query_params);
            return isset($query_params['gclid']) ? sanitize_text_field($query_params['gclid']) : '';
        }
    }
    return '';
}

/**
 * Captures HTTP headers and other request metadata useful for spam/abuse/fraud detection.
 * This information is stored alongside form entries to help with analysis and debugging.
 *
 * @return array Associative array containing request metadata
 */
function oopspam_get_request_metadata() {
    $metadata = array();
    
    // User Agent 
    $metadata['user_agent'] = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
    
    // Referer header
    $metadata['referer'] = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw($_SERVER['HTTP_REFERER']) : '';
    
    // Request Method
    $metadata['request_method'] = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field($_SERVER['REQUEST_METHOD']) : '';
    
    // Accept Language 
    $metadata['accept_language'] = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE']) : '';
    
    // Accept Encoding
    $metadata['accept_encoding'] = isset($_SERVER['HTTP_ACCEPT_ENCODING']) ? sanitize_text_field($_SERVER['HTTP_ACCEPT_ENCODING']) : '';
    
    // Accept header
    $metadata['accept'] = isset($_SERVER['HTTP_ACCEPT']) ? sanitize_text_field($_SERVER['HTTP_ACCEPT']) : '';
    
    // Content Type
    $metadata['content_type'] = isset($_SERVER['CONTENT_TYPE']) ? sanitize_text_field($_SERVER['CONTENT_TYPE']) : '';
    
    // Origin header 
    $metadata['origin'] = isset($_SERVER['HTTP_ORIGIN']) ? esc_url_raw($_SERVER['HTTP_ORIGIN']) : '';
    
    // X-Requested-With 
    $metadata['x_requested_with'] = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? sanitize_text_field($_SERVER['HTTP_X_REQUESTED_WITH']) : '';
    
    // Connection type
    $metadata['connection'] = isset($_SERVER['HTTP_CONNECTION']) ? sanitize_text_field($_SERVER['HTTP_CONNECTION']) : '';
    
    // Upgrade header
    $metadata['upgrade'] = isset($_SERVER['HTTP_UPGRADE']) ? sanitize_text_field($_SERVER['HTTP_UPGRADE']) : '';
    
    // Request URI/Page 
    $metadata['request_uri'] = isset($_SERVER['REQUEST_URI']) ? esc_url_raw($_SERVER['REQUEST_URI']) : '';
    
    // Host
    $metadata['host'] = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field($_SERVER['HTTP_HOST']) : '';
    
    // Sec-Fetch headers (modern browsers) 
    $metadata['sec_fetch_mode'] = isset($_SERVER['HTTP_SEC_FETCH_MODE']) ? sanitize_text_field($_SERVER['HTTP_SEC_FETCH_MODE']) : '';
    $metadata['sec_fetch_site'] = isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? sanitize_text_field($_SERVER['HTTP_SEC_FETCH_SITE']) : '';
    $metadata['sec_fetch_dest'] = isset($_SERVER['HTTP_SEC_FETCH_DEST']) ? sanitize_text_field($_SERVER['HTTP_SEC_FETCH_DEST']) : '';
    $metadata['sec_fetch_user'] = isset($_SERVER['HTTP_SEC_FETCH_USER']) ? sanitize_text_field($_SERVER['HTTP_SEC_FETCH_USER']) : '';
    
    // Sec-CH-UA headers (Client Hints) 
    $metadata['sec_ch_ua'] = isset($_SERVER['HTTP_SEC_CH_UA']) ? sanitize_text_field($_SERVER['HTTP_SEC_CH_UA']) : '';
    $metadata['sec_ch_ua_mobile'] = isset($_SERVER['HTTP_SEC_CH_UA_MOBILE']) ? sanitize_text_field($_SERVER['HTTP_SEC_CH_UA_MOBILE']) : '';
    $metadata['sec_ch_ua_platform'] = isset($_SERVER['HTTP_SEC_CH_UA_PLATFORM']) ? sanitize_text_field($_SERVER['HTTP_SEC_CH_UA_PLATFORM']) : '';
    
    // Cache-Control
    $metadata['cache_control'] = isset($_SERVER['HTTP_CACHE_CONTROL']) ? sanitize_text_field($_SERVER['HTTP_CACHE_CONTROL']) : '';
    
    // DNT (Do Not Track)
    $metadata['dnt'] = isset($_SERVER['HTTP_DNT']) ? sanitize_text_field($_SERVER['HTTP_DNT']) : '';
    
    // Cloudflare-specific 
    $metadata['cf_ray'] = isset($_SERVER['HTTP_CF_RAY']) ? sanitize_text_field($_SERVER['HTTP_CF_RAY']) : '';
    $metadata['cf_ipcountry'] = isset($_SERVER['HTTP_CF_IPCOUNTRY']) ? sanitize_text_field($_SERVER['HTTP_CF_IPCOUNTRY']) : '';
    $metadata['cf_visitor'] = isset($_SERVER['HTTP_CF_VISITOR']) ? sanitize_text_field($_SERVER['HTTP_CF_VISITOR']) : '';
    
    // Proxy-related headers 
    $metadata['x_forwarded_for'] = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? sanitize_text_field($_SERVER['HTTP_X_FORWARDED_FOR']) : '';
    $metadata['x_forwarded_proto'] = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? sanitize_text_field($_SERVER['HTTP_X_FORWARDED_PROTO']) : '';
    $metadata['x_real_ip'] = isset($_SERVER['HTTP_X_REAL_IP']) ? sanitize_text_field($_SERVER['HTTP_X_REAL_IP']) : '';
    
    // Server port and protocol
    $metadata['server_port'] = isset($_SERVER['SERVER_PORT']) ? intval($_SERVER['SERVER_PORT']) : '';
    $metadata['server_protocol'] = isset($_SERVER['SERVER_PROTOCOL']) ? sanitize_text_field($_SERVER['SERVER_PROTOCOL']) : '';
    $metadata['https'] = isset($_SERVER['HTTPS']) ? sanitize_text_field($_SERVER['HTTPS']) : '';
    
    // Timestamp of the request (server time)
    $metadata['request_time'] = isset($_SERVER['REQUEST_TIME']) ? intval($_SERVER['REQUEST_TIME']) : time();
    $metadata['request_time_float'] = isset($_SERVER['REQUEST_TIME_FLOAT']) ? floatval($_SERVER['REQUEST_TIME_FLOAT']) : microtime(true);
    
    // Remote port 
    $metadata['remote_port'] = isset($_SERVER['REMOTE_PORT']) ? intval($_SERVER['REMOTE_PORT']) : '';
    
    // Remove empty values to keep the data clean
    $metadata = array_filter($metadata, function($value) {
        return $value !== '' && $value !== null;
    });
    
    return $metadata;
}

/**
 * Whether a form field name looks like a password or payment card field.
 *
 * @param string $name Field name, key or label.
 * @return bool
 */
function oopspam_is_sensitive_field_name($name) {
    if (!is_scalar($name)) {
        return false;
    }

    $name = strtolower(trim((string) $name));
    if ('' === $name) {
        return false;
    }

    // Token boundaries keep look-alikes such as "passport", "card_note" or
    // "acc_num_items" from being redacted.
    $pattern = '/password|passwd|passphrase|user_pass([^a-z]|$)|(^|[^a-z])(pass|pwd|pw)\d*([^a-z]|$)'
        . '|cvv|cvc|card[\s_\-]?(number|num|no|expiry|exp|code|cvv|cvc)([^a-z]|$)'
        . '|(^|[^a-z])cc[\s_\-]?(num|number|exp|expiry|cvv|cvc)([^a-z]|$)'
        . '|security[\s_\-]?code([^a-z]|$)|(account|routing)[\s_\-]?(number|num|no)([^a-z]|$)'
        . '|(^|[^a-z])iban([^a-z]|$)/';

    return (bool) preg_match($pattern, $name);
}

/**
 * Replace password and payment card values in submitted form data.
 *
 * Handles the formats integrations store: plain key => value pairs,
 * key => array('value' => ..., 'label' => ...) and lists of
 * array('name' => ..., 'value' => ...). Values are replaced, not removed,
 * so admins can still see that the field was submitted.
 *
 * @param mixed $data Decoded form data.
 * @return mixed
 */
function oopspam_redact_sensitive_fields($data) {
    if (!is_array($data)) {
        return $data;
    }

    $redacted = '[redacted]';

    // A field descriptor such as array('name' => 'pass1', 'value' => '...').
    if (array_key_exists('value', $data)) {
        foreach (array('name', 'key', 'label', 'id') as $label_key) {
            if (isset($data[$label_key]) && oopspam_is_sensitive_field_name($data[$label_key])) {
                $data['value'] = $redacted;
                break;
            }
        }
    }

    foreach ($data as $key => $value) {
        if (is_string($key) && 'value' !== $key && oopspam_is_sensitive_field_name($key)) {
            $data[$key] = $redacted;
            continue;
        }

        if (is_array($value)) {
            $data[$key] = oopspam_redact_sensitive_fields($value);
        }
    }

    return $data;
}

/**
 * Enriches a raw entry with HTTP headers and request metadata.
 *
 * @param string $raw_entry The original raw entry (JSON encoded form data)
 * @param array  $extra_request_metadata Optional extra metadata to merge into request_metadata (e.g., order_metadata).
 * @return string JSON encoded data with form fields and request metadata
 */
function oopspam_enrich_raw_entry($raw_entry, $extra_request_metadata = array()) {
    // Decode the original raw entry
    $form_data = json_decode($raw_entry, true);
    
    // If decoding failed, use the raw string as-is
    if ($form_data === null) {
        $form_data = $raw_entry;
    }

    // Never store passwords or payment card data in the entry logs.
    $form_data = oopspam_redact_sensitive_fields($form_data);
    
    // Get request metadata
    $metadata = oopspam_get_request_metadata();

    // Merge any extra request metadata (e.g., order_metadata for WooCommerce)
    if (!empty($extra_request_metadata) && is_array($extra_request_metadata)) {
        $metadata = array_merge($metadata, $extra_request_metadata);
    }
    
    // Create enriched entry structure
    $enriched_entry = array(
        'form_fields' => $form_data,
        'request_metadata' => $metadata
    );
    
    return json_encode($enriched_entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Human-readable integration name for a $type passed to oopspamantispam_call_OOPSpam().
 *
 * Shown as the first part of the "Form Id" column in the Spam/Valid Entries
 * tables. Empty string when the type is unknown, so unknown integrations simply
 * do not show a name instead of showing a raw key.
 *
 * @param string $type The integration identifier.
 * @return string
 */
function oopspam_integration_name($type) {
    $names = array(
        'acf'                   => 'ACF Frontend Forms',
        'avada'                 => 'Avada Forms',
        'bb'                    => 'Beaver Builder',
        'breakdance'            => 'Breakdance Forms',
        'bricks'                => 'Bricks Forms',
        'bricksforge'           => 'Bricksforge Forms',
        'buddypress'            => 'BuddyPress',
        'cf7'                   => 'Contact Form 7',
        'comment'               => 'WordPress Comments',
        'custom'                => 'Custom Form',
        'discuz'                => 'WPDiscuz',
        'eform'                 => 'eForm Form Builder',
        'elementor'             => 'Elementor Forms',
        'elementor-atomic'      => 'Elementor Atomic Forms',
        'fluent'                => 'Fluent Forms',
        'fluentcart'            => 'FluentCart',
        'formidable'            => 'Formidable Forms',
        'forminator'            => 'Forminator',
        'give'                  => 'GiveWP',
        'gravity'               => 'Gravity Forms',
        'happyforms'            => 'Happy Forms',
        'jform'                 => 'Jetpack Form',
        'jfb'                   => 'JetFormBuilder',
        'kadence'               => 'Kadence Forms',
        'mailpoet'              => 'MailPoet',
        'mbfs'                  => 'Meta Box Frontend',
        'mc4wp'                 => 'Mailchimp for WordPress',
        'metform'               => 'MetForm',
        'mpress'                => 'MemberPress',
        'ninja'                 => 'Ninja Forms',
        'pionet'                => 'Piotnet Forms',
        'pmp'                   => 'Paid Memberships Pro',
        'quform'                => 'Quform',
        'search'                => 'WordPress Site Search',
        'spectra'               => 'Spectra Forms',
        'spectra_register'      => 'Spectra Forms',
        'superforms'            => 'Super Forms',
        'surecart'              => 'SureCart',
        'sureforms'             => 'SureForms',
        'toolset'               => 'Toolset Forms',
        'tribulant-newsletters' => 'Newsletters by Tribulant',
        'umember'               => 'Ultimate Member',
        'woo'                   => 'WooCommerce',
        'wpbs'                  => 'WP Booking System',
        'wpforms'               => 'WPForms',
        'wpregister'            => 'WordPress Default Forms',
        'wsform'                => 'WS Form',
    );

    return isset($names[$type]) ? $names[$type] : '';
}

/**
 * Format the form identifier stored in the Spam/Valid Entries tables.
 *
 * Stored as "Integration|Form name|Form ID". Missing parts are kept as empty
 * placeholders so the value stays unambiguous, e.g. "|Contact us|3".
 *
 * @param string|int $id          The form identifier (numeric ID or slug).
 * @param string     $title       The human-readable form title/name.
 * @param string     $type        The integration identifier, see oopspam_integration_name().
 * @return string Formatted string for storage in the varchar(50) form_id column.
 */
function oopspam_format_form_id($id, $title = '', $type = '') {
    $id          = trim((string) $id);
    $title       = trim((string) $title);
    $integration = oopspam_integration_name($type);

    // Last resort: keep the ID itself short enough to fit the column.
    if (strlen($id) > 46) {
        $id = substr($id, 0, 46);
    }

    /*
     * Shorten the form name first, then the integration name. The form ID is
     * never trimmed, so the "Form ID" filter keeps working.
     */
    $room = max(0, 50 - strlen($id) - 2); // Two pipe separators.

    if (strlen($integration) + strlen($title) > $room) {
        $title = substr($title, 0, max(0, $room - strlen($integration)));
    }

    // No room left: drop the integration name entirely rather than keeping an
    // unrecognisable part of it.
    if (strlen($integration) > $room) {
        $integration = '';
    }

    return $integration . '|' . $title . '|' . $id;
}

/**
 * Parse a stored form_id value into its display components.
 *
 * Handles the current "Integration|Form name|Form ID" format as well as the
 * older "Form name|Form ID" values and plain legacy values.
 *
 * @param string $stored The value from the form_id database column.
 * @return array{integration: string, id: string, title: string, display: string}
 *         'display' is what should be shown as the visible text in the table.
 */
function oopspam_parse_form_id($stored) {
    $stored = trim((string) $stored);
    $parts  = explode('|', $stored);

    if (count($parts) >= 3) {
        // Integration|Form name|Form ID. Join the middle back together so a
        // form name containing a pipe does not swallow the form ID.
        $integration = array_shift($parts);
        $id          = array_pop($parts);
        $title       = implode('|', $parts);
    } elseif (count($parts) === 2) {
        // Values stored before 1.2.87: Form name|Form ID.
        $integration = '';
        $title       = $parts[0];
        $id          = $parts[1];
    } else {
        // Legacy plain value, e.g. "WooCommerce" or "comment".
        $integration = '';
        $title       = '';
        $id          = $stored;
    }

    return array(
        'integration' => $integration,
        'id'          => $id,
        'title'       => $title,
        'display'     => implode(' | ', array_filter(array($integration, $title, $id), 'strlen')),
    );
}

/**
 * Turn a raw field name into something readable.
 *
 * @param string $field_name Raw field name/key.
 * @return string Prettified field name.
 */
function oopspam_prettify_entry_field_name($field_name) {
    $field_name = (string) $field_name;

    // Remove common prefixes.
    $field_name = preg_replace('/^(your[-_]|field[-_]|input[-_]|txt[-_]|frm[-_])/i', '', $field_name);

    // Convert snake_case and kebab-case to spaces.
    $field_name = str_replace(array('_', '-'), ' ', $field_name);

    // Handle special cases for common form fields.
    $special_cases = array(
        'wpcf7' => 'Contact Form',
        'fname' => 'First Name',
        'lname' => 'Last Name',
        'email' => 'Email Address',
        'tel'   => 'Phone Number',
        'msg'   => 'Message',
        'addr'  => 'Address',
        'dob'   => 'Date of Birth',
    );

    foreach ($special_cases as $case => $replacement) {
        if (0 === strcasecmp($field_name, $case)) {
            return $replacement;
        }
    }

    return trim(ucwords($field_name));
}

/**
 * Normalise the raw_entry blob stored with an entry into human-readable fields.
 *
 * The integrations store submissions in a few different shapes (an object of
 * key => value pairs, a list of name/value pairs, or objects carrying
 * value/label/key properties). Internal/technical keys are skipped so the
 * result can be shown to a site admin as-is.
 *
 * @param string|array|null $raw_entry Raw (JSON) submission data.
 * @return array<int, array{name: string, value: mixed}> Field list.
 */
function oopspam_parse_entry_fields($raw_entry) {
    $processed_fields = array();

    if (is_string($raw_entry)) {
        $raw_entry = json_decode($raw_entry, true);
    }

    if (!is_array($raw_entry)) {
        return $processed_fields;
    }

    // Helper to extract field data in the different formats.
    $extract_field = function ($key, $value) {
        $key = (string) $key;

        // Skip internal/technical fields.
        $skip_prefixes = array('_', 'form_', 'post_', 'date_', 'is_', 'payment_', 'transaction_');
        foreach ($skip_prefixes as $prefix) {
            if (0 === strpos($key, $prefix)) {
                return null;
            }
        }

        if (is_array($value)) {
            // Object with a value property.
            if (isset($value['value'])) {
                if (isset($value['label'])) {
                    $name = $value['label'];
                } elseif (isset($value['key'])) {
                    $name = oopspam_prettify_entry_field_name($value['key']);
                } else {
                    $name = oopspam_prettify_entry_field_name($key);
                }

                return array(
                    'name'  => $name,
                    'value' => $value['value'],
                );
            }

            // Array format with name and value.
            if (isset($value['name']) && isset($value['value'])) {
                return array(
                    'name'  => $value['name'],
                    'value' => $value['value'],
                );
            }
        }

        // Simple key => value pairs.
        return array(
            'name'  => oopspam_prettify_entry_field_name($key),
            'value' => $value,
        );
    };

    $is_sequential = (array_keys($raw_entry) === range(0, count($raw_entry) - 1));

    if ($is_sequential) {
        foreach ($raw_entry as $field) {
            if (is_array($field) && isset($field['name']) && isset($field['value'])) {
                $processed_fields[] = $extract_field($field['name'], $field['value']);
            }
        }
    } else {
        foreach ($raw_entry as $key => $value) {
            $field_data = $extract_field($key, $value);
            if (null !== $field_data) {
                $processed_fields[] = $field_data;
            }
        }
    }

    return array_filter($processed_fields);
}

/**
 * Convert a stored field value into a plain, unescaped string.
 *
 * @param mixed $value Stored value.
 * @return string
 */
function oopspam_stringify_entry_value($value) {
    if (is_object($value)) {
        $value = (array) $value;
    }

    if (is_array($value)) {
        $parts = array();

        foreach ($value as $item) {
            $string = oopspam_stringify_entry_value($item);
            if ('' !== $string) {
                $parts[] = $string;
            }
        }

        return implode(', ', $parts);
    }

    if (is_bool($value)) {
        return $value ? __('Yes', 'oopspam-anti-spam') : __('No', 'oopspam-anti-spam');
    }

    if (null === $value) {
        return '';
    }

    return (string) $value;
}

/**
 * Human-readable label for the numeric score stored with an entry.
 *
 * Negative scores are placeholders used when the API was not reached.
 *
 * @param int|string $score Stored score.
 * @return string
 */
function oopspam_get_entry_score_label($score) {
    $score = (int) $score;

    if ($score >= 0) {
        return (string) $score;
    }

    $labels = array(
        -1  => __('Rate limited', 'oopspam-anti-spam'),
        -2  => __('Connection error', 'oopspam-anti-spam'),
        -3  => __('API key disabled', 'oopspam-anti-spam'),
        -4  => __('Invalid API key', 'oopspam-anti-spam'),
        -5  => __('API key missing', 'oopspam-anti-spam'),
        -6  => __('Connection timeout', 'oopspam-anti-spam'),
        -7  => __('Server error', 'oopspam-anti-spam'),
        -8  => __('Bad request', 'oopspam-anti-spam'),
        -9  => __('Unauthorized', 'oopspam-anti-spam'),
        -10 => __('API endpoint not found', 'oopspam-anti-spam'),
    );

    return isset($labels[$score]) ? $labels[$score] : __('Unknown error', 'oopspam-anti-spam');
}

/**
 * Render the details shown in the "View" modal of the Spam/Valid Entries tables.
 *
 * Every value coming from the submission is escaped, so URLs, HTML tags or
 * scripts stored in it are rendered as plain text instead of being interpreted
 * by the browser.
 *
 * @param array  $item Entry row as prepared by the list table.
 * @param string $type 'spam' or 'ham'.
 * @return string Escaped HTML.
 */
function oopspam_render_entry_details($item, $type = 'spam') {
    $item     = (array) $item;
    $is_spam  = ('ham' !== $type);
    $reported = isset($item['reported']) && '1' === (string) $item['reported'];

    if ($is_spam) {
        $status = $reported
            ? __('Reported as not spam', 'oopspam-anti-spam')
            : __('Blocked as spam', 'oopspam-anti-spam');
    } else {
        $status = $reported
            ? __('Reported as spam', 'oopspam-anti-spam')
            : __('Allowed (not spam)', 'oopspam-anti-spam');
    }

    $form      = oopspam_parse_form_id(isset($item['form_id']) ? $item['form_id'] : '');
    $form_name = implode(' — ', array_filter(array($form['integration'], $form['title']), 'strlen'));
    if ('' === $form_name) {
        $form_name = $form['display'];
    }

    $date = isset($item['date']) ? oopspam_format_entry_datetime($item['date']) : '';
    if ('' !== $date) {
        $timezone = oopspam_get_entries_display_timezone_label();
        if ('' !== $timezone) {
            $date .= ' (' . $timezone . ')';
        }
    }

    $score = '';
    if (isset($item['score']) && '' !== $item['score'] && null !== $item['score']) {
        $score = oopspam_get_entry_score_label($item['score']);
    }

    $ip    = isset($item['ip']) ? trim((string) $item['ip']) : '';
    $email = isset($item['email']) ? trim((string) $item['email']) : '';

    $rows   = array();
    $rows[] = array(
        __('Status', 'oopspam-anti-spam'),
        '<span class="oopspam-details-badge' . ($reported ? ' is-reported' : '') . '">'
            . esc_html($status) . '</span>',
    );
    $rows[] = array(__('Date', 'oopspam-anti-spam'), esc_html('' !== $date ? $date : '—'));
    $rows[] = array(__('Form', 'oopspam-anti-spam'), esc_html('' !== $form_name ? $form_name : '—'));

    if ('' !== $form['id']) {
        $rows[] = array(__('Form ID', 'oopspam-anti-spam'), esc_html($form['id']));
    }

    $rows[] = array(__('Score', 'oopspam-anti-spam'), esc_html('' !== $score ? $score : '—'));

    if ($is_spam) {
        $reason = isset($item['reason']) ? trim((string) $item['reason']) : '';
        $rows[] = array(__('Reason', 'oopspam-anti-spam'), esc_html('' !== $reason ? $reason : '—'));
    }

    $rows[] = array(__('IP address', 'oopspam-anti-spam'), esc_html('' !== $ip ? $ip : '—'));
    $rows[] = array(__('Email', 'oopspam-anti-spam'), esc_html('' !== $email ? $email : '—'));

    if (!$is_spam) {
        $gclid = isset($item['gclid']) ? trim((string) $item['gclid']) : '';
        if ('' !== $gclid) {
            $rows[] = array(__('Google Ads click ID', 'oopspam-anti-spam'), esc_html($gclid));
        }
    }

    $html = '<table class="oopspam-details-table"><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr><th scope="row">' . esc_html($row[0]) . '</th><td>' . $row[1] . '</td></tr>';
    }
    $html .= '</tbody></table>';

    // Message.
    $message = isset($item['message']) ? trim((string) $item['message']) : '';

    $html .= '<h4 class="oopspam-details-heading">' . esc_html__('Message', 'oopspam-anti-spam') . '</h4>';
    if ('' === $message) {
        $html .= '<p class="oopspam-details-empty">'
            . esc_html__('No message was captured for this entry.', 'oopspam-anti-spam') . '</p>';
    } else {
        $html .= '<div class="oopspam-details-message">' . esc_html($message) . '</div>';
    }

    // Submitted fields.
    $fields = oopspam_parse_entry_fields(isset($item['raw_entry']) ? $item['raw_entry'] : '');

    $html .= '<h4 class="oopspam-details-heading">' . esc_html__('Submitted fields', 'oopspam-anti-spam') . '</h4>';
    if (empty($fields)) {
        $html .= '<p class="oopspam-details-empty">'
            . esc_html__('No submitted fields were stored for this entry.', 'oopspam-anti-spam') . '</p>';
    } else {
        $html .= '<table class="oopspam-details-table oopspam-details-fields"><tbody>';
        foreach ($fields as $field) {
            $value = oopspam_stringify_entry_value($field['value']);

            $html .= '<tr><th scope="row">' . esc_html($field['name']) . '</th><td>'
                . ('' !== $value ? esc_html($value) : '—') . '</td></tr>';
        }
        $html .= '</tbody></table>';
    }

    return $html;
}

/*
 * ---------------------------------------------------------------------------
 * Spam Summary Report: scheduling and delivery.
 * ---------------------------------------------------------------------------
 */

/**
 * Frequency values that use WP-Cron, with the recurrence and the delay before
 * the first run.
 *
 * @return array<string, array{recurrence: string, first_run: string}>
 */
function oopspam_spam_report_schedules() {
    return array(
        'twicedaily' => array('recurrence' => 'twicedaily', 'first_run' => '+12 hours'),
        'daily'      => array('recurrence' => 'daily', 'first_run' => '+1 day'),
        'weekly'     => array('recurrence' => 'weekly', 'first_run' => '+1 week'),
        'monthly'    => array('recurrence' => 'oopspam-monthly', 'first_run' => '+1 month'),
    );
}

/**
 * The configured report frequency.
 *
 * @return string One of disabled, threshold, twicedaily, daily, weekly, monthly.
 */
function oopspam_spam_report_frequency() {
    $options = get_option('oopspamantispam_misc_settings', array());

    return isset($options['oopspam_spam_report_frequency']) ? $options['oopspam_spam_report_frequency'] : 'disabled';
}

/**
 * The report recipients as a list of valid email addresses.
 *
 * @return string[]
 */
function oopspam_spam_report_recipients() {
    $options = get_option('oopspamantispam_misc_settings', array());
    $raw     = isset($options['oopspam_spam_report_email']) ? (string) $options['oopspam_spam_report_email'] : '';

    $emails = array_filter(array_map('sanitize_email', array_map('trim', explode(',', $raw))));

    return array_values(array_unique($emails));
}

/**
 * The "last report sent" marker, normalised to UTC.
 *
 * Values written before 1.2.89 used site-local time while the `date` column
 * holds UTC, so entries around the boundary were skipped (or counted twice).
 * Legacy values are converted once; everything after that is stored in UTC.
 *
 * @return string UTC datetime, "Y-m-d H:i:s".
 */
function oopspam_spam_report_last_sent() {
    $default = '1970-01-01 00:00:00';
    $stored  = get_option('oopspam_spam_report_last_sent', $default);

    if (empty($stored) || !is_string($stored)) {
        return $default;
    }

    if (!get_option('oopspam_spam_report_last_sent_is_utc')) {
        $converted = get_gmt_from_date($stored);
        if (!empty($converted)) {
            update_option('oopspam_spam_report_last_sent', $converted);
            $stored = $converted;
        }
        update_option('oopspam_spam_report_last_sent_is_utc', 1, false);
    }

    return $stored;
}

/**
 * Record that a report was just sent (in UTC, matching the `date` column).
 *
 * @return void
 */
function oopspam_spam_report_mark_sent() {
    update_option('oopspam_spam_report_last_sent', current_time('mysql', true));
    update_option('oopspam_spam_report_last_sent_is_utc', 1, false);
}

/**
 * Schedule the cron event for a frequency, unless it is already scheduled.
 *
 * @param string $frequency Report frequency.
 * @return bool True when an event is scheduled.
 */
function oopspam_spam_report_schedule_event($frequency) {
    $schedules = oopspam_spam_report_schedules();

    if (!isset($schedules[$frequency])) {
        return false;
    }

    if (wp_next_scheduled('oopspam_spam_report_cron')) {
        return true;
    }

    return (bool) wp_schedule_event(
        strtotime($schedules[$frequency]['first_run']),
        $schedules[$frequency]['recurrence'],
        'oopspam_spam_report_cron'
    );
}

/**
 * Send the Spam Summary Report that is due.
 *
 * @return void
 */
function oopspam_send_scheduled_spam_report() {
    $frequency = oopspam_spam_report_frequency();

    // Disabled, threshold mode (sent on submission) or an unknown value.
    if (!isset(oopspam_spam_report_schedules()[$frequency])) {
        return;
    }

    $emails = oopspam_spam_report_recipients();
    if (empty($emails)) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('oopspam: Spam Summary Report skipped, no valid recipient email address is configured.');
        }
        return;
    }

    global $wpdb;

    // Ensure MySQL returns TIMESTAMP values in UTC.
    oopspam_ensure_mysql_utc_timezone();

    $table_name = $wpdb->prefix . 'oopspam_frm_spam_entries';
    $last_sent  = oopspam_spam_report_last_sent();

    $spam_count = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM " . esc_sql($table_name) . " WHERE date > %s",
        $last_sent
    ));

    if (0 === $spam_count) {
        return;
    }

    $options          = get_option('oopspamantispam_misc_settings', array());
    $subject_template = isset($options['oopspam_spam_report_subject']) && !empty($options['oopspam_spam_report_subject'])
        ? $options['oopspam_spam_report_subject']
        : 'Your spam report for {{site_name}}';

    $result  = oopspam_build_spam_report_email(false);
    $subject = str_replace(
        array('{{site_name}}', '{{total_spam_count}}'),
        array(get_bloginfo('name'), $result['total_spam']),
        $subject_template
    );

    $sent = wp_mail($emails, $subject, $result['html'], array('Content-Type: text/html; charset=UTF-8'));

    if ($sent) {
        oopspam_spam_report_mark_sent();
        return;
    }

    // Keep "last sent" untouched so the next run retries the same window.
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('oopspam: Spam Summary Report could not be sent to ' . implode(', ', $emails));
    }
}
add_action('oopspam_spam_report_cron', 'oopspam_send_scheduled_spam_report');

/**
 * Recreate the cron event when it is missing.
 *
 * The event is dropped on deactivation (oopspam_plugin_deactivation()) and is
 * never created when the option is first saved (WordPress fires added_option,
 * not updated_option, in that case). Without this the report stops silently
 * and only a frequency change brings it back.
 *
 * @return void
 */
function oopspam_spam_report_maybe_schedule() {
    $frequency = oopspam_spam_report_frequency();

    if (!isset(oopspam_spam_report_schedules()[$frequency])) {
        return;
    }

    oopspam_spam_report_schedule_event($frequency);
}
add_action('init', 'oopspam_spam_report_maybe_schedule');

/**
 * Re-schedule when the report settings are saved.
 *
 * Handles both added_option (first save of the option) and updated_option.
 *
 * @param string     $option    Option name.
 * @param mixed      $old_value Old value, or the new value for added_option.
 * @param mixed|null $new_value New value (updated_option only).
 * @return void
 */
function oopspam_spam_report_schedule_cron($option, $old_value, $new_value = null) {
    if ('oopspamantispam_misc_settings' !== $option) {
        return;
    }

    // added_option passes ($option, $value).
    if (null === $new_value) {
        $new_value = $old_value;
        $old_value = array();
    }

    $old_frequency = isset($old_value['oopspam_spam_report_frequency']) ? $old_value['oopspam_spam_report_frequency'] : 'disabled';
    $new_frequency = isset($new_value['oopspam_spam_report_frequency']) ? $new_value['oopspam_spam_report_frequency'] : 'disabled';

    if ($old_frequency === $new_frequency) {
        return;
    }

    $timestamp = wp_next_scheduled('oopspam_spam_report_cron');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'oopspam_spam_report_cron');
    }

    if ('disabled' === $new_frequency) {
        delete_option('oopspam_spam_report_threshold_counter');
        return;
    }

    // Threshold mode does not use cron; it sends on submission.
    if ('threshold' === $new_frequency) {
        update_option('oopspam_spam_report_threshold_counter', 0, false);
        return;
    }

    // Time-based schedules do not use the threshold counter.
    delete_option('oopspam_spam_report_threshold_counter');

    oopspam_spam_report_schedule_event($new_frequency);
}
add_action('added_option', 'oopspam_spam_report_schedule_cron', 10, 3);
add_action('updated_option', 'oopspam_spam_report_schedule_cron', 10, 3);
