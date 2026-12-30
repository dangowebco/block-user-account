<?php

/**
 * Admin Menu Class
 *
 * Creates settings page for the plugin
 *
 * @package    Block_User_Account
 * @subpackage Admin
 * @since      2.0.0
 */

defined('ABSPATH') || exit;

class BUA_Admin_Menu
{

    /**
     * Constructor
     */
    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_settings_page'), 99);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Add settings page to admin menu
     */
    public function add_settings_page()
    {
        // Register both plugin screens explicitly under the Users menu.
        // add_submenu_page() makes the parent menu relationship unambiguous.
        add_submenu_page(
            'users.php',
            __('Activity Reports', 'block-user-account'),
            __('Activity Reports', 'block-user-account'),
            'edit_users',
            'block-user-account-logs',
            array($this, 'render_activity_logs_page')
        );

        add_submenu_page(
            'users.php',
            __('Belaka Settings', 'block-user-account'),
            __('Belaka Settings', 'block-user-account'),
            'manage_options',
            'block-user-account-settings',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings()
    {
        register_setting('bua_settings_group', 'bua_email_notifications', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => 'yes'
        ));
        register_setting('bua_settings_group', 'bua_admin_notifications', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => 'yes'
        ));
        register_setting('bua_settings_group', 'bua_log_activities', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => 'yes'
        ));
        register_setting('bua_settings_group', 'bua_daily_report', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => 'no'
        ));
        register_setting('bua_settings_group', 'bua_weekly_summary', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => 'no'
        ));
        register_setting('bua_settings_group', 'bua_default_message', array(
            'type' => 'string',
            'sanitize_callback' => 'wp_kses_post',
            'default' => __('Your account has been temporarily disabled. Please contact the administrator.', 'block-user-account')
        ));
        register_setting('bua_settings_group', 'bua_log_retention_days', array(
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 90
        ));
        register_setting('bua_settings_group', 'bua_auto_unblock', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => 'yes'
        ));
        register_setting('bua_settings_group', 'bua_blocked_emails', array(
            'type' => 'array',
            'sanitize_callback' => array($this, 'sanitize_email_list'),
            'default' => array()
        ));
        register_setting('bua_settings_group', 'bua_blocked_email_domains', array(
            'type' => 'array',
            'sanitize_callback' => array($this, 'sanitize_domain_list'),
            'default' => array()
        ));
        register_setting('bua_settings_group', 'bua_registration_block_message', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
            'default' => __('Registration with this email address is not allowed.', 'block-user-account')
        ));
        register_setting('bua_settings_group', 'bua_block_redirect_url', array(
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default' => ''
        ));

        // Notifications Section
        add_settings_section('bua_notifications_section', '', array($this, 'render_notifications_section'), 'block-user-account-settings');
        add_settings_field('bua_email_notifications', __('User Notifications', 'block-user-account'), array($this, 'render_switch_field'), 'block-user-account-settings', 'bua_notifications_section', array(
            'label_for' => 'bua_email_notifications',
            'title' => __('Email to Users', 'block-user-account'),
            'description' => __('Send email to users when their account is blocked or unblocked.', 'block-user-account')
        ));
        add_settings_field('bua_admin_notifications', '', array($this, 'render_switch_field'), 'block-user-account-settings', 'bua_notifications_section', array(
            'label_for' => 'bua_admin_notifications',
            'title' => __('Email to Admin', 'block-user-account'),
            'description' => __('Notify administrator when a user is blocked or unblocked.', 'block-user-account')
        ));
        add_settings_field('bua_daily_report', '', array($this, 'render_switch_field'), 'block-user-account-settings', 'bua_notifications_section', array(
            'label_for' => 'bua_daily_report',
            'title' => __('Daily Summary', 'block-user-account'),
            'description' => __('Receive daily email summary of blocking activities.', 'block-user-account')
        ));
        add_settings_field('bua_weekly_summary', '', array($this, 'render_switch_field'), 'block-user-account-settings', 'bua_notifications_section', array(
            'label_for' => 'bua_weekly_summary',
            'title' => __('Weekly Summary', 'block-user-account'),
            'description' => __('Receive weekly email summary of blocking activities.', 'block-user-account')
        ));

        // General Section
        add_settings_section('bua_general_section', '', array($this, 'render_general_section'), 'block-user-account-settings');
        add_settings_field('bua_default_message', __('Default Block Message', 'block-user-account'), array($this, 'render_textarea_field'), 'block-user-account-settings', 'bua_general_section', array(
            'label_for' => 'bua_default_message',
            'title' => __('Default Block Message', 'block-user-account'),
            'description' => __('Default message shown to users when blocked. Can be overridden per user. Safe post HTML is allowed.', 'block-user-account')
        ));
        add_settings_field('bua_block_redirect_url', __('Blocked Login Redirect URL', 'block-user-account'), array($this, 'render_url_field'), 'block-user-account-settings', 'bua_general_section', array(
            'label_for' => 'bua_block_redirect_url',
            'title' => __('Blocked Login Redirect URL', 'block-user-account'),
            'description' => __('Optional same-site URL. Blocked users who attempt to log in through the standard WordPress login form will be redirected there. Leave empty to show the login error message.', 'block-user-account')
        ));
        add_settings_field('bua_auto_unblock', __('Auto Unblock', 'block-user-account'), array($this, 'render_switch_field'), 'block-user-account-settings', 'bua_general_section', array(
            'label_for' => 'bua_auto_unblock',
            'title' => __('Automatic Unblock', 'block-user-account'),
            'description' => __('Automatically unblock users when their block period expires.', 'block-user-account')
        ));

        // Registration Protection Section
        add_settings_section('bua_registration_section', '', array($this, 'render_registration_section'), 'block-user-account-settings');
        add_settings_field('bua_blocked_emails', __('Blocked Email Addresses', 'block-user-account'), array($this, 'render_list_textarea_field'), 'block-user-account-settings', 'bua_registration_section', array(
            'label_for' => 'bua_blocked_emails',
            'title' => __('Blocked Email Addresses', 'block-user-account'),
            'description' => __('Enter one complete email address per line. New registrations using these addresses will be rejected.', 'block-user-account')
        ));
        add_settings_field('bua_blocked_email_domains', __('Blocked Email Domains', 'block-user-account'), array($this, 'render_list_textarea_field'), 'block-user-account-settings', 'bua_registration_section', array(
            'label_for' => 'bua_blocked_email_domains',
            'title' => __('Blocked Email Domains', 'block-user-account'),
            'description' => __('Enter one domain per line, for example example.com. The domain and its subdomains will be blocked.', 'block-user-account')
        ));
        add_settings_field('bua_registration_block_message', __('Registration Block Message', 'block-user-account'), array($this, 'render_textarea_field'), 'block-user-account-settings', 'bua_registration_section', array(
            'label_for' => 'bua_registration_block_message',
            'title' => __('Registration Block Message', 'block-user-account'),
            'description' => __('Message displayed when a registration email address or domain is blocked.', 'block-user-account')
        ));

        // Logs Section
        add_settings_section('bua_logs_section', '', array($this, 'render_logs_section'), 'block-user-account-settings');
        add_settings_field('bua_log_activities', __('Activity Log', 'block-user-account'), array($this, 'render_switch_field'), 'block-user-account-settings', 'bua_logs_section', array(
            'label_for' => 'bua_log_activities',
            'title' => __('Enable Logging', 'block-user-account'),
            'description' => __('Log all blocking and unblocking activities.', 'block-user-account')
        ));
        add_settings_field('bua_log_retention_days', __('Log Retention', 'block-user-account'), array($this, 'render_number_field'), 'block-user-account-settings', 'bua_logs_section', array(
            'label_for' => 'bua_log_retention_days',
            'title' => __('Log Retention', 'block-user-account'),
            'description' => __('Days to keep activity logs before automatic cleanup.', 'block-user-account'),
            'min' => 7,
            'max' => 365,
            'step' => 1
        ));
    }

    /**
     * Render settings page
     */

    /**
     * Render the complete activity log with server-side filtering and pagination.
     */
    public function render_activity_logs_page()
    {
        if (!current_user_can('edit_users')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'block-user-account'));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filter; sanitized below, no data is modified.
        $user_filter = isset($_GET['bua_user']) ? sanitize_text_field(wp_unslash($_GET['bua_user'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filter; sanitized below, no data is modified.
        $action_filter = isset($_GET['bua_action']) ? sanitize_key(wp_unslash($_GET['bua_action'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filter; validated below, no data is modified.
        $date_from_filter = isset($_GET['bua_date_from']) ? sanitize_text_field(wp_unslash($_GET['bua_date_from'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filter; validated below, no data is modified.
        $date_to_filter = isset($_GET['bua_date_to']) ? sanitize_text_field(wp_unslash($_GET['bua_date_to'])) : '';

        $filters = array(
            'user'      => $user_filter,
            'action'    => $action_filter,
            'date_from' => $date_from_filter,
            'date_to'   => $date_to_filter,
        );

        foreach (array('date_from', 'date_to') as $date_key) {
            $date_value = $filters[$date_key];
            if ($date_value !== '') {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_value)) {
                    $filters[$date_key] = '';
                } else {
                    $date_parts = array_map('intval', explode('-', $date_value));
                    if (!checkdate($date_parts[1], $date_parts[2], $date_parts[0])) {
                        $filters[$date_key] = '';
                    }
                }
            }
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $per_page = 30;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination offset; the value is cast to a positive integer.
        $paged = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
        $total = BUA_Logger::count_filtered_activities($filters);
        $logs = BUA_Logger::get_filtered_activities($filters, $per_page, ($paged - 1) * $per_page);
        $actions = BUA_Logger::get_logged_actions();
        $base_url = admin_url('users.php?page=block-user-account-logs');
        $pages = max(1, (int) ceil($total / $per_page));
?>
        <div class="bua-page bua-page--reports">
            <header class="bua-page-header">
                <div class="bua-page-header-main">
                    <span class="bua-brand-icon bua-brand-icon--hero"><?php BUA_Icons::render('chart-bar', array('size' => 30)); ?></span>
                    <div class="bua-page-header-text">
                        <h1 class="bua-page-title"><?php esc_html_e('Activity Reports', 'block-user-account'); ?></h1>
                        <p class="bua-page-subtitle"><?php esc_html_e('Monitor activity statistics and review all events recorded by Block User Account.', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-page-header-side">
                    <span class="bua-chip bua-chip--version"><?php echo esc_html(sprintf(
                                                                    /* translators: %s: plugin version. */
                                                                    __('Version %s', 'block-user-account'),
                                                                    BUA_VERSION
                                                                )); ?></span>
                    <a class="bua-header-link" href="<?php echo esc_url(admin_url('users.php?page=block-user-account-settings')); ?>">
                        <?php BUA_Icons::render('cog', array('size' => 16)); ?>       
                    </a>
                </div>
            </header>


            <?php
            // The dashboard follows the report date filters. If none are selected,
            // it shows the latest 30 days without restricting the activity table.
            $dashboard_from = $filters['date_from'] ? $filters['date_from'] : gmdate('Y-m-d', current_time('timestamp') - 29 * DAY_IN_SECONDS);
            $dashboard_to = $filters['date_to'] ? $filters['date_to'] : current_time('Y-m-d');
            $dashboard_filters = $filters;
            $dashboard_filters['date_from'] = $dashboard_from;
            $dashboard_filters['date_to'] = $dashboard_to;
            $dashboard = BUA_Logger::get_dashboard_data($dashboard_filters);
            $blocked_now = BUA_Logger::get_blocked_users_count();
            $daily_values = array();
            $chart_from = $dashboard_from;
            $range_days = (int) floor((strtotime($dashboard_to) - strtotime($dashboard_from)) / DAY_IN_SECONDS) + 1;
            if ($range_days > 366) {
                $chart_from = gmdate('Y-m-d', strtotime($dashboard_to . ' -365 days'));
            }
            $cursor = strtotime($chart_from);
            $last_day = strtotime($dashboard_to);
            while ($cursor !== false && $last_day !== false && $cursor <= $last_day && count($daily_values) < 366) {
                $day = gmdate('Y-m-d', $cursor);
                $daily_values[] = array(
                    'date' => $day,
                    'label' => date_i18n('j M', $cursor),
                    'count' => isset($dashboard['daily'][$day]) ? (int) $dashboard['daily'][$day] : 0,
                );
                $cursor = strtotime('+1 day', $cursor);
            }
            $max_daily = 1;
            foreach ($daily_values as $daily_value) {
                $max_daily = max($max_daily, $daily_value['count']);
            }
            $chart_width = 720;
            $chart_height = 190;
            $bar_gap = 4;
            $bar_count = max(1, count($daily_values));
            $bar_width = max(2, ($chart_width - (($bar_count - 1) * $bar_gap)) / $bar_count);
            ?>
            <section class="bua-reports-summary" aria-label="<?php esc_attr_e('Activity statistics', 'block-user-account'); ?>">
                <div class="bua-summary-meta">
                    <p class="bua-summary-range"><?php echo esc_html(sprintf(
                                                        /* translators: 1: start date, 2: end date */
                                                        __('Statistics from %1$s to %2$s', 'block-user-account'),
                                                        date_i18n(get_option('date_format'), strtotime($dashboard_from)),
                                                        date_i18n(get_option('date_format'), strtotime($dashboard_to))
                                                    )); ?></p>
                    <span class="bua-summary-badge"><?php BUA_Icons::render('info', array('size' => 14)); ?><?php esc_html_e('Based on recorded events', 'block-user-account'); ?></span>
                </div>

                <div class="bua-kpis">
                    <article class="bua-kpi">
                        <span class="bua-kpi-icon bua-tint--red"><?php BUA_Icons::render('lock', array('size' => 21)); ?></span>
                        <span class="bua-kpi-value"><?php echo esc_html(number_format_i18n($blocked_now)); ?></span>
                        <span class="bua-kpi-label"><?php esc_html_e('Currently blocked users', 'block-user-account'); ?></span>
                    </article>
                    <article class="bua-kpi">
                        <span class="bua-kpi-icon bua-tint--blue"><?php BUA_Icons::render('chart-bar', array('size' => 21)); ?></span>
                        <span class="bua-kpi-value"><?php echo esc_html(number_format_i18n($dashboard['total_events'])); ?></span>
                        <span class="bua-kpi-label"><?php esc_html_e('Recorded events', 'block-user-account'); ?></span>
                    </article>
                    <article class="bua-kpi">
                        <span class="bua-kpi-icon bua-tint--violet"><?php BUA_Icons::render('shield', array('size' => 21)); ?></span>
                        <span class="bua-kpi-value"><?php echo esc_html(number_format_i18n($dashboard['blocks'])); ?></span>
                        <span class="bua-kpi-label"><?php esc_html_e('Blocking events', 'block-user-account'); ?></span>
                    </article>
                    <article class="bua-kpi">
                        <span class="bua-kpi-icon bua-tint--green"><?php BUA_Icons::render('unlock', array('size' => 21)); ?></span>
                        <span class="bua-kpi-value"><?php echo esc_html(number_format_i18n($dashboard['unblocks'])); ?></span>
                        <span class="bua-kpi-label"><?php esc_html_e('Unblocking events', 'block-user-account'); ?></span>
                    </article>
                    <article class="bua-kpi">
                        <span class="bua-kpi-icon bua-tint--amber"><?php BUA_Icons::render('caution', array('size' => 21)); ?></span>
                        <span class="bua-kpi-value"><?php echo esc_html(number_format_i18n($dashboard['login_failures'])); ?></span>
                        <span class="bua-kpi-label"><?php esc_html_e('Failed or blocked login attempts', 'block-user-account'); ?></span>
                    </article>
                </div>

                <div class="bua-charts">
                    <section class="bua-card bua-chart-card">
                        <div class="bua-card-head">
                            <h3><?php esc_html_e('Daily activity trend', 'block-user-account'); ?></h3>
                            <span class="bua-card-subtitle"><?php esc_html_e('Number of events per day', 'block-user-account'); ?></span>
                        </div>
                        <?php if ($dashboard['total_events'] > 0) : ?>
                            <div class="bua-chart-scroll">
                                <svg class="bua-daily-chart" viewBox="0 0 <?php echo esc_attr($chart_width); ?> <?php echo esc_attr($chart_height); ?>" role="img" aria-label="<?php esc_attr_e('Daily activity bar chart', 'block-user-account'); ?>">
                                    <defs>
                                        <linearGradient id="buaBarGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="#e64c42" />
                                            <stop offset="1" stop-color="#f5a19a" />
                                        </linearGradient>
                                    </defs>
                                    <line x1="0" y1="170" x2="720" y2="170" class="bua-chart-axis" />
                                    <?php foreach ($daily_values as $index => $daily_value) :
                                        $height = $daily_value['count'] > 0 ? max(2, (int) round(($daily_value['count'] / $max_daily) * 145)) : 0;
                                        $x = $index * ($bar_width + $bar_gap);
                                        $y = 165 - $height;
                                    ?>
                                        <rect x="<?php echo esc_attr(number_format($x, 2, '.', '')); ?>" y="<?php echo esc_attr($y); ?>" width="<?php echo esc_attr(number_format($bar_width, 2, '.', '')); ?>" height="<?php echo esc_attr($height); ?>" rx="3" class="bua-chart-bar">
                                            <title><?php echo esc_html($daily_value['label'] . ': ' . number_format_i18n($daily_value['count'])); ?></title>
                                        </rect>
                                    <?php endforeach; ?>
                                </svg>
                            </div>
                            <div class="bua-chart-dates">
                                <?php
                                $label_step = max(1, (int) ceil(count($daily_values) / 6));
                                foreach ($daily_values as $label_index => $daily_label) :
                                    if ($label_index % $label_step === 0 || $label_index === count($daily_values) - 1) :
                                ?>
                                        <span><?php echo esc_html($daily_label['label']); ?></span>
                                <?php
                                    endif;
                                endforeach;
                                ?>
                            </div>
                            <div class="bua-chart-legend"><span class="bua-chart-legend-dot"></span><?php esc_html_e('Recorded activities', 'block-user-account'); ?></div>
                            <?php if ($range_days > 366) : ?>
                                <p class="bua-chart-note"><?php esc_html_e('The daily chart shows the latest 366 days within the selected range.', 'block-user-account'); ?></p>
                            <?php endif; ?>
                        <?php else : ?>
                            <div class="bua-chart-empty"><?php BUA_Icons::render('chart-bar', array('size' => 18)); ?><?php esc_html_e('No activity data is available for this date range.', 'block-user-account'); ?></div>
                        <?php endif; ?>
                    </section>

                    <section class="bua-card bua-chart-card">
                        <div class="bua-card-head">
                            <h3><?php esc_html_e('Event distribution', 'block-user-account'); ?></h3>
                            <span class="bua-card-subtitle"><?php esc_html_e('Most frequent event types', 'block-user-account'); ?></span>
                        </div>
                        <?php if (!empty($dashboard['event_types'])) : ?>
                            <div class="bua-event-rows">
                                <?php
                                $max_event = max(1, (int) $dashboard['event_types'][0]['total']);
                                foreach ($dashboard['event_types'] as $event_index => $event_type) :
                                    $event_total = (int) $event_type['total'];
                                    $event_percent = (int) round(($event_total / $max_event) * 100);
                                ?>
                                    <div class="bua-event-row">
                                        <div class="bua-event-row-head">
                                            <span class="bua-event-row-label"><?php echo esc_html(BUA_Logger::get_action_label($event_type['action'])); ?></span>
                                            <span class="bua-chip bua-chip--count"><?php echo esc_html(number_format_i18n($event_total)); ?></span>
                                        </div>
                                        <div class="bua-event-track"><span class="bua-event-bar" style="width:<?php echo esc_attr($event_percent); ?>%; animation-delay:<?php echo esc_attr((string) ($event_index * 60)); ?>ms"></span></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <div class="bua-chart-empty"><?php BUA_Icons::render('table', array('size' => 18)); ?><?php esc_html_e('No event types are available for this date range.', 'block-user-account'); ?></div>
                        <?php endif; ?>
                    </section>
                </div>
            </section>

            <form method="get" class="bua-card bua-filters">
                <input type="hidden" name="page" value="block-user-account-logs">
                <div class="bua-filters-grid">
                    <label class="bua-filter bua-filter--search">
                        <span class="bua-filter-label"><?php esc_html_e('Search user', 'block-user-account'); ?></span>
                        <span class="bua-input-wrap">
                            <?php BUA_Icons::render('search', array('size' => 16)); ?>
                            <input type="search" class="bua-input" name="bua_user" value="<?php echo esc_attr($filters['user']); ?>" placeholder="<?php esc_attr_e('Name, username or email', 'block-user-account'); ?>">
                        </span>
                    </label>
                    <label class="bua-filter">
                        <span class="bua-filter-label"><?php esc_html_e('Event type', 'block-user-account'); ?></span>
                        <select class="bua-input" name="bua_action">
                            <option value=""><?php esc_html_e('All events', 'block-user-account'); ?></option>
                            <?php foreach ($actions as $action) : ?>
                                <option value="<?php echo esc_attr($action); ?>" <?php selected($filters['action'], $action); ?>>
                                    <?php echo esc_html(BUA_Logger::get_action_label($action)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="bua-filter">
                        <span class="bua-filter-label"><?php esc_html_e('From date', 'block-user-account'); ?></span>
                        <input type="date" class="bua-input" name="bua_date_from" value="<?php echo esc_attr($filters['date_from']); ?>">
                    </label>
                    <label class="bua-filter">
                        <span class="bua-filter-label"><?php esc_html_e('To date', 'block-user-account'); ?></span>
                        <input type="date" class="bua-input" name="bua_date_to" value="<?php echo esc_attr($filters['date_to']); ?>">
                    </label>
                </div>
                <div class="bua-filters-actions">
                    <?php
                    $export_url = add_query_arg(array(
                        'page' => 'block-user-account-logs',
                        'bua_export' => '1',
                        'bua_user' => $filters['user'],
                        'bua_action' => $filters['action'],
                        'bua_date_from' => $filters['date_from'],
                        'bua_date_to' => $filters['date_to'],
                    ), admin_url('users.php'));
                    $export_url = add_query_arg('bua_export_nonce', wp_create_nonce('bua_export_logs'), $export_url);
                    ?>
                    <div>
                    <button type="submit" class="button button-primary"><?php BUA_Icons::render('funnel', array('size' => 15)); ?><?php esc_html_e('Apply filters', 'block-user-account'); ?></button>
                    <a class="button" href="<?php echo esc_url($base_url); ?>"><?php BUA_Icons::render('close', array('size' => 15)); ?><?php esc_html_e('Clear filters', 'block-user-account'); ?></a>
                    <a class="button bua-export-btn" href="<?php echo esc_url($export_url); ?>"><?php BUA_Icons::render('download', array('size' => 15)); ?><?php esc_html_e('Export CSV', 'block-user-account'); ?></a>
                    </div>
                </div>
            </form>

            <div class="bua-card bua-table-card">
                <div class="bua-table-scroll">
                    <table class="bua-atable">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Date and time', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('User', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('Event', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('Performed by', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('Details', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('IP address', 'block-user-account'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($logs)) : ?>
                                <?php foreach ($logs as $log) :
                                    $user = get_userdata($log->user_id);
                                    $actor = get_userdata($log->admin_id);
                                    $action_label = BUA_Logger::get_action_label($log->action);
                                    $badge_class = $this->get_event_badge_class($log->action);
                                ?>
                                    <tr>
                                        <td class="bua-td-date"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($log->timestamp))); ?></td>
                                        <td>
                                            <?php if ($user) : ?>
                                                <a class="bua-user-link" href="<?php echo esc_url(get_edit_user_link($user->ID)); ?>"><?php echo esc_html($user->display_name); ?></a>
                                                <span class="bua-subtext"><?php echo esc_html($user->user_login); ?></span>
                                            <?php else : ?>
                                                <span class="bua-user-link bua-user-link--deleted"><?php echo esc_html(sprintf(
                                                                                                        /* translators: %d: user ID. */
                                                                                                        __('User #%d (deleted)', 'block-user-account'),
                                                                                                        (int) $log->user_id
                                                                                                    )); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="bua-chip bua-chip--event <?php echo esc_attr($badge_class); ?>"><?php echo esc_html($action_label); ?></span></td>
                                        <td class="bua-td-actor"><?php echo $actor ? esc_html($actor->display_name) : esc_html__('System', 'block-user-account'); ?></td>
                                        <td class="bua-td-details"><?php echo $log->reason !== '' ? esc_html($log->reason) : '<span class="bua-muted" aria-label="' . esc_attr__('No details', 'block-user-account') . '">—</span>'; ?></td>
                                        <td><?php echo !empty($log->ip_address) ? '<code class="bua-ip">' . esc_html($log->ip_address) . '</code>' : '<span class="bua-muted">—</span>'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="bua-empty">
                                            <?php BUA_Icons::render('table', array('size' => 30)); ?>
                                            <strong><?php esc_html_e('No activity found', 'block-user-account'); ?></strong>
                                            <span><?php esc_html_e('Try changing or clearing the selected filters.', 'block-user-account'); ?></span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1) : ?>
                    <div class="bua-table-foot">
                        <div class="bua-pagination">
                            <?php
                            $pagination_base = add_query_arg(array(
                                'page' => 'block-user-account-logs',
                                'paged' => '%#%',
                                'bua_user' => $filters['user'],
                                'bua_action' => $filters['action'],
                                'bua_date_from' => $filters['date_from'],
                                'bua_date_to' => $filters['date_to'],
                            ), admin_url('users.php'));
                            echo wp_kses_post(paginate_links(array(
                                'base' => $pagination_base,
                                'format' => '',
                                'current' => $paged,
                                'total' => $pages,
                                'prev_text' => __('&laquo; Previous', 'block-user-account'),
                                'next_text' => __('Next &raquo;', 'block-user-account'),
                                'type' => 'list',
                            )));
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php
    }

    /**
     * Map an event action to a semantic badge color class.
     *
     * @param string $action Action key from the activity log.
     * @return string Color modifier class.
     */
    private function get_event_badge_class($action)
    {
        if (strpos($action, 'unblock') !== false) {
            return 'is-green';
        }

        if (strpos($action, 'failed') !== false || strpos($action, 'login') !== false) {
            return 'is-blue';
        }

        if (strpos($action, 'auto') !== false) {
            return 'is-amber';
        }

        if (strpos($action, 'email') !== false) {
            return 'is-teal';
        }

        return 'is-red';
    }

    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'block-user-account'));
        }

        $this->process_tools_actions();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection; the value is whitelisted below.
        $active_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'settings';
        if (!in_array($active_tab, array('settings', 'tools'), true)) {
            $active_tab = 'settings';
        }
    ?>
        <div class="bua-page bua-page--settings">
            <header class="bua-page-header">
                <div class="bua-page-header-main">
                    <span class="bua-brand-icon bua-brand-icon--hero"><?php BUA_Icons::render('shield', array('size' => 30)); ?></span>
                    <div class="bua-page-header-text">
                        <h1 class="bua-page-title"><?php echo esc_html(get_admin_page_title()); ?></h1>
                        <p class="bua-page-subtitle"><?php esc_html_e('Manage account blocking and registration protection settings', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-page-header-side">
                    <span class="bua-chip bua-chip--version"><?php echo esc_html(sprintf(
                                                                    /* translators: %s: plugin version. */
                                                                    __('Version %s', 'block-user-account'),
                                                                    BUA_VERSION
                                                                )); ?></span>
                    <a class="bua-header-link" href="<?php echo esc_url(admin_url('users.php?page=block-user-account-logs')); ?>">
                        <?php BUA_Icons::render('chart-bar', array('size' => 16)); ?>
                    </a>
                </div>
            </header>

            <nav class="bua-seg">
                <a href="<?php echo esc_url(add_query_arg('tab', 'settings', admin_url('users.php?page=block-user-account-settings'))); ?>"
                    class="bua-seg-item <?php echo $active_tab === 'settings' ? 'is-active' : ''; ?>">
                    <?php BUA_Icons::render('cog', array('size' => 17)); ?>
                    <?php esc_html_e('Settings', 'block-user-account'); ?>
                </a>
                <a href="<?php echo esc_url(add_query_arg('tab', 'tools', admin_url('users.php?page=block-user-account-settings'))); ?>"
                    class="bua-seg-item <?php echo $active_tab === 'tools' ? 'is-active' : ''; ?>">
                    <?php BUA_Icons::render('tool', array('size' => 17)); ?>
                    <?php esc_html_e('Tools', 'block-user-account'); ?>
                </a>
            </nav>

            <div class="bua-page-body">
                <?php if ($active_tab === 'settings'): ?>
                    <?php $this->render_settings_tab(); ?>
                <?php elseif ($active_tab === 'tools'): ?>
                    <?php $this->render_tools_tab(); ?>
                <?php endif; ?>
            </div>
        </div>
    <?php
    }

    /**
     * Render settings tab
     *
     * Sections are rendered with a custom loop (instead of
     * do_settings_sections()) so each settings section is wrapped in a
     * cohesive panel and its fields appear as clean rows inside it.
     */
    private function render_settings_tab()
    {
        global $wp_settings_sections, $wp_settings_fields;

        $page_slug = 'block-user-account-settings';
    ?>
        <form action="options.php" method="post" class="bua-settings-form">
            <?php settings_fields('bua_settings_group'); ?>

            <?php if (!empty($wp_settings_sections[$page_slug])) : ?>
                <?php foreach ((array) $wp_settings_sections[$page_slug] as $section) : ?>
                    <section class="bua-panel">
                        <?php
                        if (!empty($section['callback']) && is_callable($section['callback'])) {
                            call_user_func($section['callback'], $section);
                        }
                        ?>
                        <div class="bua-panel-body">
                            <?php
                            if (!empty($wp_settings_fields[$page_slug][$section['id']])) {
                                foreach ((array) $wp_settings_fields[$page_slug][$section['id']] as $field) {
                                    if (!empty($field['callback']) && is_callable($field['callback'])) {
                                        call_user_func($field['callback'], $field['args']);
                                    }
                                }
                            }
                            ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="bua-savebar">
                <span class="bua-savebar-hint"><?php BUA_Icons::render('info', array('size' => 15)); ?><?php esc_html_e('Remember to save your changes.', 'block-user-account'); ?></span>
                <button type="submit" class="button button-primary button-hero">
                
                    <?php esc_html_e('Save All Settings', 'block-user-account'); ?>
                </button>
            </div>
        </form>
    <?php
    }

    /**
     * Render tools tab
     */
    private function render_tools_tab()
    {
    ?>
        <div class="bua-tools-grid">
            <div class="bua-card bua-tool">
                <div class="bua-card-head">
                    <span class="bua-icon-chip bua-tint--violet"><?php BUA_Icons::render('update', array('size' => 20)); ?></span>
                    <div>
                        <h3><?php esc_html_e('Check Expired Blocks', 'block-user-account'); ?></h3>
                        <p><?php esc_html_e('Manually check and unblock users whose block period has expired.', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-tool-foot">
                    <form method="post">
                        <?php wp_nonce_field('bua_tools_action', 'bua_tools_nonce'); ?>
                        <button type="submit" name="bua_run_check" class="button button-primary">
                            <?php BUA_Icons::render('play', array('size' => 15)); ?>
                            <?php esc_html_e('Run Check Now', 'block-user-account'); ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="bua-card bua-tool">
                <div class="bua-card-head">
                    <span class="bua-icon-chip bua-tint--red"><?php BUA_Icons::render('trash', array('size' => 20)); ?></span>
                    <div>
                        <h3><?php esc_html_e('Clean Old Logs', 'block-user-account'); ?></h3>
                        <p><?php esc_html_e('Delete activity logs older than the retention period.', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-tool-foot">
                    <form method="post">
                        <?php wp_nonce_field('bua_tools_action', 'bua_tools_nonce'); ?>
                        <button type="submit" name="bua_clean_logs" class="button bua-btn-danger"
                            onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete old logs?', 'block-user-account')); ?>');">
                            <?php BUA_Icons::render('trash', array('size' => 15)); ?>
                            <?php esc_html_e('Clean Logs', 'block-user-account'); ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="bua-card bua-tool">
                <div class="bua-card-head">
                    <span class="bua-icon-chip bua-tint--blue"><?php BUA_Icons::render('download', array('size' => 20)); ?></span>
                    <div>
                        <h3><?php esc_html_e('Export Logs', 'block-user-account'); ?></h3>
                        <p><?php esc_html_e('Download all activity logs as a CSV file.', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-tool-foot">
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('users.php?page=block-user-account-logs&bua_export=1'), 'bua_export_logs', 'bua_export_nonce')); ?>" class="button bua-btn-accent">
                        <?php BUA_Icons::render('download', array('size' => 15)); ?>
                        <?php esc_html_e('Export CSV', 'block-user-account'); ?>
                    </a>
                </div>
            </div>

            <div class="bua-card bua-tool">
                <div class="bua-card-head">
                    <span class="bua-icon-chip bua-tint--teal"><?php BUA_Icons::render('envelope', array('size' => 20)); ?></span>
                    <div>
                        <h3><?php esc_html_e('Test Email', 'block-user-account'); ?></h3>
                        <p><?php esc_html_e('Send a test email to verify email configuration.', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-tool-foot">
                    <form method="post">
                        <?php wp_nonce_field('bua_tools_action', 'bua_tools_nonce'); ?>
                        <button type="submit" name="bua_test_email" class="button bua-btn-accent">
                            <?php BUA_Icons::render('envelope', array('size' => 15)); ?>
                            <?php esc_html_e('Send Test Email', 'block-user-account'); ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="bua-card bua-card--wide">
                <div class="bua-card-head">
                    <span class="bua-icon-chip bua-tint--green"><?php BUA_Icons::render('scheduled', array('size' => 20)); ?></span>
                    <div>
                        <h3><?php esc_html_e('Scheduled Tasks', 'block-user-account'); ?></h3>
                        <p class="bua-card-subtitle"><?php esc_html_e('Automatic tasks running in the background.', 'block-user-account'); ?></p>
                    </div>
                </div>
                <div class="bua-table-scroll bua-table-scroll--pad">
                    <table class="bua-atable bua-atable--tasks">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Task', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('Next Run', 'block-user-account'); ?></th>
                                <th><?php esc_html_e('Status', 'block-user-account'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="bua-td-task"><?php BUA_Icons::render('scheduled', array('size' => 15)); ?> <?php esc_html_e('Check Expired Blocks', 'block-user-account'); ?></td>
                                <td class="bua-td-muted"><?php echo esc_html(BUA_Cron_Jobs::get_next_scheduled('bua_check_expired_blocks') ?: '—'); ?></td>
                                <td><span class="bua-chip is-green"><span class="bua-dot"></span><?php esc_html_e('Active', 'block-user-account'); ?></span></td>
                            </tr>
                            <tr>
                                <td class="bua-td-task"><?php BUA_Icons::render('bell', array('size' => 15)); ?> <?php esc_html_e('Daily Report', 'block-user-account'); ?></td>
                                <td class="bua-td-muted"><?php echo esc_html(BUA_Cron_Jobs::get_next_scheduled('bua_daily_report') ?: '—'); ?></td>
                                <td><?php echo get_option('bua_daily_report', 'no') === 'yes' ? '<span class="bua-chip is-green"><span class="bua-dot"></span>' . esc_html__('Active', 'block-user-account') . '</span>' : '<span class="bua-chip is-muted">' . esc_html__('Disabled', 'block-user-account') . '</span>'; ?></td>
                            </tr>
                            <tr>
                                <td class="bua-td-task"><?php BUA_Icons::render('trash', array('size' => 15)); ?> <?php esc_html_e('Clean Old Logs', 'block-user-account'); ?></td>
                                <td class="bua-td-muted"><?php echo esc_html(BUA_Cron_Jobs::get_next_scheduled('bua_cleanup_logs') ?: '—'); ?></td>
                                <td><span class="bua-chip is-green"><span class="bua-dot"></span><?php esc_html_e('Active', 'block-user-account'); ?></span></td>
                            </tr>
                            <tr>
                                <td class="bua-td-task"><?php BUA_Icons::render('chart-bar', array('size' => 15)); ?> <?php esc_html_e('Weekly Summary', 'block-user-account'); ?></td>
                                <td class="bua-td-muted"><?php echo esc_html(BUA_Cron_Jobs::get_next_scheduled('bua_weekly_summary') ?: '—'); ?></td>
                                <td><?php echo get_option('bua_weekly_summary', 'no') === 'yes' ? '<span class="bua-chip is-green"><span class="bua-dot"></span>' . esc_html__('Active', 'block-user-account') . '</span>' : '<span class="bua-chip is-muted">' . esc_html__('Disabled', 'block-user-account') . '</span>'; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php
    }

    /**
     * Process tools form actions
     */
    private function process_tools_actions()
    {
        $request_method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';

        if ($request_method !== 'POST') {
            return;
        }

        if (isset($_POST['bua_run_check']) && check_admin_referer('bua_tools_action', 'bua_tools_nonce')) {
            $cron = new BUA_Cron_Jobs();
            $cron->check_expired_blocks();
            echo '<div class="notice notice-success is-dismissible"><p>' . BUA_Icons::get('check', array('size' => 15)) . ' ' . esc_html__('Expired blocks check completed.', 'block-user-account') . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
        }

        if (isset($_POST['bua_clean_logs']) && check_admin_referer('bua_tools_action', 'bua_tools_nonce')) {
            $days = get_option('bua_log_retention_days', 90);
            $deleted = BUA_Logger::clean_old_logs($days);
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The icon markup is generated and escaped inside BUA_Icons::get().
            echo '<div class="notice notice-success is-dismissible"><p>' . BUA_Icons::get('trash', array('size' => 15)) . ' ' . esc_html(sprintf(
                /* translators: %d: number of deleted log entries. */
                __('%d old log entries deleted.', 'block-user-account'),
                $deleted
            )) . '</p></div>';
        }

        if (isset($_POST['bua_test_email']) && check_admin_referer('bua_tools_action', 'bua_tools_nonce')) {
            $result = BUA_Email_Notifications::send_test_email(get_option('admin_email'));
            if ($result) {
                echo '<div class="notice notice-success is-dismissible"><p>' . BUA_Icons::get('envelope', array('size' => 15)) . ' ' . esc_html__('Test email sent successfully!', 'block-user-account') . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>' . BUA_Icons::get('caution', array('size' => 15)) . ' ' . esc_html__('Failed to send test email.', 'block-user-account') . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
            }
        }
    }

    /**
     * Render switch field
     */
    public function render_switch_field($args)
    {
        $option_name = $args['label_for'];
        $value = get_option($option_name, 'no');
        $title = isset($args['title']) ? $args['title'] : '';
        $description = isset($args['description']) ? $args['description'] : '';
    ?>
        <div class="bua-row bua-row--switch">
            <div class="bua-row-main">
                <?php if ($title): ?>
                    <span class="bua-row-title"><?php echo esc_html($title); ?></span>
                <?php endif; ?>
                <?php if ($description): ?>
                    <p class="bua-row-desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </div>
            <div class="bua-row-side">
                <label class="bua-switch">
                    <input type="checkbox" id="<?php echo esc_attr($option_name); ?>" name="<?php echo esc_attr($option_name); ?>" value="yes" <?php checked($value, 'yes'); ?>>
                    <span class="bua-switch-slider"></span>
                </label>
            </div>
        </div>
    <?php
    }

    /**
     * Render textarea field
     */
    public function render_textarea_field($args)
    {
        $option_name = $args['label_for'];
        $value = get_option($option_name);
        $title = isset($args['title']) ? $args['title'] : '';
    ?>
        <div class="bua-row bua-row--block">
            <?php if ($title): ?>
                <span class="bua-row-title"><?php echo esc_html($title); ?></span>
            <?php endif; ?>
            <?php if (isset($args['description'])): ?>
                <p class="bua-row-desc"><?php echo esc_html($args['description']); ?></p>
            <?php endif; ?>
            <div class="bua-row-control">
                <textarea id="<?php echo esc_attr($option_name); ?>" name="<?php echo esc_attr($option_name); ?>" class="bua-textarea" rows="4"><?php echo esc_textarea($value); ?></textarea>
            </div>
        </div>
    <?php
    }

    /**
     * Render a URL setting field.
     *
     * @param array $args Field arguments.
     */
    public function render_url_field($args)
    {
        $option_name = $args['label_for'];
        $value = get_option($option_name, '');
        $title = isset($args['title']) ? $args['title'] : '';
    ?>
        <div class="bua-row bua-row--block">
            <?php if ($title): ?>
                <span class="bua-row-title"><?php echo esc_html($title); ?></span>
            <?php endif; ?>
            <?php if (isset($args['description'])): ?>
                <p class="bua-row-desc"><?php echo esc_html($args['description']); ?></p>
            <?php endif; ?>
            <div class="bua-row-control">
                <input type="url" class="bua-input bua-input--wide" id="<?php echo esc_attr($option_name); ?>" name="<?php echo esc_attr($option_name); ?>" value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr(home_url('/')); ?>" />
            </div>
        </div>
    <?php
    }

    /**
     * Render a newline-separated email/domain list.
     *
     * @param array $args Field arguments.
     */
    public function render_list_textarea_field($args)
    {
        $option_name = $args['label_for'];
        $values = get_option($option_name, array());
        if (!is_array($values)) {
            $values = preg_split('/[\r\n,;]+/', (string) $values);
        }
        $title = isset($args['title']) ? $args['title'] : '';
    ?>
        <div class="bua-row bua-row--block">
            <?php if ($title): ?>
                <span class="bua-row-title"><?php echo esc_html($title); ?></span>
            <?php endif; ?>
            <?php if (isset($args['description'])): ?>
                <p class="bua-row-desc"><?php echo esc_html($args['description']); ?></p>
            <?php endif; ?>
            <div class="bua-row-control">
                <textarea id="<?php echo esc_attr($option_name); ?>" name="<?php echo esc_attr($option_name); ?>" class="bua-textarea" rows="5" placeholder="<?php echo esc_attr__('Enter one item per line', 'block-user-account'); ?>"><?php echo esc_textarea(implode("\n", array_filter($values))); ?></textarea>
            </div>
        </div>
    <?php
    }

    /**
     * Sanitize a newline/comma/semicolon separated list of email addresses.
     *
     * @param mixed $value Submitted value.
     * @return array
     */
    public function sanitize_email_list($value)
    {
        $items = is_array($value) ? $value : preg_split('/[\r\n,;]+/', (string) $value);
        $clean = array();
        foreach ($items as $item) {
            if (!is_scalar($item)) {
                continue;
            }
            $email = strtolower(trim(sanitize_email((string) $item)));
            if ($email && is_email($email)) {
                $clean[] = $email;
            }
        }
        return array_values(array_unique($clean));
    }

    /**
     * Sanitize a newline/comma/semicolon separated list of domains.
     *
     * @param mixed $value Submitted value.
     * @return array
     */
    public function sanitize_domain_list($value)
    {
        $items = is_array($value) ? $value : preg_split('/[\r\n,;]+/', (string) $value);
        $clean = array();
        foreach ($items as $item) {
            if (!is_scalar($item)) {
                continue;
            }
            $domain = strtolower(trim((string) $item));
            $domain = preg_replace('#^https?://#', '', $domain);
            $domain = preg_replace('#/.*$#', '', $domain);
            $domain = ltrim($domain, '@.');
            $domain = rtrim($domain, '.');
            if ($domain && is_email('user@' . $domain)) {
                $clean[] = $domain;
            }
        }
        return array_values(array_unique($clean));
    }

    /**
     * Render number field
     */
    public function render_number_field($args)
    {
        $option_name = $args['label_for'];
        $value = get_option($option_name, 90);
        $title = isset($args['title']) ? $args['title'] : '';
    ?>
        <div class="bua-row bua-row--switch">
            <div class="bua-row-main">
                <?php if ($title): ?>
                    <span class="bua-row-title"><?php echo esc_html($title); ?></span>
                <?php endif; ?>
                <?php if (isset($args['description'])): ?>
                    <p class="bua-row-desc"><?php echo esc_html($args['description']); ?></p>
                <?php endif; ?>
            </div>
            <div class="bua-row-side bua-row-side--field">
                <div class="bua-number-field">
                    <input type="number" id="<?php echo esc_attr($option_name); ?>" name="<?php echo esc_attr($option_name); ?>" value="<?php echo esc_attr($value); ?>" min="7" max="365" step="1" class="bua-input bua-input--num">
                    <span class="bua-number-suffix"><?php esc_html_e('days', 'block-user-account'); ?></span>
                </div>
            </div>
        </div>
<?php
    }

    public function render_notifications_section()
    {
        echo '<div class="bua-panel-head"><span class="bua-icon-chip bua-tint--teal">' . BUA_Icons::get('envelope', array('size' => 18)) . '</span><div class="bua-panel-head-text"><h2>' . esc_html__('Email Notifications', 'block-user-account') . '</h2></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
    }
    public function render_general_section()
    {
        echo '<div class="bua-panel-head"><span class="bua-icon-chip bua-tint--violet">' . BUA_Icons::get('cog', array('size' => 18)) . '</span><div class="bua-panel-head-text"><h2>' . esc_html__('General Settings', 'block-user-account') . '</h2></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
    }
    public function render_logs_section()
    {
        echo '<div class="bua-panel-head"><span class="bua-icon-chip bua-tint--green">' . BUA_Icons::get('table', array('size' => 18)) . '</span><div class="bua-panel-head-text"><h2>' . esc_html__('Activity Logs', 'block-user-account') . '</h2></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
    }
    public function render_registration_section()
    {
        echo '<div class="bua-panel-head"><span class="bua-icon-chip bua-tint--red">' . BUA_Icons::get('shield', array('size' => 18)) . '</span><div class="bua-panel-head-text"><h2>' . esc_html__('Registration Protection', 'block-user-account') . '</h2><p>' . esc_html__('Prevent new accounts from being registered with specified email addresses or domains.', 'block-user-account') . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup generated and escaped internally.
    }

    public function sanitize_checkbox($value)
    {
        return $value === 'yes' ? 'yes' : 'no';
    }

    public function enqueue_assets($hook)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection for asset loading; the value is sanitized below.
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        $is_bua_screen = in_array($page, array('block-user-account-settings', 'block-user-account-logs'), true)
            || in_array($hook, array('users_page_block-user-account-settings', 'users_page_block-user-account-logs'), true);

        if (!$is_bua_screen) {
            return;
        }

        wp_enqueue_style('bua-admin-settings', BUA_ASSETS_URL . 'css/admin-settings.css', array(), BUA_VERSION);
        wp_enqueue_style('bua-activity-reports', BUA_ASSETS_URL . 'css/activity-reports.css', array('bua-admin-settings'), BUA_VERSION);
        wp_enqueue_script('bua-admin-settings', BUA_ASSETS_URL . 'js/admin-settings.js', array('jquery'), BUA_VERSION, true);

        wp_localize_script('bua-admin-settings', 'buaSettings', array(
            'i18n' => array(
                'sending'           => __('Sending...', 'block-user-account'),
                'cleaning'          => __('Cleaning...', 'block-user-account'),
                'exporting'         => __('Exporting...', 'block-user-account'),
                'checking'          => __('Checking...', 'block-user-account'),
                'confirm_clean_logs' => __('Are you sure you want to delete old logs?', 'block-user-account'),
            )
        ));
    }
}
