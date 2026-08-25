<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VTT_Jobs {

	const DEFAULT_MODEL    = 'large-v3-turbo';
	const DEFAULT_LANGUAGE = 'gu';

	public static function defaults() {
		$saved = get_option( 'vtt_defaults', array() );

		return array(
			'model'    => isset( $saved['model'] ) ? $saved['model'] : self::DEFAULT_MODEL,
			'language' => isset( $saved['language'] ) ? $saved['language'] : self::DEFAULT_LANGUAGE,
		);
	}

	public static function models() {
		return array(
			'tiny'           => __( 'Tiny — fastest, English-ish only', 'video-to-text' ),
			'base'           => __( 'Base — fast, weak on Gujarati', 'video-to-text' ),
			'small'          => __( 'Small — fair, weak on Gujarati', 'video-to-text' ),
			'medium'         => __( 'Medium — usable for Gujarati', 'video-to-text' ),
			'large-v3'       => __( 'Large v3 — best for Gujarati, slowest', 'video-to-text' ),
			'large-v3-turbo' => __( 'Turbo — near-large quality, much faster', 'video-to-text' ),
		);
	}

	public static function languages() {
		return array(
			'gu' => __( 'Gujarati (ગુજરાતી)', 'video-to-text' ),
			'hi' => __( 'Hindi (हिन्दी)', 'video-to-text' ),
			'en' => __( 'English', 'video-to-text' ),
			''   => __( 'Auto detect', 'video-to-text' ),
		);
	}

	public static function allowed_mimes() {
		return array(
			'mp4'  => 'video/mp4',
			'm4v'  => 'video/x-m4v',
			'mov'  => 'video/quicktime',
			'webm' => 'video/webm',
			'mkv'  => 'video/x-matroska',
			'avi'  => 'video/x-msvideo',
			'mpeg' => 'video/mpeg',
			'mpg'  => 'video/mpeg',
			'3gp'  => 'video/3gpp',
		);
	}

	public static function queue_dir() {
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'vtt-jobs';

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		}

		return $dir;
	}

	public static function job_dir( $job_id ) {
		return trailingslashit( self::queue_dir() ) . $job_id;
	}

	public static function create( $file, $model, $language ) {
		$models = self::models();
		if ( ! isset( $models[ $model ] ) ) {
			$model = self::DEFAULT_MODEL;
		}

		$languages = self::languages();
		if ( ! array_key_exists( $language, $languages ) ) {
			$language = self::DEFAULT_LANGUAGE;
		}

		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		$mimes = self::allowed_mimes();
		if ( ! isset( $mimes[ $ext ] ) ) {
			return new WP_Error( 'vtt_type', __( 'Please upload a video file (MP4, MOV, WebM, MKV, AVI).', 'video-to-text' ) );
		}

		$job_id = wp_generate_uuid4();
		$dir    = self::job_dir( $job_id );
		wp_mkdir_p( $dir );

		$target = $dir . '/source.' . $ext;
		if ( ! move_uploaded_file( $file['tmp_name'], $target ) ) {
			return new WP_Error( 'vtt_move', __( 'Could not save the uploaded video.', 'video-to-text' ) );
		}

		$job = array(
			'id'            => $job_id,
			'status'        => 'queued',
			'model'         => $model,
			'language'      => $language,
			'original_name' => sanitize_file_name( $file['name'] ),
			'source'        => basename( $target ),
			'created_at'    => gmdate( 'c' ),
			'message'       => __( 'Waiting for the local Whisper worker…', 'video-to-text' ),
			'text'          => '',
			'segments'      => array(),
			'error'         => '',
		);

		self::write( $job_id, $job );

		return $job;
	}

	public static function read( $job_id ) {
		$job_id = sanitize_file_name( $job_id );
		$path   = self::job_dir( $job_id ) . '/job.json';

		if ( ! file_exists( $path ) ) {
			return null;
		}

		clearstatcache( true, $path );
		$raw = file_get_contents( $path );
		$data = json_decode( $raw, true );

		return is_array( $data ) ? $data : null;
	}

	public static function write( $job_id, array $job ) {
		$dir  = self::job_dir( $job_id );
		$path = $dir . '/job.json';
		$tmp  = $dir . '/job.json.tmp';
		file_put_contents( $tmp, wp_json_encode( $job, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) );
		rename( $tmp, $path );
	}

	public static function worker_status() {
		$path = self::queue_dir() . '/worker-heartbeat.json';
		if ( ! file_exists( $path ) ) {
			return array(
				'running' => false,
				'message' => __( 'Worker is not running. Start it from the plugin folder on this Mac.', 'video-to-text' ),
			);
		}

		clearstatcache( true, $path );
		$data = json_decode( file_get_contents( $path ), true );
		$age  = time() - filemtime( $path );

		if ( $age > 45 ) {
			return array(
				'running' => false,
				'message' => __( 'Worker heartbeat is stale. Restart the Whisper worker.', 'video-to-text' ),
				'age'     => $age,
			);
		}

		$busy = is_array( $data ) && isset( $data['status'] ) && 'processing' === $data['status'];

		return array(
			'running' => true,
			'message' => $busy
				? __( 'Local Whisper worker is busy transcribing.', 'video-to-text' )
				: __( 'Local Whisper worker is running.', 'video-to-text' ),
			'device'  => is_array( $data ) && isset( $data['device'] ) ? $data['device'] : '',
			'age'     => $age,
		);
	}
}
