<?php
/**
 * Nori: Lightbox, server side. Gives the script its translated labels.
 *
 * @package Nori_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'nori_fe_js_config',
	function ( $config, $key ) {
		if ( 'lightbox' !== $key ) {
			return $config;
		}
		$config['dialogLabel'] = __( 'Media Lightbox', 'nori-for-elementor' );
		$config['closeLabel']  = __( 'Close Lightbox', 'nori-for-elementor' );
		$config['openLabel']   = __( 'Open media', 'nori-for-elementor' );
		$config['imageLabel']  = __( 'Lightbox Image', 'nori-for-elementor' );
		$config['videoLabel']  = __( 'Video', 'nori-for-elementor' );
		return $config;
	},
	10,
	2
);
