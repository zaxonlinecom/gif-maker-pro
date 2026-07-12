<?php
/**
 * Plugin Name: Gif Maker Pro
 * Plugin URI: https://zaxonline.com/products/gif-maker-pro
 * Description: Create animated GIFs from uploaded images with per-frame timing.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: ZaxOnline
 * Author URI: https://zaxonline.com
 * Text Domain: gif-maker-pro
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package GifMakerPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

define( 'GMPRO_VERSION', '1.0.0' );
define( 'GMPRO_FILE', __FILE__ );
define( 'GMPRO_BASENAME', plugin_basename( __FILE__ ) );
define( 'GMPRO_PATH', plugin_dir_path( __FILE__ ) );
define( 'GMPRO_URL', plugin_dir_url( __FILE__ ) );

require_once GMPRO_PATH . 'includes/class-i18n.php';
require_once GMPRO_PATH . 'includes/lib/class-gif-encoder.php';
require_once GMPRO_PATH . 'includes/class-gif-generator.php';
require_once GMPRO_PATH . 'includes/class-settings-page.php';
require_once GMPRO_PATH . 'includes/class-ajax.php';
require_once GMPRO_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'GMPro\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GMPro\\Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain(
			'gif-maker-pro',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);

		\GMPro\Plugin::instance();
	}
);
