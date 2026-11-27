<?php

namespace OOPSPAM\Integrations;

add_filter('gform_entry_is_spam', 'OOPSPAM\Integrations\oopspamantispam_gform_check_spam', 999, 3);
add_filter('gform_confirmation', 'OOPSPAM\Integrations\oopspamantispam_gform_confirmation', 11, 3);
add_filter('gform_notes_avatar', 'OOPSPAM\Integrations\oopspamantispam_gform_note_avatar', 10, 2);

add_action( 'gform_partialentries_post_entry_saved', 'OOPSPAM\Integrations\oopspamantispam_gpartialentries_check_spam', 10, 2 );

function oopspamantispam_gpartialentries_check_spam( $partial_entry, $form ) {
     
    $extractedData = extractData($form, $partial_entry);
     
    $options = get_option('oopspamantispam_settings');
    $privacyOptions = get_option('oopspamantispam_privacy_settings');

    $message = $extractedData['message'];
    $userIP = oopspamantispam_get_ip();
    $email = $extractedData['email'];

    if (!empty(oopspamantispam_get_key()) && oopspam_is_spamprotection_enabled('gf')) {
        // Check if the form is excluded from spam protection
        if (isset($options['oopspam_gf_exclude_form']) && $options['oopspam_gf_exclude_form']) {
            $excludedFormIdsSanitized = sanitize_text_field(trim($options['oopspam_gf_exclude_form']));
            $excludedFormIds = array_map('trim', explode(',', $excludedFormIdsSanitized));
            if (in_array($form['id'], $excludedFormIds)) {
                return;
            }
        }

        $escapedMsg = sanitize_textarea_field($message);

        $detectionResult = oopspamantispam_call_OOPSpam($escapedMsg, $userIP, $email, true, "gravity");
        if (!isset($detectionResult["isItHam"])) {
            return;
        }

        $frmEntry = [
            "Score" => $detectionResult["Score"],
            "Message" => $escapedMsg,
            "IP" => $userIP,
            "Email" => $email,
            "RawEntry" => json_encode($partial_entry),
            "FormId" => \oopspam_format_form_id($form['id'], $form['title'], 'gravity'),
        ];

        if (!$detectionResult["isItHam"]) {
            // It's spam, store the submission
            oopspam_store_spam_submission($frmEntry, isset($detectionResult["Reason"]) ? $detectionResult["Reason"] : '');
            $submission_id = rgar($partial_entry, 'id');
            \GFFormsModel::change_entry_status( $submission_id, 'trash' );
        }
    }

}


function oopspamantispam_gform_confirmation($confirmation, $form, $entry) {
    if (empty($entry) || rgar($entry, 'status') === 'spam') {
        $options = get_option('oopspamantispam_settings');
        if (isset($options['oopspam_gf_spam_message']) && !empty($options['oopspam_gf_spam_message'])) {
            return "<div class='gform_confirmation_message'>" . $options['oopspam_gf_spam_message'] . "</div>";
        } else {
            return "<div class='gform_confirmation_message'>Your submission has been flagged as spam.</div>";
        }
    }
    return $confirmation;
}

// Report spam to OOPSpam when an entry is flagged as spam
add_filter('gform_update_status', 'OOPSPAM\Integrations\marked_as_spam', 10, 3);
function marked_as_spam($entry_id, $property_value, $previous_value)
{
    $should_report = ($property_value == 'spam') || ($property_value == 'active' && $previous_value == 'spam');

    if (!$should_report) {
        return;
    }

    $entry = \GFAPI::get_entry($entry_id);
    $form = \GFAPI::get_form(rgar($entry, 'form_id'));
    $extractedData = extractData($form, $entry);

    $is_spam = ($property_value == 'spam');

    $report = oopspamantispam_report_OOPSpam(
        $extractedData['message'],
        $extractedData['ip'],
        $extractedData['email'],
        $is_spam
    );

    if ($is_spam || 'success' !== $report) {
        return;
    }

    // Marked as not spam inside Gravity Forms: mirror our own "Not spam" action.
    global $wpdb;

    $log_table = $wpdb->prefix . 'oopspam_frm_spam_entries';
    $email = isset($extractedData['email']) ? (string) $extractedData['email'] : '';

    if ('' !== $email) {
        $log_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$log_table} WHERE form_id = %s AND email = %s ORDER BY id DESC LIMIT 1",
                \oopspam_format_form_id($form['id'], $form['title'], 'gravity'),
                $email
            )
        );

        if ($log_id) {
            $wpdb->update($log_table, array('reported' => true), array('ID' => absint($log_id)), array('%d'), array('%d'));
        }
    }

    oopspam_add_manual_moderation_entry('mm_allowed_emails', $email, true);
    oopspam_add_manual_moderation_entry('mm_allowed_ips', isset($extractedData['ip']) ? (string) $extractedData['ip'] : '');
}

