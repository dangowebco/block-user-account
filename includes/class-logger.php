<?php

/**
 * Activity Logger Class
 *
 * Handles all logging operations for user blocking activities
 *
 * @package    Block_User_Account
 * @subpackage Includes
 * @since      2.0.0
 */

defined('ABSPATH') || exit;

class BUA_Logger
{

    /**
     * Fully-qualified activity log table name for the current site.
     *
     * @return string Table name including the site's $wpdb prefix.
     */
    private static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'bua_activity_log';
    }

    /**
     * Log an activity
     *
     * @param int    $user_id  Target user ID
     * @param string $action   Action type
     * @param string $reason   Optional reason or note
     * @return int|false Insert ID or false on failure
     */
    public static function log($user_id, $action, $reason = '')
    {
        if (get_option('bua_log_activities', 'yes') !== 'yes') {
            return false;
        }

        if (!self::maybe_create_table()) {
            return false;
        }

        global $wpdb;
        $table_name = self::table();

        $data = array(
            'user_id'   => intval($user_id),
            'admin_id'  => get_current_user_id() ? get_current_user_id() : 0,
            'action'    => sanitize_key($action),
            'reason'    => sanitize_textarea_field($reason),
            'ip_address' => self::get_client_ip(),
            'timestamp' => current_time('mysql')
        );

        $format = array('%d', '%d', '%s', '%s', '%s', '%s');

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; every write must be persisted immediately and there is no core cache API for the activity log.
        $inserted = $wpdb->insert($table_name, $data, $format);

        if ($inserted) {
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Get activity history for a specific user
     *
     * @param int $user_id User ID
     * @param int $limit   Number of records to retrieve
     * @return array Array of activity records
     */
    public static function get_user_history($user_id, $limit = 20)
    {
        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE user_id = %d ORDER BY timestamp DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the values are bound via $wpdb->prepare().
            intval($user_id),
            max(1, absint($limit))
        ));

        return $results ? $results : array();
    }


    /**
     * Build safe SQL conditions for the activity report.
     *
     * @param array $filters Report filters.
     * @return array SQL where clause and prepared values.
     */
    private static function build_activity_filters($filters)
    {
        global $wpdb;
        $where = array('1=1');
        $values = array();

        if (!empty($filters['user'])) {
            $like = '%' . $wpdb->esc_like(sanitize_text_field((string) $filters['user'])) . '%';
            $where[] = '(u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s)';
            $values[] = $like;
            $values[] = $like;
            $values[] = $like;
        }

        if (!empty($filters['action'])) {
            $where[] = 'l.action = %s';
            $values[] = sanitize_key($filters['action']);
        }

        foreach (array('date_from' => '00:00:00', 'date_to' => '23:59:59') as $key => $time) {
            if (!empty($filters[$key]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters[$key])) {
                $where[] = 'l.timestamp ' . ($key === 'date_from' ? '>=' : '<=') . ' %s';
                $values[] = $filters[$key] . ' ' . $time;
            }
        }

        return array(implode(' AND ', $where), $values);
    }

    /**
     * Return filtered activity records.
     *
     * @param array $filters Filters.
     * @param int   $limit   Page size.
     * @param int   $offset  Offset.
     * @return array
     */
    public static function get_filtered_activities($filters = array(), $limit = 30, $offset = 0)
    {
        global $wpdb;
        $table_name = self::table();
        $users_table = $wpdb->users;
        list($where, $values) = self::build_activity_filters($filters);

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; the interpolated names are $wpdb-derived/static and all user input is bound via $wpdb->prepare() below.
        $sql = "SELECT l.* FROM {$table_name} l LEFT JOIN {$users_table} u ON u.ID = l.user_id WHERE {$where} ORDER BY l.timestamp DESC, l.id DESC LIMIT %d OFFSET %d";
        $values[] = max(1, absint($limit));
        $values[] = max(0, absint($offset));

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the query is fully prepared above.
        return $wpdb->get_results($wpdb->prepare($sql, $values));
    }

    /**
     * Count filtered activity records.
     *
     * @param array $filters Filters.
     * @return int
     */
    public static function count_filtered_activities($filters = array())
    {
        global $wpdb;
        $table_name = self::table();
        $users_table = $wpdb->users;
        list($where, $values) = self::build_activity_filters($filters);

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; the interpolated names are $wpdb-derived/static and all user input is bound via $wpdb->prepare() below.
        $sql = "SELECT COUNT(*) FROM {$table_name} l LEFT JOIN {$users_table} u ON u.ID = l.user_id WHERE {$where}";

        // Always prepare so no unprepared SQL can reach the database.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the query is fully prepared above.
        return (int) $wpdb->get_var($wpdb->prepare($sql, $values));
    }

    /**
     * Get distinct event types currently present in the log.
     *
     * @return array
     */
    public static function get_logged_actions()
    {
        if (!self::maybe_create_table()) {
            return array();
        }

        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; no user input is involved in this query.
        return $wpdb->get_col("SELECT DISTINCT action FROM {$table_name} ORDER BY action ASC");
    }

    /**
     * Get all blocked users count
     *
     * @return int Number of currently blocked users
     */
    public static function get_blocked_users_count()
    {
        $users = get_users(array(
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The usermeta table is indexed on meta_key and the result set is small.
            'meta_query' => array(
                array(
                    'key'   => 'user_status',
                    'value' => 'deactive',
                ),
            ),
            'fields'     => 'ID'
        ));

        return count($users);
    }

    /**
     * Get recent activities
     *
     * @param int $limit Number of records to retrieve
     * @return array Array of recent activity records
     */
    public static function get_recent_activities($limit = 50)
    {
        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_name} ORDER BY timestamp DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the limit is bound via $wpdb->prepare().
            max(1, absint($limit))
        ));

        return $results ? $results : array();
    }


    /**
     * Get dashboard aggregates for a validated date range.
     *
     * @param array $filters Report filters (date_from, date_to, action, user).
     * @return array
     */
    public static function get_dashboard_data($filters = array())
    {
        global $wpdb;
        $table_name = self::table();
        $users_table = $wpdb->users;
        $date_from = !empty($filters['date_from']) ? $filters['date_from'] : gmdate('Y-m-d', current_time('timestamp') - 29 * DAY_IN_SECONDS);
        $date_to = !empty($filters['date_to']) ? $filters['date_to'] : current_time('Y-m-d');

        $where = array('l.timestamp >= %s', 'l.timestamp <= %s');
        $values = array($date_from . ' 00:00:00', $date_to . ' 23:59:59');
        $join_users = false;

        if (!empty($filters['action'])) {
            $where[] = 'l.action = %s';
            $values[] = sanitize_key($filters['action']);
        }

        if (!empty($filters['user'])) {
            $join_users = true;
            $like = '%' . $wpdb->esc_like(sanitize_text_field((string) $filters['user'])) . '%';
            $where[] = '(u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s)';
            $values[] = $like;
            $values[] = $like;
            $values[] = $like;
        }

        $join = $join_users ? " LEFT JOIN {$users_table} u ON u.ID = l.user_id " : '';
        $where_sql = implode(' AND ', $where);

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; the interpolated names are $wpdb-derived/static and all user input is bound via $wpdb->prepare() below.
        $totals_sql = "SELECT COUNT(*) AS total_events, SUM(CASE WHEN l.action IN ('user_blocked','bulk_blocked','quick_blocked','temp_blocked','bulk_permanent_blocked','bulk_temp_blocked') THEN 1 ELSE 0 END) AS blocks, SUM(CASE WHEN l.action IN ('user_unblocked','bulk_unblocked','quick_unblocked','auto_unblock','auto_unblock_cron') THEN 1 ELSE 0 END) AS unblocks, SUM(CASE WHEN l.action IN ('blocked_login_attempt','failed_login') THEN 1 ELSE 0 END) AS login_failures FROM {$table_name} l {$join} WHERE {$where_sql}";

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the query is fully prepared above.
        $totals = $wpdb->get_row($wpdb->prepare($totals_sql, $values), ARRAY_A);

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; the interpolated names are $wpdb-derived/static and all user input is bound via $wpdb->prepare() below.
        $daily_sql = "SELECT DATE(l.timestamp) AS activity_date, COUNT(*) AS total FROM {$table_name} l {$join} WHERE {$where_sql} GROUP BY DATE(l.timestamp) ORDER BY activity_date ASC";

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the query is fully prepared above.
        $daily_rows = $wpdb->get_results($wpdb->prepare($daily_sql, $values), ARRAY_A);

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; the interpolated names are $wpdb-derived/static and all user input is bound via $wpdb->prepare() below.
        $events_sql = "SELECT l.action, COUNT(*) AS total FROM {$table_name} l {$join} WHERE {$where_sql} GROUP BY l.action ORDER BY total DESC LIMIT 8";

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the query is fully prepared above.
        $event_rows = $wpdb->get_results($wpdb->prepare($events_sql, $values), ARRAY_A);

        $daily = array();
        foreach ($daily_rows as $row) {
            $daily[$row['activity_date']] = (int) $row['total'];
        }

        return array(
            'total_events'   => isset($totals['total_events']) ? (int) $totals['total_events'] : 0,
            'blocks'         => isset($totals['blocks']) ? (int) $totals['blocks'] : 0,
            'unblocks'       => isset($totals['unblocks']) ? (int) $totals['unblocks'] : 0,
            'login_failures' => isset($totals['login_failures']) ? (int) $totals['login_failures'] : 0,
            'daily'          => $daily,
            'event_types'    => $event_rows ? $event_rows : array(),
        );
    }

    /**
     * Get activity statistics
     *
     * @param string $period Period (today, week, month, year)
     * @return array Statistics array
     */
    public static function get_statistics($period = 'month')
    {
        global $wpdb;
        $table_name = self::table();

        switch ($period) {
            case 'today':
                $date = gmdate('Y-m-d');
                break;
            case 'week':
                $date = gmdate('Y-m-d', time() - 7 * DAY_IN_SECONDS);
                break;
            case 'month':
                $date = gmdate('Y-m-d', time() - 30 * DAY_IN_SECONDS);
                break;
            case 'year':
                $date = gmdate('Y-m-d', time() - 365 * DAY_IN_SECONDS);
                break;
            default:
                $date = gmdate('Y-m-d', time() - 30 * DAY_IN_SECONDS);
        }

        $stats = array(
            'total_blocks' => 0,
            'total_unblocks' => 0,
            'auto_unblocks' => 0,
            'bulk_blocks' => 0,
            'failed_attempts' => 0,
            'by_admin' => array()
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $total_blocks = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE action IN ('user_blocked', 'bulk_blocked', 'quick_blocked', 'temp_blocked', 'bulk_permanent_blocked', 'bulk_temp_blocked') AND timestamp >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));
        $stats['total_blocks'] = intval($total_blocks);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $total_unblocks = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE action IN ('user_unblocked', 'bulk_unblocked', 'quick_unblocked', 'auto_unblock', 'auto_unblock_cron') AND timestamp >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));
        $stats['total_unblocks'] = intval($total_unblocks);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $auto_unblocks = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE action IN ('auto_unblock', 'auto_unblock_cron') AND timestamp >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));
        $stats['auto_unblocks'] = intval($auto_unblocks);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $bulk_blocks = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE action IN ('bulk_permanent_blocked', 'bulk_temp_blocked', 'bulk_blocked', 'bulk_unblocked', 'temp_blocked') AND timestamp >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));
        $stats['bulk_blocks'] = intval($bulk_blocks);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $failed_attempts = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE action IN ('blocked_login_attempt', 'failed_login') AND timestamp >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));
        $stats['failed_attempts'] = intval($failed_attempts);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table (no core cache API); the table name is $wpdb-derived/static.
        $admin_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT admin_id, COUNT(*) as count FROM {$table_name} WHERE admin_id > 0 AND timestamp >= %s GROUP BY admin_id ORDER BY count DESC LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));

        foreach ($admin_stats as $admin) {
            $admin_user = get_userdata($admin->admin_id);
            $stats['by_admin'][] = array(
                'id'    => (int) $admin->admin_id,
                'name'  => $admin_user ? $admin_user->display_name : __('Unknown', 'block-user-account'),
                'count' => intval($admin->count)
            );
        }

        return $stats;
    }

    /**
     * Delete old logs
     *
     * @param int $days Number of days to keep
     * @return int Number of deleted rows
     */
    public static function clean_old_logs($days = 90)
    {
        if (!self::maybe_create_table()) {
            return 0;
        }

        global $wpdb;
        $table_name = self::table();

        $date = gmdate('Y-m-d H:i:s', time() - max(1, absint($days)) * DAY_IN_SECONDS);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; retention cleanup must run directly.
        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} WHERE timestamp < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is $wpdb-derived/static; the date is bound via $wpdb->prepare().
            $date
        ));

        return intval($deleted);
    }

    /**
     * Export logs to CSV
     *
     * @param array $filters Optional filters
     * @return string CSV content
     */
    public static function export_logs($filters = array())
    {
        $results = self::get_filtered_activities($filters, 100000, 0);

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp is an in-memory stream wrapper, not a filesystem operation.
        $output = fopen('php://temp', 'r+');
        fputcsv($output, array('ID', 'User ID', 'Username', 'Admin ID', 'Action', 'Reason', 'IP Address', 'Timestamp'), ',', '"', '\\');

        foreach ($results as $row) {
            $user = get_userdata($row->user_id);
            $admin = get_userdata($row->admin_id);
            fputcsv($output, array(
                $row->id,
                $row->user_id,
                $user ? $user->user_login : '',
                $row->admin_id,
                $row->action,
                $row->reason,
                $row->ip_address,
                $row->timestamp
            ), ',', '"', '\\');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp is an in-memory stream wrapper, not a filesystem operation.
        fclose($output);
        return $csv;
    }

    /**
     * Get total log count
     *
     * @return int Total number of log entries
     */
    public static function get_total_count()
    {
        if (!self::maybe_create_table()) {
            return 0;
        }

        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; no user input is involved in this query.
        return intval($wpdb->get_var("SELECT COUNT(*) FROM {$table_name}"));
    }

    /**
     * Whether the activity table exists for the current site.
     *
     * @return bool
     */
    public static function table_exists()
    {
        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- One-time schema check; the table name is fully bound via $wpdb->prepare().
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name)));

        return $found === $table_name;
    }

    /**
     * Ensure the activity table exists for the current site.
     * This also repairs sites created before/after network activation.
     *
     * @return bool Whether the table is available.
     */
    public static function maybe_create_table()
    {
        static $ready = null;

        if (null !== $ready) {
            return $ready;
        }

        // Frontend requests can rely on the persistent flag to avoid a
        // "SHOW TABLES" lookup on every page load. Admin, cron and AJAX
        // requests still verify the table so it can be auto-repaired.
        if (!is_admin() && !wp_doing_cron() && !wp_doing_ajax() && get_option('bua_table_ready') === 'yes') {
            $ready = true;
            return $ready;
        }

        if (!self::table_exists()) {
            self::create_table();
        }

        $ready = self::table_exists();

        if ($ready) {
            update_option('bua_table_ready', 'yes', true);
        }

        return $ready;
    }

    /**
     * Create the activity table for the current site.
     */
    public static function create_table()
    {
        global $wpdb;
        $table_name = self::table();
        $charset_collate = $wpdb->get_charset_collate();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table creation via dbDelta(); the table name is $wpdb-derived/static.
        $sql = "CREATE TABLE $table_name (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            admin_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
            action varchar(50) NOT NULL,
            reason text,
            ip_address varchar(45) DEFAULT NULL,
            timestamp datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY admin_id (admin_id),
            KEY action (action),
            KEY timestamp (timestamp)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        $db_version = get_option('bua_db_version', '0');

        if (version_compare($db_version, BUA_VERSION, '<')) {
            update_option('bua_db_version', BUA_VERSION);
        }

        update_option('bua_table_ready', 'yes', true);
    }

    /**
     * Drop database table (used only during uninstall).
     */
    public static function drop_table()
    {
        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Uninstall cleanup: the plugin's own table is dropped intentionally; the table name is $wpdb-derived/static.
        $wpdb->query("DROP TABLE IF EXISTS $table_name");
    }

    /**
     * Get client IP address
     *
     * The forwarded headers can be spoofed by clients, so every candidate is
     * validated as a real IP address, and the result stays filterable for
     * sites behind trusted reverse proxies.
     *
     * @return string IP address
     */
    private static function get_client_ip()
    {
        $candidate = '';

        if (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $candidate = sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // The header may contain a comma-separated list; validate each part.
            $candidate = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
        }

        $ip = '';

        if ('' !== $candidate) {
            foreach (explode(',', $candidate) as $part) {
                $part = trim($part);
                if (filter_var($part, FILTER_VALIDATE_IP)) {
                    $ip = $part;
                    break;
                }
            }
        }

        if ('' === $ip && isset($_SERVER['REMOTE_ADDR'])) {
            $remote = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
            if (filter_var($remote, FILTER_VALIDATE_IP)) {
                $ip = $remote;
            }
        }

        /**
         * Filter the client IP address stored in the activity log.
         *
         * Sites behind trusted reverse proxies can override this value.
         *
         * @param string $ip Validated client IP address.
         */
        return (string) apply_filters('bua_client_ip', $ip);
    }

    /**
     * Get human-readable action label
     *
     * @param string $action Action key
     * @return string Human-readable label
     */
    public static function get_action_label($action)
    {
        $labels = array(
            'user_blocked'          => __('Blocked', 'block-user-account'),
            'user_unblocked'        => __('Unblocked', 'block-user-account'),
            'bulk_blocked'          => __('Bulk Blocked', 'block-user-account'),
            'bulk_unblocked'        => __('Bulk Unblocked', 'block-user-account'),
            'bulk_permanent_blocked' => __('Bulk Blocked (Permanent)', 'block-user-account'),
            'bulk_temp_blocked'     => __('Bulk Blocked (Temporary)', 'block-user-account'),
            'quick_blocked'         => __('Quick Blocked', 'block-user-account'),
            'quick_unblocked'       => __('Quick Unblocked', 'block-user-account'),
            'temp_blocked'          => __('Temporarily Blocked', 'block-user-account'),
            'auto_unblock'          => __('Auto Unblocked', 'block-user-account'),
            'auto_unblock_cron'     => __('Auto Unblocked (Cron)', 'block-user-account'),
            'blocked_login_attempt' => __('Blocked Login Attempt', 'block-user-account'),
            'failed_login'          => __('Failed Login', 'block-user-account'),
            'blocked_email_sent'    => __('Block Notification Email Sent', 'block-user-account'),
            'unblocked_email_sent'  => __('Unblock Notification Email Sent', 'block-user-account'),
        );

        return isset($labels[$action]) ? $labels[$action] : $action;
    }

    /**
     * Truncate all logs
     */
    public static function truncate_logs()
    {
        global $wpdb;
        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Explicit admin tool: all activity log rows are cleared intentionally; the table name is $wpdb-derived/static.
        $wpdb->query("TRUNCATE TABLE $table_name");
    }
}
