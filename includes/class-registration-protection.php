<?php
/**
 * Registration Protection Class
 *
 * Blocks registration attempts using configured email addresses or domains.
 *
 * @package Block_User_Account
 * @subpackage Includes
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class BUA_Registration_Protection
{
    /**
     * Register supported registration validation hooks.
     */
    public function __construct()
    {
        add_filter('registration_errors', array($this, 'validate_registration'), 20, 3);
        add_filter('woocommerce_registration_errors', array($this, 'validate_woocommerce_registration'), 20, 3);
        add_filter('wpmu_validate_user_signup', array($this, 'validate_multisite_signup'), 20, 1);
    }

    /**
     * Validate standard WordPress registration.
     *
     * @param WP_Error $errors Existing registration errors.
     * @param string   $sanitized_user_login Sanitized username.
     * @param string   $user_email Submitted email.
     * @return WP_Error
     */
    public function validate_registration($errors, $sanitized_user_login, $user_email)
    {
        return $this->add_blocked_email_error($errors, $user_email);
    }

    /**
     * Validate WooCommerce registration.
     *
     * @param WP_Error $errors Existing registration errors.
     * @param string   $username Username.
     * @param string   $password Password.
     * @param string   $email Email address.
     * @return WP_Error
     */
    public function validate_woocommerce_registration($errors, $username, $password, $email)
    {
        return $this->add_blocked_email_error($errors, $email);
    }

    /**
     * Validate WordPress Multisite user signup.
     *
     * @param array $result Signup validation result.
     * @return array
     */
    public function validate_multisite_signup($result)
    {
        if (!is_array($result) || empty($result['user_email']) || empty($result['errors']) || !is_wp_error($result['errors'])) {
            return $result;
        }

        $email = sanitize_email($result['user_email']);
        $reason = $this->get_block_reason($email);

        if ($reason) {
            $result['errors']->add('bua_email_blocked', $this->get_block_message());
        }

        return $result;
    }

    /**
     * Add an error when the supplied email is blocked.
     *
     * @param WP_Error $errors Existing errors.
     * @param string   $email Submitted email.
     * @return WP_Error
     */
    private function add_blocked_email_error($errors, $email)
    {
        if (!is_wp_error($errors)) {
            return $errors;
        }

        $email = sanitize_email($email);
        if (!$email || !is_email($email)) {
            return $errors;
        }

        if ($this->get_block_reason($email)) {
            $errors->add('bua_email_blocked', $this->get_block_message());
        }

        return $errors;
    }

    /**
     * Determine whether an email address matches the block lists.
     *
     * @param string $email Email address.
     * @return string|false Match type or false.
     */
    private function get_block_reason($email)
    {
        $email = strtolower(trim($email));
        if (!$email || !is_email($email)) {
            return false;
        }

        $blocked_emails = get_option('bua_blocked_emails', array());
        if (is_string($blocked_emails)) {
            $blocked_emails = preg_split('/[\r\n,;]+/', $blocked_emails);
        }
        $blocked_emails = is_array($blocked_emails) ? array_map('strtolower', array_map('trim', array_filter($blocked_emails, 'is_string'))) : array();

        if (in_array($email, $blocked_emails, true)) {
            return 'email';
        }

        $parts = explode('@', $email);
        $domain = isset($parts[1]) ? strtolower($parts[1]) : '';
        $blocked_domains = get_option('bua_blocked_email_domains', array());
        if (is_string($blocked_domains)) {
            $blocked_domains = preg_split('/[\r\n,;]+/', $blocked_domains);
        }
        $blocked_domains = is_array($blocked_domains) ? array_map('strtolower', array_map('trim', array_filter($blocked_domains, 'is_string'))) : array();

        foreach ($blocked_domains as $blocked_domain) {
            $blocked_domain = ltrim($blocked_domain, '@');
            if ($blocked_domain && ($domain === $blocked_domain || substr($domain, -strlen('.' . $blocked_domain)) === '.' . $blocked_domain)) {
                return 'domain';
            }
        }

        return false;
    }

    /**
     * Get the configured registration error message.
     *
     * @return string
     */
    private function get_block_message()
    {
        $message = get_option('bua_registration_block_message', 'Registration with this email address is not allowed.');
        return $message ? $message : __('Registration with this email address is not allowed.', 'block-user-account');
    }
}
