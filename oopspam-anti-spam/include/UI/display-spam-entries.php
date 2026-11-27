<?php

namespace OOPSPAM\UI;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}


function empty_spam_entries(){

	 try {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
	        wp_send_json_error( array(
	            'error'   => true,
	            'message' => 'Access denied.',
	        ), 403 );
	    }
	
		// Verify the nonce
	    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
	    if ( ! wp_verify_nonce( $nonce, 'empty_spam_entries_nonce' ) ) {
	        wp_send_json_error( array(
	            'error'   => true,
	            'message' => 'CSRF verification failed.',
	        ), 403 );
	    }
	
	    global $wpdb; 
	    $table = $wpdb->prefix . 'oopspam_frm_spam_entries';
	
		$action_type = isset($_POST['action_type']) ? $_POST['action_type'] : '';
	    if ($action_type === "empty-entries") {
	        $wpdb->query("TRUNCATE TABLE " . esc_sql($table));
	        wp_send_json_success( array( 
	            'success' => true
	        ), 200 );
	    }
	 } catch (Exception $e) {
        // Handle the exception
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('empty_spam_entries: ' . $e->getMessage());
        }
	 }

	wp_die(); // this is required to terminate immediately and return a proper response
}

add_action('wp_ajax_empty_spam_entries', 'OOPSPAM\UI\empty_spam_entries' ); // executed when logged in

function export_spam_entries(){

    try {
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'error'   => true,
                'message' => 'Access denied.',
            ), 403 );
        }
    
        // Verify the nonce
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if ( ! wp_verify_nonce( $nonce, 'export_spam_entries_nonce' ) ) {
            wp_send_json_error( array(
                'error'   => true,
                'message' => 'CSRF verification failed.',
            ), 403 );
        }
        
        global $wpdb; 
        $table = $wpdb->prefix . 'oopspam_frm_spam_entries';
        
        // Ensure MySQL returns TIMESTAMP values in UTC
        \oopspam_ensure_mysql_utc_timezone();
        
        // Get column names securely
        $column_names = $wpdb->get_col($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s",
            DB_NAME,
            $table
        ));

        // Get rows securely
        $rows = $wpdb->get_results(
            "SELECT * FROM " . esc_sql($table), ARRAY_A);

        // Filter out columns to ignore (e.g., 'id')
        $columns_to_ignore = array('id', 'reported');
        $filtered_column_names = array_diff($column_names, $columns_to_ignore);

        // Create CSV content
        $csv_output = fopen('php://temp/maxmemory:'. (5*1024*1024), 'w');
        if ($csv_output === FALSE) {
            die('Failed to open temporary file');
        }

        // Write the filtered column names as the header row
        fputcsv($csv_output, $filtered_column_names);

        if (!empty($rows)) {
            foreach ($rows as $record) {
                // Prepare the output record based on the filtered column names
                $output_record = array();
                foreach ($filtered_column_names as $column) {
                    // Check if the column exists in the record
                    if (isset($record[$column])) {
						$output_record[] = $column === 'date' ? \oopspam_format_entry_datetime($record[$column]) : $record[$column];
                    } else {
                        $output_record[] = ''; // If column does not exist, use empty string
                    }
                }
                fputcsv($csv_output, $output_record);
            }
        }

        fseek($csv_output, 0);
		$filename = 'spam_entries_export_' . date('Y-m-d_H-i') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        // Output CSV content
        while (!feof($csv_output)) {
            echo fread($csv_output, 8192);
        }

        fclose($csv_output);
        exit;

    } catch (Exception $e) {
        // Handle the exception
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('export_spam_entries: ' . $e->getMessage());
        }
    }

    wp_die(); // this is required to terminate immediately and return a proper response
}


add_action('wp_ajax_export_spam_entries', 'OOPSPAM\UI\export_spam_entries' ); // executed when logged in

class Spam_Entries extends \WP_List_Table {

	/** Class constructor */
	public function __construct() {

		parent::__construct( [
			'singular' => __( 'Entry',  'oopspam-anti-spam' ), //singular name of the listed records
			'plural'   => __( 'Entries',  'oopspam-anti-spam' ), //plural name of the listed records
			'ajax'     => false //does this table support ajax?
		] );

	}


	/**
	 * Retrieve spam entries data from the database
	 *
	 * @param int $per_page
	 * @param int $page_number
	 *
	 * @return mixed
	 */
	public static function get_spam_entries($per_page = 5, $page_number = 1, $search = "") {
		global $wpdb;
		
		// Ensure MySQL returns TIMESTAMP values in UTC
		\oopspam_ensure_mysql_utc_timezone();
		
		// Validate and sanitize input parameters
		$per_page = absint($per_page);
		$page_number = absint($page_number);
		$search = sanitize_text_field($search);
		
		$table = $wpdb->prefix . 'oopspam_frm_spam_entries';
		
		// Start building the query
		$where = array();
		$values = array();
		
		// Add search condition if search term is provided
		if (!empty($search)) {
			$search_term = '%' . $wpdb->esc_like($search) . '%';
			$where[] = "(form_id LIKE %s OR message LIKE %s OR ip LIKE %s OR email LIKE %s OR raw_entry LIKE %s)";
			$values = array_merge($values, array_fill(0, 5, $search_term));
		}

		// Add reason filter if selected
		if (isset($_REQUEST['filter_reason']) && !empty($_REQUEST['filter_reason'])) {
			$where[] = "reason = %s";
			$values[] = sanitize_text_field($_REQUEST['filter_reason']);
		}

		 // Modify form_id filter to handle multiple values
		if (isset($_REQUEST['filter_form_id']) && !empty($_REQUEST['filter_form_id'])) {
			$form_ids = array_map('sanitize_text_field', (array)$_REQUEST['filter_form_id']);
			if (!empty($form_ids)) {
				$placeholders = array_fill(0, count($form_ids), '%s');
				$where[] = "form_id IN (" . implode(',', $placeholders) . ")";
				$values = array_merge($values, $form_ids);
			}
		}

		// Add date range filter
		$date_from = isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '';
		$date_to   = isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : '';

		if (!empty($date_from) && oopspam_is_valid_date($date_from)) {
			$where[] = "date >= %s";
			$values[] = \oopspam_convert_date_filter_to_utc($date_from, '00:00:00');
		}
		if (!empty($date_to) && oopspam_is_valid_date($date_to)) {
			$where[] = "date <= %s";
			$values[] = \oopspam_convert_date_filter_to_utc($date_to, '23:59:59');
		}

		// Combine WHERE clauses
		$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

		// Add ordering (already sanitized with sanitize_sql_orderby)
		$orderby = !empty($_REQUEST['orderby']) ? sanitize_sql_orderby($_REQUEST['orderby']) : 'date';
		$order = !empty($_REQUEST['order']) ? sanitize_sql_orderby($_REQUEST['order']) : 'DESC';
		
		// Calculate offset
		$offset = ($page_number - 1) * $per_page;

		// Build the complete SQL query
		$sql = "SELECT * FROM " . esc_sql($table) . " $where_clause ORDER BY $orderby $order LIMIT %d OFFSET %d";
		
		// Prepare the query with parameters
		$query = $wpdb->prepare(
			$sql,
			array_merge(
				$values,
				array($per_page, $offset)
			)
		);

		return $wpdb->get_results($query, 'ARRAY_A');
	}

