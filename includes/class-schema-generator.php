<?php
/**
 * JSON-LD Schema & Knowledge Graph Generator.
 *
 * @package BeraLabGeoEngine
 */

namespace BeraLabGeoEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generates and outputs semantic JSON-LD structured data for AI engines & search bots.
 */
class Schema_Generator {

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
		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
	}

	/**
	 * Render schema script in wp_head.
	 *
	 * @return void
	 */
	public function render_schema() {
		$graph = array();

		// 1. Organization / Person entity.
		$entity_node = $this->build_entity_node();
		if ( ! empty( $entity_node ) ) {
			$graph[] = $entity_node;
		}

		// 2. WebSite entity.
		$website_node = $this->build_website_node();
		if ( ! empty( $website_node ) ) {
			$graph[] = $website_node;
		}

		// 3. BreadcrumbList entity if enabled.
		if ( '1' === $this->get_setting( 'enable_breadcrumbs', '1' ) ) {
			$breadcrumb_node = $this->build_breadcrumbs_node();
			if ( ! empty( $breadcrumb_node ) ) {
				$graph[] = $breadcrumb_node;
			}
		}

		// 4. Singular post/page content entity.
		if ( is_singular() ) {
			global $post;
			if ( $post instanceof \WP_Post ) {
				$content_node = $this->build_singular_node( $post );
				if ( ! empty( $content_node ) ) {
					$graph[] = $content_node;
				}
			}
		}

		/**
		 * Filters the final JSON-LD schema graph array.
		 *
		 * @param array $graph Full list of schema graph nodes.
		 */
		$graph = apply_filters( 'beralab_geo_engine_schema_graph', $graph );

		if ( empty( $graph ) ) {
			return;
		}

		$schema_data = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		$json_flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$json_flags |= JSON_PRETTY_PRINT;
		}

		echo "\n<!-- BeraLab GEO Engine: Knowledge Graph & Generative Engine Optimization -->\n";
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD graph correctly sanitized and encoded with HEX flags.
		echo '<script type="application/ld+json">' . wp_json_encode( $schema_data, $json_flags ) . "</script>\n";
	}

	/**
	 * Build Organization or Person primary entity node.
	 *
	 * @return array
	 */
	private function build_entity_node() {
		$entity_type = $this->get_setting( 'entity_type', 'Organization' );
		$entity_name = $this->get_setting( 'entity_name', get_bloginfo( 'name' ) );
		$site_url    = esc_url_raw( home_url( '/' ) );

		if ( empty( $entity_name ) ) {
			$entity_name = get_bloginfo( 'name' );
		}

		$node = array(
			'@type' => ( 'Person' === $entity_type ) ? 'Person' : 'Organization',
			'@id'   => $site_url . '#entity',
			'name'  => wp_strip_all_tags( $entity_name ),
			'url'   => $site_url,
		);

		$alternate_name = $this->get_setting( 'entity_alternate', '' );
		if ( ! empty( $alternate_name ) ) {
			$node['alternateName'] = wp_strip_all_tags( $alternate_name );
		}

		$description = $this->get_setting( 'entity_description', get_bloginfo( 'description' ) );
		if ( ! empty( $description ) ) {
			$node['description'] = wp_strip_all_tags( $description );
		}

		$logo_url = $this->get_setting( 'entity_logo', '' );
		if ( ! empty( $logo_url ) ) {
			$node['logo'] = array(
				'@type'   => 'ImageObject',
				'@id'     => $site_url . '#logo',
				'url'     => esc_url_raw( $logo_url ),
				'caption' => wp_strip_all_tags( $entity_name ),
			);
			$node['image'] = array( '@id' => $site_url . '#logo' );
		}

		// SameAs profile URLs.
		$same_as_raw = $this->get_setting( 'same_as_urls', '' );
		if ( ! empty( $same_as_raw ) ) {
			$lines = explode( "\n", $same_as_raw );
			$urls  = array();
			foreach ( $lines as $line ) {
				$clean = esc_url_raw( trim( $line ) );
				if ( ! empty( $clean ) ) {
					$urls[] = $clean;
				}
			}
			if ( ! empty( $urls ) ) {
				$node['sameAs'] = $urls;
			}
		}

		// knowsAbout semantic keywords for GEO Knowledge Graphs.
		$knows_about_raw = $this->get_setting( 'entity_knows_about', '' );
		if ( ! empty( $knows_about_raw ) ) {
			$topics = array_map( 'trim', explode( ',', $knows_about_raw ) );
			$topics = array_filter( $topics );
			if ( ! empty( $topics ) ) {
				$node['knowsAbout'] = array_values( $topics );
			}
		}

		/**
		 * Filters the organization/person entity schema node.
		 *
		 * @param array $node The entity node.
		 */
		return apply_filters( 'beralab_geo_engine_organization_schema', $node );
	}

	/**
	 * Build WebSite entity node.
	 *
	 * @return array
	 */
	private function build_website_node() {
		$site_url = esc_url_raw( home_url( '/' ) );

		$node = array(
			'@type'           => 'WebSite',
			'@id'             => $site_url . '#website',
			'url'             => $site_url,
			'name'            => wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'description'     => wp_strip_all_tags( get_bloginfo( 'description' ) ),
			'publisher'       => array(
				'@id' => $site_url . '#entity',
			),
			'potentialAction' => array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => $site_url . '?s={search_term_string}',
					),
					'query-input' => 'required name=search_term_string',
				),
			),
			'inLanguage'      => str_replace( '_', '-', get_locale() ),
		);

		return apply_filters( 'beralab_geo_engine_website_schema', $node );
	}

	/**
	 * Build BreadcrumbList node.
	 *
	 * @return array|null
	 */
	private function build_breadcrumbs_node() {
		/**
		 * Filters whether to suppress BeraLab GEO Engine BreadcrumbList schema on WooCommerce single product pages.
		 *
		 * WooCommerce natively outputs a complete BreadcrumbList (including product_cat hierarchy)
		 * alongside its Product schema node.
		 *
		 * @param bool $suppress Whether to suppress BreadcrumbList on WooCommerce product pages. Default true.
		 */
		if ( function_exists( 'is_product' ) && is_product() && apply_filters( 'beralab_geo_suppress_wc_product_breadcrumbs', true ) ) {
			return null;
		}

		$site_url       = esc_url_raw( home_url( '/' ) );
		$elements       = array();
		$position       = 1;
		$breadcrumb_url = '';

		// Root Home.
		$elements[] = array(
			'@type'    => 'ListItem',
			'position' => $position++,
			'name'     => __( 'Home', 'beralab-geo-engine' ),
			'item'     => $site_url,
		);

		if ( is_singular() ) {
			global $post;
			if ( $post instanceof \WP_Post ) {
				// Add primary category if post.
				if ( 'post' === $post->post_type ) {
					$cats = get_the_category( $post->ID );
					if ( ! empty( $cats ) && ! \is_wp_error( $cats ) ) {
						$cat      = $cats[0];
						$cat_link = get_category_link( $cat->term_id );
						if ( ! \is_wp_error( $cat_link ) ) {
							$elements[] = array(
								'@type'    => 'ListItem',
								'position' => $position++,
								'name'     => wp_strip_all_tags( $cat->name ),
								'item'     => esc_url_raw( $cat_link ),
							);
						}
					}
				}
				$post_permalink = get_permalink( $post->ID );
				if ( $post_permalink ) {
					$clean_permalink = esc_url_raw( $post_permalink );
					$elements[]      = array(
						'@type'    => 'ListItem',
						'position' => $position++,
						'name'     => wp_strip_all_tags( get_the_title( $post->ID ) ),
						'item'     => $clean_permalink,
					);
					$breadcrumb_url  = $clean_permalink;
				}
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term && ! \is_wp_error( $term ) && isset( $term->name, $term->term_id ) ) {
				$term_link = get_term_link( $term );
				if ( ! \is_wp_error( $term_link ) ) {
					$clean_term_link = esc_url_raw( $term_link );
					$elements[]      = array(
						'@type'    => 'ListItem',
						'position' => $position++,
						'name'     => wp_strip_all_tags( $term->name ),
						'item'     => $clean_term_link,
					);
					$breadcrumb_url  = $clean_term_link;
				}
			}
		}

		if ( count( $elements ) <= 1 || empty( $breadcrumb_url ) ) {
			return null;
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $breadcrumb_url . '#breadcrumb',
			'itemListElement' => $elements,
		);
	}

	/**
	 * Build singular Article / WebPage entity node with GEO annotations.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return array
	 */
	private function build_singular_node( $post ) {
		$site_url    = esc_url_raw( home_url( '/' ) );
		$post_url    = esc_url_raw( get_permalink( $post->ID ) );
		$is_post     = ( 'post' === $post->post_type );
		$schema_type = $is_post ? $this->get_setting( 'default_post_schema', 'Article' ) : 'WebPage';

		// Extract excerpt / description.
		$description = has_excerpt( $post->ID )
			? get_the_excerpt( $post->ID )
			: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 35 );

		$node = array(
			'@type'            => sanitize_text_field( $schema_type ),
			'@id'              => $post_url . '#content',
			'isPartOf'         => array( '@id' => $site_url . '#website' ),
			'headline'         => wp_strip_all_tags( get_the_title( $post->ID ) ),
			'description'      => wp_strip_all_tags( $description ),
			'url'              => $post_url,
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $post_url,
			),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'inLanguage'       => str_replace( '_', '-', get_locale() ),
			'publisher'        => array( '@id' => $site_url . '#entity' ),
		);

		// Word count (UTF-8 safe, excluding shortcodes and HTML tags).
		$plain_content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$word_count    = preg_match_all( '/[\p{L}\p{N}]+/u', $plain_content );
		if ( false !== $word_count && $word_count > 0 ) {
			$node['wordCount'] = (int) $word_count;
		}

		// Author Entity.
		$author_id   = $post->post_author;
		$author_name = get_the_author_meta( 'display_name', $author_id );
		$author_url  = esc_url_raw( get_author_posts_url( $author_id ) );

		$author_node = array(
			'@type' => 'Person',
			'@id'   => $author_url . '#person',
			'name'  => wp_strip_all_tags( $author_name ),
			'url'   => $author_url,
		);

		$user_url = get_the_author_meta( 'user_url', $author_id );
		if ( ! empty( $user_url ) ) {
			$author_node['sameAs'] = array( esc_url_raw( $user_url ) );
		}

		$node['author'] = $author_node;

		// Featured Image.
		if ( has_post_thumbnail( $post->ID ) ) {
			$thumb_id  = get_post_thumbnail_id( $post->ID );
			$thumb_src = wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( $thumb_src ) {
				$thumb_url     = esc_url_raw( $thumb_src[0] );
				$node['image'] = array(
					'@type'  => 'ImageObject',
					'@id'    => $thumb_url,
					'url'    => $thumb_url,
					'width'  => (int) $thumb_src[1],
					'height' => (int) $thumb_src[2],
				);
			}
		}

		// Semantic GEO Enrichment: About and Mentions.
		if ( '1' === $this->get_setting( 'enable_semantic_geo', '1' ) ) {
			$about_entities    = array();
			$mentions_entities = array();

			// Categories -> about.
			$categories = get_the_category( $post->ID );
			if ( ! empty( $categories ) && ! \is_wp_error( $categories ) ) {
				$cat_names = array();
				foreach ( $categories as $cat ) {
					$cat_link = get_category_link( $cat->term_id );
					if ( \is_wp_error( $cat_link ) ) {
						continue;
					}
					$cat_names[]      = $cat->name;
					$about_entities[] = array(
						'@type' => 'Thing',
						'name'  => wp_strip_all_tags( $cat->name ),
						'url'   => esc_url_raw( $cat_link ),
					);
				}
				if ( ! empty( $cat_names ) ) {
					$node['articleSection'] = implode( ', ', $cat_names );
				}
			}

			// Tags -> mentions & keywords.
			$tags = get_the_tags( $post->ID );
			if ( ! empty( $tags ) && ! \is_wp_error( $tags ) ) {
				$tag_names = array();
				foreach ( $tags as $tag ) {
					$tag_link = get_tag_link( $tag->term_id );
					if ( \is_wp_error( $tag_link ) ) {
						continue;
					}
					$tag_names[]         = $tag->name;
					$mentions_entities[] = array(
						'@type' => 'Thing',
						'name'  => wp_strip_all_tags( $tag->name ),
						'url'   => esc_url_raw( $tag_link ),
					);
				}
				if ( ! empty( $tag_names ) ) {
					$node['keywords'] = implode( ', ', $tag_names );
				}
			}

			if ( ! empty( $about_entities ) ) {
				$node['about'] = $about_entities;
			}
			if ( ! empty( $mentions_entities ) ) {
				$node['mentions'] = $mentions_entities;
			}
		}

		/**
		 * Filters singular post schema node before output.
		 *
		 * @param array    $node The schema node array.
		 * @param \WP_Post $post Current post object.
		 */
		return apply_filters( 'beralab_geo_engine_article_schema', $node, $post );
	}
}
