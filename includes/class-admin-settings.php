<?php
/**
 * Admin Settings Page & WordPress Settings API Integration.
 *
 * @package BeraLabGeoEngine
 */

namespace BeraLabGeoEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles admin menu, settings fields, sanitization, and settings page rendering.
 */
class Admin_Settings {

	/**
	 * Settings option name.
	 */
	const OPTION_NAME = 'beralab_geo_engine_settings';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_beralab_geo_engine_clear_cache', array( $this, 'handle_clear_cache' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BERALAB_GEO_ENGINE_FILE ), array( $this, 'add_action_links' ) );
	}

	/**
	 * Add Settings submenu page.
	 *
	 * @return void
	 */
	public function add_menu_page() {
		add_options_page(
			__( 'BeraLab GEO Engine Settings', 'beralab-geo-engine' ),
			__( 'BeraLab GEO Engine', 'beralab-geo-engine' ),
			'manage_options',
			'beralab-geo-engine',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings, sections and fields via Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'beralab_geo_engine_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		// Section: Entity & Knowledge Graph.
		add_settings_section(
			'beralab_geo_engine_entity_section',
			__( '1. Entity & Knowledge Graph (GEO Foundation)', 'beralab-geo-engine' ),
			array( $this, 'render_entity_section_desc' ),
			'beralab-geo-engine'
		);

		add_settings_field(
			'entity_type',
			__( 'Entity Type', 'beralab-geo-engine' ),
			array( $this, 'render_select_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'      => 'entity_type',
				'options' => array(
					'Organization' => __( 'Organization (Business, Brand, Agency)', 'beralab-geo-engine' ),
					'Person'       => __( 'Person (Individual, Creator, Expert)', 'beralab-geo-engine' ),
				),
				'desc'    => __( 'Defines your primary entity in AI Knowledge Graphs (Perplexity, ChatGPT, Gemini).', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'entity_name',
			__( 'Entity / Brand Name', 'beralab-geo-engine' ),
			array( $this, 'render_text_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'          => 'entity_name',
				'placeholder' => get_bloginfo( 'name' ),
				'desc'        => __( 'Official name of the organization or author.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'entity_alternate',
			__( 'Alternate / Trading Name', 'beralab-geo-engine' ),
			array( $this, 'render_text_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'          => 'entity_alternate',
				'placeholder' => 'e.g. Acronym, short brand name',
				'desc'        => __( 'Optional alternative name or trade brand.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'entity_description',
			__( 'Entity Bio / Mission', 'beralab-geo-engine' ),
			array( $this, 'render_textarea_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'          => 'entity_description',
				'rows'        => 3,
				'placeholder' => get_bloginfo( 'description' ),
				'desc'        => __( 'Short concise description describing what your entity is and what value it provides.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'entity_logo',
			__( 'Logo / Avatar URL', 'beralab-geo-engine' ),
			array( $this, 'render_text_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'          => 'entity_logo',
				'placeholder' => 'https://example.com/logo.png',
				'desc'        => __( 'Direct URL to a square or horizontal brand logo (used in schema and rich snippets).', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'entity_knows_about',
			__( 'Knowledge Topics (knowsAbout)', 'beralab-geo-engine' ),
			array( $this, 'render_textarea_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'          => 'entity_knows_about',
				'rows'        => 3,
				'placeholder' => 'WordPress Plugins, Generative AI, SEO, Machine Learning, SaaS',
				'desc'        => __( 'Comma-separated list of core topics/expertise areas for Generative Engine Knowledge Graphs.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'same_as_urls',
			__( 'Verified Profiles (sameAs)', 'beralab-geo-engine' ),
			array( $this, 'render_textarea_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_entity_section',
			array(
				'id'          => 'same_as_urls',
				'rows'        => 4,
				'placeholder' => "https://twitter.com/yourbrand\nhttps://linkedin.com/company/yourbrand\nhttps://github.com/yourbrand\nhttps://en.wikipedia.org/wiki/YourBrand",
				'desc'        => __( 'One URL per line. Authoritative profiles that confirm entity identity (social channels, Wikipedia, Wikidata, etc.).', 'beralab-geo-engine' ),
			)
		);

		// Section: Schema & GEO Settings.
		add_settings_section(
			'beralab_geo_engine_schema_section',
			__( '2. Schema JSON-LD & Content Optimization', 'beralab-geo-engine' ),
			array( $this, 'render_schema_section_desc' ),
			'beralab-geo-engine'
		);

		add_settings_field(
			'default_post_schema',
			__( 'Default Post Schema Type', 'beralab-geo-engine' ),
			array( $this, 'render_select_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_schema_section',
			array(
				'id'      => 'default_post_schema',
				'options' => array(
					'Article'     => 'Article (Standard)',
					'BlogPosting' => 'BlogPosting (Blog Posts)',
					'TechArticle' => 'TechArticle (Technical & Code Guides)',
					'NewsArticle' => 'NewsArticle (News Publications)',
				),
				'desc'    => __( 'Select the @type applied to singular blog posts.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'enable_semantic_geo',
			__( 'Semantic GEO Tags', 'beralab-geo-engine' ),
			array( $this, 'render_checkbox_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_schema_section',
			array(
				'id'    => 'enable_semantic_geo',
				'label' => __( 'Inject "about" and "mentions" semantic nodes generated from taxonomies.', 'beralab-geo-engine' ),
				'desc'  => __( 'Helps LLMs understand core entities, topic depth, and semantic connections.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'enable_breadcrumbs',
			__( 'BreadcrumbList Schema', 'beralab-geo-engine' ),
			array( $this, 'render_checkbox_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_schema_section',
			array(
				'id'    => 'enable_breadcrumbs',
				'label' => __( 'Output hierarchical BreadcrumbList in JSON-LD graph.', 'beralab-geo-engine' ),
				'desc'  => __( 'Enables rich breadcrumbs in search engines and navigation tree recognition.', 'beralab-geo-engine' ),
			)
		);

		// Section: LLMs.txt Settings.
		add_settings_section(
			'beralab_geo_engine_llms_section',
			__( '3. LLMS.txt & AI Crawler Endpoints', 'beralab-geo-engine' ),
			array( $this, 'render_llms_section_desc' ),
			'beralab-geo-engine'
		);

		add_settings_field(
			'enable_llms_txt',
			__( 'Enable /llms.txt', 'beralab-geo-engine' ),
			array( $this, 'render_checkbox_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_llms_section',
			array(
				'id'    => 'enable_llms_txt',
				'label' => sprintf(
					/* translators: %s: Link to llms.txt */
					__( 'Expose <a href="%s" target="_blank">/llms.txt</a> for LLM web crawlers.', 'beralab-geo-engine' ),
					esc_url( home_url( '/llms.txt' ) )
				),
				'desc'  => __( 'Generates an organized markdown index following the llms.txt standard.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'enable_llms_full',
			__( 'Enable /llms-full.txt', 'beralab-geo-engine' ),
			array( $this, 'render_checkbox_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_llms_section',
			array(
				'id'    => 'enable_llms_full',
				'label' => sprintf(
					/* translators: %s: Link to llms-full.txt */
					__( 'Expose <a href="%s" target="_blank">/llms-full.txt</a> for deep AI reasoning.', 'beralab-geo-engine' ),
					esc_url( home_url( '/llms-full.txt' ) )
				),
				'desc'  => __( 'Generates a complete textual knowledge corpus for AI search grounding.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'llms_site_summary',
			__( 'Site Summary for AI', 'beralab-geo-engine' ),
			array( $this, 'render_textarea_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_llms_section',
			array(
				'id'          => 'llms_site_summary',
				'rows'        => 3,
				'placeholder' => get_bloginfo( 'description' ),
				'desc'        => __( 'A clear, factual summary of your site, services, or products written for AI assistants.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'llms_post_types',
			__( 'Included Post Types', 'beralab-geo-engine' ),
			array( $this, 'render_post_types_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_llms_section',
			array(
				'id'   => 'llms_post_types',
				'desc' => __( 'Select which public post types to include in /llms.txt and /llms-full.txt.', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'llms_max_posts',
			__( 'Maximum Posts in llms.txt', 'beralab-geo-engine' ),
			array( $this, 'render_number_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_llms_section',
			array(
				'id'   => 'llms_max_posts',
				'min'  => 5,
				'max'  => 100,
				'step' => 1,
				'desc' => __( 'Number of recent posts/pages to include in the index (default: 30).', 'beralab-geo-engine' ),
			)
		);

		add_settings_field(
			'llms_cache_hours',
			__( 'Cache TTL (Hours)', 'beralab-geo-engine' ),
			array( $this, 'render_number_field' ),
			'beralab-geo-engine',
			'beralab_geo_engine_llms_section',
			array(
				'id'   => 'llms_cache_hours',
				'min'  => 1,
				'max'  => 168,
				'step' => 1,
				'desc' => __( 'How long to cache dynamic llms.txt output (transient duration). Cache is automatically purged on post updates.', 'beralab-geo-engine' ),
			)
		);
	}

	/**
	 * Section descriptions.
	 */
	public function render_entity_section_desc() {
		echo '<p class="description">' . esc_html__( 'Configure your main entity so AI agents can ground your brand identity, authority, and official profiles.', 'beralab-geo-engine' ) . '</p>';
	}

	public function render_schema_section_desc() {
		echo '<p class="description">' . esc_html__( 'Tune semantic JSON-LD graph generation to maximize search visibility and citation accuracy.', 'beralab-geo-engine' ) . '</p>';
	}

	public function render_llms_section_desc() {
		echo '<p class="description">' . esc_html__( 'Configure dynamic markdown endpoints conforming to the llms.txt standard for AI crawlers.', 'beralab-geo-engine' ) . '</p>';
	}

	/**
	 * Field renderers.
	 *
	 * @param array $args Field parameters.
	 */
	public function render_text_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$id      = $args['id'];
		$val     = isset( $options[ $id ] ) ? $options[ $id ] : '';
		$ph      = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
		?>
		<input type="text" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $id . ']' ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $val ); ?>" placeholder="<?php echo esc_attr( $ph ); ?>" class="regular-text" />
		<?php if ( ! empty( $args['desc'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	public function render_textarea_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$id      = $args['id'];
		$val     = isset( $options[ $id ] ) ? $options[ $id ] : '';
		$ph      = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
		$rows    = isset( $args['rows'] ) ? (int) $args['rows'] : 4;
		?>
		<textarea name="<?php echo esc_attr( self::OPTION_NAME . '[' . $id . ']' ); ?>" id="<?php echo esc_attr( $id ); ?>" rows="<?php echo esc_attr( $rows ); ?>" placeholder="<?php echo esc_attr( $ph ); ?>" class="large-text code"><?php echo esc_textarea( $val ); ?></textarea>
		<?php if ( ! empty( $args['desc'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	public function render_select_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$id      = $args['id'];
		$val     = isset( $options[ $id ] ) ? $options[ $id ] : '';
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME . '[' . $id . ']' ); ?>" id="<?php echo esc_attr( $id ); ?>">
			<?php foreach ( $args['options'] as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $val, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( ! empty( $args['desc'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	public function render_checkbox_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$id      = $args['id'];
		$val     = isset( $options[ $id ] ) ? $options[ $id ] : '0';
		?>
		<label for="<?php echo esc_attr( $id ); ?>">
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $id . ']' ); ?>" id="<?php echo esc_attr( $id ); ?>" value="1" <?php checked( '1', $val ); ?> />
			<?php echo wp_kses_post( $args['label'] ); ?>
		</label>
		<?php if ( ! empty( $args['desc'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render public post types checkboxes field.
	 *
	 * @param array $args Field parameters.
	 * @return void
	 */
	public function render_post_types_field( $args ) {
		$options  = get_option( self::OPTION_NAME, array() );
		$id       = $args['id'];
		$selected = ( isset( $options[ $id ] ) && is_array( $options[ $id ] ) && ! empty( $options[ $id ] ) )
			? $options[ $id ]
			: array( 'post', 'page' );

		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );
		?>
		<fieldset>
			<?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
				<label style="display:inline-block; margin-right:16px; margin-bottom:6px;">
					<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $id . '][]' ); ?>" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, $selected, true ) ); ?> />
					<?php echo esc_html( $pt_obj->labels->name . ' (' . $pt_slug . ')' ); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<?php if ( ! empty( $args['desc'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	public function render_number_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$id      = $args['id'];
		$val     = isset( $options[ $id ] ) ? $options[ $id ] : ( isset( $args['default'] ) ? $args['default'] : 30 );
		$min     = isset( $args['min'] ) ? (int) $args['min'] : 1;
		$max     = isset( $args['max'] ) ? (int) $args['max'] : 100;
		$step    = isset( $args['step'] ) ? (int) $args['step'] : 1;
		?>
		<input type="number" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $id . ']' ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $val ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" class="small-text" />
		<?php if ( ! empty( $args['desc'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['desc'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Settings sanitization callback.
	 *
	 * @param array $input Raw user input.
	 * @return array Sanitized array.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		if ( ! is_array( $input ) ) {
			return $sanitized;
		}

		$allowed_entity_types = array( 'Organization', 'Person' );
		$sanitized['entity_type'] = isset( $input['entity_type'] ) && in_array( $input['entity_type'], $allowed_entity_types, true ) ? $input['entity_type'] : 'Organization';

		$sanitized['entity_name']        = isset( $input['entity_name'] ) ? sanitize_text_field( $input['entity_name'] ) : '';
		$sanitized['entity_alternate']   = isset( $input['entity_alternate'] ) ? sanitize_text_field( $input['entity_alternate'] ) : '';
		$sanitized['entity_description'] = isset( $input['entity_description'] ) ? sanitize_textarea_field( $input['entity_description'] ) : '';
		$sanitized['entity_logo']        = isset( $input['entity_logo'] ) ? esc_url_raw( trim( $input['entity_logo'] ) ) : '';
		$sanitized['entity_knows_about'] = isset( $input['entity_knows_about'] ) ? sanitize_textarea_field( $input['entity_knows_about'] ) : '';

		// same_as_urls: clean each URL line.
		if ( isset( $input['same_as_urls'] ) ) {
			$lines       = explode( "\n", sanitize_textarea_field( $input['same_as_urls'] ) );
			$clean_lines = array();
			foreach ( $lines as $line ) {
				$clean = esc_url_raw( trim( $line ) );
				if ( ! empty( $clean ) ) {
					$clean_lines[] = $clean;
				}
			}
			$sanitized['same_as_urls'] = implode( "\n", $clean_lines );
		} else {
			$sanitized['same_as_urls'] = '';
		}

		$allowed_schemas = array( 'Article', 'BlogPosting', 'TechArticle', 'NewsArticle' );
		$sanitized['default_post_schema'] = isset( $input['default_post_schema'] ) && in_array( $input['default_post_schema'], $allowed_schemas, true ) ? $input['default_post_schema'] : 'Article';

		$sanitized['enable_semantic_geo'] = ! empty( $input['enable_semantic_geo'] ) ? '1' : '0';
		$sanitized['enable_breadcrumbs']  = ! empty( $input['enable_breadcrumbs'] ) ? '1' : '0';
		$sanitized['enable_llms_txt']     = ! empty( $input['enable_llms_txt'] ) ? '1' : '0';
		$sanitized['enable_llms_full']    = ! empty( $input['enable_llms_full'] ) ? '1' : '0';
		$sanitized['llms_site_summary']   = isset( $input['llms_site_summary'] ) ? sanitize_textarea_field( $input['llms_site_summary'] ) : '';

		// Preserve or sanitize llms_post_types so saving settings never wipes it out.
		$existing_options = get_option( self::OPTION_NAME, array() );
		$existing_types   = ( isset( $existing_options['llms_post_types'] ) && is_array( $existing_options['llms_post_types'] ) )
			? $existing_options['llms_post_types']
			: array( 'post', 'page' );

		$clean_existing = array();
		foreach ( $existing_types as $pt ) {
			$pt_key = sanitize_key( $pt );
			if ( '' !== $pt_key && post_type_exists( $pt_key ) ) {
				$clean_existing[] = $pt_key;
			}
		}
		if ( empty( $clean_existing ) ) {
			$clean_existing = array( 'post', 'page' );
		}

		if ( isset( $input['llms_post_types'] ) && is_array( $input['llms_post_types'] ) ) {
			$clean_types = array();
			foreach ( $input['llms_post_types'] as $pt ) {
				$pt_key = sanitize_key( $pt );
				if ( '' !== $pt_key && post_type_exists( $pt_key ) ) {
					$clean_types[] = $pt_key;
				}
			}
			$sanitized['llms_post_types'] = ! empty( $clean_types ) ? array_values( array_unique( $clean_types ) ) : array_values( array_unique( $clean_existing ) );
		} else {
			$sanitized['llms_post_types'] = array_values( array_unique( $clean_existing ) );
		}

		$sanitized['llms_max_posts']   = isset( $input['llms_max_posts'] ) ? min( 100, max( 1, absint( $input['llms_max_posts'] ) ) ) : 30;
		$sanitized['llms_cache_hours'] = isset( $input['llms_cache_hours'] ) ? min( 168, max( 1, absint( $input['llms_cache_hours'] ) ) ) : 24;

		return $sanitized;
	}

	/**
	 * Handle clear cache action.
	 *
	 * @return void
	 */
	public function handle_clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized user.', 'beralab-geo-engine' ) );
		}

		check_admin_referer( 'beralab_geo_engine_clear_cache_action', 'beralab_geo_engine_cache_nonce' );

		delete_transient( 'beralab_geo_engine_llms_txt_cache' );
		delete_transient( 'beralab_geo_engine_llms_full_txt_cache' );

		set_transient( 'beralab_geo_engine_cache_cleared_' . get_current_user_id(), '1', 60 );

		$redirect_url = add_query_arg(
			array(
				'page' => 'beralab-geo-engine',
			),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Enqueue admin stylesheet.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_beralab-geo-engine' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'beralab-geo-engine-admin-style',
			BERALAB_GEO_ENGINE_URL . 'assets/css/admin.css',
			array(),
			BERALAB_GEO_ENGINE_VERSION
		);
	}

	/**
	 * Add custom links on plugins list.
	 *
	 * @param array $links Array of plugin action links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=beralab-geo-engine' ) ) . '">' . esc_html__( 'Settings', 'beralab-geo-engine' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Render settings page view.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice_transient_key = 'beralab_geo_engine_cache_cleared_' . get_current_user_id();
		if ( '1' === get_transient( $notice_transient_key ) ) {
			delete_transient( $notice_transient_key );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'LLMs.txt cache cleared successfully.', 'beralab-geo-engine' ) . '</p></div>';
		}
		?>
		<div class="wrap bge-admin-wrap">
			<h1>
				<span class="dashicons dashicons-networking" style="font-size:28px; width:28px; height:28px; line-height:1.2; vertical-align:middle;"></span>
				<?php echo esc_html__( 'BeraLab GEO Engine - Generative Engine Optimization', 'beralab-geo-engine' ); ?>
			</h1>
			<p class="bge-intro-text">
				<?php echo esc_html__( 'Equip your WordPress website for the next generation of AI Search Engines (ChatGPT Search, Perplexity AI, Claude, Google Gemini).', 'beralab-geo-engine' ); ?>
			</p>

			<div class="bge-dashboard-grid">
				<div class="bge-main-column">
					<form method="post" action="options.php" class="bge-form">
						<?php
						settings_fields( 'beralab_geo_engine_settings_group' );
						do_settings_sections( 'beralab-geo-engine' );
						submit_button( __( 'Save GEO Settings', 'beralab-geo-engine' ) );
						?>
					</form>
				</div>

				<div class="bge-sidebar-column">
					<div class="bge-card bge-status-card">
						<h3><?php esc_html_e( 'Endpoints & Testing', 'beralab-geo-engine' ); ?></h3>
						<ul class="bge-link-list">
							<li>
								<strong><?php esc_html_e( 'Standard AI Index:', 'beralab-geo-engine' ); ?></strong><br>
								<a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" class="button button-secondary bge-endpoint-btn">
									<?php esc_html_e( 'View /llms.txt', 'beralab-geo-engine' ); ?> &rarr;
								</a>
							</li>
							<li>
								<strong><?php esc_html_e( 'Full AI Context:', 'beralab-geo-engine' ); ?></strong><br>
								<a href="<?php echo esc_url( home_url( '/llms-full.txt' ) ); ?>" target="_blank" class="button button-secondary bge-endpoint-btn">
									<?php esc_html_e( 'View /llms-full.txt', 'beralab-geo-engine' ); ?> &rarr;
								</a>
							</li>
							<li>
								<strong><?php esc_html_e( 'Schema Validator:', 'beralab-geo-engine' ); ?></strong><br>
								<a href="<?php echo esc_url( 'https://validator.schema.org/#url=' . rawurlencode( home_url( '/' ) ) ); ?>" target="_blank" class="button button-secondary bge-endpoint-btn">
									<?php esc_html_e( 'Test on Schema.org', 'beralab-geo-engine' ); ?> &rarr;
								</a>
							</li>
						</ul>

						<hr>

						<h3><?php esc_html_e( 'Cache Management', 'beralab-geo-engine' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Dynamic markdown files are cached in transients for minimal database queries.', 'beralab-geo-engine' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="beralab_geo_engine_clear_cache">
							<?php wp_nonce_field( 'beralab_geo_engine_clear_cache_action', 'beralab_geo_engine_cache_nonce' ); ?>
							<button type="submit" class="button button-small">
								<?php esc_html_e( 'Purge llms.txt Cache Now', 'beralab-geo-engine' ); ?>
							</button>
						</form>
					</div>

					<div class="bge-card bge-info-card">
						<h3><?php esc_html_e( 'What is GEO?', 'beralab-geo-engine' ); ?></h3>
						<p><?php esc_html_e( 'Generative Engine Optimization (GEO) ensures your brand, articles, and products are indexed, accurately understood, and cited as authoritative sources by LLM search platforms.', 'beralab-geo-engine' ); ?></p>
					</div>

					<div class="bge-card bge-info-card">
						<h3><?php esc_html_e( 'Support & Inquiries', 'beralab-geo-engine' ); ?></h3>
						<p><?php esc_html_e( 'Need help, custom schema mapping, or have feedback? Reach out to the BeraLab team at info@beralabs.it.', 'beralab-geo-engine' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
