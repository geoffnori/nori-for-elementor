<?php
/**
 * Nori: Accessibility Enhancements, server side. Gives the script its translated labels.
 *
 * @package Nori_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'nori_fe_js_config',
	function ( $config, $key ) {
		if ( 'accessibility' !== $key ) {
			return $config;
		}
		$config['homeLabel'] = __( 'Home', 'nori-for-elementor' );
		return $config;
	},
	10,
	2
);
