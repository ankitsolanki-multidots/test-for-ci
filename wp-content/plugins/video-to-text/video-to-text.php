<?php
/**
 * Plugin Name: Video to Text
 * Description: Upload a video and transcribe it locally with OpenAI Whisper. Default language is Gujarati.
 * Version: 1.0.0
 * Author: Local
 * Text Domain: video-to-text
 * Requires at least: 6.4
 * Requires PHP: 8.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'VTT_FILE' ) ) {
	return;
}

define( 'VTT_VERSION', '1.1.0' );
define( 'VTT_FILE', __FILE__ );
define( 'VTT_DIR', plugin_dir_path( __FILE__ ) );
define( 'VTT_URL', plugin_dir_url( __FILE__ ) );

require_once VTT_DIR . 'includes/class-vtt-jobs.php';
require_once VTT_DIR . 'includes/class-vtt-ajax.php';
require_once VTT_DIR . 'includes/class-vtt-admin.php';
require_once VTT_DIR . 'includes/class-vtt-frontend.php';
require_once VTT_DIR . 'includes/class-vtt-plugin.php';

register_activation_hook( __FILE__, array( 'VTT_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'VTT_Plugin', 'init' ) );
