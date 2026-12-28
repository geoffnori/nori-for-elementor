<?php
/**
 * Nori: Video Carousel, server side. Gives the script its translated labels.
 *
 * @package Nori_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'nori_fe_js_config',
	function ( $config, $key ) {
		if ( 'video-carousel' !== $key ) {
			return $config;
		}
		$config['regionLabel'] = __( 'Video carousel', 'nori-for-elementor' );
		$config['roleLabel']   = __( 'carousel', 'nori-for-elementor' );
		$config['prevLabel']   = __( 'Previous video', 'nori-for-elementor' );
		$config['nextLabel']   = __( 'Next video', 'nori-for-elementor' );
		$config['playLabel']   = __( 'Play video', 'nori-for-elementor' );
		$config['pauseLabel']  = __( 'Pause video', 'nori-for-elementor' );
		$config['frameLabel']  = __( 'Video', 'nori-for-elementor' );
		return $config;
	},
	10,
	2
);
