<?php
/**
 * What the site-building abilities need beyond Nori's own design system: bringing images into the
 * media library, the site's fonts (Elementor's Site Settings), and a read-only look at the stack Nori
 * runs on (Elementor, Elementor Pro, Hello Elementor and Nori itself).
 *
 * @package Nori_For_Elementor
 */

namespace Nori\Elementor;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Site_Tools {

	/** Media library meta that remembers where an image came from, so the same one isn't added twice. */
	const SOURCE_META = '_nori_fe_source';

	const MAX_IMAGE_BYTES = 10485760;

	/** Videos (MP4 or WebM) for the Billboard and Lens video slots: short loops, so 25 MB is plenty. */
	const MAX_VIDEO_BYTES = 26214400;

	/** PDFs a page links to: a price list, a menu, a CV, a form to print. */
	const MAX_PDF_BYTES = 26214400;

	/** ISO media brands that are MP4 video (not HEIC, AVIF or QuickTime, which share the format). */
	const MP4_BRANDS = array( 'isom', 'iso2', 'iso4', 'iso5', 'iso6', 'mp41', 'mp42', 'avc1', 'M4V ', 'dash' );

	/** The software nori/site-status reports on. */
	public static function software() {
		return array(
			'elementor'          => array( 'plugin', 'elementor/elementor.php', 'Elementor' ),
			'elementor-pro'      => array( 'plugin', 'elementor-pro/elementor-pro.php', 'Elementor Pro' ),
			'wordpress-seo'      => array( 'plugin', 'wordpress-seo/wp-seo.php', 'Yoast SEO' ),
			'hello-elementor'    => array( 'theme', 'hello-elementor', 'Hello Elementor' ),
			'nori-for-elementor' => array( 'plugin', plugin_basename( NORI_FE_FILE ), 'Nori for Elementor' ),
		);
	}

	private static function admin_includes() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	/* ------------------------------------------------------------------
	 * Images, videos and PDFs
	 * --------------------------------------------------------------- */

	/**
	 * Add an image, a short video or a PDF to the media library from a web address or base64 data. The same source gives
	 * back the image added before. use_as: '' , 'logo' or 'site_icon'.
	 *
	 * @return array|WP_Error
	 */
	public function add_image( $url, $data, $filename, $alt, $title, $use_as ) {
		self::admin_includes();
		$url  = trim( (string) $url );
		$data = (string) $data;
		if ( ( '' === $url ) === ( '' === $data ) ) {
			return new WP_Error( 'nori_image_input', __( 'Give either url (an https address of the file) or data (the file as base64), not both.', 'nori-for-elementor' ) );
		}
		if ( '' !== $url && ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || ! wp_http_validate_url( $url ) ) ) {
			return new WP_Error( 'nori_image_input', __( 'url must be a public https address.', 'nori-for-elementor' ) );
		}
		if ( '' !== $data ) {
			$data = preg_replace( '#^data:[^,]*,#', '', $data );
			$data = base64_decode( preg_replace( '/\s+/', '', $data ), true );
			if ( false === $data || '' === $data ) {
				return new WP_Error( 'nori_image_input', __( 'data isn\'t valid base64.', 'nori-for-elementor' ) );
			}
			if ( strlen( $data ) > self::MAX_VIDEO_BYTES ) {
				return new WP_Error( 'nori_media_size', __( 'The file is over 25 MB.', 'nori-for-elementor' ) );
			}
		}
		$source = '' !== $url ? 'url:' . $url : 'sha1:' . sha1( $data );

