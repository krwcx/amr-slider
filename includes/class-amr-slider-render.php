<?php
/**
 * Shared front-end renderer used by both the block and the shortcode.
 *
 * @package Amr_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the slider markup.
 */
final class Amr_Slider_Render {

	/**
	 * Default instance arguments.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'slider'   => 0,        // Slider term ID (0 = all slides).
			'arrows'   => true,
			'dots'     => true,
			'autoplay' => false,
			'pause'    => true,     // Show the play/pause button.
			'interval' => 5000,     // ms.
			'loop'     => true,
			'class'    => '',
		);
	}

	/**
	 * Normalise raw (block/shortcode) arguments into a safe typed array.
	 *
	 * The slider is always full width and its height is dictated by the images,
	 * so there is no size/ratio configuration to validate here.
	 *
	 * @param array $raw Raw arguments.
	 * @return array
	 */
	public static function normalize( $raw ) {
		$args = wp_parse_args( (array) $raw, self::defaults() );

		$interval = (int) $args['interval'];
		$interval = max( 1500, min( 30000, $interval ? $interval : 5000 ) );

		return array(
			'slider'   => Amr_Slider_CPT::resolve_term( $args['slider'] ),
			'arrows'   => self::to_bool( $args['arrows'] ),
			'dots'     => self::to_bool( $args['dots'] ),
			'autoplay' => self::to_bool( $args['autoplay'] ),
			'pause'    => self::to_bool( $args['pause'] ),
			'interval' => $interval,
			'loop'     => self::to_bool( $args['loop'] ),
			'class'    => sanitize_html_class( (string) $args['class'] ),
		);
	}

