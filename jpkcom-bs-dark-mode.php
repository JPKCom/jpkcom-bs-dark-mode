<?php
/*
Plugin Name: JPKCom Bootstrap 5 Dark Mode Switch
Plugin URI: https://github.com/JPKCom/jpkcom-bs-dark-mode
Description: Shortcode [jpkcom-bs-dark-mode] and JS for Bootstrap 5 Dark Mode Switch.
Version: 2.0.12
Author: Jean Pierre Kolb <jpk@jpkc.com>
Author URI: https://www.jpkc.com
Contributors: JPKCom
Tags: Bootstrap, Color, Theme, Shortcode, Gutenberg
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 2.0.12
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: jpkcom-bs-dark-mode
Domain Path: /languages
Update URI: https://github.com/JPKCom/jpkcom-bs-dark-mode
*/

declare(strict_types=1);

if ( ! defined( constant_name: 'WPINC' ) ) {
	die;
}


/**
 * Plugin Constants
 *
 * @since 2.0.3
 */
if ( ! defined( 'JPKCOM_BS_DARK_MODE_VERSION' ) ) {
    define( 'JPKCOM_BS_DARK_MODE_VERSION', '2.0.12' );
}


/**
 * Initialize Plugin Updater
 *
 * Loads and initializes the GitHub-based plugin updater with SHA256 checksum verification.
 *
 * @since 2.0.3
 *
 * @return void
 */
add_action( 'init', static function (): void {
    $updater_file = plugin_dir_path( __FILE__ ) . 'includes/class-plugin-updater.php';

    if ( file_exists( $updater_file ) ) {
        require_once $updater_file;

        if ( class_exists( 'JPKComBsDarkModeGitUpdate\\JPKComGitPluginUpdater' ) ) {
            new \JPKComBsDarkModeGitUpdate\JPKComGitPluginUpdater(
                plugin_file: __FILE__,
                current_version: JPKCOM_BS_DARK_MODE_VERSION,
                manifest_url: 'https://jpkcom.github.io/jpkcom-bs-dark-mode/plugin_jpkcom-bs-dark-mode.json'
            );
        }
    }
}, 5 );

// Add Shortcode

if ( ! function_exists( function: 'jpkcom_bs_dark_mode_switch' ) ) {

    /**
     * Render the Bootstrap 5 dark mode switch and its toggle script.
     *
     * Registered for the `[jpkcom-bs-dark-mode]` shortcode. Returns a Bootstrap
     * form-switch and persists the selected theme in `localStorage` (`bsTheme`),
     * defaulting to dark mode.
     *
     * The first switch keeps the id `darkModeSwitch`, further ones get a number.
     * WordPress may render the shortcode once without showing the result (an
     * excerpt, a meta description), and the visible switch then is not number
     * one: the script gives the id back when no element on the page has it.
     *
     * Every instance carries the script for the same reason; the script itself
     * runs once per page and serves all switches. It must not contain blank
     * lines: in a block template the markup passes through wpautop(), which
     * would put a paragraph into the script there. The input and its label stay
     * on one line because wpautop() turns a line break between them into <br>.
     *
     * @since 1.0.0
     * @since 2.1.0 Returns the markup instead of printing it, unique ids,
     *              translatable label.
     *
     * @return string Switch markup and script.
     */
    function jpkcom_bs_dark_mode_switch(): string {

        static $instance = 0;
        ++$instance;

        $id    = 1 === $instance ? 'darkModeSwitch' : 'darkModeSwitch-' . $instance;
        $label = esc_html__( 'Dark Mode', 'jpkcom-bs-dark-mode' );

        return <<<EOL
<!-- Bootstrap 5 switch -->
<form class="d-flex">
    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="{$id}" data-jpkcom-bs-dark-mode checked> <label class="form-check-label" for="{$id}">{$label}</label></div>
</form>
<script>
(function () {
    if (window.jpkcomBsDarkMode) { return; }
    window.jpkcomBsDarkMode = true;
    document.addEventListener('DOMContentLoaded', () => {
        const htmlElement = document.documentElement;
        const switches = Array.from(document.querySelectorAll('[data-jpkcom-bs-dark-mode]'));
        const apply = (theme) => {
            htmlElement.setAttribute('data-bs-theme', theme);
            switches.forEach((el) => { el.checked = theme === 'dark'; });
        };
        /* Set the default theme to dark if no setting is found in local storage */
        apply(localStorage.getItem('bsTheme') || 'dark');
        if (!document.getElementById('darkModeSwitch')) {
            switches.slice(0, 1).forEach((el) => {
                const labels = Array.from(el.labels);
                el.id = 'darkModeSwitch';
                labels.forEach((label) => { label.htmlFor = el.id; });
            });
        }
        switches.forEach((el) => {
            el.addEventListener('change', () => {
                const theme = el.checked ? 'dark' : 'light';
                apply(theme);
                localStorage.setItem('bsTheme', theme);
            });
        });
    });
}());
</script>
EOL;

    }

}

add_shortcode( 'jpkcom-bs-dark-mode', 'jpkcom_bs_dark_mode_switch' );
