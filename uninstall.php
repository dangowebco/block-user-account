<?php
/**
 * Uninstall Block User Account
 *
 * Fired when the plugin is uninstalled
 *
 * @package    Block_User_Account
 * @since      2.0.0
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

if (!class_exists('BUA_Logger')) {
    require_once plugin_dir_path(__FILE__) . 'includes/class-logger.php';
}

function bua_uninstall() {
    global $wpdb;

    if (!current_user_can('activate_plugins')) {
        return;
    }

    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-time uninstall cleanup; the usermeta table is indexed on meta_key.
    $blocked_users = get_users(array(
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-time uninstall cleanup; the usermeta table is indexed on meta_key.
        'meta_query' => array(
            array(
                'key'   => 'user_status',
                'value' => 'deactive',
            ),
        ),
        'fields'     => 'ID'
    ));

    foreach ($blocked_users as $user_id) {
        delete_user_meta($user_id, 'user_status');
        delete_user_meta($user_id, 'user_status_message');
        delete_user_meta($user_id, 'block_expiry_date');
        delete_user_meta($user_id, 'blocked_by');
        delete_user_meta($user_id, 'blocked_date');
    }

    $meta_keys = array(
        'user_status',
        'user_status_message',
        'block_expiry_date',
        'blocked_by',
        'blocked_date'
    );

    foreach ($meta_keys as $key) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup; there is no cache API for this one-time operation.
        $wpdb->delete(
            $wpdb->usermeta,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time uninstall cleanup; the value is a static literal.
            array('meta_key' => $key),
            array('%s')
        );
    }

    if (class_exists('BUA_Logger')) {
        BUA_Logger::drop_table();
    }

    $options = array(
        'bua_default_message',
        'bua_blocked_emails',
        'bua_blocked_email_domains',
        'bua_registration_block_message',
        'bua_block_redirect_url',
        'bua_email_notifications',
        'bua_admin_notifications',
        'bua_log_activities',
        'bua_daily_report',
        'bua_weekly_summary',
        'bua_log_retention_days',
        'bua_auto_unblock',
        'bua_db_version',
        'bua_last_cleanup',
        'bua_last_cleanup_count',
        'bua_table_ready'
    );

    foreach ($options as $option) {
        delete_option($option);
    }

    delete_transient('bua_activation_notice');

    $cron_hooks = array(
        'bua_check_expired_blocks',
        'bua_daily_report',
        'bua_cleanup_logs',
        'bua_weekly_summary'
    );

    foreach ($cron_hooks as $hook) {
        wp_clear_scheduled_hook($hook);
    }

    $roles = wp_roles()->get_names();

    foreach ($roles as $role => $name) {
        $role_obj = get_role($role);

        if ($role_obj) {
            $role_obj->remove_cap('block_users');
            $role_obj->remove_cap('unblock_users');
            $role_obj->remove_cap('view_block_logs');
        }
    }

    flush_rewrite_rules();

    do_action('bua_uninstall_complete');
}

bua_uninstall();