	/**
	 * Get unique reasons for dropdown filter
	 */
	private function get_unique_reasons() {
		global $wpdb;
		$table = $wpdb->prefix . 'oopspam_frm_spam_entries';
		return $wpdb->get_col(
			"SELECT DISTINCT reason FROM " . esc_sql($table) . " WHERE reason IS NOT NULL AND reason != ''"
		);
	}

	/**
	 * Get unique form IDs for dropdown filter
	 */
	private function get_unique_form_ids() {
		global $wpdb;
		$table = $wpdb->prefix . 'oopspam_frm_spam_entries';
		return $wpdb->get_col(
			"SELECT DISTINCT form_id FROM " . esc_sql($table) . " WHERE form_id IS NOT NULL AND form_id != '' ORDER BY form_id ASC"
		);
	}

	/**
	 * Display the filter dropdown
	 */
	public function extra_tablenav($which) {
		if ($which === 'top') {
			$reasons = $this->get_unique_reasons();
			$form_ids = $this->get_unique_form_ids();
			$current_reason = isset($_REQUEST['filter_reason']) ? sanitize_text_field($_REQUEST['filter_reason']) : '';
			$current_form_ids = isset($_REQUEST['filter_form_id']) ? array_map('sanitize_text_field', (array)$_REQUEST['filter_form_id']) : [];
			$current_date_from = isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '';
			$current_date_to   = isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : '';
			?>
			<div class="alignleft actions">
				<select name="filter_reason" class="postform" id="filter-by-reason">
					<option value=""><?php esc_html_e('All Reasons', 'oopspam-anti-spam'); ?></option>
					<?php foreach ($reasons as $reason): ?>
						<option value="<?php echo esc_attr($reason); ?>" <?php selected($current_reason, $reason); ?>>
							<?php echo esc_html($reason); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<select name="filter_form_id[]" multiple id="form-id-filter" class="form-id-select" placeholder="<?php esc_attr_e('Select Form IDs', 'oopspam-anti-spam'); ?>">
					<?php foreach ($form_ids as $form_id): ?>
						<?php $parsed_form_id = \oopspam_parse_form_id($form_id); ?>
						<option value="<?php echo esc_attr($form_id); ?>"
							<?php echo in_array($form_id, $current_form_ids) ? 'selected' : ''; ?>>
							<?php echo esc_html($parsed_form_id['display']); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<label class="oopspam-date-filter-label" for="spam-date-from"><?php esc_html_e('From:', 'oopspam-anti-spam'); ?></label>
				<input type="date" id="spam-date-from" name="date_from" value="<?php echo esc_attr($current_date_from); ?>" class="oopspam-date-input" placeholder="<?php esc_attr_e('Start date', 'oopspam-anti-spam'); ?>">

				<label class="oopspam-date-filter-label" for="spam-date-to"><?php esc_html_e('To:', 'oopspam-anti-spam'); ?></label>
				<input type="date" id="spam-date-to" name="date_to" value="<?php echo esc_attr($current_date_to); ?>" class="oopspam-date-input" placeholder="<?php esc_attr_e('End date', 'oopspam-anti-spam'); ?>">

				<?php submit_button(__('Filter',  'oopspam-anti-spam'), '', 'filter_action', false); ?>
			</div>

			<style>
				.ts-wrapper {
					min-width: 200px;
					margin: 0 4px;
					display: inline-block !important;
					vertical-align: middle;
				}
				.ts-control {
					min-height: 30px;
					padding: 2px 8px;
					border-color: #7e8993;
				}
				#filter-by-reason {
					float: none;
					vertical-align: middle;
				}
				.alignleft.actions select {
					margin-right: 4px;
				}
				.alignleft.actions input[type="submit"] {
					margin: 1px 8px 0 0;
				}
				.oopspam-date-filter-label {
					margin: 0 2px 0 8px;
					font-weight: 500;
					vertical-align: middle;
					color: #50575e;
				}
				.oopspam-date-input {
					vertical-align: middle;
					min-height: 30px;
					padding: 0 6px;
					border: 1px solid #8c8f94;
					border-radius: 4px;
					font-size: 13px;
					line-height: 2;
					color: #2c3338;
				}
				.oopspam-date-input:focus {
					border-color: #2271b1;
					box-shadow: 0 0 0 1px #2271b1;
					outline: 2px solid transparent;
				}
			</style>

			<script>
			jQuery(document).ready(function($) {
				new TomSelect('#form-id-filter', {
					plugins: ['remove_button'],
					maxItems: null,
					persist: false,
					create: false,
					placeholder: '<?php esc_attr_e('Select Form IDs', 'oopspam-anti-spam'); ?>',
				});
			});
			</script>
			<?php
		}
	}

	/**
	 * Delete a spam entry.
	 *
	 * @param int $id entry ID
	 */
	public static function delete_spam_entry( $id ) {
		global $wpdb;
        $table = $wpdb->prefix . 'oopspam_frm_spam_entries';

		$wpdb->delete(
			$table,
			[ 'id' => $id ],
			[ '%d' ]
		);
	}

/**
 * Send an email notification with form submission details
 *
 * @param int $id entry ID
 */
public static function notify_spam_entry($id) {
    global $wpdb;
    
    // Ensure MySQL returns TIMESTAMP values in UTC
    \oopspam_ensure_mysql_utc_timezone();
    
    $table = $wpdb->prefix . 'oopspam_frm_spam_entries';
    $spamEntry = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT message, ip, email, raw_entry, date
            FROM $table
            WHERE id = %s",
            $id
        )
    );

    // Start building the email body
    $body = "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;'>";
    $body .= "<h2 style='color: #333;'>Form Submission Details</h2>";
    
    // Initialize sender email from database
    $sender_email = $spamEntry->email;
    
    // Process form fields
    if (!empty($spamEntry->raw_entry)) {
        $processed_fields = self::process_form_fields($spamEntry->raw_entry);
        
        if (!empty($processed_fields)) {
            $body .= "<table style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
            $body .= "<tr style='background-color: #f5f5f5;'>
                        <th style='border: 1px solid #ddd; padding: 12px; text-align: left;'>Field</th>
                        <th style='border: 1px solid #ddd; padding: 12px; text-align: left;'>Value</th>
                    </tr>";
            
            foreach ($processed_fields as $field) {
                $formatted_value = self::format_field_value($field['value']);
                
                $body .= "<tr>
                            <td style='border: 1px solid #ddd; padding: 12px;'><strong>" . esc_html($field['name']) . "</strong></td>
                            <td style='border: 1px solid #ddd; padding: 12px;'>{$formatted_value}</td>
                        </tr>";
            }
            
            $body .= "</table>";
        }
    }
    
    // Add submission metadata
    $body .= "<div style='background-color: #f9f9f9; padding: 15px; margin-top: 20px; border-radius: 5px;'>";
    $body .= "<h3 style='color: #666; margin-top: 0;'>Submission Details</h3>";
    $body .= "<p style='margin: 5px 0;'><strong>IP Address:</strong> " . esc_html($spamEntry->ip) . "</p>";
	$body .= "<p style='margin: 5px 0;'><strong>Submission Time:</strong> " . esc_html(\oopspam_format_entry_datetime($spamEntry->date)) . "</p>";
    $body .= "</div>";
    
    $body .= "</div>";
    
    // Get the list of email addresses
    $to = get_option('oopspam_admin_emails');
    
    // If the option is empty, get the default admin email
    if (empty($to)) {
        $to = get_option('admin_email');
    }
    
    // Convert the email addresses to an array
    $to_array = is_string($to) ? explode(',', $to) : (array) $to;
    
    // Remove any invalid email addresses
    $to_array = array_filter($to_array, 'is_email');
    
    // Send emails
    if (!empty($to_array)) {
        $subject = "Form Submission Review Required - " . get_bloginfo('name');
        $sent_to = [];
        
        foreach ($to_array as $recipient) {
            $headers = [
                'From: ' . get_bloginfo('name') . ' <' . $recipient . '>',
                'Reply-To: ' . $sender_email,
                'Content-Type: text/html; charset=UTF-8'
            ];
            
            $sent = wp_mail($recipient, $subject, $body, $headers);
            if ($sent) {
                $sent_to[] = $recipient;
            }
        }
        
        // Show success/failure message
        if (!empty($sent_to)) {
            $recipient_list = implode(', ', $sent_to);
            // Notification sent successfully
        } else {
            // Failed to send notification
        }
    }
}

