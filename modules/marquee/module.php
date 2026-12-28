<?php
/**
 * Nori: Marquee, server side. Gives the script its translated labels.
 *
 * @package Nori_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'nori_fe_js_config',
	function ( $config, $key ) {
		if ( 'marquee' !== $key ) {
			return $config;
		}
		$config['pauseLabel'] = __( 'Pause scrolling', 'nori-for-elementor' );
		$config['playLabel']  = __( 'Play scrolling', 'nori-for-elementor' );
		return $config;
	},
	10,
	2
);
