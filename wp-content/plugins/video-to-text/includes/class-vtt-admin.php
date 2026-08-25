<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VTT_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Video to Text', 'video-to-text' ),
			__( 'Video to Text', 'video-to-text' ),
			'manage_options',
			'video-to-text',
			array( __CLASS__, 'render' ),
			'dashicons-format-video',
			58
		);
	}

	public static function register() {
		register_setting(
			'vtt_settings',
			'vtt_defaults',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(
					'model'    => VTT_Jobs::DEFAULT_MODEL,
					'language' => VTT_Jobs::DEFAULT_LANGUAGE,
				),
			)
		);
	}

	public static function sanitize( $input ) {
		$models     = VTT_Jobs::models();
		$languages  = VTT_Jobs::languages();
		$model      = isset( $input['model'] ) ? sanitize_text_field( $input['model'] ) : VTT_Jobs::DEFAULT_MODEL;
		$language   = isset( $input['language'] ) ? sanitize_text_field( $input['language'] ) : VTT_Jobs::DEFAULT_LANGUAGE;

		return array(
			'model'    => isset( $models[ $model ] ) ? $model : VTT_Jobs::DEFAULT_MODEL,
			'language' => array_key_exists( $language, $languages ) ? $language : VTT_Jobs::DEFAULT_LANGUAGE,
		);
	}

	public static function render() {
		$defaults = VTT_Jobs::defaults();
		$worker   = VTT_Jobs::worker_status();
		$page_id  = (int) get_option( 'vtt_page_id' );
		$page_url = $page_id ? get_permalink( $page_id ) : home_url( '/video-to-text/' );
		$script   = VTT_DIR . 'worker/start-worker.sh';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Video to Text', 'video-to-text' ); ?></h1>
			<p><?php esc_html_e( 'Local OpenAI Whisper transcription. No paid APIs.', 'video-to-text' ); ?></p>

			<div class="notice <?php echo $worker['running'] ? 'notice-success' : 'notice-warning'; ?>">
				<p><strong><?php echo $worker['running'] ? esc_html__( 'Worker online', 'video-to-text' ) : esc_html__( 'Worker offline', 'video-to-text' ); ?></strong> — <?php echo esc_html( $worker['message'] ); ?></p>
			</div>

			<h2><?php esc_html_e( 'Start the local worker (once, on this Mac)', 'video-to-text' ); ?></h2>
			<p><?php esc_html_e( 'WordPress in Local cannot run Whisper inside PHP. Run this in Terminal and leave it open while converting videos:', 'video-to-text' ); ?></p>
			<p><code><?php echo esc_html( $script ); ?></code></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $page_url ); ?>"><?php esc_html_e( 'Open converter page', 'video-to-text' ); ?></a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'vtt_settings' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="vtt_model"><?php esc_html_e( 'Default model', 'video-to-text' ); ?></label></th>
						<td>
							<select name="vtt_defaults[model]" id="vtt_model">
								<?php foreach ( VTT_Jobs::models() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $defaults['model'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="vtt_language"><?php esc_html_e( 'Default language', 'video-to-text' ); ?></label></th>
						<td>
							<select name="vtt_defaults[language]" id="vtt_language">
								<?php foreach ( VTT_Jobs::languages() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $defaults['language'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
