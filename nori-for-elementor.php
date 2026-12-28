<?php
/**
 * Plugin Name:       Nori for Elementor
 * Plugin URI:        https://noriforelement.com/
 * Description:       Editable Atomic global classes and variables, plus lightweight animation and interaction modules, for Elementor 4.
 * Version:           0.31.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Elementor tested up to: 4.4
 * Author:            Geoff Nori
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nori-for-elementor
 *
 * @package Nori_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NORI_FE_VERSION', '0.31.0' );
define( 'NORI_FE_FILE', __FILE__ );
define( 'NORI_FE_DIR', plugin_dir_path( __FILE__ ) );
define( 'NORI_FE_URL', plugin_dir_url( __FILE__ ) );
define( 'NORI_FE_MIN_ELEMENTOR', '4.0.0' );   // Modules.
define( 'NORI_FE_MIN_CLASSES', '4.1.2' );     // Classes: Elementor's current way of saving them.
define( 'NORI_FE_MIN_TEMPLATES', '4.3.0' );   // Templates: the grid, accordion and header elements they use.

require_once NORI_FE_DIR . 'includes/class-plugin.php';

add_action( 'plugins_loaded', array( 'Nori\Elementor\Plugin', 'boot' ) );