/**
 * Check if admin email should be sent when entry is marked as not spam
 *
 * @param int $id entry ID
 */
public static function maybe_notify_not_spam($id) {
    $misc_options = get_option('oopspamantispam_misc_settings');
    
    // Skip individual notifications if disabled (e.g., during bulk operations)
    if (apply_filters('oopspam_disable_individual_not_spam_email', false)) {
        return;
    }
    
    // Only send email if the setting is enabled
    if (!isset($misc_options['oopspam_email_admin_on_not_spam'])) {
        return;
    }

    // Gravity Forms entries are notified through the form's own notifications.
    if (\OOPSPAM\Integrations\oopspamantispam_gform_notify_not_spam($id)) {
        return;
    }

    self::notify_not_spam_entry($id);
}

/**
 * Send an email notification when entry is marked as not spam
 *
 * @param int $id entry ID
 */
public static function notify_not_spam_entry($id) {
    global $wpdb;
    
    // Ensure MySQL returns TIMESTAMP values in UTC
    \oopspam_ensure_mysql_utc_timezone();
    
    $table = $wpdb->prefix . 'oopspam_frm_spam_entries';
    $spamEntry = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT message, ip, email, raw_entry, date
            FROM $table
            WHERE id = %s",
            $id
        )
    );

    if (!$spamEntry) {
        return;
    }

    // Start building the email body
    $body = "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;'>";
    $body .= "<h2 style='color: #28a745;'>Entry Marked as Not Spam</h2>";
    $body .= "<p style='background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 10px; border-radius: 4px;'>";
    $body .= "<strong>Notice:</strong> The following form submission was marked as 'not spam' and has been added to your allowlist.";
    $body .= "</p>";
    
    // Initialize sender email from database
    $sender_email = $spamEntry->email;
    
    // Process form fields
    if (!empty($spamEntry->raw_entry)) {
        $processed_fields = self::process_form_fields($spamEntry->raw_entry);
        
        if (!empty($processed_fields)) {
            $body .= "<table style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
            $body .= "<tr style='background-color: #f5f5f5;'>
                        <th style='border: 1px solid #ddd; padding: 12px; text-align: left;'>Field</th>
                        <th style='border: 1px solid #ddd; padding: 12px; text-align: left;'>Value</th>
                    </tr>";
            
            foreach ($processed_fields as $field) {
                $formatted_value = self::format_field_value($field['value']);
                
                $body .= "<tr>
                            <td style='border: 1px solid #ddd; padding: 12px;'><strong>" . esc_html($field['name']) . "</strong></td>
                            <td style='border: 1px solid #ddd; padding: 12px;'>{$formatted_value}</td>
                        </tr>";
            }
            
            $body .= "</table>";
        }
    }
    
    // Add submission metadata
    $body .= "<div style='background-color: #f9f9f9; padding: 15px; margin-top: 20px; border-radius: 5px;'>";
    $body .= "<h3 style='color: #666; margin-top: 0;'>Submission Details</h3>";
    $body .= "<p style='margin: 5px 0;'><strong>IP Address:</strong> " . esc_html($spamEntry->ip) . "</p>";
	$body .= "<p style='margin: 5px 0;'><strong>Submission Time:</strong> " . esc_html(\oopspam_format_entry_datetime($spamEntry->date)) . "</p>";
    $body .= "<p style='margin: 5px 0;'><strong>Action:</strong> <span style='color: #28a745; font-weight: bold;'>Marked as Not Spam</span></p>";
    $body .= "</div>";
    
    $body .= "</div>";
    
    // Get the list of email addresses
    $to = get_option('oopspam_admin_emails');
    
    // If the option is empty, get the default admin email
    if (empty($to)) {
        $to = get_option('admin_email');
    }
    
    // Convert the email addresses to an array
    $to_array = is_string($to) ? explode(',', $to) : (array) $to;
    
    // Remove any invalid email addresses
    $to_array = array_filter($to_array, 'is_email');
    
    // Send emails
    if (!empty($to_array)) {
        $subject = "Entry Marked as Not Spam - " . get_bloginfo('name');
        $sent_to = [];
        
        foreach ($to_array as $recipient) {
            $headers = [
                'From: ' . get_bloginfo('name') . ' <' . $recipient . '>',
                'Reply-To: ' . $sender_email,
                'Content-Type: text/html; charset=UTF-8'
            ];
            
            $sent = wp_mail($recipient, $subject, $body, $headers);
            if ($sent) {
                $sent_to[] = $recipient;
            }
        }
        
        // Show success/failure message
        if (!empty($sent_to)) {
            $recipient_list = implode(', ', $sent_to);
            // Not spam notification sent successfully
        } else {
            // Failed to send not spam notification
        }
    }
}

/**
 * Send bulk not spam notifications
 *
 * @param array $entry_ids Array of entry IDs
 */
