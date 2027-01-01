<?php
/**
 * Core plugin bootstrap.
 *
 * @package Amr_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class. Wires up the admin (CPT/UI) and public (block/shortcode) sides.
 */
final class Amr_Slider {

	/**
	 * Singleton instance.
	 *
	 * @var Amr_Slider|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Amr_Slider
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	/**
	 * Load class files.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		require_once AMR_SLIDER_DIR . 'includes/class-amr-slider-cpt.php';
		require_once AMR_SLIDER_DIR . 'includes/class-amr-slider-admin.php';
		require_once AMR_SLIDER_DIR . 'includes/class-amr-slider-render.php';
		require_once AMR_SLIDER_DIR . 'includes/class-amr-slider-shortcode.php';
		require_once AMR_SLIDER_DIR . 'includes/class-amr-slider-block.php';
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		// Assets are only "registered" globally, then enqueued on demand.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'register_assets' ) );

		Amr_Slider_CPT::init();
		Amr_Slider_Admin::init();
		Amr_Slider_Shortcode::init();
		Amr_Slider_Block::init();
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'amr-slider', false, dirname( AMR_SLIDER_BASENAME ) . '/languages' );
	}

	/**
	 * Register (not enqueue) the front-end assets so blocks/shortcodes can pull them in.
	 *
	 * @return void
	 */
	public function register_assets() {
		$css = AMR_SLIDER_DIR . 'assets/css/amr-slider.css';
		$js  = AMR_SLIDER_DIR . 'assets/js/amr-slider.js';

		wp_register_style(
			'amr-slider',
			AMR_SLIDER_URL . 'assets/css/amr-slider.css',
			array(),
			file_exists( $css ) ? (string) filemtime( $css ) : AMR_SLIDER_VERSION
		);

		wp_register_script(
			'amr-slider',
			AMR_SLIDER_URL . 'assets/js/amr-slider.js',
			array(),
			file_exists( $js ) ? (string) filemtime( $js ) : AMR_SLIDER_VERSION,
			true
		);
		wp_script_add_data( 'amr-slider', 'strategy', 'defer' );

		wp_localize_script(
			'amr-slider',
			'amrSliderL10n',
			array(
				/* translators: 1: current slide number, 2: total number of slides. */
				'slideOf' => __( 'Slide %1$d of %2$d', 'amr-slider' ),
				'pause'   => __( 'Pause slideshow', 'amr-slider' ),
				'play'    => __( 'Play slideshow', 'amr-slider' ),
			)
		);
	}
}
