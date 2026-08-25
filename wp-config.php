<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'local' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          'Tb{+1fW:0t=6 o6ZJ![GNq_iI^vUv84o1IUhCEm1el-d5oA![(1I:wz+!9/}|GZr' );
define( 'SECURE_AUTH_KEY',   'V-?;CKPul2*8TPh$?!j1NsKM,7rWL:^4;.AdER2%1pOXj(j ZWH-eoU%VgR:fY12' );
define( 'LOGGED_IN_KEY',     '_A#._ 5G-fc2JWhZ=a0v$6U4I5r7[9kBa;ol2QYY>`RH.Lt{|$>jwahB8;!1,Nq_' );
define( 'NONCE_KEY',         'QJRWY_!b*1A<3;gIw?h 9t)Cr9vd9JCN?|SqIUIuY`q!1srJOrh4<s=xY7K_)j!e' );
define( 'AUTH_SALT',         '0v2OGm~<ZW0}YTlUiPfQ2je)=Nx+}@p8r>J-l9WHKf{$-3FI}BQ>[,>yVhH0RH@=' );
define( 'SECURE_AUTH_SALT',  '.9/2@CD|LWZ&+*w5r[yp%sff{*Md;6/#F1v@dyEK33UYhZOo|+YuY:]:Z,TES?5u' );
define( 'LOGGED_IN_SALT',    'TK=M/o>bHo&BqF;({Bb]}91X^smWgM[#ko^=A{Qd<}r Yo+<NpF:%h@p9Ums$7Nh' );
define( 'NONCE_SALT',        'aHuMAsw%&sxC}HF}g372+-@EiK=E7[{*XLgBb>M(te!2y5AWEJh$_MIaA8J[!/d0' );
define( 'WP_CACHE_KEY_SALT', 'oZP_haD@nx/hHmQo)hbo;1IiCoOY?p#D8i)XY<Y4J 5h;8K>ib/4S+YbkUXMM_d ' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
