<?php
/**
 * Icons helper
 *
 * Renders icons with the WordPress Icons API (WP 7.1+) and falls back to
 * Dashicons on older WordPress versions, so the plugin keeps working on
 * installations that do not ship the new icon library yet.
 *
 * @package    Block_User_Account
 * @subpackage Includes
 * @since      3.0.0
 */

defined('ABSPATH') || exit;

final class BUA_Icons
{

    /**
     * Mapping of core icon names to their Dashicons equivalents.
     *
     * @var array<string, string>
     */
    private static $dashicon_map = array(
        'shield'      => 'shield-alt',
        'chart-bar'   => 'chart-bar',
        'cog'         => 'admin-generic',
        'tool'        => 'admin-tools',
        'envelope'    => 'email',
        'table'       => 'list-view',
        'lock'        => 'lock',
        'unlock'      => 'unlock',
        'caution'     => 'warning',
        'check'       => 'yes-alt',
        'info'        => 'info-outline',
        'search'      => 'search',
        'funnel'      => 'filter',
        'close'       => 'dismiss',
        'download'    => 'download',
        'update'      => 'update',
        'play'        => 'controls-play',
        'trash'       => 'trash',
        'scheduled'   => 'clock',
        'people'      => 'admin-users',
        'trending-up' => 'chart-line',
        'bell'        => 'bell',
    );

    /**
     * Return the markup for an icon.
     *
     * @param string $name Core icon name (e.g. 'lock', 'chart-bar').
     * @param array  $args {
     *     Optional. Icon arguments.
     *
     *     @type int    $size  Icon size in pixels. Default 24.
     *     @type string $class Additional CSS classes.
     *     @type string $label Accessible label. When empty the icon is
     *                        treated as decorative.
     * }
     * @return string Icon markup (SVG via the Icons API, or a Dashicons span).
     */
    public static function get($name, $args = array())
    {
        $args = wp_parse_args($args, array(
            'size'  => 24,
            'class' => '',
            'label' => '',
        ));

        $size  = absint($args['size']);
        $class = trim('bua-svg ' . (string) $args['class']);

        if (function_exists('wp_get_icon')) {
            // Core icons are split between the "core" and "core-admin"
            // collections, so try both before falling back to Dashicons.
            foreach (array('core-admin', 'core') as $collection) {
                $svg = wp_get_icon(
                    $collection . '/' . $name,
                    array(
                        'size'  => $size,
                        'class' => $class,
                        'label' => $args['label'],
                    )
                );

                if ('' !== $svg) {
                    return $svg;
                }
            }
        }

        // Fallback for WordPress versions without the Icons API (< 7.1).
        $dashicon = isset(self::$dashicon_map[$name]) ? self::$dashicon_map[$name] : $name;

        return sprintf(
            '<span class="dashicons dashicons-%1$s bua-svg bua-svg-fallback" style="font-size:%2$dpx;width:%2$dpx;height:%2$dpx;" aria-hidden="true"></span>',
            esc_attr($dashicon),
            $size
        );
    }

    /**
     * Print the markup for an icon.
     *
     * @param string $name Core icon name.
     * @param array  $args Icon arguments. See BUA_Icons::get().
     * @return void
     */
    public static function render($name, $args = array())
    {
        echo self::get($name, $args); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG markup generated and escaped internally.
    }
}
