<?php
/**
 * Plugin Name: Amr - Slider
 * Description: A lightweight, performance-oriented image slider. Add slides as desktop/mobile image pairs and display them as a Gutenberg block or a shortcode.
 * Author: krwcx
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Version: 0.1.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: amr-slider
 * Domain Path: /languages
 *
 * @package Amr_Slider
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'AMR_SLIDER_VERSION', '0.1.0' );
define( 'AMR_SLIDER_FILE', __FILE__ );
define( 'AMR_SLIDER_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMR_SLIDER_URL', plugin_dir_url( __FILE__ ) );
define( 'AMR_SLIDER_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load the bundled translations from /languages.
 *
 * A bundled languages folder is not auto-loaded by WordPress (only
 * translate.wordpress.org language packs are), so it must be registered.
 *
 * @return void
 */
function amr_slider_load_textdomain() {
	load_plugin_textdomain( 'amr-slider', false, dirname( AMR_SLIDER_BASENAME ) . '/languages' );
}
add_action( 'init', 'amr_slider_load_textdomain', 0 );

require_once AMR_SLIDER_DIR . 'includes/class-amr-slider.php';

/**
 * Return the single plugin instance.
 *
 * @return Amr_Slider
 */
function amr_slider() {
	return Amr_Slider::instance();
}

add_action( 'plugins_loaded', 'amr_slider', 10 );
