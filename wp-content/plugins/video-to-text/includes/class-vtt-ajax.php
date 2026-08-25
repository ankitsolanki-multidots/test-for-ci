<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VTT_Ajax {

	public static function init() {
		add_action( 'wp_ajax_vtt_upload', array( __CLASS__, 'upload' ) );
		add_action( 'wp_ajax_nopriv_vtt_upload', array( __CLASS__, 'upload' ) );
		add_action( 'wp_ajax_vtt_status', array( __CLASS__, 'status' ) );
		add_action( 'wp_ajax_nopriv_vtt_status', array( __CLASS__, 'status' ) );
		add_action( 'wp_ajax_vtt_worker', array( __CLASS__, 'worker' ) );
		add_action( 'wp_ajax_nopriv_vtt_worker', array( __CLASS__, 'worker' ) );
	}

	private static function verify() {
		check_ajax_referer( 'vtt_public', 'nonce' );
	}

	public static function worker() {
		self::verify();
		wp_send_json_success( VTT_Jobs::worker_status() );
	}

	public static function upload() {
		self::verify();

		if ( empty( $_FILES['video'] ) || ! is_array( $_FILES['video'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No video was uploaded.', 'video-to-text' ) ), 400 );
		}

		$file = $_FILES['video'];
		if ( ! empty( $file['error'] ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Upload failed. Try a smaller file or a different format.', 'video-to-text' ),
				),
				400
			);
		}

		$model    = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : VTT_Jobs::DEFAULT_MODEL;
		$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : VTT_Jobs::DEFAULT_LANGUAGE;

		$job = VTT_Jobs::create( $file, $model, $language );
		if ( is_wp_error( $job ) ) {
			wp_send_json_error( array( 'message' => $job->get_error_message() ), 400 );
		}

		$worker = VTT_Jobs::worker_status();
		wp_send_json_success(
			array(
				'job'    => self::public_job( $job ),
				'worker' => $worker,
			)
		);
	}

	public static function status() {
		self::verify();

		$job_id = isset( $_GET['job_id'] ) ? sanitize_text_field( wp_unslash( $_GET['job_id'] ) ) : '';
		$job    = VTT_Jobs::read( $job_id );

		if ( ! $job ) {
			wp_send_json_error( array( 'message' => __( 'Job not found.', 'video-to-text' ) ), 404 );
		}

		wp_send_json_success(
			array(
				'job'    => self::public_job( $job ),
				'worker' => VTT_Jobs::worker_status(),
			)
		);
	}

	private static function public_job( array $job ) {
		return array(
			'id'            => $job['id'],
			'status'        => $job['status'],
			'model'         => $job['model'],
			'language'      => $job['language'],
			'original_name' => $job['original_name'],
			'message'       => $job['message'] ?? '',
			'progress'      => isset( $job['progress'] ) ? (int) $job['progress'] : 0,
			'text'          => $job['text'] ?? '',
			'segments'      => $job['segments'] ?? array(),
			'error'         => $job['error'] ?? '',
			'created_at'    => $job['created_at'] ?? '',
		);
	}
}