	/**
	 * Loose boolean cast for block/shortcode values.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * Render the slider. Returns an empty string when there are no slides.
	 *
	 * @param array $raw Raw arguments.
	 * @return string
	 */
	public static function render( $raw ) {
		$args = self::normalize( $raw );

		$slides = Amr_Slider_CPT::get_slides( $args['slider'] );
		$slides = array_values( array_filter( $slides, array( __CLASS__, 'slide_has_image' ) ) );

		if ( empty( $slides ) ) {
			return '';
		}

		// Assets are registered on wp_enqueue_scripts; this also covers REST previews.
		wp_enqueue_style( 'amr-slider' );
		wp_enqueue_script( 'amr-slider' );

		$count = count( $slides );

		$classes = array( 'amr-slider', 'amr-slider--full' );

		// Start paused (correct icon/label before JS runs) when autoplay is off.
		if ( ! $args['autoplay'] ) {
			$classes[] = 'is-paused';
		}

		if ( $args['class'] ) {
			$classes[] = $args['class'];
		}

		$attrs = array(
			'class'           => implode( ' ', $classes ),
			'data-amr-slider' => '',
			'data-slides'     => (string) $count,
			'data-autoplay'   => $args['autoplay'] ? '1' : '0',
			'data-interval'   => (string) $args['interval'],
			'data-loop'       => $args['loop'] ? '1' : '0',
			'data-arrows'     => $args['arrows'] ? '1' : '0',
			'data-dots'       => $args['dots'] ? '1' : '0',
			'role'            => 'region',
			'aria-roledescription' => 'carousel',
			'aria-label'      => __( 'Image slider', 'amr-slider' ),
		);

		$attr_html = '';
		foreach ( $attrs as $name => $value ) {
			$attr_html .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
		}

		ob_start();
		?>
		<div<?php echo $attr_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above with esc_attr(). ?>>
			<div class="amr-slider__viewport">
				<div class="amr-slider__track">
					<?php foreach ( $slides as $index => $slide ) : ?>
						<?php echo self::render_slide( $slide, $index, $count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( $args['arrows'] && $count > 1 ) : ?>
				<button type="button" class="amr-slider__arrow amr-slider__arrow--prev" data-amr-prev aria-label="<?php esc_attr_e( 'Previous slide', 'amr-slider' ); ?>">
					<?php echo self::chevron( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<button type="button" class="amr-slider__arrow amr-slider__arrow--next" data-amr-next aria-label="<?php esc_attr_e( 'Next slide', 'amr-slider' ); ?>">
					<?php echo self::chevron( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			<?php endif; ?>

			<?php if ( $args['pause'] && $count > 1 ) : ?>
				<button type="button" class="amr-slider__toggle" data-amr-toggle aria-label="<?php echo $args['autoplay'] ? esc_attr__( 'Pause slideshow', 'amr-slider' ) : esc_attr__( 'Play slideshow', 'amr-slider' ); ?>" aria-pressed="<?php echo $args['autoplay'] ? 'false' : 'true'; ?>">
					<span class="amr-slider__toggle-icon amr-slider__toggle-icon--pause" aria-hidden="true"></span>
					<span class="amr-slider__toggle-icon amr-slider__toggle-icon--play" aria-hidden="true"></span>
				</button>
			<?php endif; ?>

			<?php if ( $args['dots'] && $count > 1 ) : ?>
				<div class="amr-slider__dots" role="group" aria-label="<?php esc_attr_e( 'Choose slide', 'amr-slider' ); ?>">
					<?php for ( $i = 0; $i < $count; $i++ ) : ?>
						<button
							type="button"
							class="amr-slider__dot"
							data-amr-dot="<?php echo esc_attr( (string) $i ); ?>"
							aria-label="<?php
								/* translators: %d: slide number. */
								echo esc_attr( sprintf( __( 'Go to slide %d', 'amr-slider' ), $i + 1 ) );
							?>"
							<?php echo 0 === $i ? 'aria-current="true"' : ''; ?>
						></button>
					<?php endfor; ?>
				</div>
			<?php endif; ?>

			<p class="amr-slider__status screen-reader-text" aria-live="polite" data-amr-status></p>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Whether a slide post has a usable desktop image.
	 *
	 * @param WP_Post $slide Slide post.
	 * @return bool
	 */
	public static function slide_has_image( $slide ) {
		if ( ! $slide instanceof WP_Post ) {
			return false;
		}

		$data = Amr_Slider_CPT::get_slide_data( $slide->ID );

		return $data['desktop'] && wp_attachment_is_image( $data['desktop'] );
	}

	/**
	 * Render one slide with responsive desktop/mobile sources.
	 *
	 * @param WP_Post $slide Slide post.
	 * @param int     $index Zero-based index.
	 * @param int     $count Total slides.
	 * @return string
	 */
	private static function render_slide( $slide, $index, $count ) {
		$data = Amr_Slider_CPT::get_slide_data( $slide->ID );

		if ( ! $data['desktop'] || ! wp_attachment_is_image( $data['desktop'] ) ) {
			return '';
		}

		$has_mobile = $data['mobile']
			&& $data['mobile'] !== $data['desktop']
			&& wp_attachment_is_image( $data['mobile'] );

		$img_attr = array(
			'class'    => 'amr-slide__img',
			'alt'      => self::slide_alt( $data['desktop'], $slide ),
			'decoding' => 'async',
			'loading'  => 'lazy',
		);

		if ( $has_mobile ) {
			/*
			 * Mobile-first: the <img> is the mobile (portrait) image and therefore the
			 * default for every device. The desktop image is only fetched when the
			 * viewport matches the desktop/big-landscape media query.
			 */
			$inner = self::picture_source( $data['desktop'], self::desktop_media_query() )
				. self::attachment_img( $data['mobile'], '100vw', $img_attr );
		} else {
			$inner = self::attachment_img( $data['desktop'], '100vw', $img_attr );
		}

		$media = '<picture class="amr-slide__media">' . $inner . '</picture>';

		if ( '' !== $data['link'] ) {
			$media = sprintf(
				'<a class="amr-slide__link" href="%s"%s>%s</a>',
				esc_url( $data['link'] ),
				$data['blank'] ? ' target="_blank" rel="noopener noreferrer"' : '',
				$media
			);
		}

		$label = sprintf(
			/* translators: 1: slide number, 2: total slides. */
			__( '%1$d of %2$d', 'amr-slider' ),
			$index + 1,
			$count
		);

		$slide_class = 'amr-slide';
		if ( '' !== $data['fit'] ) {
			$slide_class .= ' amr-slide--fit-' . $data['fit'];
		}

		return sprintf(
			'<div class="%s" role="group" aria-roledescription="slide" aria-label="%s"%s>%s</div>',
			esc_attr( $slide_class ),
			esc_attr( $label ),
			0 === $index ? '' : ' aria-hidden="true"',
			$media
		);
	}

	/**
	 * Media query that switches a slide from the mobile image to the desktop image.
	 *
	 * Mobile is the default; the desktop image is only served on desktop-sized
	 * landscape viewports. Filterable for theme-specific breakpoints.
	 *
	 * @return string
	 */
	public static function desktop_media_query() {
		return (string) apply_filters( 'amr_slider_desktop_media', '(min-width: 1024px) and (orientation: landscape)' );
	}

	/**
	 * Build a <source> element for an attachment (used as the desktop variant).
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $media         Media query.
	 * @return string
	 */
	private static function picture_source( $attachment_id, $media ) {
		$src = wp_get_attachment_image_src( $attachment_id, 'full' );
		if ( ! $src ) {
			return '';
		}

		$srcset = (string) wp_get_attachment_image_srcset( $attachment_id, 'full' );
		if ( '' === $srcset ) {
			$srcset = $src[0];
		}

		return sprintf(
			'<source media="%1$s" srcset="%2$s" sizes="100vw" width="%3$d" height="%4$d" />',
			esc_attr( $media ),
			esc_attr( $srcset ),
			(int) $src[1],
			(int) $src[2]
		);
	}

	/**
	 * Alt text for a slide: attachment alt -> slide title -> attachment title.
	 *
	 * @param int     $attachment_id Attachment ID.
	 * @param WP_Post $slide         Slide post.
	 * @return string
	 */
	private static function slide_alt( $attachment_id, $slide ) {
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

		if ( '' === $alt && $slide instanceof WP_Post && '' !== $slide->post_title ) {
			$alt = $slide->post_title;
		}

		if ( '' === $alt ) {
			$alt = trim( (string) get_the_title( $attachment_id ) );
		}

		return $alt;
	}

	/**
	 * Build an <img> tag with srcset/sizes and dimensions.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $sizes         Sizes attribute.
	 * @param array  $attr          Extra attributes.
	 * @return string
	 */
	private static function attachment_img( $attachment_id, $sizes, $attr ) {
		$src = wp_get_attachment_image_src( $attachment_id, 'full' );
		if ( ! $src ) {
			return '';
		}

		$srcset = (string) wp_get_attachment_image_srcset( $attachment_id, 'full' );

		$attr['src']    = $src[0];
		$attr['width']  = (string) $src[1];
		$attr['height'] = (string) $src[2];
		if ( $srcset ) {
			$attr['srcset'] = $srcset;
			$attr['sizes']  = $sizes;
		}

		$html = '<img';
		foreach ( $attr as $name => $value ) {
			$html .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
		}

		return $html . ' />';
	}

	/**
	 * Inline chevron SVG.
	 *
	 * @param string $direction left|right.
	 * @return string
	 */
	private static function chevron( $direction ) {
		$path = 'left' === $direction ? 'M15 18l-6-6 6-6' : 'M9 6l6 6-6 6';

		return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>';
	}
}
