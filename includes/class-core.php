<?php
/**
 * Core Plugin Class.
 *
 * @package BeraLabGeoEngine
 */

namespace BeraLabGeoEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core class managing plugin initialization and lifecycle.
 */
class Core {

	/**
	 * Singleton instance.
	 *
	 * @var Core|null
	 */
	private static $instance = null;

	/**
	 * Admin settings instance.
	 *
	 * @var Admin_Settings|null
	 */
	public $admin = null;

	/**
	 * Schema generator instance.
	 *
	 * @var Schema_Generator|null
	 */
	public $schema = null;

	/**
	 * LLMs.txt generator instance.
	 *
	 * @var Llms_Txt|null
	 */
	public $llms = null;

	/**
	 * Returns singleton instance.
	 *
	 * @return Core
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_components();
		$this->register_hooks();
	}

	/**
	 * Initialize plugin sub-components.
	 *
	 * @return void
	 */
	private function init_components() {
		$this->schema = new Schema_Generator();
		$this->llms   = new Llms_Txt();

		if ( is_admin() ) {
			$this->admin = new Admin_Settings();
		}
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		add_action( 'init', array( $this->llms, 'register_rewrites' ) );
		add_filter( 'query_vars', array( $this->llms, 'register_query_vars' ) );
		add_action( 'template_redirect', array( $this->llms, 'render_llms_txt' ) );

		// Frontend structured data injection.
		if ( ! is_admin() ) {
			add_action( 'wp_head', array( $this->schema, 'render_schema' ), 10 );
		}

		// Cache invalidation hooks on content changes.
		add_action( 'save_post', array( $this->llms, 'clear_cache' ) );
		add_action( 'deleted_post', array( $this->llms, 'clear_cache' ) );
		add_action( 'update_option_beralab_geo_engine_settings', array( $this->llms, 'clear_cache' ) );
	}

	/**
	 * Plugin activation routine.
	 *
	 * @return void
	 */
	public static function activate() {
		$llms = new Llms_Txt();
		$llms->register_rewrites();
		flush_rewrite_rules( false );

		// Set default settings if not already set.
		if ( false === get_option( 'beralab_geo_engine_settings' ) ) {
			$default_settings = array(
				'entity_type'         => 'Organization',
				'entity_name'         => get_bloginfo( 'name' ),
				'entity_alternate'    => '',
				'entity_description' => get_bloginfo( 'description' ),
				'entity_logo'         => '',
				'entity_knows_about'  => '',
				'same_as_urls'        => '',
				'default_post_schema' => 'Article',
				'enable_semantic_geo' => '1',
				'enable_breadcrumbs'  => '1',
				'enable_llms_txt'     => '1',
				'enable_llms_full'    => '1',
				'llms_site_summary'   => get_bloginfo( 'description' ),
				'llms_post_types'     => array( 'post', 'page' ),
				'llms_max_posts'      => 30,
				'llms_cache_hours'    => 24,
			);
			update_option( 'beralab_geo_engine_settings', $default_settings );
		}
	}

	/**
	 * Plugin deactivation routine.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules( false );
	}
}
