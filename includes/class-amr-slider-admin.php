<?php
/**
 * Admin UI: slide metabox (desktop + mobile images, optional link).
 *
 * @package Amr_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin side hooks.
 */
final class Amr_Slider_Admin {

	const NONCE_ACTION = 'amr_slider_save_slide';
	const NONCE_NAME   = 'amr_slider_nonce';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Amr_Slider_CPT::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . Amr_Slider_CPT::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'manage_' . Amr_Slider_CPT::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Amr_Slider_CPT::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
	}

	/**
	 * Register the slide metabox.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'amr-slider-slide-images',
			__( 'Slide images', 'amr-slider' ),
			array( __CLASS__, 'render_meta_box' ),
			Amr_Slider_CPT::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Enqueue admin assets on the slide editor screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || Amr_Slider_CPT::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();

		$css = AMR_SLIDER_DIR . 'assets/css/amr-slider-admin.css';
		$js  = AMR_SLIDER_DIR . 'assets/js/amr-slider-admin.js';

		wp_enqueue_style(
			'amr-slider-admin',
			AMR_SLIDER_URL . 'assets/css/amr-slider-admin.css',
			array(),
			file_exists( $css ) ? (string) filemtime( $css ) : AMR_SLIDER_VERSION
		);

		wp_enqueue_script(
			'amr-slider-admin',
			AMR_SLIDER_URL . 'assets/js/amr-slider-admin.js',
			array( 'jquery' ),
			file_exists( $js ) ? (string) filemtime( $js ) : AMR_SLIDER_VERSION,
			true
		);

		wp_localize_script(
			'amr-slider-admin',
			'amrSliderAdmin',
			array(
				'title'  => __( 'Select slide image', 'amr-slider' ),
				'button' => __( 'Use this image', 'amr-slider' ),
			)
		);
	}

	/**
	 * Render the metabox.
	 *
	 * @param WP_Post $post Current slide.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$data = Amr_Slider_CPT::get_slide_data( $post->ID );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="amr-slider-metabox">
			<p class="amr-slider-metabox__intro">
				<?php esc_html_e( 'Each slide shows one image on desktop and, optionally, a different (cropped) image on mobile.', 'amr-slider' ); ?>
			</p>

			<div class="amr-slider-fields">
				<?php
				self::render_image_field(
					array(
						'name'  => Amr_Slider_CPT::META_DESKTOP,
						'id'    => $data['desktop'],
						'label' => __( 'Desktop image', 'amr-slider' ),
						'hint'  => __( 'Recommended: wide banner, e.g. 1920×720.', 'amr-slider' ),
						'required' => true,
					)
				);

				self::render_image_field(
					array(
						'name'  => Amr_Slider_CPT::META_MOBILE,
						'id'    => $data['mobile'],
						'label' => __( 'Mobile image (optional)', 'amr-slider' ),
						'hint'  => __( 'Shown on screens up to 767px. Falls back to the desktop image.', 'amr-slider' ),
						'required' => false,
					)
				);
				?>
			</div>

			<div class="amr-slider-link-row">
				<p class="amr-slider-field">
					<label for="amr-slide-fit"><strong><?php esc_html_e( 'Image fit', 'amr-slider' ); ?></strong></label>
					<select id="amr-slide-fit" name="<?php echo esc_attr( Amr_Slider_CPT::META_FIT ); ?>" class="widefat">
						<option value="" <?php selected( $data['fit'], '' ); ?>><?php esc_html_e( 'Default (cover)', 'amr-slider' ); ?></option>
						<option value="cover" <?php selected( $data['fit'], 'cover' ); ?>><?php esc_html_e( 'Cover — crop to fill the slide', 'amr-slider' ); ?></option>
						<option value="contain" <?php selected( $data['fit'], 'contain' ); ?>><?php esc_html_e( 'Contain — show the whole image', 'amr-slider' ); ?></option>
					</select>
					<span class="description"><?php esc_html_e( 'Cover crops the image to the slider height. Contain shows the whole image and pads the empty area.', 'amr-slider' ); ?></span>
				</p>

				<p class="amr-slider-field">
					<label for="amr-slide-link"><strong><?php esc_html_e( 'Link (optional)', 'amr-slider' ); ?></strong></label>
					<input type="url" class="widefat" id="amr-slide-link" name="<?php echo esc_attr( Amr_Slider_CPT::META_LINK ); ?>" value="<?php echo esc_attr( $data['link'] ); ?>" placeholder="https://" />
				</p>
				<p class="amr-slider-field amr-slider-field--checkbox">
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Amr_Slider_CPT::META_NEW_TAB ); ?>" value="1" <?php checked( $data['blank'] ); ?> />
						<?php esc_html_e( 'Open link in a new tab', 'amr-slider' ); ?>
					</label>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a single image picker field.
	 *
	 * @param array $args Field args: name, id, label, hint, required.
	 * @return void
	 */
	private static function render_image_field( $args ) {
		$id       = (int) $args['id'];
		$has      = $id && wp_attachment_is_image( $id );
		$preview  = $has ? wp_get_attachment_image( $id, 'medium', false, array( 'alt' => '' ) ) : '';
		$filename = $has ? wp_basename( (string) get_attached_file( $id ) ) : '';
		?>
		<div class="amr-slider-image-field<?php echo $has ? ' has-image' : ''; ?>">
			<span class="amr-slider-image-field__label">
				<strong><?php echo esc_html( $args['label'] ); ?></strong>
				<?php if ( ! empty( $args['required'] ) ) : ?>
					<span class="amr-slider-required">*</span>
				<?php endif; ?>
			</span>

			<div class="amr-slider-image-field__preview" data-amr-preview>
				<?php
				// Safe: generated by wp_get_attachment_image().
				echo $preview ? wp_kses_post( $preview ) : '<span class="amr-slider-image-field__empty">' . esc_html__( 'No image selected', 'amr-slider' ) . '</span>';
				?>
			</div>

			<p class="amr-slider-image-field__file" data-amr-filename><?php echo esc_html( $filename ); ?></p>

			<input type="hidden" class="amr-slider-image-id" name="<?php echo esc_attr( $args['name'] ); ?>" value="<?php echo $id ? esc_attr( (string) $id ) : ''; ?>" data-amr-input />

			<p class="amr-slider-image-field__actions">
				<button type="button" class="button amr-slider-select" data-amr-select><?php esc_html_e( 'Select image', 'amr-slider' ); ?></button>
				<button type="button" class="button-link button-link-delete amr-slider-remove" data-amr-remove <?php echo $has ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove', 'amr-slider' ); ?></button>
			</p>

			<?php if ( ! empty( $args['hint'] ) ) : ?>
				<p class="description"><?php echo esc_html( $args['hint'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Persist slide meta.
	 *
	 * @param int     $post_id Slide ID.
	 * @param WP_Post $post    Slide object.
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$desktop = isset( $_POST[ Amr_Slider_CPT::META_DESKTOP ] ) ? absint( $_POST[ Amr_Slider_CPT::META_DESKTOP ] ) : 0;
		$mobile  = isset( $_POST[ Amr_Slider_CPT::META_MOBILE ] ) ? absint( $_POST[ Amr_Slider_CPT::META_MOBILE ] ) : 0;
		$fit     = isset( $_POST[ Amr_Slider_CPT::META_FIT ] ) ? sanitize_key( wp_unslash( $_POST[ Amr_Slider_CPT::META_FIT ] ) ) : '';
		$link    = isset( $_POST[ Amr_Slider_CPT::META_LINK ] ) ? esc_url_raw( wp_unslash( $_POST[ Amr_Slider_CPT::META_LINK ] ) ) : '';
		$blank   = ! empty( $_POST[ Amr_Slider_CPT::META_NEW_TAB ] );

		// Only store IDs that are real images.
		$desktop = ( $desktop && wp_attachment_is_image( $desktop ) ) ? $desktop : 0;
		$mobile  = ( $mobile && wp_attachment_is_image( $mobile ) ) ? $mobile : 0;
		$fit     = in_array( $fit, array( 'cover', 'contain' ), true ) ? $fit : '';

		if ( $desktop ) {
			update_post_meta( $post_id, Amr_Slider_CPT::META_DESKTOP, $desktop );
		} else {
			delete_post_meta( $post_id, Amr_Slider_CPT::META_DESKTOP );
		}

		if ( $mobile ) {
			update_post_meta( $post_id, Amr_Slider_CPT::META_MOBILE, $mobile );
		} else {
			delete_post_meta( $post_id, Amr_Slider_CPT::META_MOBILE );
		}

		if ( $fit ) {
			update_post_meta( $post_id, Amr_Slider_CPT::META_FIT, $fit );
		} else {
			delete_post_meta( $post_id, Amr_Slider_CPT::META_FIT );
		}

		if ( $link ) {
			update_post_meta( $post_id, Amr_Slider_CPT::META_LINK, $link );
		} else {
			delete_post_meta( $post_id, Amr_Slider_CPT::META_LINK );
		}

		if ( $blank ) {
			update_post_meta( $post_id, Amr_Slider_CPT::META_NEW_TAB, 1 );
		} else {
			delete_post_meta( $post_id, Amr_Slider_CPT::META_NEW_TAB );
		}
	}

	/**
	 * Add thumbnail columns to the slides list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['amr_desktop'] = __( 'Desktop', 'amr-slider' );
				$new['amr_mobile']  = __( 'Mobile', 'amr-slider' );
			}
		}

		return $new;
	}

	/**
	 * Render thumbnail columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Slide ID.
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'amr_desktop' !== $column && 'amr_mobile' !== $column ) {
			return;
		}

		$data = Amr_Slider_CPT::get_slide_data( $post_id );
		$id   = 'amr_mobile' === $column ? (int) get_post_meta( $post_id, Amr_Slider_CPT::META_MOBILE, true ) : $data['desktop'];

		if ( $id && wp_attachment_is_image( $id ) ) {
			echo wp_get_attachment_image( $id, array( 80, 60 ), false, array( 'style' => 'max-width:80px;height:auto;border-radius:3px;' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo '<span aria-hidden="true">&mdash;</span>';
		}
	}
}
