<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VTT_Frontend {

	public static function init() {
		add_shortcode( 'video_to_text', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'upload_mimes', array( __CLASS__, 'mimes' ) );
		add_filter( 'upload_size_limit', array( __CLASS__, 'size_limit' ) );
	}

	public static function mimes( $mimes ) {
		return array_merge( $mimes, VTT_Jobs::allowed_mimes() );
	}

	public static function size_limit( $size ) {
		return max( $size, 300 * MB_IN_BYTES );
	}

	public static function assets() {
		$load = is_front_page();

		if ( is_singular() ) {
			global $post;
			if ( $post && has_shortcode( $post->post_content, 'video_to_text' ) ) {
				$load = true;
			}
		}

		if ( ! $load ) {
			return;
		}

		wp_enqueue_style( 'vtt-frontend', VTT_URL . 'assets/css/frontend.css', array(), VTT_VERSION );
		wp_enqueue_script( 'vtt-frontend', VTT_URL . 'assets/js/frontend.js', array(), VTT_VERSION, true );

		$defaults = VTT_Jobs::defaults();

		wp_localize_script(
			'vtt-frontend',
			'vttApp',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'vtt_public' ),
				'defaults' => $defaults,
				'i18n'     => array(
					'drop'       => __( 'Drop a video here, or click to choose', 'video-to-text' ),
					'uploading'  => __( 'Uploading video…', 'video-to-text' ),
					'queued'     => __( 'Queued for Whisper…', 'video-to-text' ),
					'processing' => __( 'Transcribing with Whisper…', 'video-to-text' ),
					'done'       => __( 'Transcription ready', 'video-to-text' ),
					'error'      => __( 'Something went wrong', 'video-to-text' ),
					'copy'       => __( 'Copy text', 'video-to-text' ),
					'copied'     => __( 'Copied', 'video-to-text' ),
					'workerOff'  => __( 'Start the local Whisper worker first (see Video to Text in WP Admin).', 'video-to-text' ),
				),
			)
		);
	}

	public static function shortcode() {
		$defaults = VTT_Jobs::defaults();
		$worker   = VTT_Jobs::worker_status();

		ob_start();
		?>
		<div class="vtt-app" data-worker="<?php echo $worker['running'] ? 'on' : 'off'; ?>">
			<header class="vtt-hero">
				<p class="vtt-kicker">OpenAI Whisper · local</p>
				<h2>વિડિયો થી ટેક્સ્ટ</h2>
				<p class="vtt-lead">Upload a video. Audio is transcribed on this computer with OpenAI Whisper. Gujarati is the default language. Nothing is sent to a paid API.</p>
			</header>

			<div class="vtt-worker <?php echo $worker['running'] ? 'is-on' : 'is-off'; ?>" data-role="worker">
				<?php echo $worker['running'] ? esc_html( $worker['message'] ) : esc_html__( 'Worker is offline. Open WP Admin → Video to Text and start the local worker, then come back here.', 'video-to-text' ); ?>
			</div>

			<form class="vtt-form" data-role="form">
				<label class="vtt-drop" data-role="drop">
					<input type="file" name="video" accept="video/*,.mp4,.mov,.webm,.mkv,.avi,.m4v" required data-role="file">
					<span class="vtt-drop-icon" aria-hidden="true">▶</span>
					<strong data-role="filename"><?php esc_html_e( 'Drop a video here, or click to choose', 'video-to-text' ); ?></strong>
					<em>MP4, MOV, WebM, MKV · up to 300 MB</em>
				</label>

				<div class="vtt-controls">
					<label>
						<span><?php esc_html_e( 'Language', 'video-to-text' ); ?></span>
						<select name="language" data-role="language">
							<?php foreach ( VTT_Jobs::languages() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $defaults['language'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Whisper model', 'video-to-text' ); ?></span>
						<select name="model" data-role="model">
							<?php foreach ( VTT_Jobs::models() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $defaults['model'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>

				<button type="submit" class="vtt-submit" data-role="submit"><?php esc_html_e( 'Convert to text', 'video-to-text' ); ?></button>
			</form>

			<div class="vtt-progress" data-role="progress" hidden>
				<div class="vtt-bar"><span data-role="bar"></span></div>
				<p data-role="status-text"></p>
			</div>

			<section class="vtt-result" data-role="result" hidden>
				<div class="vtt-result-head">
					<h3><?php esc_html_e( 'Transcript', 'video-to-text' ); ?></h3>
					<div class="vtt-actions">
						<button type="button" class="vtt-ghost" data-role="copy"><?php esc_html_e( 'Copy text', 'video-to-text' ); ?></button>
						<button type="button" class="vtt-ghost" data-role="download"><?php esc_html_e( 'Download .txt', 'video-to-text' ); ?></button>
					</div>
				</div>
				<div class="vtt-text" data-role="text" lang="gu"></div>
				<details class="vtt-segments">
					<summary><?php esc_html_e( 'Timed segments', 'video-to-text' ); ?></summary>
					<ol data-role="segments"></ol>
				</details>
			</section>
		</div>
		<?php
		return ob_get_clean();
	}
}
