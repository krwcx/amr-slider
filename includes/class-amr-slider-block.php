<?php
/**
 * Gutenberg block registration (dynamic / server-rendered).
 *
 * @package Amr_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block handler.
 */
final class Amr_Slider_Block {

	const NAME          = 'amr/slider';
	const EDITOR_SCRIPT = 'amr-slider-editor';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
	}

	/**
	 * Register the block type from block.json.
	 *
	 * @return void
	 */
	public static function register() {
		$dir = AMR_SLIDER_DIR . 'blocks/slider';

		if ( ! file_exists( $dir . '/block.json' ) ) {
			return;
		}

		// Editor script is registered manually so its version follows the file mtime.
		$script = $dir . '/index.js';
		if ( file_exists( $script ) ) {
			wp_register_script(
				self::EDITOR_SCRIPT,
				AMR_SLIDER_URL . 'blocks/slider/index.js',
				array(
					'wp-blocks',
					'wp-element',
					'wp-components',
					'wp-i18n',
					'wp-block-editor',
					'wp-data',
					'wp-core-data',
					'wp-server-side-render',
				),
				(string) filemtime( $script ),
				true
			);
		}

		register_block_type(
			$dir,
			array(
				'editor_script'   => self::EDITOR_SCRIPT,
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Server-side render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		return Amr_Slider_Render::render(
			array(
				'slider'   => isset( $attributes['sliderId'] ) ? (int) $attributes['sliderId'] : 0,
				'arrows'   => $attributes['arrows'] ?? true,
				'dots'     => $attributes['dots'] ?? true,
				'autoplay' => $attributes['autoplay'] ?? false,
				'pause'    => $attributes['pause'] ?? true,
				'interval' => isset( $attributes['interval'] ) ? (int) $attributes['interval'] : 5000,
				'loop'     => $attributes['loop'] ?? true,
			)
		);
	}

	/**
	 * Enqueue assets early when the current post contains a slider block.
	 *
	 * @return void
	 */
	public static function maybe_enqueue() {
		if ( is_admin() ) {
			return;
		}

		$post = get_post();

		if ( $post instanceof WP_Post && has_block( self::NAME, $post ) ) {
			wp_enqueue_style( 'amr-slider' );
			wp_enqueue_script( 'amr-slider' );
		}
	}
}