public static function notify_bulk_not_spam($entry_ids) {
    $misc_options = get_option('oopspamantispam_misc_settings');
    
    // Only send email if the setting is enabled
    if (!isset($misc_options['oopspam_email_admin_on_not_spam']) || empty($entry_ids)) {
    
    // Ensure MySQL returns TIMESTAMP values in UTC
    \oopspam_ensure_mysql_utc_timezone();
    
        return;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'oopspam_frm_spam_entries';
    
    // Get all entries in one query
    $placeholders = implode(',', array_fill(0, count($entry_ids), '%d'));
    $spamEntries = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, message, ip, email, raw_entry, date
            FROM $table
            WHERE id IN ($placeholders)",
            ...$entry_ids
        )
    );

    if (empty($spamEntries)) {
        return;
    }

    // Gravity Forms entries use the form's own notifications instead of this digest.
    $digest_entries = array();

    foreach ($spamEntries as $spamEntry) {
        if (!\OOPSPAM\Integrations\oopspamantispam_gform_notify_not_spam($spamEntry->id)) {
            $digest_entries[] = $spamEntry;
        }
    }

    if (empty($digest_entries)) {
        return;
    }

    // Start building the email body
    $body = "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto;'>";
    $body .= "<h2 style='color: #28a745;'>Bulk Entries Marked as Not Spam</h2>";
    $body .= "<p style='background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 10px; border-radius: 4px;'>";
    $body .= "<strong>Notice:</strong> " . count($digest_entries) . " form submissions were marked as 'not spam' and have been added to your allowlist.";
    $body .= "</p>";

    foreach ($digest_entries as $index => $spamEntry) {
        $body .= "<div style='border: 1px solid #ddd; margin: 20px 0; padding: 15px; border-radius: 5px;'>";
        $body .= "<h3 style='color: #333; margin-top: 0;'>Entry #" . ($index + 1) . " (ID: {$spamEntry->id})</h3>";
        
        // Process form fields
        if (!empty($spamEntry->raw_entry)) {
            $processed_fields = self::process_form_fields($spamEntry->raw_entry);
            
            if (!empty($processed_fields)) {
                $body .= "<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
                $body .= "<tr style='background-color: #f5f5f5;'>
                            <th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Field</th>
                            <th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Value</th>
                        </tr>";
                
                foreach ($processed_fields as $field) {
                    $formatted_value = self::format_field_value($field['value']);
                    
                    $body .= "<tr>
                                <td style='border: 1px solid #ddd; padding: 8px;'><strong>" . esc_html($field['name']) . "</strong></td>
                                <td style='border: 1px solid #ddd; padding: 8px;'>{$formatted_value}</td>
                            </tr>";
                }
                
                $body .= "</table>";
            }
        }

        // Add submission metadata
        $body .= "<div style='background-color: #f9f9f9; padding: 10px; margin-top: 10px; border-radius: 3px;'>";
        $body .= "<p style='margin: 2px 0; font-size: 12px;'><strong>IP:</strong> " . esc_html($spamEntry->ip) . " | ";
		$body .= "<strong>Date:</strong> " . esc_html(\oopspam_format_entry_datetime($spamEntry->date)) . "</p>";
        $body .= "</div>";
        
        $body .= "</div>";
    }
    
    $body .= "</div>";
    
    // Get the list of email addresses
    $to = get_option('oopspam_admin_emails');
    
    // If the option is empty, get the default admin email
    if (empty($to)) {
        $to = get_option('admin_email');
    }
    
    // Convert the email addresses to an array
    $to_array = is_string($to) ? explode(',', $to) : (array) $to;
    
    // Remove any invalid email addresses
    $to_array = array_filter($to_array, 'is_email');
    
    // Send emails
    if (!empty($to_array)) {
        $subject = "Bulk Entries Marked as Not Spam (" . count($digest_entries) . " entries) - " . get_bloginfo('name');
        $sent_to = [];
        
        foreach ($to_array as $recipient) {
            $headers = [
                'From: ' . get_bloginfo('name') . ' <' . $recipient . '>',
                'Content-Type: text/html; charset=UTF-8'
            ];
            
            $sent = wp_mail($recipient, $subject, $body, $headers);
            if ($sent) {
                $sent_to[] = $recipient;
            }
        }
        
        // Show success/failure message
        if (!empty($sent_to)) {
            $recipient_list = implode(', ', $sent_to);
            // Bulk not spam notification sent successfully
        } else {
            // Failed to send bulk not spam notification
        }
    }
}

/**
 * Check if array is sequential (numeric keys) or associative
 */
private static function is_sequential_array($array) {
    if (!is_array($array)) {
        return false;
    }
    return array_keys($array) === range(0, count($array) - 1);
}

/**
 * Format field value for email display
 * 
 * @param mixed $value The field value to format
 * @return string Formatted value
 */
private static function format_field_value($value) {
    if (is_array($value)) {
        if (empty($value)) {
            return '-';
        }

        // Flatten nested values (e.g. multi-value fields) into readable text.
        $value = oopspam_stringify_entry_value($value);
    }
    
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }
    
    if ($value === '' || $value === null) {
        return '-';
    }
    
    return esc_html($value);
}

/**
 * Prettify field name by converting various formats to readable text
 * 
 * @param string $field_name Raw field name
 * @return string Prettified field name
 */
private static function prettify_field_name($field_name) {
    // Remove common prefixes
    $field_name = preg_replace('/^(your[-_]|field[-_]|input[-_]|txt[-_]|frm[-_])/i', '', $field_name);
    
    // Convert snake_case and kebab-case to spaces
    $field_name = str_replace(['_', '-'], ' ', $field_name);
    
    // Handle special cases for common form fields
    $special_cases = [
        'wpcf7' => 'Contact Form',
        'fname' => 'First Name',
        'lname' => 'Last Name',
        'email' => 'Email Address',
        'tel' => 'Phone Number',
        'msg' => 'Message',
        'addr' => 'Address',
        'dob' => 'Date of Birth'
    ];
    
    foreach ($special_cases as $case => $replacement) {
        if (strcasecmp($field_name, $case) === 0) {
            return $replacement;
        }
    }
    
    // Capitalize first letter of each word
    $field_name = ucwords($field_name);
    
    // Clean up extra spaces
    return trim($field_name);
}

/**
 * Process form data for email display
 * 
 * @param mixed $raw_entry Form submission data
 * @return array Processed fields array
 */
