<?php
/**
 * Custom post type ("Slides") and taxonomy ("Sliders") registration + data access.
 *
 * @package Amr_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the slide storage model.
 *
 * A "slide" is a post of type `amr_slide` holding two attachment IDs (desktop +
 * mobile images) and an optional link. Slides belong to one or more groups
 * (taxonomy `amr_slider`) which is what a block/shortcode renders.
 */
final class Amr_Slider_CPT {

	const POST_TYPE = 'amr_slide';
	const TAXONOMY  = 'amr_slider';

	const META_DESKTOP  = '_amr_slide_desktop';
	const META_MOBILE   = '_amr_slide_mobile';
	const META_FIT      = '_amr_slide_fit';
	const META_LINK     = '_amr_slide_link';
	const META_NEW_TAB  = '_amr_slide_link_blank';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	/**
	 * Register the CPT and taxonomy.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Slides', 'amr-slider' ),
					'singular_name'      => __( 'Slide', 'amr-slider' ),
					'add_new'            => __( 'Add Slide', 'amr-slider' ),
					'add_new_item'       => __( 'Add New Slide', 'amr-slider' ),
					'edit_item'          => __( 'Edit Slide', 'amr-slider' ),
					'new_item'           => __( 'New Slide', 'amr-slider' ),
					'view_item'          => __( 'View Slide', 'amr-slider' ),
					'search_items'       => __( 'Search Slides', 'amr-slider' ),
					'not_found'          => __( 'No slides found.', 'amr-slider' ),
					'not_found_in_trash' => __( 'No slides found in Trash.', 'amr-slider' ),
					'all_items'          => __( 'All Slides', 'amr-slider' ),
					'menu_name'          => __( 'Slider', 'amr-slider' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-images-alt2',
				'menu_position'       => 26,
				'supports'            => array( 'title', 'page-attributes' ),
				'taxonomies'          => array( self::TAXONOMY ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'delete_with_user'    => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'query_var'           => false,
			)
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'              => __( 'Sliders', 'amr-slider' ),
					'singular_name'     => __( 'Slider', 'amr-slider' ),
					'search_items'      => __( 'Search Sliders', 'amr-slider' ),
					'all_items'         => __( 'All Sliders', 'amr-slider' ),
					'edit_item'         => __( 'Edit Slider', 'amr-slider' ),
					'update_item'       => __( 'Update Slider', 'amr-slider' ),
					'add_new_item'      => __( 'Add New Slider', 'amr-slider' ),
					'new_item_name'     => __( 'New Slider Name', 'amr-slider' ),
					'menu_name'         => __( 'Sliders', 'amr-slider' ),
					'back_to_items'     => __( '&larr; Back to Sliders', 'amr-slider' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rest_base'         => 'amr-sliders',
				'hierarchical'      => false,
				'rewrite'           => false,
			)
		);
	}

	/**
	 * Get an ordered list of slides for a slider group.
	 *
	 * @param int $term_id Slider term ID. 0 = every slide.
	 * @return WP_Post[] Ordered slide posts.
	 */
	public static function get_slides( $term_id = 0 ) {
		$args = array(
			'post_type'              => self::POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
			'update_post_meta_cache' => true,
		);

		if ( $term_id ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'term_id',
					'terms'    => (int) $term_id,
				),
			);
		}

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Resolve a slider identifier (term ID or slug) to a term ID.
	 *
	 * @param int|string $identifier Term ID or slug.
	 * @return int Term ID, or 0 when not found.
	 */
	public static function resolve_term( $identifier ) {
		$identifier = is_string( $identifier ) ? trim( $identifier ) : $identifier;

		if ( empty( $identifier ) ) {
			return 0;
		}

		if ( is_numeric( $identifier ) ) {
			$term = get_term( (int) $identifier, self::TAXONOMY );
		} else {
			$term = get_term_by( 'slug', sanitize_title( $identifier ), self::TAXONOMY );
		}

		return ( $term instanceof WP_Term ) ? (int) $term->term_id : 0;
	}

	/**
	 * Read the image + link data for a slide.
	 *
	 * @param int $post_id Slide post ID.
	 * @return array{desktop:int,mobile:int,fit:string,link:string,blank:bool}
	 */
	public static function get_slide_data( $post_id ) {
		$desktop = (int) get_post_meta( $post_id, self::META_DESKTOP, true );
		$mobile  = (int) get_post_meta( $post_id, self::META_MOBILE, true );
		$fit     = (string) get_post_meta( $post_id, self::META_FIT, true );

		return array(
			'desktop' => $desktop,
			'mobile'  => $mobile ? $mobile : $desktop,
			'fit'     => in_array( $fit, array( 'cover', 'contain' ), true ) ? $fit : '',
			'link'    => (string) get_post_meta( $post_id, self::META_LINK, true ),
			'blank'   => (bool) get_post_meta( $post_id, self::META_NEW_TAB, true ),
		);
	}
}
