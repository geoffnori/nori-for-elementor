<?php
/**
 * Nori: Faded Carousel, server side. Gives the script its translated labels.
 *
 * @package Nori_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'nori_fe_js_config',
	function ( $config, $key ) {
		if ( 'faded-carousel' !== $key ) {
			return $config;
		}
		$config['regionLabel'] = __( 'Carousel', 'nori-for-elementor' );
		$config['roleLabel']   = __( 'carousel', 'nori-for-elementor' );
		$config['pauseLabel']  = __( 'Pause carousel', 'nori-for-elementor' );
		$config['playLabel']   = __( 'Play carousel', 'nori-for-elementor' );
		return $config;
	},
	10,
	2
);