private static function process_form_fields($raw_entry) {
    $processed_fields = [];
    
    // Handle different form submission formats
    if (is_string($raw_entry)) {
        $raw_entry = json_decode($raw_entry, true);
    }
    
    if (!is_array($raw_entry)) {
        return $processed_fields;
    }

    // Logged submissions are wrapped as {"form_fields": {...}, "request_metadata": {...}}.
    if (isset($raw_entry['form_fields']) && is_array($raw_entry['form_fields'])) {
        $raw_entry = $raw_entry['form_fields'];
    }

    // Entry bookkeeping written by the form plugin, not by the submitter.
    $technical_keys = ['id', 'entry_id', 'form_id', 'status', 'ip', 'source_url', 'source_id', 'source_type', 'referrer', 'user_agent', 'created_by', 'currency', 'gclid', 'submission_speeds', 'request_metadata'];
    
    // Helper function to extract field data
    $extract_field = function($key, $value) use ($technical_keys) {
        $match_key = strtolower((string) $key);

        // Skip internal/technical fields
        $skip_prefixes = ['_', 'form_', 'post_', 'date_', 'is_', 'payment_', 'transaction_', 'utm_', 'session_'];
        foreach ($skip_prefixes as $prefix) {
            if (strpos($match_key, $prefix) === 0) {
                return null;
            }
        }

        if (in_array($match_key, $technical_keys, true)) {
            return null;
        }
        
        // Handle different value formats
        if (is_array($value)) {
            // Format 3: Object with value property
            if (isset($value['value'])) {
                return [
                    'name' => isset($value['label']) ? $value['label'] : 
                           (isset($value['key']) ? self::prettify_field_name($value['key']) : 
                            self::prettify_field_name($key)),
                    'value' => $value['value']
                ];
            }
            // Format 4: Array format
            if (isset($value['name']) && isset($value['value'])) {
                return [
                    'name' => $value['name'],
                    'value' => $value['value']
                ];
            }
        }
        
        // Format 1 & 2: Simple key-value pairs
        return [
            'name' => self::prettify_field_name($key),
            'value' => $value
        ];
    };
    
    // Process sequential arrays
    if (self::is_sequential_array($raw_entry)) {
        foreach ($raw_entry as $field) {
            if (is_array($field) && isset($field['name']) && isset($field['value'])) {
                $processed_fields[] = $extract_field($field['name'], $field['value']);
            }
        }
    } else {
        // Process associative arrays
        foreach ($raw_entry as $key => $value) {
            $field_data = $extract_field($key, $value);
            if ($field_data !== null) {
                $processed_fields[] = $field_data;
            }
        }
    }
    
    // Only list the fields the visitor actually filled in.
    return array_values(array_filter($processed_fields, function ($field) {
        $value = isset($field['value']) ? $field['value'] : null;

        if (null === $value || (is_array($value) && empty($value))) {
            return false;
        }

        return !(is_string($value) && '' === trim($value));
    }));
}

	/**
	 * Report a spam entry as ham/not spam
	 *
	 * @param int $id entry ID
	 */
	public static function report_spam_entry( $id ) {
		try {
			global $wpdb;
			$table = $wpdb->prefix . 'oopspam_frm_spam_entries';

			$spamEntry = $wpdb->get_row(
				$wpdb->prepare(
					"
						SELECT message, ip, email, raw_entry, form_id
						FROM $table
						WHERE id = %s
					",
					$id
			)
		);

			if (!$spamEntry) {
				if (defined('WP_DEBUG') && WP_DEBUG) {
					error_log("report_spam_entry: Entry with ID $id not found");
				}
				return false;
			}

			// Check if the required function exists
			if (!function_exists('oopspamantispam_report_OOPSpam')) {
				if (defined('WP_DEBUG') && WP_DEBUG) {
					error_log("report_spam_entry: Function oopspamantispam_report_oopspam not found");
				}
				return false;
			}
			
			// Pass raw_entry as metadata for fraud detection analysis
			$metadata = isset($spamEntry->raw_entry) ? $spamEntry->raw_entry : '';
			$submitReport = oopspamantispam_report_OOPSpam($spamEntry->message, $spamEntry->ip, $spamEntry->email, false, $metadata);

			if ($submitReport === "success") {
				$wpdb->update( 
					$table, 
					array(
						'reported' => true
					), 
					array( 'ID' => $id ), 
					array( 
						'%d' 
					), 
					array( '%d' ) 
				);

				oopspam_add_manual_moderation_entry('mm_allowed_emails', isset($spamEntry->email) ? $spamEntry->email : '', true);
				oopspam_add_manual_moderation_entry('mm_allowed_ips', isset($spamEntry->ip) ? $spamEntry->ip : '');

				// Move the matching Gravity Forms entry from Spam back to the Inbox.
				$form = oopspam_parse_form_id(isset($spamEntry->form_id) ? $spamEntry->form_id : '');

				if ('Gravity Forms' === $form['integration'] && class_exists('\GFAPI') && method_exists('\GFAPI', 'update_entry_property')) {
					$raw_entry = json_decode(isset($spamEntry->raw_entry) ? (string) $spamEntry->raw_entry : '', true);

					// Entries are stored as {"form_fields": {...}, "request_metadata": {...}}.
					if (is_array($raw_entry) && isset($raw_entry['form_fields']) && is_array($raw_entry['form_fields'])) {
						$raw_entry = $raw_entry['form_fields'];
					}

					$gf_entry_id = is_array($raw_entry) && isset($raw_entry['id']) ? absint($raw_entry['id']) : 0;

					if ($gf_entry_id > 0) {
						$gf_entry = \GFAPI::get_entry($gf_entry_id);

						// Only touch the entry this log row belongs to.
						if (!is_wp_error($gf_entry)
							&& isset($gf_entry['form_id'])
							&& (string) $gf_entry['form_id'] === (string) $form['id']) {
							$was_spam = isset($gf_entry['status']) && 'spam' === $gf_entry['status'];

							if ($was_spam) {
								\GFAPI::update_entry_property($gf_entry_id, 'status', 'active');
							}

							// Leave a note on the entry so the change is traceable inside Gravity Forms.
							$current_user = wp_get_current_user();
							$actor = $current_user->display_name ? $current_user->display_name : 'an administrator';

							\GFAPI::add_note(
								$gf_entry_id,
								0,
								'oopspam Anti-Spam',
								$was_spam
									? sprintf('This entry has been marked as not spam in oopspam Anti-Spam by %s and moved from Spam to the Inbox.', $actor)
									: sprintf('This entry has been marked as not spam in oopspam Anti-Spam by %s.', $actor),
								'user'
							);
						}
					}
				}

				// Send admin email notification if enabled
				self::maybe_notify_not_spam($id);

				return true;
			} else {
				if (defined('WP_DEBUG') && WP_DEBUG) {
					error_log("report_spam_entry: Failed to submit report to oopspam API. Response: " . $submitReport);
				}
				return false;
			}

		} catch (Exception $e) {
			if (defined('WP_DEBUG') && WP_DEBUG) {
				error_log('report_spam_entry Error: ' . $e->getMessage());
			}
			return false;
		} catch (Error $e) {
			if (defined('WP_DEBUG') && WP_DEBUG) {
				error_log('report_spam_entry Fatal Error: ' . $e->getMessage());
			}
			return false;
		}
	}

	public static function undo_report_spam_entry( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'oopspam_frm_spam_entries';

		$spamEntry = $wpdb->get_row(
			$wpdb->prepare(
				"
					SELECT ip, email
					FROM $table
					WHERE id = %s
				",
				$id
			)
		);

		if (!$spamEntry) {
			return false;
		}

		$updated = $wpdb->update(
			$table,
			array(
				'reported' => false
			),
			array( 'ID' => $id ),
			array( '%d' ),
			array( '%d' )
		);

		$email_removed = oopspam_remove_manual_moderation_entry('mm_allowed_emails', isset($spamEntry->email) ? $spamEntry->email : '', true);
		$ip_removed = oopspam_remove_manual_moderation_entry('mm_allowed_ips', isset($spamEntry->ip) ? $spamEntry->ip : '');

		return false !== $updated || $email_removed || $ip_removed;
	}

	/**
	 * Returns the count of records in the database.
	 *
	 * @return null|string
	 */
	public static function record_count() {
		global $wpdb;
		
		// Ensure MySQL returns TIMESTAMP values in UTC
		\oopspam_ensure_mysql_utc_timezone();
		
		$table = $wpdb->prefix . 'oopspam_frm_spam_entries';
		
		$where = array();
		$values = array();
		
		$sql = "SELECT COUNT(*) FROM " . esc_sql($table);
		
		// Add search condition if search term is provided
		if (!empty($_REQUEST['s'])) {
			$search = sanitize_text_field($_REQUEST['s']);
			$search_term = '%' . $wpdb->esc_like($search) . '%';
			$where[] = "(form_id LIKE %s OR message LIKE %s OR ip LIKE %s OR email LIKE %s OR raw_entry LIKE %s)";
			$values = array_merge($values, array_fill(0, 5, $search_term));
		}
		
		// Add reason filter if selected
		if (isset($_GET['filter_reason']) && !empty($_GET['filter_reason'])) {
			$where[] = "reason = %s";
			$values[] = sanitize_text_field($_GET['filter_reason']);
		}

		 // Modify form_id filter to handle multiple values
		if (isset($_REQUEST['filter_form_id']) && !empty($_REQUEST['filter_form_id'])) {
			$form_ids = array_map('sanitize_text_field', (array)$_REQUEST['filter_form_id']);
			if (!empty($form_ids)) {
				$placeholders = array_fill(0, count($form_ids), '%s');
				$where[] = "form_id IN (" . implode(',', $placeholders) . ")";
				$values = array_merge($values, $form_ids);
			}
		}

		// Add date range filter
		$date_from = isset($_REQUEST['date_from']) ? sanitize_text_field($_REQUEST['date_from']) : '';
		$date_to   = isset($_REQUEST['date_to']) ? sanitize_text_field($_REQUEST['date_to']) : '';

		if (!empty($date_from) && oopspam_is_valid_date($date_from)) {
			$where[] = "date >= %s";
			$values[] = \oopspam_convert_date_filter_to_utc($date_from, '00:00:00');
		}
		if (!empty($date_to) && oopspam_is_valid_date($date_to)) {
			$where[] = "date <= %s";
			$values[] = \oopspam_convert_date_filter_to_utc($date_to, '23:59:59');
		}

		// Combine WHERE clauses
		if (!empty($where)) {
			$sql .= " WHERE " . implode(" AND ", $where);
		}

		// Use prepare only if there are values to prepare
		if (!empty($values)) {
			return $wpdb->get_var($wpdb->prepare($sql, $values));
		} else {
			return $wpdb->get_var($sql);
		}
	}

	/** Text displayed when no spam entry is available */
	public function no_items() {
		esc_html_e( 'No spam entries available.', 'oopspam-anti-spam' );
	}

	/**
	 * Render a column when no column specific method exist.
	 *
	 * @param array $item
	 * @param string $column_name
	 *
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'reported':
			case 'message':
			case 'ip':
			case 'email':
            case 'score':
            case 'raw_entry':
				return esc_html( $item[ $column_name ] );
			case 'reason':
				return esc_html( empty( $item[ $column_name ] ) ? '—' : $item[ $column_name ] );
			default:
				return esc_html( print_r( $item, true ) );
		}
	}

	function column_form_id( $item ) {
		$parsed = \oopspam_parse_form_id( $item['form_id'] );

		// Integration name, form name and form ID are all visible now, so there
		// is nothing left for the hover tooltip to reveal.
		return esc_html( $parsed['display'] );
	}

	public function column_date( $item ) {
		$formatted_date = \oopspam_format_entry_datetime( $item['date'] );
		$display_date = $formatted_date !== '' ? $formatted_date : '—';
		$timezone_label = \oopspam_get_entries_display_timezone_label();

		return sprintf(
			'<span title="%s">%s</span>',
			esc_attr( $timezone_label ),
			esc_html( $display_date )
		);
	}

	/**
	 * Render the bulk edit checkbox
	 *
	 * @param array $item
	 *
	 * @return string
	 */
	function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="bulk-delete[]" value="%s" />', $item['id']
		);
	}

	private function get_row_action_url( $action, $entry_id, $nonce ) {
		$query_args = array(
			'page' => isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'wp_oopspam_frm_spam_entries',
			'action' => $action,
			'spam' => absint( $entry_id ),
			'_wpnonce' => $nonce,
		);

		foreach ( array( 'paged', 'orderby', 'order', 's', 'date_from', 'date_to' ) as $arg ) {
			if ( isset( $_GET[ $arg ] ) ) {
				$query_args[ $arg ] = sanitize_text_field( wp_unslash( $_GET[ $arg ] ) );
			}
		}

		return add_query_arg( $query_args, admin_url( 'admin.php' ) );
	}


	/**
	 * Method for name column
	 *
	 * @param array $item an array of DB data
	 *
	 * @return string
	 */
	function column_message( $item ) {
		$delete_nonce = wp_create_nonce( 'sp_delete_spam' );
		$report_nonce = wp_create_nonce( 'sp_report_spam' );
		$notify_nonce = wp_create_nonce( 'sp_notify_spam' );
		$delete_url = $this->get_row_action_url( 'delete', $item['id'], $delete_nonce );
		$report_url = $this->get_row_action_url( 'report', $item['id'], $report_nonce );
		$notify_url = $this->get_row_action_url( 'notify', $item['id'], $notify_nonce );
	
		// Limit the message to 80 characters
		$truncated_message = substr($item['message'], 0, 80);
		if (strlen($item['message']) > 80) {
			$truncated_message .= '...';
		}
	
		$title = '<span title="' . esc_attr($item['message']) . '">' . esc_html($truncated_message) . '</span>';
	
		$actions = [
			'view' => $this->get_view_row_action( $item ),
			'delete' => sprintf( '<a href="%s">Delete</a>', esc_url( $delete_url ) ),
			'notify' => sprintf( '<a href="%s">E-mail admin</a>', esc_url( $notify_url ) ),
		];

		if ($item['reported'] !== '1') {
			$actions['report'] = sprintf( '<a style="color:green;" href="%s">Not Spam</a>', esc_url( $report_url ) );
		}
	
		return $title . $this->row_actions( $actions );
	}

	/**
	 * "View" row action: opens all the data of one entry in a modal.
	 *
	 * The details are rendered into a hidden container next to the link and
	 * cloned into the modal by helper.js, so a submission containing URLs or
	 * HTML can never break the table layout.
	 *
	 * @param array $item Entry row.
	 * @return string HTML for the row action.
	 */
	private function get_view_row_action( $item ) {
		$entry_id  = absint( $item['id'] );
		$dialog_id = 'oopspam-entry-details-' . $entry_id;
		$label     = sprintf( __( 'Entry #%d', 'oopspam-anti-spam' ), $entry_id );

		return sprintf(
			'<div id="%1$s" class="oopspam-entry-details-data" style="display:none;">%2$s</div><a href="#" class="oopspam-view-entry" data-oopspam-target="%1$s" data-oopspam-title="%3$s">%4$s</a>',
			esc_attr( $dialog_id ),
			\oopspam_render_entry_details( $item, 'spam' ),
			esc_attr( $label ),
			esc_html__( 'View', 'oopspam-anti-spam' )
		);
	}

	function column_raw_entry( $item ) {
		add_thickbox();
		// Check if raw_entry is null and provide default value.
		$raw_entry = isset( $item['raw_entry'] ) ? (string) $item['raw_entry'] : '';

		$short_raw_entry = function_exists( 'mb_substr' ) ? mb_substr( $raw_entry, 0, 50 ) : substr( $raw_entry, 0, 50 );
		if ( $short_raw_entry !== $raw_entry ) {
			$short_raw_entry .= '...';
		}

		$json_string = $this->json_print( $raw_entry );
		$dialog_id   = 'my-raw-entry-' . absint( $item['id'] );
		$actions     = [
			'seemore' => sprintf(
				'<div id="%s" style="display:none;">%s</div><a href="%s" class="thickbox">see more</a>',
				esc_attr( $dialog_id ),
				$json_string, // Already HTML-escaped in json_print().
				esc_url( '#TB_inline?&width=600&height=550&inlineId=' . $dialog_id )
			)
		];
		return esc_html( $short_raw_entry ) . $this->row_actions( $actions ); // Perform HTML encoding
	}
	

	function column_reported( $item ) {
        if ($item['reported'] === '1') {
			$undo_report_nonce = wp_create_nonce( 'sp_undo_report_spam' );
			$undo_report_url = $this->get_row_action_url( 'undo-report', $item['id'], $undo_report_nonce );

			return sprintf(
				'<span style="color:green;">Reported as not spam</span> <a class="oopspam-undo-action" style="color:red;" href="%s">Undo</a>',
				esc_url( $undo_report_url )
			);
		}
		return '';
	}

    /**
	 *  Prettify JSON
	 *
	 *  The output is always HTML-escaped so that anything coming from the
	 *  submission itself (URLs, <a> tags, scripts, JSON fragments, etc.) is
	 *  rendered as plain text instead of being interpreted by the browser.
	 *
	 * @param string|null $json Raw JSON string.
	 * @return string Escaped HTML markup.
	 */
    function json_print( $json ) {
		if ( null === $json || '' === $json ) {
			return '<pre class="oopspam-raw-entry-pre" style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word;">' . esc_html__( 'No data', 'oopspam-anti-spam' ) . '</pre>';
		}

		$decoded = json_decode( $json, true );
		$pretty  = null;

		if ( JSON_ERROR_NONE === json_last_error() ) {
			$pretty = wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		}

		// Fall back to the raw string when it is not valid JSON or encoding failed.
		if ( ! is_string( $pretty ) || '' === $pretty ) {
			$pretty = (string) $json;
		}

		return '<pre class="oopspam-raw-entry-pre" style="white-space: pre-wrap; word-wrap: break-word; word-break: break-word;">' . esc_html( $pretty ) . '</pre>';
	}
 
	/**
	 *  Associative array of columns
	 *
	 * @return array
	 */
	function get_columns() {
		$columns = [
			'cb'      => '<input type="checkbox" />',
			'reported'    => __( 'Status',  'oopspam-anti-spam' ),
			'message'    => __( 'Message',  'oopspam-anti-spam' ),
			'ip' => __( 'IP',  'oopspam-anti-spam' ),
			'email' => __( 'Email',  'oopspam-anti-spam' ),
			'score'    => __( 'Score',  'oopspam-anti-spam' ),
            'form_id'    => __( 'Form Id',  'oopspam-anti-spam' ),
            'raw_entry'    => __( 'Raw fields',  'oopspam-anti-spam' ),
			'reason'    => __( 'Reason',  'oopspam-anti-spam' ),
            'date'    => __( 'Date',  'oopspam-anti-spam' )
		];

		return $columns;
	}

	/**
	 * Columns to make sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		$sortable_columns = array(
			'date' => array( 'date', true ),
			'reported' => array( 'reported', false ),
            'score' => array( 'score', false ),
            'form_id' => array( 'form_id', false ),
            'ip' => array( 'ip', false ),
			'email' => array( 'email', false ),
			'reason' => array( 'reason', false )
		);

		return $sortable_columns;
	}

	/**
	 * Returns an associative array containing the bulk action
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		$actions = [
			'bulk-delete' => 'Delete',
			'bulk-report' => 'Report as not spam',
			'bulk-undo-report' => 'Undo report'
		];

		return $actions;
	}


	/**
	 * Handles data query and filter, sorting, and pagination.
	 */
	public function prepare_items() {
		$this->_column_headers = $this->get_column_info();

		// Handle individual actions
        $action = $this->current_action();
        if (isset($_GET['spam']) && isset($_GET['_wpnonce'])) {
            $entry_id = absint($_GET['spam']);
            
            switch($action) {
                case 'report':
                    if (wp_verify_nonce($_GET['_wpnonce'], 'sp_report_spam')) {
                        self::report_spam_entry($entry_id);
                        wp_safe_redirect(remove_query_arg(['action', 'spam', '_wpnonce']));
                        exit;
                    }
                    break;

				case 'undo-report':
					if (wp_verify_nonce($_GET['_wpnonce'], 'sp_undo_report_spam')) {
						self::undo_report_spam_entry($entry_id);
						wp_safe_redirect(remove_query_arg(['action', 'spam', '_wpnonce']));
						exit;
					}
					break;
                    
                case 'delete':
                    if (wp_verify_nonce($_GET['_wpnonce'], 'sp_delete_spam')) {
                        self::delete_spam_entry($entry_id);
                        wp_safe_redirect(remove_query_arg(['action', 'spam', '_wpnonce']));
                        exit;
                    }
                    break;
                    
                case 'notify':
                    if (wp_verify_nonce($_GET['_wpnonce'], 'sp_notify_spam')) {
                        self::notify_spam_entry($entry_id);
                        wp_safe_redirect(remove_query_arg(['action', 'spam', '_wpnonce']));
                        exit;
                    }
                    break;
            }
        }

		/** Process bulk action */
		$this->process_bulk_action();

		$per_page = $this->get_items_per_page('entries_per_page', 10);
		$current_page = $this->get_pagenum();
		
		// Sanitize search input
		$search = '';
		if (!empty($_REQUEST['s'])) {
			$search = sanitize_text_field($_REQUEST['s']);
			// Limit search term length to prevent excessive long queries
			$search = substr($search, 0, 100);
		}
		
		$total_items = self::record_count();
		
		$this->set_pagination_args([
			'total_items' => $total_items,
			'per_page'    => $per_page
		]);

		$this->items = self::get_spam_entries($per_page, $current_page, $search);
	}

	public function process_bulk_action() {
    $action = $this->current_action();
	if (in_array($action, ['bulk-delete', 'bulk-report', 'bulk-undo-report'], true)) {
        // Security check: the nonce is always required for bulk actions.
        $nonce = isset($_POST['_wpnonce']) ? sanitize_key(wp_unslash($_POST['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'bulk-' . $this->_args['plural'])) {
            wp_die(esc_html__('Security check failed!', 'oopspam-anti-spam'), '', array('response' => 403));
        }
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions.', 'oopspam-anti-spam'), '', array('response' => 403));
        }

        $entry_ids = isset($_POST['bulk-delete']) ? array_filter(array_map('absint', (array) $_POST['bulk-delete'])) : array();
        if (!empty($entry_ids)) {
            // Add JavaScript for async processing
            add_action('admin_footer', function() use ($entry_ids, $action) {
                ?>
                <style>
                    .oopspam-progress {
                        background: #f0f0f1;
                        border: 1px solid #c3c4c7;
                        padding: 10px;
                        margin: 10px 0;
                        border-radius: 4px;
                        display: none;
                    }
                    .oopspam-progress.active {
                        display: block;
                    }
                </style>
                <script type="text/javascript">
                jQuery(document).ready(function($) {
                    let remainingIds = <?php echo wp_json_encode(array_values($entry_ids)); ?>;
                    let processed = 0;
                    let total = remainingIds.length;
                    
                    // Add progress div after the description and before the table
                    $('<div id="oopspam-progress" class="oopspam-progress"><div class="progress-text"></div></div>')
                        .insertBefore('.wp-list-table');
                    
                    let $progress = $('#oopspam-progress');
                    let $progressText = $progress.find('.progress-text');
                    
                    function updateProgress(processed, total) {
                        $progress.addClass('active');
                        $progressText.html('Processing: ' + processed + ' of ' + total + ' entries... (' + Math.round((processed/total) * 100) + '%)');
                    }
                    
                    function processNextEntry() {
                        updateProgress(processed, total);
                        
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'process_bulk_entries',
                                nonce: <?php echo wp_json_encode(wp_create_nonce('bulk-entries')); ?>,
                                entry_ids: remainingIds,
                                bulk_action: <?php echo wp_json_encode($action); ?>,
                                entry_type: 'spam'
                            },
                            success: function(response) {
                                if (response.success) {
                                    processed++;
                                    remainingIds = response.data.remaining;
                                    
                                    if (response.data.complete) {
                                        $progressText.html('Processing complete! Reloading page...');
                                        <?php if ($action === 'bulk-report'): ?>
                                        // Show success message for bulk not spam
                                        setTimeout(function() {
                                            <?php 
                                            $misc_options = get_option('oopspamantispam_misc_settings');
                                            $email_enabled = isset($misc_options['oopspam_email_admin_on_not_spam']);
                                            if ($email_enabled): ?>
                                            alert('Bulk "not spam" processing completed successfully. Email notifications have been sent.');
                                            <?php else: ?>
                                            alert('Bulk "not spam" processing completed successfully.');
                                            <?php endif; ?>
                                        }, 100);
                                        <?php endif; ?>
                                        setTimeout(function() {
                                            location.reload();
                                        }, 500);
                                    } else {
                                        processNextEntry();
                                    }
                                } else {
                                    console.error('AJAX Error:', response);
                                    $progressText.html('Error: ' + (response.data || 'Unknown error occurred during processing.'));
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('AJAX Request Failed:', xhr, status, error);
                                $progressText.html('Network error: ' + error + ' (Status: ' + status + ')');
                            }
                        });
                    }
                    
                    processNextEntry();
                });
                </script>
                <?php
            });
        }
    }
}

	function column_ip($item) {
        $ip = isset($item['ip']) ? $item['ip'] : '';

        // Prefer the country stored with the entry (reported by the API) and only
        // look one up for entries logged before that value was stored.
        $country = !empty($item['country'])
            ? $this->country_name($item['country'])
            : $this->get_country_by_ip($ip);

        return esc_html($ip) . '<br>' . $country;
    }

	private function get_country_by_ip($ip) {

		if (empty($ip)) {
			return '';
		}

		// Ignore local IPs
		if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
			return 'Local IP';
		}

		return $this->country_name(oopspam_get_country_code_for_ip($ip));
	}

	/** Map a stored country code to its display name. */
	private function country_name($code) {

		$code = oopspam_normalize_country_code($code);

		if ('' === $code) {
			return '';
		}

		$countries = oopspam_get_isocountries();

		return isset($countries[$code]) ? $countries[$code] : 'Unknown';
	}

}


