<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VTT_Plugin {

	public static function init() {
		VTT_Ajax::init();
		VTT_Admin::init();
		VTT_Frontend::init();
		add_action( 'template_redirect', array( __CLASS__, 'render_home' ), 0 );
	}

	public static function render_home() {
		if ( is_admin() || wp_doing_ajax() || is_feed() ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		if ( ! is_front_page() ) {
			return;
		}

		status_header( 200 );
		include VTT_DIR . 'templates/converter.php';
		exit;
	}

	public static function activate() {
		VTT_Jobs::queue_dir();

		$page_id = (int) get_option( 'vtt_page_id' );
		$page    = $page_id ? get_post( $page_id ) : null;

		if ( ! $page || 'trash' === $page->post_status ) {
			$page_id = wp_insert_post(
				array(
					'post_title'   => 'વિડિયો થી ટેક્સ્ટ',
					'post_name'    => 'video-to-text',
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '<!-- wp:shortcode -->[video_to_text]<!-- /wp:shortcode -->',
				)
			);
			if ( $page_id && ! is_wp_error( $page_id ) ) {
				update_option( 'vtt_page_id', (int) $page_id );
			}
		}

		if ( ! get_option( 'vtt_defaults' ) ) {
			update_option(
				'vtt_defaults',
				array(
					'model'    => VTT_Jobs::DEFAULT_MODEL,
					'language' => VTT_Jobs::DEFAULT_LANGUAGE,
				)
			);
		}

		flush_rewrite_rules();
	}
}