		$id     = $this->image_from_source( $source );
		$reused = (bool) $id;
		if ( $reused && '' !== $use_as && ! wp_attachment_is_image( $id ) ) {
			return self::not_an_image_error();
		}
		if ( ! $id ) {
			if ( '' !== $url ) {
				$tmp = download_url( $url, 30 );
				if ( is_wp_error( $tmp ) ) {
					/* translators: %s: error message. */
					return new WP_Error( 'nori_image_download', sprintf( __( 'Couldn\'t download the file: %s', 'nori-for-elementor' ), $tmp->get_error_message() ) );
				}
			} else {
				$tmp = wp_tempnam( 'nori-image' );
				file_put_contents( $tmp, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			$size = (int) filesize( $tmp );
			$info = @getimagesize( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$exts = array(
				'image/jpeg' => 'jpg',
				'image/png'  => 'png',
				'image/gif'  => 'gif',
				'image/webp' => 'webp',
				'image/avif' => 'avif',
			);
			$image_ext = $info && isset( $exts[ $info['mime'] ] ) ? $exts[ $info['mime'] ] : '';
			$pdf       = '' === $image_ext && self::is_pdf_file( $tmp );
			$ext       = '' !== $image_ext ? $image_ext : ( $pdf ? 'pdf' : self::video_extension( $tmp ) );
			$video     = '' === $image_ext && ! $pdf && '' !== $ext;
			$error     = null;
			if ( '' === $ext ) {
				$error = new WP_Error( 'nori_image_type', __( 'That isn\'t a JPEG, PNG, WebP, AVIF or GIF image, an MP4 or WebM video, or a PDF. (SVG isn\'t accepted: give a PNG or WebP of the logo instead.)', 'nori-for-elementor' ) );
			} elseif ( $pdf && $size > self::MAX_PDF_BYTES ) {
				$error = new WP_Error( 'nori_pdf_size', __( 'The PDF is over 25 MB.', 'nori-for-elementor' ) );
			} elseif ( '' !== $image_ext && $size > self::MAX_IMAGE_BYTES ) {
				$error = new WP_Error( 'nori_image_size', __( 'The image is over 10 MB.', 'nori-for-elementor' ) );
			} elseif ( $video && $size > self::MAX_VIDEO_BYTES ) {
				$error = new WP_Error( 'nori_video_size', __( 'The video is over 25 MB.', 'nori-for-elementor' ) );
			} elseif ( '' === $image_ext && '' !== $use_as ) {
				$error = self::not_an_image_error();
			}
			if ( $error ) {
				wp_delete_file( $tmp );
				return $error;
			}
			$name = sanitize_file_name( (string) $filename );
			if ( '' === $name && '' !== $url ) {
				$name = sanitize_file_name( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
			}
			$name = preg_replace( '/\.[A-Za-z0-9]+$/', '', $name );
			$name = ( '' !== $name ? $name : ( $pdf ? 'document' : ( $video ? 'video' : 'image' ) ) ) . '.' . $ext;

			$id = media_handle_sideload(
				array(
					'name'     => $name,
					'tmp_name' => $tmp,
				),
				0,
				'' !== trim( (string) $title ) ? sanitize_text_field( (string) $title ) : null
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $tmp );
				return $id;
			}
			update_post_meta( $id, self::SOURCE_META, $source );
		}

		$is_pdf = 'application/pdf' === get_post_mime_type( $id );
		if ( null !== $alt && ! $is_pdf ) { // A PDF is linked to by name, not shown.
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( (string) $alt ) );
		}
		if ( $reused && '' !== trim( (string) $title ) ) {
			wp_update_post(
				array(
					'ID'         => $id,
					'post_title' => sanitize_text_field( (string) $title ),
				)
			);
		}

		$is_video = self::is_video( $id );
		$meta     = wp_get_attachment_metadata( $id );
		$w     = (int) ( $meta['width'] ?? 0 );
		$h     = (int) ( $meta['height'] ?? 0 );
		$notes = array();
		if ( 'logo' === $use_as ) {
			set_theme_mod( 'custom_logo', $id );
			if ( Plugin::instance()->site_parts->status()['parts'] ) {
				$notes[] = __( 'The site logo is set. A Nori header made before keeps the logo it was made with: make it again with nori-site-setup (header_footer with replace ["header"]) only if the site owner agrees.', 'nori-for-elementor' );
			}
		} elseif ( 'site_icon' === $use_as ) {
			update_option( 'site_icon', $id );
			if ( $w !== $h || $w < 512 ) {
				/* translators: 1: width, 2: height. */
				$notes[] = sprintf( __( 'The site icon is set, but it\'s %1$d×%2$d. Browsers want a square of at least 512×512.', 'nori-for-elementor' ), $w, $h );
			}
		}

		return array(
			'id'      => (int) $id,
			'type'    => $is_pdf ? 'pdf' : ( $is_video ? 'video' : 'image' ),
			'url'     => (string) wp_get_attachment_url( $id ),
			'width'   => $w,
			'height'  => $h,
			'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'reused'  => $reused,
			'used_as' => (string) $use_as,
			'notes'   => $notes,
		);
	}

	private static function is_video( $id ) {
		return 0 === strpos( (string) get_post_mime_type( $id ), 'video/' );
	}

	private static function not_an_image_error() {
		return new WP_Error( 'nori_media_use_as', __( 'Only an image can be the logo or the site icon.', 'nori-for-elementor' ) );
	}

	/** Whether a file is a PDF, by its first bytes. WordPress checks the type again as it adds the file. */
	private static function is_pdf_file( $file ) {
		return '%PDF-' === (string) file_get_contents( $file, false, null, 0, 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/** 'mp4' or 'webm' when the file is one of those videos (read from its first bytes), else ''. */
	private static function video_extension( $file ) {
		$head = (string) file_get_contents( $file, false, null, 0, 64 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( strlen( $head ) >= 12 && 'ftyp' === substr( $head, 4, 4 ) && in_array( substr( $head, 8, 4 ), self::MP4_BRANDS, true ) ) {
			return 'mp4';
		}
		return "\x1A\x45\xDF\xA3" === substr( $head, 0, 4 ) && false !== strpos( $head, 'webm' ) ? 'webm' : '';
	}

	private function image_from_source( $source ) {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SOURCE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $source, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $found && ( wp_attachment_is_image( $found[0] ) || self::is_video( $found[0] ) || 'application/pdf' === get_post_mime_type( $found[0] ) ) ? (int) $found[0] : 0;
	}

	/* ------------------------------------------------------------------
	 * Fonts (Elementor Site Settings > Typography)
	 * --------------------------------------------------------------- */

	const HEADINGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );

	/**
	 * '1' when --nori-heading-font is printed, so poster and refined text use the heading font. On for
	 * new installs and once fonts are set with nori/set-typography; sites that had Nori before keep
	 * the look they have on update.
	 */
	const HEADING_FONT_OPTION = 'nori_fe_heading_font';

	private static function kit() {
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->kits_manager ) ) {
			return null;
		}
		$id = (int) \Elementor\Plugin::$instance->kits_manager->get_active_id();
		// Uncached, so settings saved earlier in this request are seen.
		return $id ? \Elementor\Plugin::$instance->documents->get( $id, false ) : null;
	}

	/** A font family as Elementor lists it ('inter' => 'Inter'), or '' when it isn't one. */
	public static function font_name( $name ) {
		$name = trim( (string) $name );
		if ( '' === $name || ! class_exists( '\Elementor\Fonts' ) ) {
			return '';
		}
		foreach ( array_keys( \Elementor\Fonts::get_fonts() ) as $font ) {
			if ( 0 === strcasecmp( $font, $name ) ) {
				return $font;
			}
		}
		return '';
	}

	/** The heading and body fonts Elementor's Site Settings have now ('' = the theme's). */
	public function fonts() {
		$kit = self::kit();
		$s   = $kit ? (array) $kit->get_settings() : array();
		return array(
			'heading_font' => (string) ( $s['h1_typography_font_family'] ?? '' ),
			'body_font'    => (string) ( $s['body_typography_font_family'] ?? '' ),
		);
	}

	/**
	 * Set the heading and body fonts in Elementor's Site Settings: body text, H1–H6, and Elementor's
	 * global fonts (Primary and Secondary follow the headings, Text and Accent the body).
	 *
	 * @return array|WP_Error What changed.
	 */
	public function set_fonts( $heading, $body ) {
		$kit = self::kit();
		if ( ! $kit ) {
			return new WP_Error( 'nori_fonts_kit', __( 'Elementor\'s Site Settings aren\'t available, so the fonts can\'t be set.', 'nori-for-elementor' ) );
		}
		$s       = (array) $kit->get_settings();
		$changed = array();
		if ( '' !== $body ) {
			$s['body_typography_typography']  = 'custom';
			$s['body_typography_font_family'] = $body;
			$changed[]                        = 'body';
		}
		if ( '' !== $heading ) {
			foreach ( self::HEADINGS as $h ) {
				$s[ $h . '_typography_typography' ]  = 'custom';
				$s[ $h . '_typography_font_family' ] = $heading;
			}
			$changed[] = 'headings';
			update_option( self::HEADING_FONT_OPTION, '1' );
		}
		$follow = array(
			'primary'   => $heading,
			'secondary' => $heading,
			'text'      => $body,
			'accent'    => $body,
		);
		foreach ( (array) ( $s['system_typography'] ?? array() ) as $i => $t ) {
			$font = $follow[ $t['_id'] ?? '' ] ?? '';
			if ( '' !== $font ) {
				$s['system_typography'][ $i ]['typography_typography']  = 'custom';
				$s['system_typography'][ $i ]['typography_font_family'] = $font;
			}
		}
		$kit->update_settings( $s );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
		return $changed;
	}

	/* ------------------------------------------------------------------
	 * SEO (Yoast SEO's own fields)
	 * --------------------------------------------------------------- */

	public static function yoast_active() {
		return class_exists( '\WPSEO_Meta' ) && class_exists( '\WPSEO_Options' );
	}

	/** The business details nori/set-seo adds to Yoast's Organization schema. */
	const BUSINESS_OPTION = 'nori_fe_business';

	/** schema.org LocalBusiness types a small-business site can be. */
	public static function business_types() {
		return array( 'LocalBusiness', 'HomeAndConstructionBusiness', 'GeneralContractor', 'Electrician', 'HVACBusiness', 'HousePainter', 'Locksmith', 'MovingCompany', 'Plumber', 'RoofingContractor', 'ProfessionalService', 'AccountingService', 'LegalService', 'AutomotiveBusiness', 'AutoRepair', 'HealthAndBeautyBusiness', 'BeautySalon', 'HairSalon', 'DaySpa', 'MedicalBusiness', 'MedicalClinic', 'Physician', 'Dentist', 'Physiotherapy', 'Optician', 'Pharmacy', 'ChildCare', 'DryCleaningOrLaundry', 'EmergencyService', 'EntertainmentBusiness', 'SportsActivityLocation', 'ExerciseGym', 'FoodEstablishment', 'Bakery', 'CafeOrCoffeeShop', 'Restaurant', 'LodgingBusiness', 'RealEstateAgent', 'Store', 'TravelAgency', 'AnimalShelter', 'EmploymentAgency', 'FinancialService', 'InternetCafe', 'Library', 'RadioStation', 'RecyclingCenter', 'SelfStorage', 'ShoppingCenter', 'TouristInformationCenter' );
	}

	/**
	 * Front end: Yoast prints the schema, Nori only adds the business details to it; and the heading
	 * font is shared as a CSS variable for the classes that use it.
	 */
	public function register_hooks() {
		add_filter( 'wpseo_schema_organization', array( $this, 'business_schema' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_heading_font' ) );
		add_action( 'update_option_blog_public', array( $this, 'llms_txt_on_going_public' ), 10, 2 );
	}

	/**
	 * Yoast SEO's llms.txt takes each page's link from its canonical URL, which some Yoast versions
	 * leave out while search engines are asked not to index the site. When that's switched off (a site
	 * going live), queue one fresh llms.txt so it reflects the public site now rather than at Yoast's
	 * next weekly run. Only when llms.txt is on; nothing else changes.
	 */
	public function llms_txt_on_going_public( $old, $new ) {
		if ( '0' !== (string) $old || '0' === (string) $new || ! self::llms_txt_on() ) {
			return;
		}
		self::refresh_llms_txt();
	}

	/**
	 * Whether Yoast SEO would list the pages in llms.txt without links: it takes each link from the
	 * page's canonical URL, and some versions (28.6 on WP Engine) leave that empty while search engines
	 * are asked not to index the site. Checked on the front page (or any published page), not assumed.
	 */
	public static function llms_txt_links_missing() {
		if ( ! function_exists( 'YoastSEO' ) ) {
			return false;
		}
		$id = (int) get_option( 'page_on_front' );
		if ( ! $id ) {
			$any = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
			$id  = (int) ( $any[0] ?? 0 );
		}
		if ( ! $id ) {
			return false;
		}
		try {
			$meta = YoastSEO()->meta->for_post( $id );
		} catch ( \Throwable $e ) {
			return false;
		}
		return $meta && '' === (string) $meta->canonical;
	}

	/** Whether Yoast SEO is active and its llms.txt is switched on. */
	private static function llms_txt_on() {
		return class_exists( '\WPSEO_Options' ) && true === \WPSEO_Options::get( 'enable_llms_txt', false );
	}

	/**
	 * Gives poster and refined text (Nori's headline-poster-np and headline-refined-np classes: a phone
	 * number, a review, a stat) the H1 font from Elementor's Site Settings, like the headings. Printed
	 * only when it's on (HEADING_FONT_OPTION) and there is an H1 font; the classes themselves carry no
	 * font, so a site without it sees no change. :where() keeps it below any font set on the class or
	 * the element in Elementor. Also as --nori-heading-font, for anyone's own CSS.
	 */
	public function enqueue_heading_font() {
		if ( '1' !== get_option( self::HEADING_FONT_OPTION ) || ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->kits_manager ) ) {
			return;
		}
		$kits = \Elementor\Plugin::$instance->kits_manager;
		$font = self::css_font_list( str_replace( ',', '', (string) $kits->get_current_settings( 'h1_typography_font_family' ) ) );
		if ( '' === $font ) {
			return;
		}
		$generic = self::css_font_list( (string) $kits->get_current_settings( 'default_generic_fonts' ) );
		$value   = '"' . $font . '", ' . ( '' !== $generic ? $generic : 'sans-serif' );
		wp_register_style( 'nori-fe-fonts', false, array(), NORI_FE_VERSION );
		wp_enqueue_style( 'nori-fe-fonts' );
		wp_add_inline_style( 'nori-fe-fonts', ':root{--nori-heading-font:' . $value . ';}:where(.headline-poster-np,.headline-refined-np){font-family:var(--nori-heading-font);}' );
	}

	/** A font name or comma list of generic families, kept to letters, digits, spaces, hyphens and commas. */
	private static function css_font_list( $value ) {
		return trim( preg_replace( '/[^A-Za-z0-9 ,_-]/', '', $value ) );
	}

	/**
	 * Yoast's Organization piece, made a LocalBusiness with the details given to nori/set-seo:
	 * description, phone, email, address, areas served, founding year, opening hours, a license
	 * or other credential and profile links. Only what was given; nothing is guessed.
	 *
	 * @param mixed $data Yoast's Organization schema piece.
	 * @return mixed
	 */
	public function business_schema( $data ) {
		$b = get_option( self::BUSINESS_OPTION );
		if ( ! is_array( $data ) || ! is_array( $b ) || empty( $b ) ) {
			return $data;
		}
		$types         = array_values( array_unique( array_merge( (array) ( $data['@type'] ?? 'Organization' ), array( $b['type'] ?? 'LocalBusiness' ) ) ) );
		$data['@type'] = $types;
		$map           = array(
			'description'   => 'description',
			'phone'         => 'telephone',
			'email'         => 'email',
			'founding_year' => 'foundingDate',
		);
		foreach ( $map as $from => $to ) {
			if ( isset( $b[ $from ] ) && '' !== (string) $b[ $from ] ) {
				$data[ $to ] = (string) $b[ $from ];
			}
		}
		if ( ! empty( $b['address'] ) ) {
			$address = array( '@type' => 'PostalAddress' );
			foreach ( array( 'street' => 'streetAddress', 'city' => 'addressLocality', 'region' => 'addressRegion', 'postal_code' => 'postalCode', 'country' => 'addressCountry' ) as $from => $to ) {
				if ( ! empty( $b['address'][ $from ] ) ) {
					$address[ $to ] = (string) $b['address'][ $from ];
				}
			}
			$data['address'] = $address;
		}
		if ( ! empty( $b['area_served'] ) ) {
			$data['areaServed'] = array_map(
				fn( $name ) => array(
					'@type' => 'Place',
					'name'  => (string) $name,
				),
				(array) $b['area_served']
			);
		}
		if ( ! empty( $b['opening_hours'] ) ) {
			$data['openingHours'] = array_values( (array) $b['opening_hours'] );
		}
		if ( ! empty( $b['credential'] ) ) {
			$data['hasCredential'] = array(
				'@type'              => 'EducationalOccupationalCredential',
				'credentialCategory' => 'license',
				'name'               => (string) $b['credential'],
			);
		}
		if ( ! empty( $b['same_as'] ) ) {
			$data['sameAs'] = array_values( array_unique( array_merge( (array) ( $data['sameAs'] ?? array() ), (array) $b['same_as'] ) ) );
		}
		return $data;
	}

	/**
	 * Check and clean the business details for nori/set-seo. An empty object clears them.
	 *
	 * @return array|WP_Error The clean details.
	 */
	private static function clean_business( array $in ) {
		$bad = fn( $field, $why ) => new WP_Error(
			'nori_seo_input',
			/* translators: 1: field name, 2: what it must be. */
			sprintf( __( 'site.business.%1$s %2$s', 'nori-for-elementor' ), $field, $why )
		);
		$out = array();
		if ( isset( $in['type'] ) ) {
			if ( ! in_array( $in['type'], self::business_types(), true ) ) {
				return $bad( 'type', __( 'must be one of the schema.org LocalBusiness types this tool lists.', 'nori-for-elementor' ) );
			}
			$out['type'] = $in['type'];
		}
		foreach ( array( 'description' => 500, 'credential' => 200 ) as $k => $max ) {
			if ( isset( $in[ $k ] ) && '' !== trim( (string) $in[ $k ] ) ) {
				$out[ $k ] = mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, $max );
			}
		}
		if ( isset( $in['phone'] ) && '' !== trim( (string) $in['phone'] ) ) {
			$phone = trim( (string) $in['phone'] );
			if ( ! preg_match( '/^\+?[0-9 ().-]{7,25}$/', $phone ) ) {
				return $bad( 'phone', __( 'must be a phone number, like +1-407-555-0100.', 'nori-for-elementor' ) );
			}
			$out['phone'] = $phone;
		}
		if ( isset( $in['email'] ) && '' !== trim( (string) $in['email'] ) ) {
			if ( ! is_email( trim( (string) $in['email'] ) ) ) {
				return $bad( 'email', __( 'must be an email address.', 'nori-for-elementor' ) );
			}
			$out['email'] = sanitize_email( (string) $in['email'] );
		}
		if ( isset( $in['founding_year'] ) ) {
			$year = (int) $in['founding_year'];
			if ( $year < 1700 || $year > (int) gmdate( 'Y' ) ) {
				return $bad( 'founding_year', __( 'must be a year, like 2003.', 'nori-for-elementor' ) );
			}
			$out['founding_year'] = (string) $year;
		}
		if ( isset( $in['address'] ) && is_array( $in['address'] ) ) {
			$address = array();
			foreach ( array( 'street', 'city', 'region', 'postal_code' ) as $k ) {
				if ( isset( $in['address'][ $k ] ) && '' !== trim( (string) $in['address'][ $k ] ) ) {
					$address[ $k ] = mb_substr( sanitize_text_field( (string) $in['address'][ $k ] ), 0, 200 );
				}
			}
			if ( isset( $in['address']['country'] ) && '' !== (string) $in['address']['country'] ) {
				if ( ! preg_match( '/^[A-Za-z]{2}$/', (string) $in['address']['country'] ) ) {
					return $bad( 'address.country', __( 'must be a two-letter country code, like US.', 'nori-for-elementor' ) );
				}
				$address['country'] = strtoupper( (string) $in['address']['country'] );
			}
			if ( $address ) {
				$out['address'] = $address;
			}
		}
		if ( isset( $in['area_served'] ) ) {
			$areas = array_values( array_filter( array_map( fn( $a ) => mb_substr( sanitize_text_field( (string) $a ), 0, 100 ), array_filter( (array) $in['area_served'], 'is_scalar' ) ) ) );
			if ( $areas ) {
				$out['area_served'] = array_slice( array_unique( $areas ), 0, 50 );
			}
		}
		if ( isset( $in['opening_hours'] ) ) {
			$day = '(Mo|Tu|We|Th|Fr|Sa|Su)';
			foreach ( (array) $in['opening_hours'] as $h ) {
				if ( ! is_string( $h ) || ! preg_match( "/^$day(-$day)?(,$day(-$day)?)* ([01][0-9]|2[0-4]):[0-5][0-9]-([01][0-9]|2[0-4]):[0-5][0-9]$/", $h ) ) {
					return $bad( 'opening_hours', __( 'must be like "Mo-Fr 08:00-17:00" or "Sa 09:00-12:00".', 'nori-for-elementor' ) );
				}
				$out['opening_hours'][] = $h;
			}
		}
		if ( isset( $in['same_as'] ) ) {
			foreach ( (array) $in['same_as'] as $url ) {
				if ( ! is_string( $url ) || 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || ! wp_http_validate_url( $url ) ) {
					return $bad( 'same_as', __( 'must be https addresses of the business\'s profiles (Google Business Profile, Facebook, Yelp…).', 'nori-for-elementor' ) );
				}
				$out['same_as'][] = esc_url_raw( $url );
			}
		}
		if ( $out && ! isset( $out['type'] ) ) {
			$out['type'] = 'LocalBusiness';
		}
		return $out;
	}

	/**
	 * Set search and sharing details through Yoast SEO: per page the SEO title, meta description,
	 * social image and focus keyphrase; for the site the organization, its logo and the default
	 * social image. Nothing is printed by Nori: Yoast outputs the tags.
	 *
	 * @param array $site  { organization?, logo?, default_image?, business?, llms_txt? }
	 * @param array $pages [ { id, title?, description?, image?, focus_keyphrase? } ]
	 * @return array|WP_Error
	 */
	public function set_seo( array $site, array $pages ) {
		if ( ! self::yoast_active() ) {
			return new WP_Error( 'nori_seo_yoast', __( 'Yoast SEO isn\'t active. Install and activate Yoast SEO (free) first: Nori writes the titles, descriptions and images into it.', 'nori-for-elementor' ) );
		}
		// Check everything first, so a mistake changes nothing.
		foreach ( array( 'logo', 'default_image' ) as $k ) {
			if ( isset( $site[ $k ] ) && ! wp_attachment_is_image( (int) $site[ $k ] ) ) {
				/* translators: %s: field name. */
				return new WP_Error( 'nori_seo_input', sprintf( __( 'site.%s must be the id of an image in the media library.', 'nori-for-elementor' ), $k ) );
			}
		}
		foreach ( $pages as $i => $p ) {
			$post = get_post( (int) ( $p['id'] ?? 0 ) );
			if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post' ), true ) || 'trash' === $post->post_status ) {
				/* translators: %d: position in the list. */
				return new WP_Error( 'nori_seo_input', sprintf( __( 'pages[%d].id must be the id of a page or post.', 'nori-for-elementor' ), $i ) );
			}
			if ( isset( $p['image'] ) && ! wp_attachment_is_image( (int) $p['image'] ) ) {
				/* translators: %d: position in the list. */
				return new WP_Error( 'nori_seo_input', sprintf( __( 'pages[%d].image must be the id of an image in the media library.', 'nori-for-elementor' ), $i ) );
			}
		}
		$business = null;
		if ( isset( $site['business'] ) ) {
			$business = self::clean_business( (array) $site['business'] );
			if ( is_wp_error( $business ) ) {
				return $business;
			}
		}
		$llms_supported = null !== \WPSEO_Options::get( 'enable_llms_txt', null );

		$out_site = array();
		$notes    = array();
		if ( null !== $business ) {
			if ( $business ) {
				update_option( self::BUSINESS_OPTION, $business, true );
				// Also in Yoast's own Organization details, where the owner can see them.
				// Only what was given: the owner may have filled in the others there.
				$yoast = array(
					'description'   => 'org-description',
					'phone'         => 'org-phone',
					'email'         => 'org-email',
					'founding_year' => 'org-founding-date',
				);
				foreach ( $yoast as $k => $option ) {
					if ( isset( $business[ $k ] ) && null !== \WPSEO_Options::get( $option, null ) ) {
						\WPSEO_Options::set( $option, $business[ $k ] );
					}
				}
				if ( empty( $business['address'] ) && empty( $business['area_served'] ) ) {
					$notes[] = __( 'Local search works best with an address or the areas the business serves (site.business.address or area_served).', 'nori-for-elementor' );
				}
			} else {
				delete_option( self::BUSINESS_OPTION );
			}
			$out_site['business'] = (object) $business;
		}
		if ( isset( $site['llms_txt'] ) ) {
			if ( $llms_supported ) {
				\WPSEO_Options::set( 'enable_llms_txt', (bool) $site['llms_txt'] );
				$out_site['llms_txt'] = (bool) $site['llms_txt'];
			} else {
				$notes[] = __( 'This Yoast SEO version can\'t make an llms.txt file: update Yoast SEO, then try again.', 'nori-for-elementor' );
			}
		}
		if ( isset( $site['organization'] ) && '' !== trim( (string) $site['organization'] ) ) {
			\WPSEO_Options::set( 'company_or_person', 'company' );
			\WPSEO_Options::set( 'company_name', sanitize_text_field( (string) $site['organization'] ) );
			$out_site['organization'] = sanitize_text_field( (string) $site['organization'] );
		}
		if ( isset( $site['logo'] ) ) {
			\WPSEO_Options::set( 'company_logo', (string) wp_get_attachment_url( (int) $site['logo'] ) );
			\WPSEO_Options::set( 'company_logo_id', (int) $site['logo'] );
			$out_site['logo'] = (string) wp_get_attachment_url( (int) $site['logo'] );
		}
		if ( isset( $site['default_image'] ) ) {
			\WPSEO_Options::set( 'og_default_image', (string) wp_get_attachment_url( (int) $site['default_image'] ) );
			\WPSEO_Options::set( 'og_default_image_id', (int) $site['default_image'] );
			\WPSEO_Options::set( 'opengraph', true );
			$out_site['default_image'] = (string) wp_get_attachment_url( (int) $site['default_image'] );
		}

		$out_pages = array();
		foreach ( $pages as $p ) {
			$id   = (int) $p['id'];
			$warn = array();
			if ( isset( $p['title'] ) ) {
				$title = sanitize_text_field( (string) $p['title'] );
				\WPSEO_Meta::set_value( 'title', $title, $id );
				\WPSEO_Meta::set_value( 'opengraph-title', $title, $id );
				if ( mb_strlen( $title ) > 60 ) {
					/* translators: %d: length. */
					$warn[] = sprintf( __( 'The title is %d characters; search results cut it off after about 60.', 'nori-for-elementor' ), mb_strlen( $title ) );
				}
			}
			if ( isset( $p['description'] ) ) {
				$desc = sanitize_text_field( (string) $p['description'] );
				\WPSEO_Meta::set_value( 'metadesc', $desc, $id );
				\WPSEO_Meta::set_value( 'opengraph-description', $desc, $id );
				$len = mb_strlen( $desc );
				if ( $len > 160 || $len < 70 ) {
					/* translators: %d: length. */
					$warn[] = sprintf( __( 'The description is %d characters; 70 to 160 shows best in search results.', 'nori-for-elementor' ), $len );
				}
			}
			if ( isset( $p['image'] ) ) {
				$img = (int) $p['image'];
				\WPSEO_Meta::set_value( 'opengraph-image', (string) wp_get_attachment_url( $img ), $id );
				\WPSEO_Meta::set_value( 'opengraph-image-id', (string) $img, $id );
				$meta = wp_get_attachment_metadata( $img );
				if ( (int) ( $meta['width'] ?? 0 ) < 1200 || (int) ( $meta['height'] ?? 0 ) < 630 ) {
					$warn[] = __( 'The social image is smaller than 1200×630, so it may look blurry when shared.', 'nori-for-elementor' );
				}
			}
			if ( isset( $p['focus_keyphrase'] ) ) {
				\WPSEO_Meta::set_value( 'focuskw', sanitize_text_field( (string) $p['focus_keyphrase'] ), $id );
			}
			$out_pages[] = array(
				'id'          => $id,
				'title'       => (string) \WPSEO_Meta::get_value( 'title', $id ),
				'description' => (string) \WPSEO_Meta::get_value( 'metadesc', $id ),
				'image'       => (string) \WPSEO_Meta::get_value( 'opengraph-image', $id ),
				'warnings'    => $warn,
			);
		}

		if ( $llms_supported && true === \WPSEO_Options::get( 'enable_llms_txt', false ) ) {
			$refresh = self::refresh_llms_txt();
			if ( '' !== $refresh ) {
				$out_site['llms_txt_refresh'] = $refresh;
			}
		}
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			$notes[] = __( 'Search engines are asked not to index this site (Settings > Reading). That\'s usual on a staging site; switch it off when the site goes live.', 'nori-for-elementor' );
			if ( $llms_supported && self::llms_txt_on() && self::llms_txt_links_missing() ) {
				$notes[] = __( 'Until then, llms.txt lists the pages without their links: Yoast SEO takes them from each page\'s canonical address, which it leaves out while search engines are asked not to index the site. Nori refreshes llms.txt when that setting is switched off.', 'nori-for-elementor' );
			}
		}
		if ( ! get_option( 'site_icon' ) ) {
			$notes[] = __( 'The site has no icon (favicon): add one with nori/add-image and use_as site_icon.', 'nori-for-elementor' );
		}
		return array(
			'site'  => (object) $out_site,
			'pages' => $out_pages,
			'notes' => $notes,
		);
	}

	/** Yoast SEO's job that writes llms.txt (weekly, run by WordPress's scheduler). */
	const LLMS_TXT_JOB = 'wpseo_llms_txt_population';

	/**
	 * Yoast SEO rewrites llms.txt once a week, so pages just added or renamed would wait up to a week.
	 * Queues one extra run of Yoast's own job now; its weekly schedule stays as it is. Only when Yoast
	 * runs that job. Returns 'now', 'queued' (the site's cron runs it on its own schedule) or ''.
	 */
	private static function refresh_llms_txt() {
		if ( ! has_action( self::LLMS_TXT_JOB ) ) {
			return '';
		}
		// A run queued in the last 10 minutes is reused (WordPress won't add a duplicate).
		wp_schedule_single_event( time(), self::LLMS_TXT_JOB );
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return 'queued';
		}
		spawn_cron();
		return 'now';
	}

	/* ------------------------------------------------------------------
	 * Software: what's installed (read only)
	 * --------------------------------------------------------------- */

	/**
	 * The stack: WordPress, PHP, and for each piece of software whether it's installed and active,
	 * and its version. Read only, from this site: nothing is fetched, installed or updated.
	 */
	public function status() {
		self::admin_includes();
		$plugins = get_plugins();
		$out     = array();
		foreach ( self::software() as $key => list( $kind, $id, $label ) ) {
			if ( 'theme' === $kind ) {
				$theme  = wp_get_theme( $id );
				$exists = $theme->exists();
				$row    = array(
					'name'      => $label,
					'kind'      => 'theme',
					'installed' => $exists,
					'active'    => $exists && get_stylesheet() === $id,
					'version'   => $exists ? (string) $theme->get( 'Version' ) : '',
				);
			} else {
				$exists = isset( $plugins[ $id ] );
				$row    = array(
					'name'      => $label,
					'kind'      => 'plugin',
					'installed' => $exists,
					'active'    => $exists && is_plugin_active( $id ),
					'version'   => 'nori-for-elementor' === $key ? NORI_FE_VERSION : ( $exists ? (string) $plugins[ $id ]['Version'] : '' ),
				);
			}
			$out[ $key ] = $row;
		}
		if ( $out['elementor-pro']['active'] && class_exists( '\ElementorPro\License\API' ) && method_exists( '\ElementorPro\License\API', 'is_license_active' ) ) {
			$out['elementor-pro']['license_active'] = (bool) \ElementorPro\License\API::is_license_active();
		}
		return array(
			'wordpress' => get_bloginfo( 'version' ),
			'php'       => PHP_VERSION,
			'atomic'    => Plugin::atomic_available(),
			'software'  => $out,
		);
	}
}
