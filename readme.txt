=== Belaka - Block User Account ===
Contributors: dangoweb
Tags: block user, ban user, disable account, user management, account suspension
Requires at least: 6.5
Tested up to: 7.2
Stable tag: 3.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Easily block WordPress users temporarily or permanently, with custom messages, email alerts, activity logs and auto-unblock.

== Description ==

**Take full control of WordPress user account management with Belaka.**

Belaka is a powerful and easy-to-use WordPress plugin that allows administrators to temporarily or permanently restrict user accounts.

Whether you need to prevent a specific user from accessing your website, temporarily suspend an account, or manage multiple user restrictions, Belaka provides the tools you need directly inside your WordPress dashboard.

Unlike basic login restriction tools, Belaka goes beyond standard login forms by applying account restrictions to WordPress authentication and REST API access. It also checks WordPress current-user resolution and authentication-cookie issuance to protect supported third-party login integrations, and revokes all active user sessions when an account is blocked.

With automatic unblocking, customizable messages, email notifications, and a centralized activity dashboard with statistics and charts, you can manage user restrictions more efficiently from one place.

### Why Use Belaka?

Managing user access is an important part of maintaining a WordPress website.

Website administrators may need to restrict access to accounts involved in suspicious activities, temporarily suspend users who violate website rules, or permanently block accounts that should no longer have access.

Belaka makes these tasks simple by providing flexible account restriction and monitoring tools.

### Key Features

**Registration Protection**

- Block new registrations using specific email addresses.
- Block new registrations from specified email domains, including their subdomains.
- Configure a custom message for rejected registration attempts.
- Supports standard WordPress registration, WooCommerce registration, and WordPress Multisite signup validation.


**Easy User Blocking**

Block or unblock individual users with a single click directly from the WordPress users list or their profile page.

- Quickly block or unblock user accounts.
- View account blocking status in the users list.
- Manage restrictions without complicated configurations.
- Administrator accounts are protected from being blocked.

**Temporary and Permanent User Blocking**

Choose between temporary and permanent account restrictions based on your needs.

- Permanently block a user account.
- Set an expiration date for temporary restrictions.
- Choose a blocking duration in hours, days, or months.
- Automatically unblock users when their restrictions expire.

**Comprehensive Access Restrictions**

Prevent blocked users from accessing your website through supported WordPress authentication methods, including integrations that use WordPress current-user resolution or WordPress authentication-cookie APIs. Integrations that implement their own session or cookie systems may require a dedicated compatibility update.

- Restrict standard WordPress login.
- Restrict WordPress REST API authentication.
- Apply restrictions to integrations that use WordPress current-user resolution or authentication-cookie APIs.
- Revoke all active login sessions when an account is blocked.

**Custom Block Messages and Redirects**

Customize the message displayed to blocked users when they attempt to log in. Safe post HTML is supported in the default and per-user block messages. You can also configure a same-site redirect destination for blocked login attempts made through the standard WordPress login form.

- Set a default blocking message in plugin settings.
- Customize messages individually for each user.
- Display appropriate messages for permanent and temporary restrictions.

**Bulk User Management**

Save time by managing multiple user accounts simultaneously.

- Block multiple users at once.
- Unblock multiple users at once.
- Apply blocking duration options to bulk actions.

**Email Notifications**

Keep users and administrators informed about account restrictions.

- Notify users when their accounts are blocked or unblocked.
- Send notifications to administrators about blocking activities.
- Configure email notification settings from the plugin settings page.

**Detailed Activity Logs**

Keep track of account restriction activities with the built-in logging system.

- Record blocking and unblocking activities.
- View all recorded activity events and statistics from a centralized dashboard under Users.
- Filter activity by user, event type, and date range, and export filtered reports to CSV.
- View activity timestamps and identify the administrator who performed each action.
- Record the reason for blocking a user.
- Review user blocking history from individual profile pages.
- Export activity logs as CSV files.

**Dashboard Widget**

Get a quick overview of account restrictions directly from your WordPress dashboard.

- View the number of blocked users.
- Monitor recent blocking activities.
- Check temporary restrictions approaching their expiration dates.

**Admin Bar Integration**

See the number of blocked user accounts directly in the WordPress admin bar for quick access to account management.

**Blocking Statistics**

Monitor account restriction activity through a dedicated statistics page with charts and trends.

**Built-in Management Tools**

Manage and maintain plugin data with dedicated tools.

- Check expired temporary blocks.
- Clean up activity logs.
- Export activity records.

**RTL Support and Translations**

Belaka supports right-to-left layouts and is translation-ready. Translations are provided through translate.wordpress.org, so the plugin can be used in Persian and any other translated language.

### Who Can Benefit from Belaka?

Belaka can be useful for different types of WordPress websites, including:

