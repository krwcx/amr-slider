<?php
/**
 * `[amr_slider]` shortcode.
 *
 * @package Amr_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode handler.
 */
final class Amr_Slider_Shortcode {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'amr_slider', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
	}

	/**
	 * Enqueue assets early when the current post contains the shortcode.
	 *
	 * @return void
	 */
	public static function maybe_enqueue() {
		if ( is_admin() ) {
			return;
		}

		$post = get_post();

		if ( $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'amr_slider' ) ) {
			wp_enqueue_style( 'amr-slider' );
			wp_enqueue_script( 'amr-slider' );
		}
	}

	/**
	 * Render the shortcode.
	 *
	 * Attributes:
	 * - group / id  : Slider slug or term ID (default: all slides).
	 * - arrows      : 1|0 (default: 1).
	 * - dots        : 1|0 (default: 1).
	 * - autoplay    : 1|0 (default: 0).
	 * - pause       : 1|0 — show the play/pause button (default: 1).
	 * - interval    : Autoplay delay in milliseconds (default: 5000).
	 * - loop        : 1|0 (default: 1).
	 * - class       : Extra CSS class.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'group'    => '',
				'id'       => '',
				'arrows'   => '1',
				'dots'     => '1',
				'autoplay' => '0',
				'pause'    => '1',
				'interval' => '5000',
				'loop'     => '1',
				'class'    => '',
			),
			$atts,
			'amr_slider'
		);

		$slider = '' !== $atts['group'] ? $atts['group'] : $atts['id'];

		return Amr_Slider_Render::render(
			array(
				'slider'   => $slider,
				'arrows'   => $atts['arrows'],
				'dots'     => $atts['dots'],
				'autoplay' => $atts['autoplay'],
				'pause'    => $atts['pause'],
				'interval' => (int) $atts['interval'],
				'loop'     => $atts['loop'],
				'class'    => $atts['class'],
			)
		);
	}
}
