<?php

/**
 * User Profile Class
 *
 * Manages block-related fields in user profile pages
 *
 * @package    Block_User_Account
 * @subpackage Admin
 * @since      2.0.0
 */

defined('ABSPATH') || exit;

class BUA_User_Profile
{

    /**
     * Constructor
     */
    public function __construct()
    {
        add_action('edit_user_profile', array($this, 'add_block_fields'));
        add_action('personal_options_update', array($this, 'save_block_fields'));
        add_action('edit_user_profile_update', array($this, 'save_block_fields'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_ajax_bua_get_user_history', array($this, 'ajax_get_user_history'));
        add_action('admin_print_footer_scripts', array($this, 'add_inline_script'));
    }

    /**
     * Add block management fields to user profile
     *
     * @param WP_User $user User object
     */
    public function add_block_fields($user)
    {
        $user_id = $user->ID;
        $current_user_id = get_current_user_id();

        if ($user_id === $current_user_id || !current_user_can('edit_users')) {
            return;
        }

        $is_blocked      = get_user_meta($user_id, 'user_status', true) === 'deactive';
        $block_message   = get_user_meta($user_id, 'user_status_message', true);
        $block_expiry    = get_user_meta($user_id, 'block_expiry_date', true);
        $blocked_by      = get_user_meta($user_id, 'blocked_by', true);
        $blocked_date    = get_user_meta($user_id, 'blocked_date', true);
?>
        <div class="bua-scope bua-profile">
            <section class="bua-panel" id="bua-block-fields">
                <div class="bua-panel-head">
                    <span class="bua-icon-chip bua-tint--red"><?php BUA_Icons::render('shield', array('size' => 18)); ?></span>
                    <div class="bua-panel-head-text">
                        <h2><?php esc_html_e('Account Blocking Management', 'block-user-account'); ?></h2>
                    </div>
                </div>

                <div class="bua-panel-body">
                    <div class="bua-row bua-row--switch">
                        <div class="bua-row-main">
                            <span class="bua-row-title"><label for="bua_user_status"><?php esc_html_e('Account Status', 'block-user-account'); ?></label></span>
                            <p class="bua-row-desc"><?php esc_html_e('Toggle to block or unblock this account.', 'block-user-account'); ?></p>
                        </div>
                        <div class="bua-row-side bua-status-side">
                            <label class="bua-switch">
                                <input type="checkbox"
                                    id="bua_user_status"
                                    name="bua_user_status"
                                    value="deactive"
                                    <?php checked($is_blocked); ?>>
                                <span class="bua-switch-slider"></span>
                            </label>
                            <span id="bua-status-indicator" class="bua-status-indicator">
                                <?php if ($is_blocked): ?>
                                    <span class="bua-chip is-red"><span class="bua-dot"></span><?php esc_html_e('Blocked', 'block-user-account'); ?></span>
                                <?php else: ?>
                                    <span class="bua-chip is-green"><span class="bua-dot"></span><?php esc_html_e('Active', 'block-user-account'); ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <div class="bua-row bua-block-options" <?php echo !$is_blocked ? 'style="display:none;"' : ''; ?>>
                        <div class="bua-row-main">
                            <span class="bua-row-title"><label for="bua_user_status_message"><?php esc_html_e('Block Reason', 'block-user-account'); ?></label></span>
                            <p class="bua-row-desc"><?php esc_html_e('This message will be shown to the user when they try to login. Leave empty to use the default message.', 'block-user-account'); ?></p>
                        </div>
                        <div class="bua-row-control">
                            <textarea id="bua_user_status_message"
                                name="bua_user_status_message"
                                class="bua-textarea"
                                rows="4"
                                placeholder="<?php esc_attr_e('Enter the reason for blocking this user...', 'block-user-account'); ?>"><?php echo esc_textarea($block_message); ?></textarea>
                        </div>
                    </div>

                    <div class="bua-row bua-block-options" <?php echo !$is_blocked ? 'style="display:none;"' : ''; ?>>
                        <div class="bua-row-main">
                            <span class="bua-row-title"><label for="bua_block_duration"><?php esc_html_e('Block Duration', 'block-user-account'); ?></label></span>
                        </div>
                        <div class="bua-row-control">
                            <select id="bua_block_duration" name="bua_block_duration" class="bua-input bua-input--wide">
                                <option value="permanent" <?php selected(empty($block_expiry)); ?>>
                                    <?php esc_html_e('Permanent', 'block-user-account'); ?>
                                </option>
                                <option value="custom" <?php selected(!empty($block_expiry)); ?>>
                                    <?php esc_html_e('Custom Date', 'block-user-account'); ?>
                                </option>
                                <option value="1_day"><?php esc_html_e('1 Day', 'block-user-account'); ?></option>
                                <option value="7_days"><?php esc_html_e('7 Days', 'block-user-account'); ?></option>
                                <option value="30_days"><?php esc_html_e('30 Days', 'block-user-account'); ?></option>
                                <option value="90_days"><?php esc_html_e('90 Days', 'block-user-account'); ?></option>
                            </select>

                            <div id="bua-custom-expiry-wrapper" class="bua-expiry-picker" <?php echo empty($block_expiry) ? 'style="display:none;"' : ''; ?>>
                                <input type="datetime-local"
                                    id="bua_block_expiry"
                                    name="bua_block_expiry"
                                    class="bua-input"
                                    value="<?php echo esc_attr($block_expiry); ?>">
                                <p class="bua-row-desc"><?php esc_html_e('Select the date and time when this block should automatically expire.', 'block-user-account'); ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if ($is_blocked): ?>
                        <div class="bua-row bua-block-options">
                            <div class="bua-row-main">
                                <span class="bua-row-title"><?php esc_html_e('Block Information', 'block-user-account'); ?></span>
                            </div>
                            <div class="bua-row-control bua-info-chips">
                                <?php if ($blocked_by):
                                    $admin_user = get_userdata($blocked_by);
                                    $admin_name = $admin_user ? $admin_user->display_name : __('Unknown', 'block-user-account');
                                ?>
                                    <span class="bua-chip is-muted">
                                        <strong><?php esc_html_e('Blocked By:', 'block-user-account'); ?></strong>
                                        <?php echo esc_html($admin_name); ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($blocked_date): ?>
                                    <span class="bua-chip is-muted">
                                        <strong><?php esc_html_e('Blocked On:', 'block-user-account'); ?></strong>
                                        <?php echo esc_html(date_i18n(
                                            get_option('date_format') . ' ' . get_option('time_format'),
                                            strtotime($blocked_date)
                                        )); ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($block_expiry): ?>
                                    <span class="bua-chip is-amber">
                                        <strong><?php esc_html_e('Expires On:', 'block-user-account'); ?></strong>
                                        <?php echo esc_html(date_i18n(
                                            get_option('date_format') . ' ' . get_option('time_format'),
                                            strtotime($block_expiry)
                                        )); ?>
                                    </span>
                                    <?php
                                    $remaining = strtotime($block_expiry) - current_time('timestamp');
                                    if ($remaining > 0):
                                        $days = floor($remaining / DAY_IN_SECONDS);
                                        $hours = floor(($remaining % DAY_IN_SECONDS) / HOUR_IN_SECONDS);
                                    ?>
                                        <span class="bua-chip is-red">
                                            <strong><?php esc_html_e('Time Remaining:', 'block-user-account'); ?></strong>
                                            <?php
                                            if ($days > 0) {
                                                echo esc_html(sprintf(
                                                    /* translators: %1$d: number of days, %2$d: number of hours. */
                                                    __('%1$d days, %2$d hours', 'block-user-account'),
                                                    $days,
                                                    $hours
                                                ));
                                            } else {
                                                echo esc_html(sprintf(
                                                    /* translators: %d: number of hours. */
                                                    __('%d hours', 'block-user-account'),
                                                    $hours
                                                ));
                                            }
                                            ?>
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="bua-chip is-red"><span class="bua-dot"></span><?php esc_html_e('Permanent', 'block-user-account'); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="bua-row bua-block-options" id="bua-history-row">
                            <div class="bua-row-main">
                                <span class="bua-row-title"><?php esc_html_e('Block History', 'block-user-account'); ?></span>
                            </div>
                            <div id="bua-history-container" class="bua-history-container">
                                <div class="bua-history-loading">
                                    <span class="spinner is-active"></span>
                                    <?php esc_html_e('Loading history...', 'block-user-account'); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php wp_nonce_field('bua_save_profile_' . $user_id, 'bua_profile_nonce'); ?>
                </div>
            </section>
        </div>
        <?php
    }

    /**
     * Save block fields from user profile
     *
     * @param int $user_id User ID
     */
    public function save_block_fields($user_id)
    {
        if (
            !isset($_POST['bua_profile_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bua_profile_nonce'])), 'bua_save_profile_' . $user_id)
        ) {
            return;
        }

        if (!current_user_can('edit_users')) {
            return;
        }

        if ((int) $user_id === get_current_user_id()) {
            return;
        }

        $current_status = get_user_meta($user_id, 'user_status', true);
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
        $raw_status    = isset($_POST['bua_user_status']) ? wp_unslash($_POST['bua_user_status']) : '';
        $raw_message   = isset($_POST['bua_user_status_message']) ? wp_unslash($_POST['bua_user_status_message']) : '';
        $raw_duration  = isset($_POST['bua_block_duration']) ? wp_unslash($_POST['bua_block_duration']) : 'permanent';
        $raw_expiry    = isset($_POST['bua_block_expiry']) ? wp_unslash($_POST['bua_block_expiry']) : '';
        // phpcs:enable

        $new_status     = sanitize_key($raw_status);
        $block_message  = sanitize_textarea_field($raw_message);
        $block_duration = sanitize_key($raw_duration);
        $block_expiry   = sanitize_text_field($raw_expiry);
        $changed        = false;

        if ($new_status === 'deactive') {
            update_user_meta($user_id, 'user_status', 'deactive');
            update_user_meta($user_id, 'blocked_by', get_current_user_id());

            if (empty($current_status) || $current_status !== 'deactive') {
                update_user_meta($user_id, 'blocked_date', current_time('mysql'));
                $changed = true;
            }

            if ('' !== $block_message) {
                update_user_meta(
                    $user_id,
                    'user_status_message',
                    wp_kses_post($block_message)
                );
            } else {
                delete_user_meta($user_id, 'user_status_message');
            }

            $expiry_value = $this->resolve_expiry_value($block_duration, $block_expiry);
            if ('' !== $expiry_value) {
                update_user_meta($user_id, 'block_expiry_date', $expiry_value);
            } else {
                delete_user_meta($user_id, 'block_expiry_date');
            }

            if ($changed) {
                BUA_Logger::log($user_id, 'user_blocked', $block_message);
                do_action('bua_user_blocked', $user_id, $block_message);
            }
        } else {
            delete_user_meta($user_id, 'user_status');
            delete_user_meta($user_id, 'user_status_message');
            delete_user_meta($user_id, 'block_expiry_date');
            delete_user_meta($user_id, 'blocked_by');
            delete_user_meta($user_id, 'blocked_date');

            if ($current_status === 'deactive') {
                BUA_Logger::log($user_id, 'user_unblocked');
                do_action('bua_user_unblocked', $user_id);
            }
        }

        $sessions = WP_Session_Tokens::get_instance($user_id);
        $sessions->destroy_all();
    }