- Membership websites that need to manage member access.
- Online communities that need to restrict problematic user accounts.
- Business websites that require centralized user account management.
- Websites with multiple administrators who need to monitor account restrictions.
- WordPress websites that need temporary or permanent user access restrictions.

### Simple, Flexible, and Efficient

From blocking a single account to managing multiple users and monitoring restriction activities, Belaka brings essential user management tools together in one convenient WordPress plugin.

Protect your website and take control of user account access with Belaka by DangoWeb.

== Installation ==

1. Upload the `block-user-account` folder to the `/wp-content/plugins/` directory, or install the plugin directly through the WordPress Plugins screen.
2. Activate Belaka - Block User Account through the 'Plugins' menu in WordPress.
3. Navigate to the 'Users' page to access user blocking options.
4. Go to 'Settings > Block User Account' to configure the plugin.
5. Start managing user restrictions directly from your WordPress dashboard.

== Frequently Asked Questions ==

= Can I block specific email addresses or email domains from registering? =

Yes. Go to Settings > Block User Account and add email addresses or domains under Registration Protection. One entry can be added per line. Domain restrictions also apply to subdomains. The protection supports standard WordPress registration, WooCommerce registration, and WordPress Multisite signup validation.

= Does email and domain blocking affect existing users? =

No. These restrictions prevent new registrations using the listed email addresses or domains. They do not block existing accounts or change their login permissions.

= Can I block WordPress users temporarily? =

Yes. You can set an expiration date for each temporary block. Once the restriction expires, the plugin automatically unblocks the user.

You can choose a blocking duration in hours, days, or months.

= Can I permanently block a user account? =

Yes. You can permanently block a user account without setting an expiration date.

= What happens when a blocked user tries to log in? =

The plugin prevents blocked users from accessing your website through supported authentication methods and displays the configured blocking message when they attempt to log in.

= Are blocked users logged out automatically? =

Yes. When a user account is blocked, all active login sessions for that account are revoked. The user must not be able to continue using previously authenticated sessions.

= Does blocking apply to REST API authentication? =

Yes. Blocked accounts are restricted from accessing WordPress through REST API authentication and other supported authentication methods, in addition to standard login.

= Can administrators block other administrators? =

Administrator accounts are protected from being blocked by the plugin.

= Can I customize the message displayed to blocked users? =

Yes. You can configure a default blocking message in the plugin settings or set a custom message for individual users from their profile pages. Safe post HTML is allowed. You can also configure a same-site redirect for blocked login attempts made through the standard WordPress login form.

= Does Belaka work with every social login or OAuth plugin? =

Belaka checks WordPress current-user resolution and WordPress authentication-cookie issuance. Social login integrations that use their own session or cookie mechanisms may require a dedicated compatibility update. Compatibility with every OAuth provider or theme is not guaranteed. The Listivo Google OAuth callback uses a dedicated /social-auth/google/ endpoint; this endpoint has not been validated in a live Listivo installation.

= Will blocked users receive email notifications? =

Yes. You can enable email notifications to inform users when their accounts are blocked or unblocked.

The plugin can also send email notifications to administrators about blocking activities.

= Can I block multiple users at once? =

Yes. Use the bulk actions dropdown on the WordPress users page to block or unblock multiple accounts simultaneously. You can also configure blocking duration options when applying bulk restrictions.

= Can I record the reason for blocking a user? =

Yes. Administrators can enter a reason when blocking a user. The reason is recorded in the activity logs.

= Does the plugin keep a record of blocking activities? =

Yes. Belaka includes an activity logging system that records blocking and unblocking actions, timestamps, administrator information, and blocking reasons.

You can also review a user's blocking history from their profile page.

= Can I export activity logs? =

Yes. You can export activity logs as CSV files for further review and record keeping.

= Can I see how many users are blocked? =

Yes. The plugin provides a dashboard widget, an admin bar indicator, and a dedicated statistics page to help you monitor blocked accounts and related activities.

= Will temporary blocks be removed automatically? =

Yes. The plugin uses WordPress cron jobs to check expired temporary restrictions and automatically unblock users when their expiration dates are reached.

You can also use the built-in tools to check expired blocks manually.

= Does Belaka support WooCommerce? =

The plugin applies its WordPress account restrictions to WooCommerce users as they use WordPress authentication. It does not currently provide dedicated WooCommerce integration or store-specific account management features.

= Does Belaka support RTL languages? =

Yes. The plugin supports right-to-left layouts and is translation-ready via translate.wordpress.org.

= Where can I manage blocked users? =

You can manage user restrictions directly from the WordPress users list or individual user profile pages.

Plugin settings and additional management tools are available under 'Settings > Block User Account'.

== Screenshots ==