function oopspamantispam_gform_check_spam($is_spam, $form, $entry)
{
    $options = get_option('oopspamantispam_settings');
    $privacyOptions = get_option('oopspamantispam_privacy_settings');

    $extractedData = extractData($form, $entry);
    $message = $extractedData['message'];
    $userIP = oopspamantispam_get_ip();
    $email = $extractedData['email'];

    if (!empty(oopspamantispam_get_key()) && oopspam_is_spamprotection_enabled('gf')) {
        // Check if the form is excluded from spam protection
        if (isset($options['oopspam_gf_exclude_form']) && $options['oopspam_gf_exclude_form']) {
            $excludedFormIdsSanitized = sanitize_text_field(trim($options['oopspam_gf_exclude_form']));
            $excludedFormIds = array_map('trim', explode(',', $excludedFormIdsSanitized));
            if (in_array($form['id'], $excludedFormIds)) {
                return $is_spam;
            }
        }

        $escapedMsg = sanitize_textarea_field($message);

        $detectionResult = oopspamantispam_call_OOPSpam($escapedMsg, $userIP, $email, true, "gravity");
        if (!isset($detectionResult["isItHam"])) {
            return $is_spam;
        }

        $frmEntry = [
            "Score" => $detectionResult["Score"],
            "Message" => $escapedMsg,
            "IP" => $userIP,
            "Email" => $email,
            "RawEntry" => json_encode($entry),
            "FormId" => \oopspam_format_form_id($form['id'], $form['title'], 'gravity'),
        ];

        if (!$detectionResult["isItHam"]) {
            // It's spam, store the submission
            $spam_reason = isset($detectionResult["Reason"]) ? (string) $detectionResult["Reason"] : '';
            oopspam_store_spam_submission($frmEntry, $spam_reason);

            // Shown on the entry page in Gravity Forms' "Spam" box.
            if (method_exists('GFCommon', 'set_spam_filter')) {
                $spam_message = '' !== $spam_reason
                    ? sprintf('%s (spam score %s)', $spam_reason, $detectionResult["Score"])
                    : sprintf('Spam score %s is above the threshold of %s', $detectionResult["Score"], oopspamantispam_get_spamscore_threshold());

                \GFCommon::set_spam_filter(rgar($form, 'id'), 'oopspam Anti-Spam', $spam_message);
            }
            return true; // Mark as spam
        } else {
            // It's ham
            oopspam_store_ham_submission($frmEntry);
        }
    }

    return $is_spam;
}

