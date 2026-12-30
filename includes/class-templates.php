<?php
/**
 * Section templates: ready-made Atomic sections built from Nori's classes and variables.
 *
 * A template is a JSON file in library/templates/ with named slots (headline, items, cta...) and
 * one element tree per variant. Building one fills the slots and turns the tree into ordinary
 * Elementor element data: Atomic flexboxes, grids, headings, paragraphs, images and icons, styled
 * by Nori's global classes plus a few local styles for layout. Nothing is locked: once inserted,
 * the section is a normal part of the page and can be edited freely in Elementor.
 *
 * Settings and styles are converted by walking Elementor's own schemas at runtime (like the class
 * library), and every element is checked with Elementor's parsers before anything is saved.
 *
 * @package Nori_For_Elementor
 */

namespace Nori\Elementor;

use Elementor\Modules\AtomicWidgets\Parsers\Props_Parser;
use Elementor\Modules\AtomicWidgets\Parsers\Style_Parser;
use Elementor\Modules\AtomicWidgets\Styles\Style_Schema;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Templates {

	/** Element types a template may use. */
	const ELEMENTS = array( 'e-flexbox', 'e-div-block', 'e-grid', 'e-heading', 'e-paragraph', 'e-svg', 'e-image', 'e-divider', 'e-accordion', 'e-accordion-item', 'e-accordion-item-header', 'e-accordion-item-title', 'e-accordion-item-icon', 'e-accordion-item-content', 'e-background-video', 'e-background-video-content', 'e-background-video-controls', 'e-background-video-play', 'e-background-video-pause', 'e-tabs', 'e-tabs-menu', 'e-tab', 'e-tabs-content-area', 'e-tab-content', 'e-list', 'e-list-item', 'e-list-item-marker', 'e-list-item-content', 'e-form', 'e-form-label', 'e-form-input', 'e-form-textarea', 'e-form-select', 'e-form-submit-button', 'e-form-success-message', 'e-form-error-message' );

	/** The sample loop the page templates' video sections start with (slot value "sample"). */
	const SAMPLE_VIDEO = 'assets/templates/sample-loop.mp4';

	/** Text settings per widget: the template writes "text", Elementor calls it this. */
	const TEXT_PROP = array(
		'e-heading'   => 'title',
		'e-paragraph' => 'paragraph',
		'e-form-label' => 'text',
		'e-form-submit-button' => 'text',
	);

	/** @var Library */
	private $library;

	/** @var Classes_Sync */
	private $classes;

	/** @var Variables_Sync */
	private $variables;

	/** @var array|null */
	private $all = null;

	/** @var Style_Converter|null */
	private $converter = null;

	/** @var array<string, string> Class key => Elementor id, for the build in progress. */
	private $class_ids = array();

	/** @var string[] Problems found while building. */
	private $errors = array();

	/** @var array<string, true> Classes on elements the build in progress actually made (not ones left out by "if"). */
	private $rendered_classes = array();

	/** @var string[] Things to tell the user about the build in progress (a slot left out, a booking link shown as a button only). */
	private $notes = array();

	/** Mindbody's widget script, the one its Branded Web snippet loads. */
	const MINDBODY_SCRIPT = 'https://brandedweb.mindbodyonline.com/embed/widget.js';

	public function __construct( Library $library, Classes_Sync $classes, Variables_Sync $variables ) {
		$this->library   = $library;
		$this->classes   = $classes;
		$this->variables = $variables;
	}

	/* ------------------------------------------------------------------
	 * The library
	 * --------------------------------------------------------------- */

	/** @return array<string, array> Template key => definition, in display order. */
	public function all() {
		if ( null !== $this->all ) {
			return $this->all;
		}
		$this->all = array();
		$files     = glob( NORI_FE_DIR . 'library/templates/*.json' );
		foreach ( (array) $files as $file ) {
			$def = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			if ( is_array( $def ) && ! empty( $def['key'] ) && ! empty( $def['variants'] ) ) {
				$this->all[ $def['key'] ] = $def;
			}
		}
		uasort( $this->all, fn( $a, $b ) => ( $a['order'] ?? 50 ) <=> ( $b['order'] ?? 50 ) );
		return $this->all;
	}

	public function get( $key ) {
		return $this->all()[ $key ] ?? null;
	}

	/** @return string[] Names of the built-in icons. */
	public static function icons() {
		$out = array();
		foreach ( (array) glob( NORI_FE_DIR . 'assets/icons/*.svg' ) as $file ) {
			$out[] = basename( $file, '.svg' );
		}
		sort( $out );
		return $out;
	}

	public static function icon_url( $name ) {
		return NORI_FE_URL . 'assets/icons/' . rawurlencode( $name ) . '.svg';
	}

	/**
	 * A description of every template for tools and AI agents: slots (with types, limits and
	 * whether they're required) and variants. No element trees.
	 */
	public function describe() {
		$out = array();
		foreach ( $this->all() as $key => $t ) {
			$variants = array();
			foreach ( $t['variants'] as $vkey => $v ) {
				$variants[ $vkey ] = $v['label'] ?? $vkey;
			}
			$slots = array();
			foreach ( (array) ( $t['slots'] ?? array() ) as $skey => $s ) {
				unset( $s['sample'] );
				$slots[ $skey ] = $s;
			}
			$out[ $key ] = array(
				'label'       => $t['label'] ?? $key,
				'group'       => $t['group'] ?? 'page',
				'description' => $t['description'] ?? '',
				'variants'    => $variants,
				'slots'       => $slots,
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Page templates: whole pages made of sections
	 * --------------------------------------------------------------- */

	/** @var array|null */
	private $pages = null;

	/** @return array<string, array> Page template key => { label, description, title, sections[] }. */
	public function pages() {
		if ( null !== $this->pages ) {
			return $this->pages;
		}
		$this->pages = array();
		foreach ( (array) glob( NORI_FE_DIR . 'library/pages/*.json' ) as $file ) {
			$def = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			if ( is_array( $def ) && ! empty( $def['key'] ) && ! empty( $def['sections'] ) ) {
				$this->pages[ $def['key'] ] = $def;
			}
		}
		uasort( $this->pages, fn( $a, $b ) => ( $a['order'] ?? 50 ) <=> ( $b['order'] ?? 50 ) );
		return $this->pages;
	}

	public function page( $key ) {
		return $this->pages()[ $key ] ?? null;
	}

	/** @return array<string, array> Style key => { label, description }: the looks the templates come in. */
	public static function styles() {
		static $styles = null;
		if ( null === $styles ) {
			$styles = json_decode( (string) file_get_contents( NORI_FE_DIR . 'library/styles.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			$styles = is_array( $styles ) ? $styles : array();
		}
		return $styles;
	}

	/** The site's style: the one its header and footer were made in, or the first style. */
	public static function site_style() {
		$saved = (array) get_option( Site_Parts::OPTION, array() );
		$style = (string) ( $saved['style'] ?? '' );
		return isset( self::styles()[ $style ] ) ? $style : (string) array_key_first( self::styles() );
	}

	/** Page templates in one style. */
	public function pages_in( $style ) {
		return array_filter( $this->pages(), fn( $p ) => ( $p['style'] ?? '' ) === $style );
	}

	/** The screenshot shipped for a page template (or the site header and footer), if there is one. */
	public static function screenshot_url( $key ) {
		$file = 'assets/templates/' . sanitize_key( $key ) . '.jpg';
		return file_exists( NORI_FE_DIR . $file ) ? NORI_FE_URL . $file : '';
	}

	/**
	 * What the site already knows about itself, for slots of the same name: the business name from
	 * the site title, the email from WordPress's settings. Everything else keeps its sample text.
	 *
	 * @param bool $email Fill email slots with WordPress's admin email. The MCP abilities pass false:
	 *                    on a copied site that's whoever set the site up, not the business's address.
	 */
	public static function site_details( $email = true ) {
		$name = get_bloginfo( 'name' );
		return array_filter(
			array(
				'business_name' => $name,
				'email'         => $email ? get_option( 'admin_email' ) : '',
				'legal_line'    => '© ' . gmdate( 'Y' ) . ( $name ? ' ' . $name : '' ),
			)
		);
	}

	/**
	 * Make a draft page from a page template.
	 *
	 * @param string $key   Page template key.
	 * @param array  $args  'title' to override the page title; 'content' => [ section index => slot values ]
	 *                      to change what the template fills in; anything create_page() takes.
	 * @return array|WP_Error See create_page().
	 */
	public function create_from_page( $key, array $args = array() ) {
		$p = $this->page( $key );
		if ( ! $p ) {
			return new WP_Error( 'nori_template', __( 'There is no page template with that name.', 'nori-for-elementor' ) );
		}
		$title = isset( $args['title'] ) && '' !== trim( (string) $args['title'] ) ? (string) $args['title'] : ( $p['title'] ?? $p['label'] ?? $key );
		return $this->create_page( $title, $this->page_sections( $key, (array) ( $args['content'] ?? array() ) ), $args );
	}

	/**
	 * A page template's sections, each with the site's details, the template's own content and the
	 * content given for it (by section index).
	 *
	 * @param bool $email Fill email slots with WordPress's admin email (see site_details()).
	 * @return array[] [ key, variant, content ] per section; [] for an unknown template.
	 */
	public function page_sections( $key, array $content = array(), $email = true ) {
		$p = $this->page( $key );
		if ( ! $p ) {
			return array();
		}
		$details  = self::site_details( $email );
		$sections = array();
		foreach ( array_values( $p['sections'] ) as $i => $s ) {
			$tpl        = $this->get( $s['key'] ?? '' );
			$sections[] = array(
				'key'     => $s['key'] ?? '',
				'variant' => $s['variant'] ?? '',
				'content' => array_merge(
					array_intersect_key( $details, (array) ( $tpl['slots'] ?? array() ) ),
					(array) ( $s['content'] ?? array() ),
					(array) ( $content[ $i ] ?? array() )
				),
			);
		}
		return $sections;
	}

	/* ------------------------------------------------------------------
	 * Content
	 * --------------------------------------------------------------- */

	/**
	 * The content a template is built with: what was given, cleaned per slot type, with the
	 * template's sample content for anything left out (when $samples is true).
	 *
	 * @return array|WP_Error
	 */
	public function content( $key, array $given = array(), $samples = true ) {
		$t = $this->get( $key );
		if ( ! $t ) {
			return new WP_Error( 'nori_template', __( 'There is no template with that name.', 'nori-for-elementor' ) );
		}
		$out     = array();
		$missing = array();
		foreach ( (array) ( $t['slots'] ?? array() ) as $skey => $slot ) {
			$value = array_key_exists( $skey, $given ) ? $this->clean( $slot, $given[ $skey ] ) : null;
			if ( $this->blank( $value ) && $samples && array_key_exists( 'sample', $slot ) && ! array_key_exists( $skey, $given ) ) {
				$value = $this->clean( $slot, $slot['sample'] );
			}
			if ( $this->blank( $value ) && ! array_key_exists( $skey, $given ) && 'business_name' === $skey ) {
				$value = self::site_details()['business_name'] ?? null; // The site title, when nothing else is given.
			}
			if ( 'video_link' === ( $slot['type'] ?? '' ) && $this->blank( $value ) && ! $this->blank( $given[ $skey ] ?? null ) ) {
				/* translators: %s: slot name. */
				return new WP_Error( 'nori_template_video', sprintf( __( '%s must be the address of one YouTube or Vimeo video, the https address of an MP4 or WebM file, or the media library id of a video (add it with nori/add-image).', 'nori-for-elementor' ), $skey ) );
			}
			if ( $this->blank( $value ) && ! empty( $slot['required'] ) ) {
				$missing[] = $skey;
			}
			$out[ $skey ] = $value;
		}
		// A slot that only works with a module (a dark-mode logo) or with another slot is left out
		// without it, so using the slot never switches a module on by surprise.
		foreach ( (array) ( $t['slots'] ?? array() ) as $skey => $slot ) {
			if ( $this->blank( $out[ $skey ] ?? null ) ) {
				continue;
			}
			if ( ! empty( $slot['module'] ) && ! Plugin::instance()->modules->is_enabled( (string) $slot['module'] ) ) {
				$out[ $skey ]  = null;
				/* translators: 1: slot name, 2: module name. */
				$this->notes[] = sprintf( __( '%1$s was left out: it needs the %2$s module, which is off. Switch it on (Dark Mode: nori/apply-brand with a site type that has a switch), then make this again (the header: nori/site-setup header_footer with replace).', 'nori-for-elementor' ), $skey, (string) $slot['module'] );
			} elseif ( ! empty( $slot['needs'] ) && $this->blank( $out[ (string) $slot['needs'] ] ?? null ) ) {
				$out[ $skey ]  = null;
				/* translators: 1: slot name, 2: the slot it needs. */
				$this->notes[] = sprintf( __( '%1$s was left out: it needs %2$s too.', 'nori-for-elementor' ), $skey, (string) $slot['needs'] );
			}
		}
		if ( $missing ) {
			/* translators: %s: list of slot names. */
			return new WP_Error( 'nori_template_missing', sprintf( __( 'This template needs: %s.', 'nori-for-elementor' ), implode( ', ', $missing ) ), array( 'missing' => $missing ) );
		}
		return $out;
	}

	/** The words the templates bring themselves (Call us, form labels). Only the raw tree: the owner's content is filled in later. */
	private static function translate_words( array $tree ) {
		$words = array(
			'Call us'                  => __( 'Call us', 'nori-for-elementor' ),
			'Contact'                  => __( 'Contact', 'nori-for-elementor' ),
			'Email'                    => __( 'Email', 'nori-for-elementor' ),
			'Email us'                 => __( 'Email us', 'nori-for-elementor' ),
			/* translators: %s: a fax number. */
			'Fax: {fax}'               => sprintf( __( 'Fax: %s', 'nori-for-elementor' ), '{fax}' ),
			'Get directions'           => __( 'Get directions', 'nori-for-elementor' ),
			'Hours'                    => __( 'Hours', 'nori-for-elementor' ),
			'Menu'                     => __( 'Menu', 'nori-for-elementor' ),
			'Message'                  => __( 'Message', 'nori-for-elementor' ),
			'More'                     => __( 'More', 'nori-for-elementor' ),
			/* translators: %s: the name of a form field. */
			'{item.label} (optional)'  => sprintf( __( '%s (optional)', 'nori-for-elementor' ), '{item.label}' ),
			/* translators: %s: the name of a service. */
			'More about {item.title}'  => sprintf( __( 'More about %s', 'nori-for-elementor' ), '{item.title}' ),
			'Name'                     => __( 'Name', 'nori-for-elementor' ),
			'Pause'                    => __( 'Pause', 'nori-for-elementor' ),
			'Phone (optional)'         => __( 'Phone (optional)', 'nori-for-elementor' ),
			'Play'                     => __( 'Play', 'nori-for-elementor' ),
			'Send message'             => __( 'Send message', 'nori-for-elementor' ),
			'Send us an email and we\'ll get back to you.' => __( 'Send us an email and we\'ll get back to you.', 'nori-for-elementor' ),
			'Sorry, that didn\'t send. Please try again, or call us.' => __( 'Sorry, that didn\'t send. Please try again, or call us.', 'nori-for-elementor' ),
			'Thanks! Your message is on its way.' => __( 'Thanks! Your message is on its way.', 'nori-for-elementor' ),
			'Watch the video'          => __( 'Watch the video', 'nori-for-elementor' ),
			'Your booking calendar shows here: a Google Calendar appointment page, a Calendly page or a Mindbody widget.' => __( 'Your booking calendar shows here: a Google Calendar appointment page, a Calendly page or a Mindbody widget.', 'nori-for-elementor' ),
		);
		$walk = function ( array $node, $in_link = false ) use ( &$walk, $words ) {
			foreach ( $node as $key => $value ) {
				if ( is_array( $value ) ) {
					$node[ $key ] = $walk( $value, 'link' === $key );
				} elseif ( ( 'text' === $key || ( $in_link && 'label' === $key ) ) && isset( $words[ $value ] ) ) {
					$node[ $key ] = $words[ $value ]; // Not "label" elsewhere: that's the element's name in the editor.
				}
			}
			return $node;
		};
		return $walk( $tree );
	}

	/** The slots a variant shows, read from its tree: array( 'heading' => true, 'items' => true, 'items.icon' => true ). */
	private function used_slots( $key, $variant ) {
		$used = array();
		$walk = function ( $node, array $lists ) use ( &$walk, &$used ) {
			$add = function ( $path ) use ( &$used, $lists ) {
				$parts = explode( '.', explode( '|', (string) $path )[0] );
				if ( isset( $lists[ $parts[0] ] ) ) {
					$parts[0] = $lists[ $parts[0] ]; // "item.icon" in a loop over "items".
				}
				$used[ $parts[0] ] = true;
				$field             = array_values( array_filter( array_slice( $parts, 1 ), fn( $p ) => ! is_numeric( $p ) ) );
				if ( $field ) {
					$used[ $parts[0] . '.' . $field[0] ] = true;
				}
			};
			if ( is_string( $node ) && preg_match_all( '/\{([a-z0-9_.|]+)\}/i', $node, $m ) ) {
				array_map( $add, $m[1] );
			}
			if ( ! is_array( $node ) ) {
				return;
			}
			if ( isset( $node['each'] ) ) {
				$add( $node['each'] );
				$lists[ $node['as'] ?? 'item' ] = $node['each'];
				$walk( array_diff_key( $node, array( 'each' => 1 ) ), $lists );
				return;
			}
			foreach ( $node as $k => $v ) {
				if ( 'if' === $k || 'unless' === $k ) {
					array_map( $add, (array) $v );
				} else {
					$walk( $v, $lists );
				}
			}
		};
		$walk( $this->get( $key )['variants'][ $variant ]['tree'] ?? array(), array() );
		return $used;
	}

	/** Which of the slots someone gave (their own content only, before details and samples are added) this variant doesn't show, slots no style has included. */
	public function unshown_slots( $key, $variant, array $given ) {
		$used = $this->used_slots( $key, $variant );
		$out  = array_map( 'strval', array_keys( array_diff_key( $given, (array) ( $this->get( $key )['slots'] ?? array() ) ) ) );
		foreach ( (array) ( $this->get( $key )['slots'] ?? array() ) as $slot => $def ) {
			if ( $this->blank( $given[ $slot ] ?? null ) || ( ! empty( $def['required'] ) && ! isset( $used[ $slot ] ) ) ) {
				continue; // Not given, or asked for by every style (a reviews heading) and shown by some.
			}
			if ( ! isset( $used[ $slot ] ) ) {
				$out[] = $slot;
				continue;
			}
			foreach ( array_keys( (array) ( $def['fields'] ?? array() ) ) as $field ) {
				if ( ! isset( $used[ "$slot.$field" ] ) && array_filter( array_column( array_filter( (array) $given[ $slot ], 'is_array' ), $field ) ) ) {
					$out[] = "$slot.$field";
				}
			}
		}
		return $out;
	}

	private function blank( $value ) {
		return null === $value || '' === $value || array() === $value;
	}

	/** Clean one value for its slot type. */
	private function clean( array $slot, $value ) {
		$type = $slot['type'] ?? 'text';
		switch ( $type ) {
			case 'text':
				return is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : null;
			case 'textarea':
				return is_scalar( $value ) ? trim( sanitize_textarea_field( (string) $value ) ) : null;
			case 'url':
				return is_scalar( $value ) ? self::clean_url( (string) $value ) : null;
			case 'icon':
				$name = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
				return in_array( $name, self::icons(), true ) ? $name : ( $slot['default'] ?? 'check' );
			case 'image':
				if ( is_numeric( $value ) && (int) $value > 0 ) {
					return array( 'id' => (int) $value );
				}
				if ( is_array( $value ) && ! empty( $value['id'] ) && is_numeric( $value['id'] ) ) {
					return array( 'id' => (int) $value['id'] );
				}
				$url = is_array( $value ) ? ( $value['url'] ?? '' ) : $value;
				$url = is_scalar( $url ) ? esc_url_raw( (string) $url, array( 'http', 'https' ) ) : '';
				return $url ? array( 'url' => $url ) : null;
			case 'video':
				// An attachment id, an https address, or "sample" for the loop that ships with Nori.
				if ( 'sample' === $value ) {
					return array( 'url' => NORI_FE_URL . self::SAMPLE_VIDEO );
				}
				if ( is_numeric( $value ) && (int) $value > 0 ) {
					return array( 'id' => (int) $value );
				}
				if ( is_array( $value ) && ! empty( $value['id'] ) && is_numeric( $value['id'] ) ) {
					return array( 'id' => (int) $value['id'] );
				}
				$url = is_array( $value ) ? ( $value['url'] ?? '' ) : $value;
				$url = is_scalar( $url ) ? esc_url_raw( (string) $url, array( 'http', 'https' ) ) : '';
				return $url ? array( 'url' => $url ) : null;
			case 'link':
				if ( ! is_array( $value ) ) {
					return null;
				}
				$label = isset( $value['label'] ) && is_scalar( $value['label'] ) ? trim( sanitize_text_field( (string) $value['label'] ) ) : '';
				$url   = isset( $value['url'] ) && is_scalar( $value['url'] ) ? self::clean_url( (string) $value['url'] ) : '';
				return '' === $label ? null : array(
					'label' => $label,
					'url'   => '' === $url ? '#' : $url,
				);
			case 'video_link':
				return is_scalar( $value ) ? self::video_page( (string) $value ) : null;
			case 'long_text':
				return is_scalar( $value ) ? $this->text_blocks( (string) $value ) : null;
			case 'bool':
				return in_array( $value, array( true, 1, '1', 'true', 'yes' ), true ) ? true : null;
			case 'choices':
				// A list of short texts, or one text with commas between them.
				$value = is_scalar( $value ) ? explode( ',', (string) $value ) : $value;
				$value = array_map( fn( $v ) => is_scalar( $v ) ? trim( sanitize_text_field( (string) $v ) ) : '', is_array( $value ) ? $value : array() );
				return array_slice( array_values( array_unique( array_filter( $value, 'strlen' ) ) ), 0, 20 );
			case 'list':
				if ( ! is_array( $value ) ) {
					return null;
				}
				$fields = (array) ( $slot['fields'] ?? array() );
				$items  = array();
				$photos = in_array( 'image', array_column( $fields, 'type' ), true ); // There, an empty item is a placeholder to replace.
				foreach ( array_values( $value ) as $item ) {
					if ( ! is_array( $item ) ) {
						continue;
					}
					$row = array();
					foreach ( $fields as $fkey => $field ) {
						$row[ $fkey ] = array_key_exists( $fkey, $item ) ? $this->clean( $field, $item[ $fkey ] ) : null;
					}
					if ( $photos || array_filter( $row, fn( $v ) => ! $this->blank( $v ) ) ) { // Elsewhere it would leave an empty card or a lone icon.
						$items[] = $row;
					}
				}
				if ( isset( $slot['max'] ) ) {
					$items = array_slice( $items, 0, (int) $slot['max'] );
				}
				return $items;
		}
		return null;
	}

	/**
	 * The address of a video a visitor clicks to watch, or '': a YouTube or Vimeo video (rebuilt from its id, so
	 * nothing else in the address is kept), an MP4 or WebM file by its https address or media library id, or
	 * "sample" for the loop that ships with Nori.
	 */
	public static function video_page( $value ) {
		$value = trim( $value );
		if ( 'sample' === $value ) {
			return NORI_FE_URL . self::SAMPLE_VIDEO;
		}
		if ( ctype_digit( $value ) ) {
			$file = 0 === strpos( (string) get_post_mime_type( (int) $value ), 'video/' ) ? wp_get_attachment_url( (int) $value ) : '';
			return $file ? (string) $file : '';
		}
		$url  = esc_url_raw( $value, array( 'http', 'https' ) );
		$host = preg_replace( '/^(www|m|music|player)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$arg = fn( $k ) => isset( $query[ $k ] ) && is_scalar( $query[ $k ] ) ? (string) $query[ $k ] : '';
		if ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be' ), true ) ) {
			$id = 'youtu.be' === $host ? trim( $path, '/' ) : ( preg_match( '#^/(?:embed|v|shorts|live)/([^/]+)#', $path, $m ) ? $m[1] : $arg( 'v' ) );
			if ( ! preg_match( '/^[\w-]{11}$/', $id ) ) {
				return '';
			}
			$start = (int) ( '' !== $arg( 't' ) ? $arg( 't' ) : $arg( 'start' ) );
			return 'https://www.youtube.com/watch?v=' . $id . ( $start > 0 ? '&t=' . $start : '' );
		}
		if ( 'vimeo.com' === $host ) {
			if ( ! preg_match( '#/(\d{5,})(?:/([A-Za-z0-9]+))?/?$#', $path, $m ) ) {
				return '';
			}
			$hash = $m[2] ?? $arg( 'h' ); // An unlisted video only plays with its hash.
			return 'https://vimeo.com/' . $m[1] . ( preg_match( '/^[A-Za-z0-9]+$/', $hash ) ? '/' . $hash : '' );
		}
		return 0 === strpos( $url, 'https://' ) && preg_match( '/\.(mp4|webm)$/i', $path ) ? $url : '';
	}

	/**
	 * Long text (a policy, a disclosure, terms) as blocks for the template to lay out one by one, each an
	 * element of its own in Elementor. It reads simple Markdown: ## and ### headings, paragraphs with an empty
	 * line between them, "- " bullet points, "1. " numbered points, and **bold**, *italic* and [text](address)
	 * inside them. HTML isn't used: tags are removed, and the notes say so.
	 *
	 * @return array[] array( 'h2'|'h3'|'p' => html, 'top' => space above a heading ), or
	 *                 array( 'list'|'numbers' => array( array( 'num', 'text' ) ) ).
	 */
	private function text_blocks( $text ) {
		$text = str_replace( array( "\r\n", "\r" ), "\n", wp_check_invalid_utf8( $text ) );
		$text = (string) preg_replace( '/[\x00-\x08\x0b\x0c\x0e-\x1f]/', '', $text );
		$text = (string) preg_replace( '#<((?:https?://|[^\s<>@"\'=/]+@)[^\s<>"\']+)>#i', '$1', $text ); // Markdown's <https://…>.
		if ( preg_match( '#</?[a-z][^>]*>#i', $text ) ) {
			$text          = (string) preg_replace( array( '#<br\s*/?>#i', '#</(?:p|div|li|h[1-6]|tr|ul|ol|blockquote)>#i' ), array( "\n", "\n\n" ), $text );
			$this->notes[] = __( 'The text had HTML in it: the tags were removed and the words kept. For headings, lists, bold and links, give simple Markdown instead.', 'nori-for-elementor' );
		}
		$text   = wp_strip_all_tags( wp_pre_kses_less_than( $text ) );
		$blocks = array();
		$open   = false; // Whether a plain line carries on the block before it.
		foreach ( explode( "\n", $text ) as $line ) {
			$line = trim( (string) preg_replace( '/^\s*>\s?/', '', $line ) );
			$last = count( $blocks ) - 1;
			if ( '' === $line || preg_match( '/^([-*_])(?:\s*\1){2,}$/', $line ) ) {
				$open = false;
			} elseif ( preg_match( '/^(#{1,6})\s+(.+?)\s*#*$/', $line, $m ) ) {
				$blocks[] = array(
					( strlen( $m[1] ) < 3 ? 'h2' : 'h3' ) => $m[2],
					'top'                                 => $blocks ? '18px' : '0px',
				);
				$open     = false;
			} elseif ( preg_match( '/^(?:[-*•]|(\d{1,3}[.)]))\s+(.+)$/u', $line, $m ) ) {
				$kind = '' === $m[1] ? 'list' : 'numbers';
				if ( ! isset( $blocks[ $last ][ $kind ] ) ) {
					$blocks[] = array( $kind => array() );
					++$last;
				}
				$blocks[ $last ][ $kind ][] = array(
					'num'  => $m[1],
					'text' => $m[2],
				);
				$open = true;
			} elseif ( ! $open ) {
				$blocks[] = array( 'p' => $line );
				$open     = true;
			} elseif ( isset( $blocks[ $last ]['p'] ) ) {
				$blocks[ $last ]['p'] .= "\n" . $line;
			} else {
				$kind = (string) array_key_first( $blocks[ $last ] );
				$blocks[ $last ][ $kind ][ count( $blocks[ $last ][ $kind ] ) - 1 ]['text'] .= ' ' . $line;
			}
		}
		foreach ( $blocks as $i => $block ) {
			foreach ( $block as $kind => $value ) {
				if ( is_array( $value ) ) {
					$blocks[ $i ][ $kind ] = array_map( fn( $item ) => array( 'text' => $this->text_html( $item['text'] ) ) + $item, $value );
				} elseif ( 'top' !== $kind ) {
					$blocks[ $i ][ $kind ] = $this->text_html( $value );
				}
			}
		}
		return $blocks;
	}

	/** One paragraph, heading or point of a long text as HTML: escaped, then **bold**, *italic*, links and line breaks. */
	private function text_html( $text ) {
		$links = array();
		$text  = (string) preg_replace_callback(
			'/(!?)\[([^\[\]]+)\]\(\s*((?:[^\s()<>]|\([^\s()<>]*\))+)(?:\s+[^()]*)?\)/u',
			function ( $m ) use ( &$links ) {
				$url = '' === $m[1] ? self::clean_url( html_entity_decode( $m[3], ENT_QUOTES ) ) : '';
				if ( '' === $url || '#' === $url ) {
					/* translators: %s: the words of a link. */
					$this->notes[] = sprintf( __( 'In the text, "%s" stayed plain words: links go to https addresses, mailto:, tel:, #anchors or pages of this site, and pictures aren\'t shown.', 'nori-for-elementor' ), $m[2] );
					return $m[2];
				}
				// Marked with control characters, so nothing in the address is taken for bold or italic.
				// Elementor shows a link in a paragraph like the words around it: underlined, it reads as one.
				$links[ "\x02" . count( $links ) . "\x03" ] = '<a href="' . esc_url( $url ) . '"><u>';
				return array_key_last( $links ) . $m[2] . "\x04";
			},
			$text
		);
		$text = (string) preg_replace(
			array( '/\*\*(?=\S)(.+?)(?<=\S)\*\*/su', '/(?<![\w*])\*(?=[^\s*])([^*]+?)(?<=\S)\*(?![\w*])/u' ),
			array( '<strong>$1</strong>', '<em>$1</em>' ),
			esc_html( $text )
		);
		return strtr( $text, $links + array( "\x04" => '</u></a>', "\n" => '<br>' ) );
	}

	/** Links: http(s), mail, phone, a page anchor (#services) or a path on this site. */
	public static function clean_url( $url ) {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		if ( preg_match( '/^#[A-Za-z][A-Za-z0-9_-]*$/', $url ) || '#' === $url ) {
			return $url;
		}
		if ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
			return esc_url_raw( home_url( $url ) );
		}
		return (string) esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
	}

	/* ------------------------------------------------------------------
	 * Building
	 * --------------------------------------------------------------- */

	/**
	 * Build a template into Elementor element data. Imports the Nori classes and color variables it
	 * uses first, so the section looks right straight away and stays connected to them.
	 *
	 * @param string $key     Template key.
	 * @param string $variant Variant key ('' = the site's style, or the first one).
	 * @param array  $content Slot values (see content()).
	 * @param array  $args    'samples' (bool, default true): fill what's left out with sample content.
	 * @return array|WP_Error { elements: array, variant: string, classes: string[], warnings: string[] }
	 */
	public function build( $key, $variant = '', array $content = array(), array $args = array() ) {
		if ( '' !== Plugin::templates_need() ) {
			return new WP_Error( 'nori_template_elementor', Plugin::templates_need() );
		}
		if ( ! Plugin::atomic_available() ) {
			return new WP_Error( 'nori_template_atomic', __( 'Templates need Elementor\'s Atomic editor (Elementor 4).', 'nori-for-elementor' ) );
		}
		$t = $this->get( $key );
		if ( ! $t ) {
			return new WP_Error( 'nori_template', __( 'There is no template with that name.', 'nori-for-elementor' ) );
		}
		if ( '' === $variant && isset( $t['variants'][ self::site_style() ] ) ) {
			$variant = self::site_style(); // No variant asked for: the site's style.
		}
		if ( '' === $variant || ! isset( $t['variants'][ $variant ] ) ) {
			if ( '' !== $variant ) {
				/* translators: %s: variant name. */
				return new WP_Error( 'nori_template_variant', sprintf( __( 'This template has no "%s" variant.', 'nori-for-elementor' ), $variant ) );
			}
			$variant = (string) array_key_first( $t['variants'] );
		}
		$this->notes = array();
		$values      = $this->content( $key, $content, $args['samples'] ?? true );
		if ( is_wp_error( $values ) ) {
			return $values;
		}

		$tree = (array) ( $t['variants'][ $variant ]['tree'] ?? array() );
		// "scroll-anim" stands for the site's scroll animation: Slide-Fade-Blur when it's on, else Exit-Fade-Up.
		$anim = Plugin::instance()->modules->is_enabled( 'slide-fade-blur' ) ? 'slide-fade-blur' : 'exit-fade-up';
		$tree = json_decode( str_replace( '"scroll-anim"', '"' . $anim . '"', (string) wp_json_encode( $tree ) ), true );
		$tree = self::translate_words( (array) $tree );

		// "_samples" lets a template show a placeholder in sample content and leave it out otherwise.
		$scope = array(
			'content'      => $values,
			'_samples'     => ( $args['samples'] ?? true ) ? '1' : '',
			// The booking section's button when no cta is given.
			'_book_online' => __( 'Book online', 'nori-for-elementor' ),
			// The header's light/dark button: only on a site whose visitors can switch, so making a header never switches Dark Mode on.
			'_dark_switch' => Plugin::instance()->modules->is_enabled( 'dark-mode' ) ? '1' : '',
			// A long text's own headings sit one level under the section's, when it has one.
			'_h2'          => $this->blank( $values['heading'] ?? null ) ? 'h2' : 'h3',
			'_h3'          => $this->blank( $values['heading'] ?? null ) ? 'h3' : 'h4',
			'_lists'       => $this->has_lists() ? '1' : '',
		);

		if ( false !== strpos( (string) wp_json_encode( $tree ), '"e-form"' ) ) {
			$scope['_uid']  = substr( self::new_id(), 0, 5 );
			$scope['_form'] = $this->form_ready( $values['email'] ?? '' ) ? '1' : '';

			$scope['content']['extra_fields'] = $this->form_fields( (array) ( $values['extra_fields'] ?? array() ), '' !== $scope['_form'] );
		}

		// Classes and variables first, so references point at real Elementor ids. A first pass finds
		// the classes on the parts that will show: a part left out by "if" adds no class to the site.
		$class_keys = array();
		$var_keys   = array();
		$this->collect( $tree, $class_keys, $var_keys );
		$unknown = array_diff( array_keys( $class_keys ), array_keys( $this->library->classes() ) );
		if ( $unknown ) {
			/* translators: %s: list of class names. */
			return new WP_Error( 'nori_template_class', sprintf( __( 'Unknown Nori classes in this template: %s.', 'nori-for-elementor' ), implode( ', ', $unknown ) ) );
		}
		$notes                  = $this->notes;
		$this->rendered_classes = array();
		$this->class_ids        = array();
		$this->converter        = new Style_Converter( Style_Schema::get(), $this->variables->reference_map() );
		$this->render_nodes( $tree, $scope );
		$this->notes = $notes;
		$class_keys  = array_intersect_key( $class_keys, $this->rendered_classes );
		$prepared    = $this->prepare( array_keys( $class_keys ), array_keys( $var_keys ) );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}

		$this->errors           = array();
		$this->rendered_classes = array();
		$elements               = $this->render_nodes( $tree, $scope );
		// Only modules whose classes ended up on the page: a part left out by "if" switches nothing on.
		// The scroll animation is the site's choice: motion_defaults() switches it on for new pages, not every section.
		$this->switch_on_modules( array_diff( array_keys( $this->rendered_classes ), array( $anim ) ) );
		if ( $elements && ! empty( $t['anchor'] ) && empty( $args['no_anchor'] ) ) {
			$this->set_anchor( $elements[0], (string) ( $args['anchor'] ?? $t['anchor'] ) );
		}
		$this->validate( $elements );
		if ( $this->errors ) {
			return new WP_Error( 'nori_template_invalid', __( 'Elementor did not accept this section.', 'nori-for-elementor' ) . ' ' . implode( ' ', array_slice( $this->errors, 0, 3 ) ), array( 'errors' => $this->errors ) );
		}
		return array(
			'elements' => $elements,
			'variant'  => $variant,
			'classes'  => array_keys( $class_keys ),
			'warnings' => array_merge( $prepared, $this->notes ),
		);
	}

	/**
	 * Whether a message form can be made: Elementor Pro's Atomic form fields are there (its forms work
	 * without a license too) and there's a real address to send to. Elementor falls back to WordPress's
	 * admin email without one, so a form is never made that way. Says why in the notes when not.
	 */
	private function form_ready( $email ) {
		foreach ( array( 'e-form', 'e-form-label', 'e-form-input', 'e-form-textarea', 'e-form-submit-button', 'e-form-success-message', 'e-form-error-message' ) as $type ) {
			$class = $this->element_class( $type );
			// Without Pro, Elementor registers a stand-in for e-form that only advertises it.
			if ( ! $class || ( 'e-form' === $type && ! isset( $class::get_props_schema()['email'] ) ) ) {
				$this->notes[] = __( 'The contact form needs Elementor Pro 4 (its Atomic form elements), so this section has an email button instead. With Elementor Pro active, make the section again.', 'nori-for-elementor' );
				return false;
			}
		}
		if ( ! is_email( (string) $email ) ) {
			$this->notes[] = __( 'The contact form was left out: email must be one full address, like hello@yourbusiness.com. The section has an email button instead.', 'nori-for-elementor' );
			return false;
		}
		if ( preg_match( '/@example\.(com|org|net)$/i', (string) $email ) ) {
			$this->notes[] = __( 'The contact form sends to a sample address (example.com), so nobody gets the messages. Put the business\'s own address in the form\'s Email settings, or give email.', 'nori-for-elementor' );
		} else {
			/* translators: %s: email address. */
			$this->notes[] = sprintf( __( 'The contact form emails each message to %s. Send a test message once the page is published, and switch on Form Spam Protection to keep bots out.', 'nori-for-elementor' ), $email );
		}
		return true;
	}

	/** The form's extra fields that can be made: each needs a label, and a list of options needs Elementor Pro's select. */
	private function form_fields( array $fields, $form ) {
		$fields = array_values( array_filter( $fields, fn( $f ) => ! $this->blank( $f['label'] ?? null ) ) );
		$select = $this->element_class( 'e-form-select' );
		if ( $select && isset( $select::get_props_schema()['options'] ) ) {
			return $fields;
		}
		foreach ( $fields as $i => $f ) {
			if ( $form && ! $this->blank( $f['options'] ?? null ) ) {
				/* translators: %s: the name of a form field. */
				$this->notes[] = sprintf( __( 'This Elementor Pro version has no select field, so visitors type their answer to "%s".', 'nori-for-elementor' ), $f['label'] );
			}
			$fields[ $i ]['options'] = null;
		}
		return $fields;
	}

	/** What an "each" repeats: one node, or a list of them (for example a linked and a plain version, each with "if"). */
	private static function each_nodes( array $each ) {
		$nodes = (array) ( $each['node'] ?? array() );
		return isset( $nodes[0] ) ? $nodes : array( $nodes );
	}

	/** Every global class and var() variable a tree uses. */
	private function collect( array $nodes, array &$classes, array &$vars ) {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( isset( $node['each'] ) ) {
				$this->collect( self::each_nodes( $node ), $classes, $vars );
				continue;
			}
			foreach ( (array) ( $node['classes'] ?? array() ) as $c ) {
				$classes[ (string) $c ] = true;
			}
			if ( 'button' === ( $node['el'] ?? '' ) ) {
				if ( empty( $node['classes'] ) ) {
					$classes['btn-primary'] = true;
				}
			}
			preg_match_all( '/var\(([a-z0-9-]+)\)/', (string) wp_json_encode( $node['css'] ?? array() ), $m );
			foreach ( $m[1] as $v ) {
				$vars[ $v ] = true;
			}
			$this->collect( (array) ( $node['children'] ?? array() ), $classes, $vars );
		}
	}

	/**
	 * Import the classes and variables a template needs. Classes that already exist are linked and
	 * left alone (the site's edits stay). Returns warnings (e.g. size variables without Pro).
	 *
	 * @return string[]|WP_Error
	 */
	private function prepare( array $class_keys, array $var_keys ) {
		$library  = $this->library->classes();
		$unknown  = array_diff( $class_keys, array_keys( $library ) );
		$warnings = array();
		if ( $unknown ) {
			/* translators: %s: list of class names. */
			return new WP_Error( 'nori_template_class', sprintf( __( 'Unknown Nori classes in this template: %s.', 'nori-for-elementor' ), implode( ', ', $unknown ) ) );
		}
		$known_vars = array_intersect( $var_keys, array_keys( $this->library->variables() ) );
		if ( $known_vars ) {
			$this->variables->import( $known_vars );
		}
		if ( $class_keys ) {
			$r = $this->classes->import( $class_keys );
			if ( ! empty( $r['errors'] ) ) {
				return new WP_Error( 'nori_template_import', reset( $r['errors'] ) );
			}
		}
		$status = $this->classes->status();
		if ( is_wp_error( $status ) ) {
			return $status;
		}
		$this->class_ids = array();
		foreach ( $class_keys as $k ) {
			if ( empty( $status[ $k ]['id'] ) ) {
				/* translators: %s: class name. */
				$warnings[] = sprintf( __( '%s could not be added to Elementor, so it was left off.', 'nori-for-elementor' ), $k . '-np' );
				continue;
			}
			$this->class_ids[ $k ] = (string) $status[ $k ]['id'];
		}
		$this->converter = new Style_Converter( Style_Schema::get(), $this->variables->reference_map() );
		return $warnings;
	}

	/**
	 * Switch on the modules whose classes a template uses (Background Video, Fit Text...), so the
	 * section works as soon as it's on the page. Modules that are already on are left alone.
	 */
	private function switch_on_modules( array $class_keys ) {
		$mods = Plugin::instance()->modules;
		$on   = array();
		foreach ( $this->library->classes() as $key => $c ) {
			if ( in_array( $key, $class_keys, true ) && ! empty( $c['module'] ) && ! $mods->is_enabled( $c['module'] ) ) {
				$on[ $c['module'] ] = true;
			}
		}
		if ( $on ) {
			( new Admin( Plugin::instance() ) )->app()->save( array( 'modules' => array( 'enabled' => $on ) ) );
		}
	}

	/** @return array[] Elementor element data. */
	private function render_nodes( array $nodes, array $scope ) {
		$out = array();
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( isset( $node['each'] ) ) {
				$list = $this->lookup( (string) $node['each'], $scope );
				$as   = (string) ( $node['as'] ?? 'item' );
				$list = is_array( $list ) ? array_values( $list ) : array();
				// "from" and "limit" take part of the list, so the first item can be laid out on its own.
				$from = max( 0, (int) ( $node['from'] ?? 0 ) );
				$list = array_slice( $list, $from, isset( $node['limit'] ) ? max( 0, (int) $node['limit'] ) : null, true );
				$pos  = 0;
				foreach ( $list as $i => $item ) {
					$inner           = $scope;
					$inner[ $as ]    = $item;
					$inner['_index'] = $i;
					if ( isset( $node['fill'] ) ) {
						$inner = array_merge( $inner, self::fill_spans( (array) $node['fill'], $pos++, count( $list ) ) );
					}
					$out             = array_merge( $out, $this->render_nodes( self::each_nodes( $node ), $inner ) );
				}
				continue;
			}
			if ( isset( $node['if'] ) && ! $this->any_set( (array) $node['if'], $scope ) ) {
				continue;
			}
			if ( isset( $node['unless'] ) && $this->any_set( (array) $node['unless'], $scope ) ) {
				continue;
			}
			$el = $this->render_node( $node, $scope );
			if ( $el ) {
				$out[] = $el;
			}
		}
		return $out;
	}

	/**
	 * Grid spans that leave no gaps, whatever the number of items: "_span", "_rowspan" (desktop) and
	 * "_span_m" (mobile) for the item at $pos of $n, for css like "grid-column": "{_span}".
	 * $fill: 'cols' (desktop columns), 'mobile_cols', 'height' and 'tall' ("_height" for one-row and stretched
	 * items), and optionally 'beside' => [ cols, rows ]: an
	 * area next to a large first item that the first items fill before the full-width rows start.
	 * For photos: 'no_strips' with 'beside' keeps each one at a photo's shape, and a grid without a large
	 * first item takes 'photos' => [ height, taller ] instead (see photo_spans()). Both take 'photos_mobile',
	 * the heights ("_height_m") of a photo in half the row and in all of it. On tablets ("_height_t") it's
	 * 'tablet_heights' (by columns spanned) and 'photos_tablet'.
	 */
	public static function fill_spans( array $fill, $pos, $n ) {
		if ( isset( $fill['photos'] ) ) {
			return self::photo_spans( $fill, $pos, $n );
		}
		$cols = max( 1, (int) ( $fill['cols'] ?? 3 ) );
		$row  = 1;
		if ( isset( $fill['beside'] ) ) {
			list( $bc, $br ) = array_map( 'intval', (array) $fill['beside'] );
			$cells           = $bc * $br;
			$whole           = ! empty( $fill['no_strips'] );
			if ( $whole && $n > $cells && 1 === ( $n - $cells ) % $cols ) {
				--$cells; // One would be left alone in the last row: two share it instead.
			}
			if ( $whole && $n === $bc ) {
				$span = $bc; // One above the other, not two tall slivers side by side.
			} elseif ( $pos < min( $n, $cells ) ) {
				$in   = min( $n, $cells );
				$span = self::last_row_span( $pos, $in, $bc );
				// A single row beside the large item stretches to its full height.
				$row = (int) ceil( $in / $bc ) < $br ? $br : 1;
			} else {
				$span = self::last_row_span( $pos - $cells, $n - $cells, $cols );
			}
		} else {
			$span = self::last_row_span( $pos, $n, $cols );
		}
		$mobile = self::last_row_span( $pos, $n, max( 1, (int) ( $fill['mobile_cols'] ?? 2 ) ) );
		return array(
			'_span'     => 'span ' . $span,
			'_rowspan'  => 'span ' . $row,
			// 'height' for a normal tile; a tile stretched over several rows takes 'tall'.
			'_height'   => (string) ( $row > 1 ? ( $fill['tall'] ?? '100%' ) : ( $fill['height'] ?? 'auto' ) ),
			'_height_t' => (string) ( $row > 1 ? ( $fill['tall'] ?? '100%' ) : ( $fill['tablet_heights'][ $span - 1 ] ?? $fill['height'] ?? 'auto' ) ),
			'_span_m'   => 'span ' . $mobile,
			'_height_m' => (string) ( $fill['photos_mobile'][ $mobile - 1 ] ?? 'auto' ),
		);
	}

	/**
	 * Spans and heights for photos in a grid of six columns (two on phones): three to a row, and the last
	 * two or four go two to a row, taller, so no photo is stretched into a strip across the page.
	 */
	private static function photo_spans( array $fill, $pos, $n ) {
		$left   = $n % 3;
		$pairs  = 1 === $left ? 4 : $left; // One left over: it shares two rows of two with the three before it.
		$half   = $pairs && $pos >= $n - $pairs;
		$mobile = self::last_row_span( $pos, $n, 2 );
		return array(
			'_span'     => 'span ' . ( 1 === $n ? 6 : ( $half ? 3 : 2 ) ),
			'_height'   => (string) $fill['photos'][ $half ? 1 : 0 ],
			'_height_t' => (string) ( $fill['photos_tablet'] ?? $fill['photos'] )[ $half ? 1 : 0 ],
			'_span_m'   => 'span ' . $mobile,
			'_height_m' => (string) $fill['photos_mobile'][ $mobile - 1 ],
		);
	}

	/** How many columns the item at $pos spans so that the last of $n rows is full. */
	private static function last_row_span( $pos, $n, $cols ) {
		$left = $n % $cols;
		if ( 0 === $left || $pos < $n - $left ) {
			return 1;
		}
		$j = $pos - ( $n - $left );
		return intdiv( $cols, $left ) + ( $j < $cols % $left ? 1 : 0 );
	}

	private function render_node( array $node, array $scope ) {
		$type = (string) ( $node['el'] ?? '' );

		// A button is a flexbox link with a paragraph label (and an optional icon), so the label and
		// icon can each be styled and animated on their own.
		if ( 'button' === $type ) {
			$link = $this->fill( $node['link'] ?? '', $scope );
			if ( is_array( $link ) ) {
				$label = $link['label'] ?? '';
				$url   = $link['url'] ?? '#';
			} else {
				$label = $this->fill( $node['text'] ?? '', $scope );
				$url   = $link;
			}
			if ( $this->blank( $label ) ) {
				return null;
			}
			$children = array(
				array(
					'el'   => 'e-paragraph',
					'text' => $label,
					'css'  => array( 'desktop' => array( 'margin' => '0px' ) ),
				),
			);
			if ( ! empty( $node['icon'] ) ) {
				$children[] = array(
					'el'      => 'e-svg',
					'icon'    => $node['icon'],
					'css'     => array(
						'desktop' => array(
							'width'  => '18px',
							'height' => '18px',
						),
					),
				);
			}
			return $this->render_node(
				array(
					'el'       => 'e-flexbox',
					'label'    => $node['label'] ?? __( 'Button', 'nori-for-elementor' ),
					'tag'      => 'a',
					'link'     => is_string( $url ) && '' !== $url ? $url : '#',
					'classes'  => $node['classes'] ?? array( 'btn-primary' ),
					// Elementor gives flexboxes a full width; a button is as wide as its label.
					'css'      => array_replace_recursive( array( 'desktop' => array( 'flex-direction' => 'row', 'width' => 'auto' ) ), (array) ( $node['css'] ?? array() ) ),
					'children' => $children,
				),
				$scope
			);
		}

		// A booking calendar: Elementor's HTML widget in a flexbox, with code Nori writes itself from
		// a Google Calendar or Calendly address or a Mindbody widget id (never code from the content).
		if ( 'booking' === $type ) {
			$url   = $this->fill( $node['url'] ?? '', $scope );
			$mb_id = $this->fill( $node['mindbody_id'] ?? '', $scope );
			if ( ! $this->blank( $mb_id ) && $this->blank( $url ) && $this->blank( $this->fill( $node['cta'] ?? '', $scope ) ) ) {
				$this->notes[] = __( 'This booking section has no button: give cta, a link to your Mindbody booking page, so visitors can book when the schedule can\'t load (blocked scripts, or a page saved without embedded code).', 'nori-for-elementor' );
			}
			$html = $this->booking_html( $url, $mb_id, $this->fill( $node['mindbody_type'] ?? '', $scope ) );
			if ( '' === $html ) {
				return null;
			}
			$box = $this->render_node(
				array(
					'el'      => 'e-flexbox',
					'label'   => $node['label'] ?? __( 'Booking', 'nori-for-elementor' ),
					'classes' => $node['classes'] ?? array(),
					'css'     => $node['css'] ?? array(),
				),
				$scope
			);
			if ( $box ) {
				$box['elements'] = array(
					array(
						'id'         => self::new_id(),
						'elType'     => 'widget',
						'widgetType' => 'html',
						'settings'   => array( 'html' => $html ),
						'elements'   => array(),
					),
				);
			}
			return $box;
		}

		if ( ! in_array( $type, self::ELEMENTS, true ) ) {
			/* translators: %s: element type. */
			$this->errors[] = sprintf( __( 'Unknown element %s.', 'nori-for-elementor' ), $type );
			return null;
		}

		$id       = self::new_id();
		$settings = array();
		$friendly = array();

		if ( isset( $node['tag'] ) ) {
			$friendly['tag'] = (string) $this->fill( $node['tag'], $scope );
		}
		if ( isset( self::TEXT_PROP[ $type ] ) && isset( $node['text'] ) ) {
			$text = $this->fill( $node['text'], $scope );
			if ( $this->blank( $text ) ) {
				return null;
			}
			// Line breaks in the owner's text show on the page too.
			$friendly[ self::TEXT_PROP[ $type ] ] = in_array( $type, array( 'e-heading', 'e-paragraph' ), true ) ? str_replace( "\n", '<br>', (string) $text ) : (string) $text;
		}
		if ( isset( $node['link'] ) ) {
			$url = $this->fill( $node['link'], $scope );
			if ( is_string( $url ) && '' !== $url ) {
				$friendly['link'] = array( 'destination' => $url );
			}
		}
		if ( 'e-svg' === $type && ! empty( $node['shape'] ) ) {
			// A drawn mark (a dot, pin, strip of tape or line): its own box is the drawing and the picture
			// inside is empty. An empty flexbox would show a drop zone in the editor.
			$friendly['svg'] = array( 'url' => NORI_FE_URL . 'assets/shape.svg' );
		} elseif ( 'e-svg' === $type ) {
			$icon = (string) $this->fill( $node['icon'] ?? 'check', $scope );
			$icon = in_array( $icon, self::icons(), true ) ? $icon : 'check';
			$friendly['svg'] = array( 'url' => self::icon_url( $icon ) );
		}
		if ( 'e-image' === $type ) {
			$img = $this->fill( $node['image'] ?? null, $scope );
			if ( is_array( $img ) && ( ! empty( $img['id'] ) || ! empty( $img['url'] ) ) ) {
				$src = ! empty( $img['id'] ) ? array( 'id' => (int) $img['id'] ) : array( 'url' => $img['url'] );
				if ( ! empty( $img['id'] ) && wp_get_attachment_url( (int) $img['id'] ) ) {
					$src['url'] = wp_get_attachment_url( (int) $img['id'] );
				}
				$friendly['image'] = array( 'src' => $src );
				if ( empty( $img['id'] ) ) {
					$note = __( 'An image was given by its address, so it has no alt text for screen readers and search. Add it with nori/add-image (with alt) and give its id instead.', 'nori-for-elementor' );
					if ( ! in_array( $note, $this->notes, true ) ) {
						$this->notes[] = $note; // Once per section, however many photos.
					}
				}
			}
			// No image: Elementor shows its placeholder, ready to be replaced in the editor.
		}
		if ( 'e-form-select' === $type ) {
			// Elementor's select always has a value, so the first option says that nothing is picked yet.
			$options             = array_merge( array( __( 'Choose one', 'nori-for-elementor' ) ), (array) $this->fill( $node['options'] ?? array(), $scope ) );
			$friendly['options'] = array_map( fn( $o ) => array( 'key' => $o, 'value' => $o ), $options );
		}
		if ( 'e-background-video' === $type && isset( $node['video'] ) ) {
			$vid = $this->fill( $node['video'], $scope );
			if ( is_array( $vid ) && ! empty( $vid['id'] ) && wp_get_attachment_url( (int) $vid['id'] ) ) {
				// Elementor plays the address; an attachment id alone isn't enough for its template.
				$friendly['source'] = array( 'url' => wp_get_attachment_url( (int) $vid['id'] ) );
			} elseif ( is_array( $vid ) && ! empty( $vid['url'] ) ) {
				$friendly['source'] = array( 'url' => $vid['url'] );
			}
			// No video: the section shows its background color until one is picked in the editor.
		}
		foreach ( (array) ( $node['settings'] ?? array() ) as $k => $v ) {
			$friendly[ $k ] = $this->fill( $v, $scope );
		}

		$class = $this->element_class( $type );
		$schema = $class ? $class::get_props_schema() : array();
		foreach ( $friendly as $k => $v ) {
			if ( ! isset( $schema[ $k ] ) ) {
				/* translators: 1: setting, 2: element type. */
				$this->errors[] = sprintf( __( '%1$s is not a setting of %2$s.', 'nori-for-elementor' ), $k, $type );
				continue;
			}
			$typed = $this->converter->convert( $schema[ $k ], $v );
			if ( null === $typed && 'image' === $k && isset( $v['src']['id'], $v['src']['url'] ) ) {
				// Elementor 4.3.4 and later take an image by id or by url, not both.
				$typed = $this->converter->convert( $schema[ $k ], array( 'src' => array( 'id' => $v['src']['id'] ) ) + $v );
			}
			if ( null === $typed ) {
				/* translators: 1: setting, 2: element type. */
				$this->errors[] = sprintf( __( 'The %1$s of %2$s could not be set.', 'nori-for-elementor' ), $k, $type );
				continue;
			}
			$settings[ $k ] = $typed;
		}

		// Global classes, plus one local style for this element's own layout.
		$class_ids = array();
		foreach ( (array) ( $node['classes'] ?? array() ) as $c ) {
			$this->rendered_classes[ (string) $c ] = true;
			if ( isset( $this->class_ids[ $c ] ) ) {
				$class_ids[] = $this->class_ids[ $c ];
			}
		}
		$styles = array();
		if ( ! empty( $node['css'] ) ) {
			$style_id  = 'e-' . $id . '-' . substr( md5( $id . wp_rand() ), 0, 7 );
			$converted = $this->converter->to_variants( $this->fill_css( (array) $node['css'], $scope ) );
			if ( $converted['fallback'] ) {
				/* translators: %s: CSS properties. */
				$this->errors[] = sprintf( __( 'Elementor has no setting for: %s.', 'nori-for-elementor' ), implode( ', ', $converted['fallback'] ) );
			}
			$styles[ $style_id ] = array(
				'id'       => $style_id,
				'label'    => 'local',
				'type'     => 'class',
				'variants' => $converted['variants'],
			);
			array_unshift( $class_ids, $style_id );
		}
		if ( $class_ids ) {
			$settings['classes'] = array(
				'$$type' => 'classes',
				'value'  => $class_ids,
			);
		}

		$el = array(
			'id'       => $id,
			'elType'   => $class && $this->is_widget( $type ) ? 'widget' : $type,
			'settings' => $settings,
			'elements' => array(),
			'styles'   => $styles ? $styles : array(),
		);
		if ( $this->is_widget( $type ) ) {
			$el['widgetType'] = $type;
		} else {
			$el['isInner']  = false;
			$el['elements'] = $this->render_nodes( (array) ( $node['children'] ?? array() ), $scope );
		}
		if ( ! empty( $node['label'] ) ) {
			$el['editor_settings'] = array( 'title' => (string) $this->fill( $node['label'], $scope ) );
		}
		return $el;
	}

	/**
	 * The embed code for a booking calendar, or '' (with a note) when there's nothing Nori can show:
	 * a Google Calendar appointment schedule (calendar.google.com/calendar/appointments/schedules/…)
	 * or a Calendly page in a frame, or a Mindbody widget by its id. Needs the unfiltered_html
	 * capability, like Elementor's HTML widget itself; without it the section keeps its button.
	 *
	 * @param mixed $url     Booking page address.
	 * @param mixed $mb_id   Mindbody widget id.
	 * @param mixed $mb_type Mindbody widget type (Schedules when empty).
	 */
	public function booking_html( $url, $mb_id = '', $mb_type = '' ) {
		$url   = is_scalar( $url ) ? trim( (string) $url ) : '';
		$mb_id = is_scalar( $mb_id ) ? trim( (string) $mb_id ) : '';
		if ( '' === $url && '' === $mb_id ) {
			return '';
		}
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$this->notes[] = __( 'The booking calendar was left out: your account can\'t add embedded code to pages (an administrator can).', 'nori-for-elementor' ) . ' ' . $this->booking_fallback();
			return '';
		}
		$title = esc_attr__( 'Booking calendar', 'nori-for-elementor' );
		if ( '' !== $mb_id ) {
			$mb_type = is_scalar( $mb_type ) && preg_match( '/^[A-Za-z]{3,30}$/', (string) $mb_type ) ? (string) $mb_type : 'Schedules';
			if ( ! preg_match( '/^[A-Za-z0-9]{4,40}$/', $mb_id ) ) {
				$this->notes[] = __( 'The Mindbody widget id should be letters and numbers only, like the data-widget-id in the code Mindbody gives you.', 'nori-for-elementor' ) . ' ' . $this->booking_fallback();
				return '';
			}
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Page content the user asked for: Mindbody's own embed snippet.
			return '<div class="mindbody-widget" data-widget-type="' . esc_attr( $mb_type ) . '" data-widget-id="' . esc_attr( $mb_id ) . '"></div><script src="' . esc_url( self::MINDBODY_SCRIPT ) . '" async></script>';
		}
		$parts = wp_parse_url( $url );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
		$path  = (string) ( $parts['path'] ?? '' );
		$src   = '';
		if ( 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) ) || isset( $parts['user'] ) || isset( $parts['port'] ) ) {
			$host = '';
		}
		if ( 'calendar.google.com' === $host && preg_match( '#^/calendar(?:/u/[0-9]+)?/appointments/schedules/([A-Za-z0-9_-]+)/?$#', $path, $m ) ) {
			$src = 'https://calendar.google.com/calendar/appointments/schedules/' . $m[1] . '?gv=true';
		} elseif ( in_array( $host, array( 'calendly.com', 'www.calendly.com' ), true ) && preg_match( '#^/[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+){0,2}/?$#', $path ) ) {
			$src = 'https://calendly.com' . rtrim( $path, '/' );
		} elseif ( 'calendar.app.google' === $host ) {
			$this->notes[] = __( 'Google\'s short booking links (calendar.app.google) can\'t be shown inside a page: open the link and use the calendar.google.com/calendar/appointments/schedules/… address it goes to.', 'nori-for-elementor' ) . ' ' . $this->booking_fallback();
			return '';
		} else {
			$this->notes[] = __( 'Nori shows Google Calendar appointment schedules (calendar.google.com/calendar/appointments/schedules/…), Calendly pages and Mindbody widgets inside the page, not this link.', 'nori-for-elementor' ) . ' ' . $this->booking_fallback();
			return '';
		}
		// Taller on narrow screens, where the calendar stacks above the times: about 1000px on a phone, 780px on a laptop.
		return '<iframe src="' . esc_url( $src ) . '" title="' . $title . '" loading="lazy" style="border:0;width:100%;height:clamp(720px, calc(1100px - 25vw), 1000px);display:block"></iframe>';
	}

	/** What visitors get instead of a calendar, for the notes. */
	private function booking_fallback() {
		return __( 'Visitors book with the section\'s button instead: cta, or a Book online button to booking_url when cta is empty (Mindbody has no link of its own: give cta).', 'nori-for-elementor' );
	}

	/** Replace {slot} and {item.field} in a value. A value that is only "{x}" becomes x itself (arrays too). */
	private function fill( $value, array $scope ) {
		if ( is_array( $value ) ) {
			return array_map( fn( $v ) => $this->fill( $v, $scope ), $value );
		}
		if ( ! is_string( $value ) ) {
			return $value;
		}
		if ( preg_match( '/^\{([a-z0-9_.|]+)\}$/i', $value, $m ) ) {
			return $this->lookup( $m[1], $scope );
		}
		return preg_replace_callback(
			'/\{([a-z0-9_.|]+)\}/i',
			function ( $m ) use ( $scope ) {
				$v = $this->lookup( $m[1], $scope );
				return is_scalar( $v ) ? (string) $v : '';
			},
			$value
		);
	}

	/** Local styles may use slots too (e.g. a column count); var(...) is left for the converter. */
	private function fill_css( array $css, array $scope ) {
		foreach ( $css as $k => $v ) {
			$css[ $k ] = is_array( $v ) ? $this->fill_css( $v, $scope ) : ( is_string( $v ) && false !== strpos( $v, '{' ) ? $this->fill( $v, $scope ) : $v );
		}
		return $css;
	}

	/** Whether any of these paths has a value ("if" and "unless" take one path or a list: any of them counts). */
	private function any_set( array $paths, array $scope ) {
		foreach ( $paths as $path ) {
			if ( ! $this->blank( $this->lookup( (string) $path, $scope ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * "headline" or "cta_primary.label" from the content; "item.title" from the loop.
	 * "phone|tel" turns a phone number into a tel: link, "email|mailto" an address into a mailto: link,
	 * "_index|num" a loop position into 01, 02…, "name|initials" a name into its initials.
	 * For layout: "items|count" is how many there are, "items|pairs" the same but 2 for four (tablets),
	 * "plans|plans" the columns for price cards; crowded() and poster_width() say what the others do.
	 */
	private function lookup( $path, array $scope ) {
		$filter = '';
		if ( false !== strpos( $path, '|' ) ) {
			list( $path, $filter ) = explode( '|', $path, 2 );
		}
		$value = $this->lookup_path( $path, $scope );
		if ( 'tel' === $filter ) {
			$digits = is_scalar( $value ) ? preg_replace( '/[^0-9+]/', '', (string) $value ) : '';
			return '' === $digits ? '' : 'tel:' . $digits;
		}
		if ( 'num' === $filter ) {
			return is_numeric( $value ) ? sprintf( '%02d', (int) $value + 1 ) : '';
		}
		if ( 'count' === $filter ) {
			return is_array( $value ) ? count( $value ) : 0;
		}
		if ( 'pairs' === $filter ) {
			return is_array( $value ) && 4 === count( $value ) ? 2 : ( is_array( $value ) ? count( $value ) : 0 );
		}
		if ( 'crowded' === $filter ) {
			return self::crowded( $value ) ? '1' : '';
		}
		if ( 'poster' === $filter ) {
			return self::poster_width( $value );
		}
		if ( 'plans' === $filter || 'plans_tablet' === $filter ) {
			return self::plan_columns( is_array( $value ) ? count( $value ) : 0, 'plans_tablet' === $filter );
		}
		if ( 'initials' === $filter ) {
			$words = is_scalar( $value ) ? preg_split( '/\s+/', trim( (string) $value ) ) : array();
			// "Tom and Shelley" is TS, not TA.
			$words = array_filter( $words, fn( $w ) => ! in_array( strtolower( $w ), array( 'and', '&', '+' ), true ) );
			return strtoupper( implode( '', array_map( fn( $w ) => mb_substr( $w, 0, 1 ), array_slice( array_filter( (array) $words ), 0, 2 ) ) ) );
		}
		if ( 'mailto' === $filter ) {
			$email = is_scalar( $value ) ? sanitize_email( (string) $value ) : '';
			return '' === $email ? '' : 'mailto:' . $email;
		}
		return $value;
	}

	private function lookup_path( $path, array $scope ) {
		$parts = explode( '.', $path );
		$first = array_shift( $parts );
		if ( array_key_exists( $first, $scope ) && 'content' !== $first ) {
			$value = $scope[ $first ];
		} else {
			$value = $scope['content'][ $first ] ?? null;
		}
		foreach ( $parts as $p ) {
			$value = is_array( $value ) && array_key_exists( $p, $value ) ? $value[ $p ] : null;
		}
		return $value;
	}

	/** Four numbers in a row with a long one among them, like $1,450: they take a smaller size to stay in their cards. */
	private static function crowded( $items ) {
		if ( ! is_array( $items ) || count( $items ) < 4 ) {
			return false;
		}
		return self::longest_word( implode( ' ', array_filter( array_column( array_filter( $items, 'is_array' ), 'number' ), 'is_scalar' ) ) ) > 5;
	}

	/** The size of Billboard's big number as a share of the screen's width: the longer it is, the smaller. It sits in a column about a third of the screen wide. */
	private static function poster_width( $number ) {
		return (string) round( 48 / max( 2, self::longest_word( is_scalar( $number ) ? (string) $number : '' ) ), 1 );
	}

	/** Letters in the longest word: a text only breaks between words. */
	private static function longest_word( $text ) {
		return max( array_map( 'mb_strlen', preg_split( '/\s+/', (string) $text ) ) );
	}

	/**
	 * Columns for price cards, so every card in a section is as wide as the others: one or two stay cards
	 * (at most 440px, not bands across the page), three, five and six go three to a row, and the rest as many
	 * as fit, up to four. Two to a row on tablets.
	 */
	private static function plan_columns( $n, $tablet = false ) {
		if ( $n < 2 ) {
			return 'minmax(0, 440px)';
		}
		if ( $tablet ) {
			return 'repeat(2, minmax(0, 1fr))';
		}
		if ( 2 === $n ) {
			return 'repeat(2, minmax(0, 440px))';
		}
		return in_array( $n, array( 3, 5, 6 ), true ) ? 'repeat(3, minmax(0, 1fr))' : 'repeat(auto-fit, minmax(max(250px, 22%), 1fr))';
	}

	private function set_anchor( array &$element, $anchor ) {
		$anchor = sanitize_title( $anchor );
		if ( '' === $anchor ) {
			return;
		}
		$type  = $element['widgetType'] ?? $element['elType'] ?? null;
		$class = $type ? $this->element_class( $type ) : null;
		if ( ! $class || ! method_exists( $class, 'get_props_schema' ) ) {
			return;
		}
		$schema = $class::get_props_schema();
		if ( isset( $schema['_cssid'] ) ) {
			$typed = $this->converter->convert( $schema['_cssid'], $anchor );
			if ( $typed ) {
				$element['settings']['_cssid'] = $typed;
			}
		}
	}

	private function is_widget( $type ) {
		return in_array( $type, array( 'e-heading', 'e-paragraph', 'e-svg', 'e-image', 'e-divider', 'e-form-label', 'e-form-input', 'e-form-textarea', 'e-form-select', 'e-form-submit-button' ), true );
	}

	/** @return string|null The Elementor class for an element type. */
	private function element_class( $type ) {
		$el = \Elementor\Plugin::$instance;
		if ( $this->is_widget( $type ) ) {
			$w = $el->widgets_manager->get_widget_types( $type );
			return $w ? get_class( $w ) : null;
		}
		$e = $el->elements_manager->get_element_types( $type );
		return $e ? get_class( $e ) : null;
	}

	/**
	 * Whether this Elementor has the list element (an experiment in 4.3) in the shape the templates use:
	 * bullet points are plain rows without it. show_markers has to be there, because the editor takes the
	 * markers off a list that doesn't say so itself.
	 */
	private function has_lists() {
		foreach ( array( 'e-list', 'e-list-item' ) as $type ) {
			$class = $this->element_class( $type );
			if ( ! $class || ! isset( $class::get_props_schema()['show_markers'] ) ) {
				return false;
			}
		}
		return $this->element_class( 'e-list-item-marker' ) && $this->element_class( 'e-list-item-content' );
	}

	/**
	 * Elementor-style element id: 7 lowercase hex characters, never a plain number. Elementor Pro loses a
	 * form field whose id is one: its answer arrives without its label, and Reply-To without its address.
	 */
	public static function new_id() {
		do {
			$id = substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
		} while ( is_numeric( $id ) );
		return $id;
	}

	/** Check settings and local styles with Elementor's own parsers. */
	private function validate( array $elements ) {
		$style_parser = Style_Parser::make( Style_Schema::get() );
		foreach ( $elements as $el ) {
			$type = $el['widgetType'] ?? $el['elType'];
			if ( 'html' === $type ) {
				continue; // A booking calendar: Elementor's classic HTML widget, written by booking_html().
			}
			$class = $this->element_class( $type );
			if ( ! $class ) {
				/* translators: %s: element type. */
				$this->errors[] = sprintf( __( 'Elementor has no %s element.', 'nori-for-elementor' ), $type );
				continue;
			}
			$result = Props_Parser::make( $class::get_props_schema() )->validate( $el['settings'] );
			if ( ! $result->is_valid() ) {
				$this->errors[] = $type . ': ' . $result->errors()->to_string();
			}
			foreach ( (array) $el['styles'] as $style ) {
				$r = $style_parser->parse( $style );
				if ( ! $r->is_valid() ) {
					$this->errors[] = $type . ' style: ' . $r->errors()->to_string();
				}
			}
			$this->validate( (array) ( $el['elements'] ?? array() ) );
		}
	}

	/* ------------------------------------------------------------------
	 * Pages
	 * --------------------------------------------------------------- */

	/** Pages built with Elementor that sections can be added to. */
	public static function elementor_pages() {
		return get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_key'       => '_elementor_edit_mode', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin list, small.
				'meta_value'     => 'builder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}

	/**
	 * Add built elements to an Elementor page.
	 *
	 * @param int    $post_id  Page.
	 * @param array  $elements From build().
	 * @param string $position 'end' or 'start'.
	 * @return true|WP_Error
	 */
	public function insert( $post_id, array $elements, $position = 'end' ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'nori_template_page', __( 'That page can\'t be edited.', 'nori-for-elementor' ) );
		}
		$doc = \Elementor\Plugin::$instance->documents->get( $post_id, false );
		if ( ! $doc ) {
			return new WP_Error( 'nori_template_page', __( 'That page isn\'t an Elementor page.', 'nori-for-elementor' ) );
		}
		$existing = 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ? (array) $doc->get_elements_data() : array();
		$all      = 'start' === $position ? array_merge( $elements, $existing ) : array_merge( $existing, $elements );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		return self::save_elements( $doc, $all );
	}

	/**
	 * Save elements to an Elementor document. Elementor answers false, or throws when it refuses a setting.
	 *
	 * @return true|WP_Error
	 */
	public static function save_elements( $doc, array $elements ) {
		try {
			$saved = $doc->save( array( 'elements' => $elements ) );
		} catch ( \Throwable $e ) {
			/* translators: %s: Elementor's message. */
			return new WP_Error( 'nori_template_save', sprintf( __( 'Elementor could not save it: %s', 'nori-for-elementor' ), $e->getMessage() ) );
		}
		return false === $saved ? new WP_Error( 'nori_template_save', __( 'Elementor could not save the page.', 'nori-for-elementor' ) ) : true;
	}

	/**
	 * Create a draft page from one or more sections.
	 *
	 * @param string $title    Page title.
	 * @param array  $sections List of [ key, variant, content ].
	 * @param array  $args     'samples' (bool), 'status' (draft by default).
	 * @return array|WP_Error { id, edit_url, view_url, warnings }
	 */
	public function create_page( $title, array $sections, array $args = array() ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'nori_template_page', __( 'You can\'t create pages.', 'nori-for-elementor' ) );
		}
		$motion = $this->motion_defaults(); // First: sections carry the scroll animation that's on.
		$built  = $this->build_sections( $sections, $args );
		if ( is_wp_error( $built ) ) {
			return $built;
		}
		list( $elements, $warnings, $record, $has_site ) = $built;
		$status = in_array( $args['status'] ?? 'draft', array( 'draft', 'publish', 'private' ), true ) ? ( $args['status'] ?? 'draft' ) : 'draft';
		$id     = wp_insert_post(
			array(
				'post_title'  => sanitize_text_field( $title ),
				'post_name'   => sanitize_title( $title ),
				'post_type'   => 'page',
				'post_status' => $status,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		// A page with Nori's own header and footer hides the theme's; otherwise it keeps them, full width.
		update_post_meta( $id, '_wp_page_template', $has_site ? 'elementor_canvas' : 'elementor_header_footer' );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		$done = $this->insert( $id, $elements );
		if ( is_wp_error( $done ) ) {
			wp_delete_post( $id, true ); // Not an empty page for every try.
			return $done;
		}
		$this->save_record( $id, $record, $args );
		return array(
			'id'       => $id,
			'edit_url' => self::edit_url( $id ),
			'view_url' => get_permalink( $id ),
			'warnings' => $warnings,
			'motion'   => $motion,
		);
	}

	/**
	 * What every page made from templates has: Smooth Scroll (Snappy, 0.5s) and a scroll animation.
	 * Switches on what's off: Smooth Scroll at 0.5s (a site that already has it keeps its own speed),
	 * and Exit-Fade-Up only when no scroll animation is on (Slide-Fade-Blur stays if it's the one).
	 *
	 * @return string[] What was switched on, to tell the user.
	 */
	public function motion_defaults() {
		$mods     = Plugin::instance()->modules;
		$on       = array();
		$settings = array();
		$notes    = array();
		if ( ! $mods->is_enabled( 'smooth-scroll' ) ) {
			$on['smooth-scroll']       = true;
			$settings['smooth-scroll'] = array_merge( $mods->settings( 'smooth-scroll' ), array( 'duration' => 0.5 ) );
			$notes[]                   = __( 'Smooth Scroll is now on (Snappy, 0.5s).', 'nori-for-elementor' );
		}
		if ( ! $mods->is_enabled( 'exit-fade-up' ) && ! $mods->is_enabled( 'slide-fade-blur' ) ) {
			$on['exit-fade-up'] = true;
			$notes[]            = __( 'Exit-Fade-Up is now on: sections fade in and drift up as visitors scroll.', 'nori-for-elementor' );
		}
		if ( ! $on ) {
			return array();
		}
		$r = ( new Admin( Plugin::instance() ) )->app()->save(
			array(
				'modules' => array(
					'enabled'  => $on,
					'settings' => $settings,
				),
			)
		);
		return $r['errors'] ? array( reset( $r['errors'] ) ) : $notes;
	}

	/** Post meta: the sections a page was built from, so it can be changed section by section later. */
	const SECTIONS_META = '_nori_fe_sections';

	/**
	 * Build sections into Elementor elements.
	 *
	 * @return array|WP_Error [ elements, warnings, record (per section: key, variant, content, ids), has_site ]
	 */
	private function build_sections( array $sections, array $args ) {
		$elements = array();
		$warnings = array();
		$record   = array();
		$has_site = false;
		foreach ( $sections as $s ) {
			$key     = (string) ( $s['key'] ?? $s[0] ?? '' );
			$variant = (string) ( $s['variant'] ?? $s[1] ?? '' );
			$content = (array) ( $s['content'] ?? $s[2] ?? array() );
			$built   = $this->build( $key, $variant, $content, $args );
			if ( is_wp_error( $built ) ) {
				return $built;
			}
			$elements = array_merge( $elements, $built['elements'] );
			$warnings = array_merge( $warnings, $built['warnings'] );
			$record[] = array(
				'key'     => $key,
				'variant' => $variant,
				'content' => $content,
				'ids'     => array_values( array_filter( array_map( fn( $e ) => (string) ( $e['id'] ?? '' ), $built['elements'] ) ) ),
			);
			$has_site = $has_site || 'site' === ( $this->get( $key )['group'] ?? '' );
		}
		return array( $elements, $warnings, $record, $has_site );
	}

	private function save_record( $post_id, array $record, array $args ) {
		update_post_meta(
			$post_id,
			self::SECTIONS_META,
			wp_slash(
				wp_json_encode(
					array(
						'samples'  => ! array_key_exists( 'samples', $args ) || ! empty( $args['samples'] ),
						'sections' => $record,
					)
				)
			)
		);
	}

	/** The sections a page was built from, or null for a page Nori didn't make (or made before 0.20). */
	public function page_record( $post_id ) {
		$raw = json_decode( (string) get_post_meta( $post_id, self::SECTIONS_META, true ), true );
		return is_array( $raw ) && isset( $raw['sections'] ) ? $raw : null;
	}

	/**
	 * Change a page Nori made, in place: same post, address, status and SEO fields.
	 *
	 * @param int   $post_id The page.
	 * @param array $change  Either 'sections' => [ key, variant, content ]… to rebuild the whole page, or
	 *                       'set' => [ position => [ variant?, content? (merged over the old) ] ],
	 *                       'remove' => [ positions ], 'add' => [ [ after, key, variant, content ] ]
	 *                       (positions count from 1; after 0 = at the top). Sections that aren't
	 *                       changed keep their Elementor elements exactly, edits made in Elementor included.
	 * @param array $args    'samples' (bool).
	 * @return array|WP_Error { warnings, sections (the new record) }
	 */
	public function update_page( $post_id, array $change, array $args = array() ) {
		$post = get_post( $post_id );
		if ( ! $post || 'page' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'nori_template_page', __( 'That page can\'t be edited.', 'nori-for-elementor' ) );
		}
		$doc = \Elementor\Plugin::$instance->documents->get( $post_id, false );
		if ( ! $doc ) {
			return new WP_Error( 'nori_template_page', __( 'That page isn\'t an Elementor page.', 'nori-for-elementor' ) );
		}
		$old = $this->page_record( $post_id );
		if ( ! array_key_exists( 'samples', $args ) && $old ) {
			$args['samples'] = ! empty( $old['samples'] );
		}

		// The whole page.
		if ( isset( $change['sections'] ) ) {
			$motion = $this->motion_defaults(); // Like a new page. Changing a few sections leaves the site's modules as they are.
			$built  = $this->build_sections( (array) $change['sections'], $args );
			if ( is_wp_error( $built ) ) {
				return $built;
			}
			list( $elements, $warnings, $record ) = $built;
			$saved = self::save_elements( $doc, $elements );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
			$this->save_record( $post_id, $record, $args );
			return array(
				'warnings' => $warnings,
				'sections' => $record,
				'motion'   => $motion,
			);
		}

		if ( ! $old ) {
			return new WP_Error( 'nori_template_record', __( 'This page wasn\'t made by Nori 0.20 or later, so its sections aren\'t known: give the whole page (a template or sections) to rebuild it in place.', 'nori-for-elementor' ) );
		}
		$sections = $old['sections'];
		$n        = count( $sections );
		$set      = (array) ( $change['set'] ?? array() );
		$remove   = array_map( 'intval', (array) ( $change['remove'] ?? array() ) );
		$add      = (array) ( $change['add'] ?? array() );
		foreach ( array_merge( array_keys( $set ), $remove ) as $pos ) {
			if ( (int) $pos < 1 || (int) $pos > $n ) {
				/* translators: 1: position, 2: number of sections. */
				return new WP_Error( 'nori_template_position', sprintf( __( 'There is no section %1$d: the page has %2$d.', 'nori-for-elementor' ), (int) $pos, $n ) );
			}
		}
		foreach ( $add as $a ) {
			if ( (int) ( $a['after'] ?? 0 ) < 0 || (int) ( $a['after'] ?? 0 ) > $n || ! $this->get( (string) ( $a['key'] ?? '' ) ) ) {
				return new WP_Error( 'nori_template_position', __( 'Each added section needs a section template key and an "after" position from 0 (the top) to the number of sections.', 'nori-for-elementor' ) );
			}
		}

		// What each section becomes: null (removed), the old elements, or new ones.
		$warnings = array();
		$built    = array();
		foreach ( $set as $pos => $c ) {
			$s            = $sections[ (int) $pos - 1 ];
			$s['variant'] = isset( $c['variant'] ) ? (string) $c['variant'] : $s['variant'];
			$s['content'] = array_merge( (array) $s['content'], (array) ( $c['content'] ?? array() ) );
			$b            = $this->build_sections( array( $s ), $args );
			if ( is_wp_error( $b ) ) {
				return $b;
			}
			$built[ (int) $pos ] = $b;
			$warnings            = array_merge( $warnings, $b[1] );
		}
		$added = array();
		foreach ( $add as $a ) {
			$b = $this->build_sections( array( array( 'key' => (string) $a['key'], 'variant' => (string) ( $a['variant'] ?? '' ), 'content' => (array) ( $a['content'] ?? array() ) ) ), $args );
			if ( is_wp_error( $b ) ) {
				return $b;
			}
			$added[ (int) ( $a['after'] ?? 0 ) ][] = $b;
			$warnings                               = array_merge( $warnings, $b[1] );
		}

		// Walk the page as it is now, so elements added in Elementor stay where they are.
		$owner = array();
		foreach ( $sections as $i => $s ) {
			foreach ( (array) ( $s['ids'] ?? array() ) as $id ) {
				$owner[ $id ] = $i + 1;
			}
		}
		$elements = array();
		$record   = array();
		$emit     = function ( $after ) use ( &$elements, &$record, $added ) {
			foreach ( $added[ $after ] ?? array() as $b ) {
				$elements = array_merge( $elements, $b[0] );
				$record   = array_merge( $record, $b[2] );
			}
		};
		$emit( 0 );
		$seen = array();
		foreach ( (array) $doc->get_elements_data() as $el ) {
			$pos = $owner[ (string) ( $el['id'] ?? '' ) ] ?? 0;
			if ( ! $pos ) {
				$elements[] = $el;
				continue;
			}
			if ( isset( $seen[ $pos ] ) ) {
				if ( ! isset( $built[ $pos ] ) && ! in_array( $pos, $remove, true ) ) {
					$elements[] = $el;
				}
				continue;
			}
			$seen[ $pos ] = true;
			if ( isset( $built[ $pos ] ) ) {
				$elements = array_merge( $elements, $built[ $pos ][0] );
				$record   = array_merge( $record, $built[ $pos ][2] );
			} elseif ( ! in_array( $pos, $remove, true ) ) {
				$elements[] = $el;
				$record[]   = $sections[ $pos - 1 ];
			}
			$emit( $pos );
		}
		// Sections deleted in Elementor since: say so if they were to change, and still place what comes after them.
		for ( $pos = 1; $pos <= $n; $pos++ ) {
			if ( ! isset( $seen[ $pos ] ) ) {
				if ( isset( $built[ $pos ] ) ) {
					/* translators: %d: position. */
					return new WP_Error( 'nori_template_position', sprintf( __( 'Section %d was deleted in Elementor, so it can\'t be changed. Add it again instead.', 'nori-for-elementor' ), $pos ) );
				}
				$emit( $pos );
			}
		}
		$saved = self::save_elements( $doc, $elements );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$this->save_record( $post_id, $record, $args );
		return array(
			'warnings' => $warnings,
			'sections' => $record,
			'motion'   => array(),
		);
	}

	public static function edit_url( $post_id ) {
		return admin_url( 'post.php?post=' . (int) $post_id . '&action=elementor' );
	}
}
