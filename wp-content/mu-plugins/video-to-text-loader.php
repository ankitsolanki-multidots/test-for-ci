<?php
/**
 * Plugin Name: Video to Text Loader
 * Description: Loads the local Whisper converter without requiring plugin activation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$vtt_plugin = WP_CONTENT_DIR . '/plugins/video-to-text/video-to-text.php';
if ( file_exists( $vtt_plugin ) ) {
	require_once $vtt_plugin;
}
