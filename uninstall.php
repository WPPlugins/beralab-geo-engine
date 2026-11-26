<?php
/**
 * Uninstall routine for BeraLab GEO Engine.
 *
 * @package BeraLabGeoEngine
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete options.
delete_option( 'beralab_geo_engine_settings' );

// Delete transients.
delete_transient( 'beralab_geo_engine_llms_txt_cache' );
delete_transient( 'beralab_geo_engine_llms_full_txt_cache' );