    /**
     * Resolve the block expiry date from the submitted duration and custom date.
     *
     * Fixed durations are computed server-side (in site-local time, matching
     * how expiry values are stored and compared) so the feature also works
     * when JavaScript is disabled in the browser.
     *
     * @param string $duration  Selected duration key.
     * @param string $custom    Custom expiry value (datetime-local format).
     * @return string Normalized expiry value, or an empty string for permanent blocks.
     */
    private function resolve_expiry_value($duration, $custom)
    {
        if ($duration === 'custom') {
            if ('' === $custom || !$this->is_valid_expiry_date($custom)) {
                return '';
            }
            return $custom;
        }

        $durations = array(
            '1_day'   => 1,
            '7_days'  => 7,
            '30_days' => 30,
            '90_days' => 90,
        );

        if (!isset($durations[$duration])) {
            // Permanent (or unknown) duration.
            return '';
        }

        return gmdate('Y-m-d\TH:i', current_time('timestamp') + $durations[$duration] * DAY_IN_SECONDS);
    }

    /**
     * Whether the supplied value is a valid Y-m-d\TH:i local datetime string.
     *
     * @param string $value Submitted expiry value.
     * @return bool
     */
    private function is_valid_expiry_date($value)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[4] < 24 && (int) $m[5] < 60;
    }

    /**
     * AJAX handler for loading user history
     */
    public function ajax_get_user_history()
    {
        check_ajax_referer('bua_get_history', 'nonce');

        if (!current_user_can('edit_users')) {
            wp_die(esc_html__('Permission denied.', 'block-user-account'));
        }

        $user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;

        if (!$user_id) {
            wp_die(esc_html__('Invalid user ID.', 'block-user-account'));
        }

        $history = BUA_Logger::get_user_history($user_id, 20);

        if (empty($history)) {
            echo '<div class="bua-history-empty">';
            echo BUA_Icons::get('table', array('size' => 20)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
            echo '<p>' . esc_html__('No history available for this user.', 'block-user-account') . '</p>';
            echo '</div>';
            wp_die();
        }

        echo '<ul class="bua-history-list">';
        foreach ($history as $entry) {
            $admin_user   = get_userdata($entry->admin_id);
            $admin_name   = $admin_user ? $admin_user->display_name : __('System', 'block-user-account');
            $action_label = BUA_Logger::get_action_label($entry->action);
            $visual       = self::get_action_visual($entry->action);
            ?>
            <li>
                <span class="bua-hist-icon <?php echo esc_attr($visual['class']); ?>">
                    <?php BUA_Icons::render($visual['icon'], array('size' => 14)); ?>
                </span>
                <div class="bua-hist-body">
                    <div class="bua-hist-head">
                        <strong><?php echo esc_html($admin_name); ?></strong>
                        <span class="bua-hist-sep">&mdash;</span>
                        <?php echo esc_html($action_label); ?>
                    </div>
                    <small class="bua-hist-time">
                        <?php echo esc_html(human_time_diff(strtotime($entry->timestamp), current_time('timestamp'))) . ' ' . esc_html__('ago', 'block-user-account'); ?>
                    </small>
                    <?php if (!empty($entry->reason)): ?>
                        <em class="bua-hist-reason"><?php echo esc_html($entry->reason); ?></em>
                    <?php endif; ?>
                </div>
            </li>
            <?php
        }
        echo '</ul>';
        wp_die();
    }

    /**
     * Map an activity action to an icon name and tint color class.
     *
     * @param string $action Action key from the activity log.
     * @return array{icon: string, class: string}
     */
    private static function get_action_visual($action)
    {
        if (strpos($action, 'unblock') !== false) {
            return array('icon' => 'unlock', 'class' => 'bua-tint--green');
        }

        if (strpos($action, 'auto') !== false) {
            return array('icon' => 'update', 'class' => 'bua-tint--violet');
        }

        if (strpos($action, 'failed') !== false || strpos($action, 'blocked_login') !== false) {
            return array('icon' => 'caution', 'class' => 'bua-tint--amber');
        }

        if (strpos($action, 'email') !== false) {
            return array('icon' => 'envelope', 'class' => 'bua-tint--teal');
        }

        return array('icon' => 'lock', 'class' => 'bua-tint--red');
    }

    /**
     * Enqueue assets for profile pages
     *
     * @param string $hook Current admin page
     */
    public function enqueue_assets($hook)
    {
        if (!in_array($hook, array('user-edit.php', 'profile.php', 'index.php'), true)) {
            return;
        }

        // The design system (tokens, panels, switches, icons) is shared with
        // the settings screen and must load before the page-specific styles.
        wp_enqueue_style(
            'bua-admin-settings',
            BUA_ASSETS_URL . 'css/admin-settings.css',
            array(),
            BUA_VERSION
        );

        wp_enqueue_style(
            'bua-profile-style',
            BUA_ASSETS_URL . 'css/admin-style.css',
            array('bua-admin-settings'),
            BUA_VERSION
        );
    }

    /**
     * Add inline script for dynamic functionality
     */
    public function add_inline_script()
    {
        $screen = get_current_screen();

        if (!$screen || !in_array($screen->id, array('user-edit', 'profile'), true)) {
            return;
        }

        if (did_action('bua_inline_script_loaded')) {
            return;
        }

        do_action('bua_inline_script_loaded');

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection; the value is cast to an integer and never modifies data.
        $user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;
        $is_blocked = get_user_meta($user_id, 'user_status', true) === 'deactive';
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                var userId = <?php echo esc_js($user_id); ?>;
                var historyLoaded = false;

                function loadHistory() {
                    if (!userId || historyLoaded) return;
                    historyLoaded = true;

                    $('#bua-history-row').remove();

                    var row = $(
                        '<div class="bua-row bua-block-options" id="bua-history-row">' +
                        '<div class="bua-row-main">' +
                        '<span class="bua-row-title"><?php echo esc_js(__('Block History', 'block-user-account')); ?></span>' +
                        '</div>' +
                        '<div id="bua-history-container" class="bua-history-container">' +
                        '<div class="bua-history-loading">' +
                        '<span class="spinner is-active"></span> ' +
                        '<?php echo esc_js(__('Loading history...', 'block-user-account')); ?>' +
                        '</div></div>' +
                        '</div>'
                    );

                    $('#bua-block-fields .bua-panel-body').append(row);

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'bua_get_user_history',
                            user_id: userId,
                            nonce: '<?php echo esc_js(wp_create_nonce('bua_get_history')); ?>'
                        },
                        success: function(response) {
                            if (response) {
                                $('#bua-history-container').html(response);
                            }
                        },
                        error: function() {
                            $('#bua-history-container').html(
                                '<div class="bua-history-empty">' +
                                '<p><?php echo esc_js(__('Failed to load history.', 'block-user-account')); ?></p>' +
                                '</div>'
                            );
                        }
                    });
                }

                $('#bua_user_status').off('change').on('change', function() {
                    var isChecked = $(this).is(':checked');

                    if (isChecked) {
                        $('.bua-block-options').slideDown(300);
                        $('#bua-status-indicator').html(
                            '<span class="bua-chip is-red"><span class="bua-dot"></span>' +
                            '<?php echo esc_js(__('Blocked', 'block-user-account')); ?>' +
                            '</span>'
                        );
                        historyLoaded = false;
                        loadHistory();
                    } else {
                        $('.bua-block-options').slideUp(300);
                        $('#bua-status-indicator').html(
                            '<span class="bua-chip is-green"><span class="bua-dot"></span>' +
                            '<?php echo esc_js(__('Active', 'block-user-account')); ?>' +
                            '</span>'
                        );
                        $('#bua-history-row').remove();
                        historyLoaded = false;
                    }
                });

                $('#bua_block_duration').off('change').on('change', function() {
                    var value = $(this).val();

                    if (value === 'custom') {
                        $('#bua-custom-expiry-wrapper').slideDown(300);
                    } else {
                        $('#bua-custom-expiry-wrapper').slideUp(300);

                        var days = parseInt(value);
                        if (days > 0) {
                            var d = new Date();
                            d.setDate(d.getDate() + days);
                            var formatted = d.getFullYear() + '-' +
                                String(d.getMonth() + 1).padStart(2, '0') + '-' +
                                String(d.getDate()).padStart(2, '0') + 'T' +
                                String(d.getHours()).padStart(2, '0') + ':' +
                                String(d.getMinutes()).padStart(2, '0');
                            $('#bua_block_expiry').val(formatted);
                        }
                    }
                });

                <?php if ($is_blocked): ?>
                    loadHistory();
                <?php endif; ?>
            });
        </script>
    <?php
    }

    /**
     * Get blocked users count for dashboard widget
     *
     * @return int Number of blocked users
     */
    public static function get_blocked_count()
    {
        return BUA_Logger::get_blocked_users_count();
    }

    /**
     * Get users expiring soon for dashboard widget
     *
     * @param int $days Number of days to check
     * @return array Array of user objects
     */
    public static function get_expiring_soon($days = 2)
    {
        // Block expiry values are stored as site-local time strings.
        $future = gmdate('Y-m-d H:i:s', current_time('timestamp') + $days * DAY_IN_SECONDS);
        $now    = current_time('mysql');

        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Dashboard widget; the usermeta table is indexed on meta_key and the result set is limited to 10.
        return get_users(array(
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Dashboard widget; the usermeta table is indexed on meta_key.
            'meta_query' => array(
                array(
                    'key'     => 'block_expiry_date',
                    'value'   => array($now, $future),
                    'compare' => 'BETWEEN',
                    'type'    => 'DATETIME',
                ),
            ),
            'number'       => 10
        ));
    }

    /**
     * Add dashboard widget
     */
    public static function add_dashboard_widget()
    {
        if (current_user_can('edit_users')) {
            wp_add_dashboard_widget(
                'bua_dashboard_widget',
                __('Blocked Users Overview', 'block-user-account'),
                array(__CLASS__, 'render_dashboard_widget')
            );
        }
    }

    /**
     * Render dashboard widget
     */
    public static function render_dashboard_widget()
    {
        $blocked_count  = self::get_blocked_count();
        $expiring_soon  = self::get_expiring_soon(3);
        $recent_blocks  = BUA_Logger::get_recent_activities(5);
        $total_logs     = BUA_Logger::get_total_count();
        $stats          = BUA_Logger::get_statistics('week');
    ?>
        <div class="bua-scope bua-dash">
            <div class="bua-dash-stats">
                <div class="bua-dash-stat">
                    <span class="bua-icon-chip bua-tint--red"><?php BUA_Icons::render('lock', array('size' => 20)); ?></span>
                    <span class="bua-dash-stat-num"><?php echo esc_html(number_format_i18n($blocked_count)); ?></span>
                    <span class="bua-dash-stat-label"><?php esc_html_e('Blocked Users', 'block-user-account'); ?></span>
                </div>
                <div class="bua-dash-stat">
                    <span class="bua-icon-chip bua-tint--amber"><?php BUA_Icons::render('scheduled', array('size' => 20)); ?></span>
                    <span class="bua-dash-stat-num"><?php echo esc_html(number_format_i18n(count($expiring_soon))); ?></span>
                    <span class="bua-dash-stat-label"><?php esc_html_e('Expiring Soon', 'block-user-account'); ?></span>
                </div>
                <div class="bua-dash-stat">
                    <span class="bua-icon-chip bua-tint--green"><?php BUA_Icons::render('table', array('size' => 20)); ?></span>
                    <span class="bua-dash-stat-num"><?php echo esc_html(number_format_i18n($total_logs)); ?></span>
                    <span class="bua-dash-stat-label"><?php esc_html_e('Total Logs', 'block-user-account'); ?></span>
                </div>
                <div class="bua-dash-stat">
                    <span class="bua-icon-chip bua-tint--violet"><?php BUA_Icons::render('trending-up', array('size' => 20)); ?></span>
                    <span class="bua-dash-stat-num"><?php echo esc_html(number_format_i18n($stats['total_blocks'] + $stats['total_unblocks'])); ?></span>
                    <span class="bua-dash-stat-label"><?php esc_html_e('Actions This Week', 'block-user-account'); ?></span>
                </div>
            </div>

            <?php if (!empty($expiring_soon)): ?>
                <div class="bua-dash-section">
                    <div class="bua-dash-section-title">
                        <?php BUA_Icons::render('scheduled', array('size' => 14)); ?>
                        <?php esc_html_e('Expiring Soon', 'block-user-account'); ?>
                    </div>
                    <ul class="bua-dash-list">
                        <?php foreach ($expiring_soon as $user):
                            $expiry = get_user_meta($user->ID, 'block_expiry_date', true);
                            $remaining = strtotime($expiry) - current_time('timestamp');
                            $hours = floor($remaining / HOUR_IN_SECONDS);
                            $days = floor($remaining / DAY_IN_SECONDS);

                            if ($hours < 24) {
                                $time_text = sprintf(
                                    /* translators: %d: number of hours. */
                                    __('%d hours', 'block-user-account'),
                                    $hours
                                );
                                $time_class = 'is-red';
                            } else {
                                $time_text = sprintf(
                                    /* translators: %d: number of days. */
                                    __('%d days', 'block-user-account'),
                                    $days
                                );
                                $time_class = 'is-amber';
                            }
                        ?>
                            <li>
                                <?php echo get_avatar($user->ID, 28, '', '', array('class' => 'bua-dash-avatar')); ?>
                                <a href="<?php echo esc_url(get_edit_user_link($user->ID)); ?>" class="bua-dash-user-link">
                                    <?php echo esc_html($user->display_name); ?>
                                </a>
                                <span class="bua-chip <?php echo esc_attr($time_class); ?>">
                                    <?php echo esc_html($time_text); ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($recent_blocks)): ?>
                <div class="bua-dash-section">
                    <div class="bua-dash-section-title">
                        <?php esc_html_e('Recent Activity', 'block-user-account'); ?>
                    </div>
                    <ul class="bua-dash-list bua-dash-activity">
                        <?php foreach ($recent_blocks as $activity):
                            $user = get_userdata($activity->user_id);
                            $user_name = $user ? $user->display_name : __('Unknown', 'block-user-account');
                            $action_label = BUA_Logger::get_action_label($activity->action);
                            $visual = self::get_action_visual($activity->action);
                        ?>
                            <li>
                                <span class="bua-hist-icon <?php echo esc_attr($visual['class']); ?>">
                                    <?php BUA_Icons::render($visual['icon'], array('size' => 14)); ?>
                                </span>
                                <div class="bua-hist-body">
                                    <div class="bua-hist-head">
                                        <strong><?php echo esc_html($user_name); ?></strong>
                                        <span class="bua-hist-sep">&mdash;</span>
                                        <?php echo esc_html($action_label); ?>
                                    </div>
                                    <small class="bua-hist-time">
                                        <?php echo esc_html(human_time_diff(strtotime($activity->timestamp), current_time('timestamp'))) . ' ' . esc_html__('ago', 'block-user-account'); ?>
                                    </small>
                                    <?php if (!empty($activity->reason)): ?>
                                        <em class="bua-hist-reason"><?php echo esc_html($activity->reason); ?></em>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="bua-dash-empty">
                    <?php BUA_Icons::render('table', array('size' => 22)); ?>
                    <p><?php esc_html_e('No recent activity', 'block-user-account'); ?></p>
                </div>
            <?php endif; ?>

            <div class="bua-dash-footer">
                <a href="<?php echo esc_url(admin_url('users.php?bua_filter=blocked')); ?>" class="button">
                    <?php BUA_Icons::render('lock', array('size' => 14)); ?> <?php esc_html_e('Blocked Users', 'block-user-account'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('users.php')); ?>" class="button">
                    <?php BUA_Icons::render('people', array('size' => 14)); ?> <?php esc_html_e('All Users', 'block-user-account'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('users.php?page=block-user-account-settings')); ?>" class="button">
                    <?php BUA_Icons::render('cog', array('size' => 14)); ?> <?php esc_html_e('Settings', 'block-user-account'); ?>
                </a>
            </div>
        </div>
<?php
    }
}
