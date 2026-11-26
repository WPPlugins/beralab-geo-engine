<?php
/**
 * Dynamic llms.txt and llms-full.txt Generator for AI Crawlers.
 *
 * @package BeraLabGeoEngine
 */

namespace BeraLabGeoEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles rewrite rules, rendering, and caching for /llms.txt and /llms-full.txt endpoints.
 */
class Llms_Txt {

	/**
	 * Plugin settings cache.
	 *
	 * @var array
	 */
	private $settings = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = get_option( 'beralab_geo_engine_settings', array() );
	}

	/**
	 * Retrieve a setting value with fallback.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	private function get_setting( $key, $default = '' ) {
		if ( empty( $this->settings ) ) {
			$this->settings = get_option( 'beralab_geo_engine_settings', array() );
		}
		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
	}

	/**
	 * Sanitize text for plain-text Markdown output without HTML entity encoding.
	 *
	 * @param string $text        Raw or WordPress-filtered text.
	 * @param bool   $single_line Whether to collapse whitespace/newlines into single spaces.
	 * @return string
	 */
	private function sanitize_plain_text( $text, $single_line = false ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( $single_line ) {
			$text = preg_replace( '/\s+/', ' ', $text );
		}
		return trim( (string) $text );
	}

	/**
	 * Register rewrite rules for llms endpoints.
	 *
	 * @return void
	 */
	public function register_rewrites() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?beralab_geo_engine_llms_txt=1', 'top' );
		add_rewrite_rule( '^llms-full\.txt$', 'index.php?beralab_geo_engine_llms_full_txt=1', 'top' );
	}

	/**
	 * Register query variables.
	 *
	 * @param array $vars Public query variables.
	 * @return array
	 */
	public function register_query_vars( $vars ) {
		$vars[] = 'beralab_geo_engine_llms_txt';
		$vars[] = 'beralab_geo_engine_llms_full_txt';
		return $vars;
	}

	/**
	 * Intercept template redirect to render llms.txt or llms-full.txt.
	 *
	 * @return void
	 */
	public function render_llms_txt() {
		$is_standard = ( 1 === (int) get_query_var( 'beralab_geo_engine_llms_txt' ) );
		$is_full     = ( 1 === (int) get_query_var( 'beralab_geo_engine_llms_full_txt' ) );

		// Fallback detection for plain/custom permalink configurations (including subdirectory installs).
		if ( ! $is_standard && ! $is_full ) {
			$req_uri   = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$req_path  = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
			$home_path = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );

			if ( '' !== $home_path ) {
				if ( 0 === strpos( $req_path, $home_path . '/' ) ) {
					$req_path = substr( $req_path, strlen( $home_path ) + 1 );
				} elseif ( $req_path === $home_path ) {
					$req_path = '';
				}
			}

			if ( 'llms.txt' === $req_path ) {
				$is_standard = true;
			} elseif ( 'llms-full.txt' === $req_path ) {
				$is_full = true;
			}
		}

		if ( ! $is_standard && ! $is_full ) {
			return;
		}

		// Verify if feature is enabled in admin settings.
		if ( $is_standard && '1' !== $this->get_setting( 'enable_llms_txt', '1' ) ) {
			return;
		}
		if ( $is_full && '1' !== $this->get_setting( 'enable_llms_full', '1' ) ) {
			return;
		}

		$cache_key   = $is_full ? 'beralab_geo_engine_llms_full_txt_cache' : 'beralab_geo_engine_llms_txt_cache';
		$cache_hours = (int) $this->get_setting( 'llms_cache_hours', 24 );
		if ( $cache_hours <= 0 ) {
			$cache_hours = 24;
		}

		$output = get_transient( $cache_key );

		if ( false === $output ) {
			$output = $is_full ? $this->generate_llms_full_content() : $this->generate_llms_content();
			set_transient( $cache_key, $output, $cache_hours * HOUR_IN_SECONDS );
		}

		// Send appropriate HTTP headers.
		status_header( 200 );
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Robots-Tag: all' );
			header( 'Cache-Control: public, max-age=' . ( $cache_hours * HOUR_IN_SECONDS ) );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text Markdown output sanitized per-field.
		echo wp_check_invalid_utf8( $output, true );
		exit;
	}

	/**
	 * Generate standard index llms.txt markdown.
	 *
	 * @return string
	 */
	private function generate_llms_content() {
		$site_name = $this->sanitize_plain_text( get_bloginfo( 'name' ), true );
		$site_url  = esc_url_raw( home_url( '/' ) );
		$summary   = $this->sanitize_plain_text( $this->get_setting( 'llms_site_summary', get_bloginfo( 'description' ) ) );
		$knows     = $this->sanitize_plain_text( $this->get_setting( 'entity_knows_about', '' ), true );

		$md = '# ' . $site_name . "\n\n";
		if ( ! empty( $summary ) ) {
			$summary_lines = preg_replace( "/\r\n|\r|\n/", "\n> ", $summary );
			$md           .= '> ' . $summary_lines . "\n\n";
		}
		$md .= '- Canonical URL: ' . $site_url . "\n";
		if ( ! empty( $knows ) ) {
			$md .= '- Core Topics: ' . $knows . "\n";
		}
		$md .= "\n## Core Resources\n\n";

		// Main Pages.
		$pages = get_pages(
			array(
				'sort_column'  => 'menu_order,post_title',
				'sort_order'   => 'ASC',
				'number'       => 10,
				'post_status'  => 'publish',
				'has_password' => false,
			)
		);

		if ( ! empty( $pages ) ) {
			$pages_md = '';
			foreach ( $pages as $p ) {
				if ( ! empty( $p->post_password ) || post_password_required( $p ) ) {
					continue;
				}
				$raw_desc  = has_excerpt( $p->ID )
					? get_the_excerpt( $p->ID )
					: wp_trim_words( $this->sanitize_plain_text( strip_shortcodes( $p->post_content ) ), 20, '...' );
				$desc      = $this->sanitize_plain_text( $raw_desc, true );
				$title     = $this->sanitize_plain_text( get_the_title( $p->ID ), true );
				$permalink = esc_url_raw( get_permalink( $p->ID ) );

				$pages_md .= '- [' . $title . '](' . $permalink . ')';
				if ( ! empty( $desc ) ) {
					$pages_md .= ': ' . $desc;
				}
				$pages_md .= "\n";
			}
			if ( '' !== $pages_md ) {
				$md .= $pages_md . "\n";
			}
		}

		// Recent Posts / Articles.
		$post_types = $this->get_setting( 'llms_post_types', array( 'post', 'page' ) );
		if ( empty( $post_types ) || ! is_array( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}
		$max_posts = (int) $this->get_setting( 'llms_max_posts', 30 );

		$recent_posts = get_posts(
			array(
				'post_type'      => $post_types,
				'posts_per_page' => $max_posts,
				'post_status'    => 'publish',
				'has_password'   => false,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( ! empty( $recent_posts ) ) {
			$posts_md = '';
			foreach ( $recent_posts as $post_item ) {
				if ( ! empty( $post_item->post_password ) || post_password_required( $post_item ) ) {
					continue;
				}
				$raw_desc  = has_excerpt( $post_item->ID )
					? get_the_excerpt( $post_item->ID )
					: wp_trim_words( $this->sanitize_plain_text( strip_shortcodes( $post_item->post_content ) ), 25, '...' );
				$desc      = $this->sanitize_plain_text( $raw_desc, true );
				$title     = $this->sanitize_plain_text( get_the_title( $post_item->ID ), true );
				$permalink = esc_url_raw( get_permalink( $post_item->ID ) );

				$posts_md .= '- [' . $title . '](' . $permalink . ')';
				if ( ! empty( $desc ) ) {
					$posts_md .= ': ' . $desc;
				}
				$posts_md .= "\n";
			}
			if ( '' !== $posts_md ) {
				$md .= "## Latest Articles & Knowledge Base\n\n" . $posts_md . "\n";
			}
		}

		$md .= "## Optional Resources\n\n";
		$md .= '- [Full LLMs Context](' . esc_url_raw( home_url( '/llms-full.txt' ) ) . "): Complete text representations for in-depth AI reasoning.\n";

		/**
		 * Filter generated llms.txt content.
		 *
		 * @param string $md The generated markdown text.
		 */
		return apply_filters( 'beralab_geo_engine_llms_txt_content', $md );
	}

	/**
	 * Generate extended llms-full.txt markdown.
	 *
	 * @return string
	 */
	private function generate_llms_full_content() {
		$site_name = $this->sanitize_plain_text( get_bloginfo( 'name' ), true );
		$site_url  = esc_url_raw( home_url( '/' ) );
		$summary   = $this->sanitize_plain_text( $this->get_setting( 'llms_site_summary', get_bloginfo( 'description' ) ) );

		$md = '# ' . $site_name . " (Full Knowledge Corpus)\n\n";
		if ( ! empty( $summary ) ) {
			$summary_lines = preg_replace( "/\r\n|\r|\n/", "\n> ", $summary );
			$md           .= '> ' . $summary_lines . "\n\n";
		}
		$md .= 'Website: ' . $site_url . "\n";
		$md .= 'Generated on: ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n\n";
		$md .= "---\n\n";

		$post_types = $this->get_setting( 'llms_post_types', array( 'post', 'page' ) );
		if ( empty( $post_types ) || ! is_array( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}
		$max_posts = (int) $this->get_setting( 'llms_max_posts', 30 );

		$items = get_posts(
			array(
				'post_type'      => $post_types,
				'posts_per_page' => $max_posts,
				'post_status'    => 'publish',
				'has_password'   => false,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( ! empty( $items ) ) {
			foreach ( $items as $item ) {
				if ( ! empty( $item->post_password ) || post_password_required( $item ) ) {
					continue;
				}
				$title     = $this->sanitize_plain_text( get_the_title( $item->ID ), true );
				$permalink = esc_url_raw( get_permalink( $item->ID ) );
				$published = $this->sanitize_plain_text( get_the_date( 'Y-m-d', $item ), true );

				$md .= '## ' . $title . "\n\n";
				$md .= '- URL: ' . $permalink . "\n";
				$md .= '- Published: ' . $published . "\n";

				// Categories & Tags.
				$cats = wp_get_post_categories( $item->ID, array( 'fields' => 'names' ) );
				if ( ! empty( $cats ) && ! \is_wp_error( $cats ) ) {
					$clean_cats = array_filter(
						array_map(
							function ( $cat_name ) {
								return $this->sanitize_plain_text( $cat_name, true );
							},
							$cats
						)
					);
					if ( ! empty( $clean_cats ) ) {
						$md .= '- Categories: ' . implode( ', ', $clean_cats ) . "\n";
					}
				}
				$tags = wp_get_post_tags( $item->ID, array( 'fields' => 'names' ) );
				if ( ! empty( $tags ) && ! \is_wp_error( $tags ) ) {
					$clean_tags = array_filter(
						array_map(
							function ( $tag_name ) {
								return $this->sanitize_plain_text( $tag_name, true );
							},
							$tags
						)
					);
					if ( ! empty( $clean_tags ) ) {
						$md .= '- Tags: ' . implode( ', ', $clean_tags ) . "\n";
					}
				}

				$md           .= "\n### Content\n\n";
				$clean_content = $this->sanitize_plain_text( strip_shortcodes( $item->post_content ) );
				$clean_content = preg_replace( "/\n{3,}/", "\n\n", $clean_content );
				$md           .= $clean_content . "\n\n---\n\n";
			}
		}

		/**
		 * Filter generated llms-full.txt content.
		 *
		 * @param string $md The generated markdown text.
		 */
		return apply_filters( 'beralab_geo_engine_llms_full_txt_content', $md );
	}

	/**
	 * Clear generated caches on demand.
	 *
	 * @return void
	 */
	public function clear_cache() {
		delete_transient( 'beralab_geo_engine_llms_txt_cache' );
		delete_transient( 'beralab_geo_engine_llms_full_txt_cache' );
	}
}
