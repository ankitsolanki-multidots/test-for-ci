<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'vtt-standalone' ); ?>>
	<main class="vtt-shell">
		<?php echo do_shortcode( '[video_to_text]' ); ?>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