1. WordPress users list with blocking status columns and quick actions.
2. User profile page with account blocking settings and toggle switch.
3. WordPress login page displaying the error message for permanently blocked users.
4. WordPress login page displaying the error message for temporarily blocked users.
5. Dashboard widget showing blocked users and expiring restrictions.
6. General plugin settings and configuration options.
7. Email notification and message customization settings.
8. Activity logs, statistics, and additional plugin tools.

== Changelog ==

= 3.0.0 =
* New modern admin interface with the Belaka brand color: branded headers, segmented tabs, KPI stat cards, gradient charts, colored event badges and section panels, fully responsive and RTL-aware.
* Redesigned the Settings screen (now "Belaka Settings") with clean field rows, a sticky save bar and a refined filter toolbar.
* Redesigned the user profile "Account Blocking Management" panel: branded toggle, colored status chips, block info chips and a colored activity history.
* Redesigned the dashboard widget with stat cards, an expiring-soon list and a recent activity feed.
* All admin icons now use the WordPress Icons API (SVG) introduced in WordPress 7.1, with automatic Dashicons fallback for older versions.
* New centralized Activity Reports screen under Users with date-range statistics, a daily activity chart, an event distribution chart, server-side filters, pagination and filtered CSV export.
* Added registration protection: reject new registrations using blocked email addresses or domains (including subdomains), with a configurable block message. Supports standard WordPress registration, WooCommerce registration and Multisite signup validation.
* Added an optional same-site redirect URL for blocked users who attempt to log in through the standard WordPress login form.
* Strengthened blocking enforcement: blocked accounts can no longer be resolved as the current user, authentication cookies are not issued to them, REST API access is denied, and all active sessions are destroyed when an account is blocked.
* Improved Multisite support: the activity log table is created for every site during network activation and when new sites are initialized, with automatic repair of missing tables.
* Fixed temporary block expiry dates being generated in UTC while compared in local time, which unblocked users early on sites with a non-UTC timezone.
* Block durations are now computed on the server, so temporary blocks work correctly even when JavaScript is disabled.
* Security hardening: all admin input is sanitized and unslashed, email headers are protected against header injection, the logged client IP address is validated and filterable, and redirects use wp_safe_redirect().

= 2.1.0 =
* Security hardening (Patchstack report): the Settings, Statistics and Tools tab links are now built from a fixed admin_url() base URL instead of the current request URI, and are escaped with esc_url(). This fully removes the unauthenticated reflected XSS vector that could inject autofocus/onfocus attributes into the settings page navigation when a logged-in administrator opened a crafted link.
* Security hardening (Patchstack report): the bulk-result notice in assets/js/admin-script.js now coerces the bua_processed URL parameter with parseInt() and skips non-numeric values, and showNotice() builds the notice with DOM methods and inserts the message via .text() instead of an HTML string. This removes the unauthenticated reflected DOM XSS vector on wp-admin/users.php. The tab-hash selector in admin-settings.js was hardened as well.
* Code quality and security hardening pass: comprehensive output escaping (esc_html, esc_attr, esc_url), nonce verification on AJAX and tool actions, input sanitization, and Plugin Check compliance fixes.

= 2.0.2 =
* Improved user interface.

= 2.0.1 =
* Fixed REST API authentication bypass for blocked users (security fix).

= 2.0.0 =
* Complete plugin rewrite with an object-oriented architecture.
* Added temporary user blocking with expiration dates.
* Added automatic unblocking through WordPress cron jobs.
* Added activity logging with CSV export.
* Added email notifications for users and administrators.
* Added bulk blocking and unblocking actions with duration options.
* Added a statistics page with charts and trends.
* Added admin bar menu with blocked user count.
* Added dashboard widget with expiring blocks overview.
* Added a new settings page with an improved interface.
* Added user profile blocking history.
* Added built-in tools for checking expired blocks, cleaning logs, and exporting data.
* Improved security with nonce verification.

= 1.4 =
* Fixed login authentication issues.
* Improved toggle switch design.

= 1.3 =
* Added bulk user actions.
* Added user status columns.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 2.3.0 =
Adds safe HTML block messages and an optional blocked-login redirect. Includes email and domain registration restrictions and stronger WordPress authentication checks. Custom OAuth providers that use their own session mechanisms may still require provider-specific integration.

= 2.2.0 =
Strengthens authentication protection and adds email-address and email-domain restrictions for new registrations.


= 2.1.1 =
Fixes user-list layout issues and improves activity-log table setup and recovery on WordPress Multisite installations.

= 2.1.0 =
Fixes the reported reflected XSS on the settings page and the reflected DOM XSS on the users list (Patchstack). All administrators should update as soon as possible.

== Credits ==

Developed by [DangoWeb](https://dangoweb.ir)