class OOPSpam_Spam {

	// class instance
	static $instance;

	// Spam entries WP_List_Table object
	public $entries_obj;

	// class constructor
	public function __construct() {
		add_filter( 'set-screen-option', [ __CLASS__, 'set_screen' ], 10, 3 );
	}


	public static function set_screen( $status, $option, $value ) {
		return $value;
	}

	/**
	 * Plugin settings page
	 */
	public function plugin_settings_page() {
		?>
		<div class="oopspam-wrap">
		<div style="display:flex; flex-direction:row; align-items:center; justify-content:flex-start;">
				<h2 style="padding-right:0.5em;"><?php esc_html_e("Spam Entries", "oopspam-anti-spam"); ?></h2>
				<input type="button" id="empty-spam-entries" style="margin-right:0.5em;" class="button action" value="<?php esc_attr_e("Empty the table", "oopspam-anti-spam"); ?>">
				<input type="button" id="export-spam-entries" class="button action" value="<?php esc_attr_e("Export CSV", "oopspam-anti-spam"); ?>">
            </div>
			<div>
				<p><?php esc_html_e("All submissions are stored locally in your WordPress database.", "oopspam-anti-spam"); ?></p>
				<p><?php esc_html_e("In the below table you can view, delete, and report spam entries.", "oopspam-anti-spam"); ?></p>
				<p><?php esc_html_e("If you believe any of these should NOT be flagged as spam, please follow these steps to report them to us. This will improve spam detection for your use case.", "oopspam-anti-spam"); ?> </p>
				<ul>
					<li><?php esc_html_e("1. Hover on an entry", "oopspam-anti-spam"); ?></li>
					<li><?php echo wp_kses(__('2. Click the <span style="color:green;">"Not Spam"</span> link', 'oopspam-anti-spam'), array('span' => array('style' => array()))); ?></li>
					<li><?php echo wp_kses(__('3. Page will be refreshed and Status (first column) will display  <span style="color:green;">"Reported as not spam"</span>', 'oopspam-anti-spam'), array('span' => array('style' => array()))); ?></li>
				</ul>
			</div>
			<div id="entries">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<div class="meta-box-sortables ui-sortable">
							<form method="post">
								<?php 
								$this->entries_obj->prepare_items();
								$this->entries_obj->search_box('Search Entries', 'search_id');
								wp_nonce_field('bulk-' . $this->entries_obj->_args['plural']);
								$this->entries_obj->display(); 
								?>
							</form>
						</div>
					</div>
				</div>
				<br class="clear">
			</div>
		</div>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			$(document).on('click', 'a.oopspam-undo-action', function() {
				const $undoLink = $(this);

				if ($undoLink.data('busy')) {
					return false;
				}

				$undoLink.data('busy', true);
				$undoLink.text('Undoing...');
				$undoLink.css({
					'pointer-events': 'none',
					'opacity': '0.6',
					'cursor': 'default'
				});
				$undoLink.attr('aria-disabled', 'true');
			});
		});
		</script>
		<style>
		.ts-wrapper {
			min-width: 200px;
			margin-right: 5px;
			margin-left: 5px;
		}
		.ts-control {
			min-height: 30px;
		}
		</style>
	<?php
	}

	/**
	 * Screen options
	 */
	public function screen_option() {

		$option = 'per_page';
		$args   = [
			'label'   => 'Spam Entries',
			'default' => 10,
			'option'  => 'entries_per_page'
		];

		add_screen_option( $option, $args );

		$this->entries_obj = new Spam_Entries();
	}


	/** Singleton instance */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

}


add_action( 'plugins_loaded', function () {
	OOPSpam_Spam::get_instance();
} );