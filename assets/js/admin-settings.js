/**
 * Block User Account - Admin Settings Script
 *
 * @package    Block_User_Account
 * @subpackage Assets
 * @since      2.0.0
 */

jQuery(document).ready(function($) {
    'use strict';

    var BUA_Settings = {

        /**
         * Initialize
         */
        init: function() {
            this.handleTestEmail();
            this.handleCleanLogs();
            this.handleRunCheck();
        },

        /**
         * Handle test email button
         */
        handleTestEmail: function() {
            $('button[name="bua_test_email"]').on('click', function() {
                var button = $(this);
                var originalValue = button.html();

                button.html(buaSettings.i18n.sending)
                      .prop('disabled', true);

                setTimeout(function() {
                    button.html(originalValue).prop('disabled', false);
                }, 3000);
            });
        },

        /**
         * Handle clean logs button
         */
        handleCleanLogs: function() {
            $('button[name="bua_clean_logs"]').on('click', function(e) {
                var confirmed = confirm(buaSettings.i18n.confirm_clean_logs);

                if (!confirmed) {
                    e.preventDefault();
                    return false;
                }

                var button = $(this);
                button.html(buaSettings.i18n.cleaning)
                      .prop('disabled', true);
            });
        },

        /**
         * Handle run check button
         */
        handleRunCheck: function() {
            $('button[name="bua_run_check"]').on('click', function() {
                var button = $(this);

                button.html(buaSettings.i18n.checking)
                      .prop('disabled', true);
            });
        }
    };

    BUA_Settings.init();
});