function extractData($form, $entry)
{
    $options = get_option('oopspamantispam_settings');
    $privacyOptions = get_option('oopspamantispam_privacy_settings');

    $message = "";
    $email = "";
    $userIP = "";

    // Capture the email
    foreach ($form['fields'] as $field) {
        if ('email' == $field['type']) {
            $email = sanitize_email(rgar($entry, $field['id']));
        }
    }

    // Capture the IP
    if (!isset($privacyOptions['oopspam_is_check_for_ip']) || ($privacyOptions['oopspam_is_check_for_ip'] !== true && $privacyOptions['oopspam_is_check_for_ip'] !== 'on')) {
        $userIP = rgar($entry, 'ip');
    }

    // 1. Check if custom Form ID|Field ID pair is set for content field
    if (isset($options['oopspam_gf_content_field']) && $options['oopspam_gf_content_field']) {
        $nameOfTextareaField = sanitize_text_field(trim($options['oopspam_gf_content_field']));
        $jsonData = json_decode($nameOfTextareaField, true);
        $currentFormId = $form['id'];

        if(is_array($jsonData)) {
            foreach ($jsonData as $contentFieldPair) {
                if ($contentFieldPair['formId'] == $currentFormId) {
                    $fieldIds = explode(',', $contentFieldPair['fieldId']);
                    foreach ($fieldIds as $fieldId) {
                        if (isset($entry[$fieldId])) {
                            $message .= rgar($entry, $fieldId) . ' ';
                        }
                    }
                    $message = trim($message);
                    break;
                }
            }
        }
    }

    // 2. Attempt to capture any textarea with its value
    if (empty($message)) {
        foreach ($form['fields'] as $field) {
            if ($field["type"] == "textarea") {
                $message = rgar($entry, $field['id']);
                break;
            }
        }
    }

    // 3. No textarea found, capture any text/name field
    if (empty($message)) {
        foreach ($form['fields'] as $field) {
            if ($field["type"] == "text") {
                $message = rgar($entry, $field['id']);
                break;
            }
        }
    }

    return array(
        'message' => $message,
        'ip' => $userIP,
        'email' => $email
    );
}

/**
 * Trigger the form's Gravity Forms notifications for a log entry marked as not spam.
 *
 * @param int $id Log entry ID.
 * @return bool True when Gravity Forms sent the notification.
 */
function oopspamantispam_gform_notify_not_spam($id)
{
    if (!class_exists('\GFAPI') || !method_exists('\GFAPI', 'send_notifications')) {
        return false;
    }

    global $wpdb;

    $spamEntry = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT form_id, raw_entry FROM {$wpdb->prefix}oopspam_frm_spam_entries WHERE id = %s",
            $id
        )
    );

    if (!$spamEntry) {
        return false;
    }

    $form = \oopspam_parse_form_id(isset($spamEntry->form_id) ? $spamEntry->form_id : '');

    if ('Gravity Forms' !== $form['integration'] || empty($form['id'])) {
        return false;
    }

    $raw_entry = json_decode(isset($spamEntry->raw_entry) ? (string) $spamEntry->raw_entry : '', true);

    // Entries are stored as {"form_fields": {...}, "request_metadata": {...}}.
    if (is_array($raw_entry) && isset($raw_entry['form_fields']) && is_array($raw_entry['form_fields'])) {
        $raw_entry = $raw_entry['form_fields'];
    }

    $gf_entry = is_array($raw_entry) && !empty($raw_entry['id']) ? \GFAPI::get_entry(absint($raw_entry['id'])) : null;

    // Entry is gone or belongs to another form: fall back to our own email.
    if (is_wp_error($gf_entry) || !is_array($gf_entry)
        || !isset($gf_entry['form_id'])
        || (string) $gf_entry['form_id'] !== (string) $form['id']) {
        return false;
    }

    $gf_form = \GFAPI::get_form($form['id']);

    if (!is_array($gf_form)) {
        return false;
    }

    $event = apply_filters('oopspam_gravity_forms_not_spam_event', 'form_submission', $gf_form, $gf_entry);
    $sent = \GFAPI::send_notifications($gf_form, $gf_entry, $event);

    // No notification configured for the event: fall back to our own email.
    return !empty($sent);
}

/**
 * Show the oopspam mark on the notes our plugin leaves in Gravity Forms.
 *
 * @param string   $avatar Note avatar HTML.
 * @param \stdClass $note   The entry note.
 * @return string
 */
function oopspamantispam_gform_note_avatar($avatar, $note)
{
    $note = (array) $note;

    if (!isset($note['user_name']) || 'oopspam Anti-Spam' !== $note['user_name']) {
        return $avatar;
    }

    return sprintf(
        '<img src="%s" alt="oopspam Anti-Spam" width="40" height="40" />',
        esc_url(plugins_url('assets/oopspam-logo.svg', dirname(__DIR__) . '/oopspam-antispam.php'))
    );
}