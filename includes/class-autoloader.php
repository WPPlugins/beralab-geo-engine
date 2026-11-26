<?php
/**
 * Autoloader for BeraLab GEO Engine.
 *
 * @package BeraLabGeoEngine
 */

namespace BeraLabGeoEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autoloader class.
 */
class Autoloader {

	/**
	 * Registers the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoloads a class file.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		$namespace_prefix = 'BeraLabGeoEngine\\';

		if ( 0 !== strpos( $class_name, $namespace_prefix ) ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $namespace_prefix ) );
		$parts          = explode( '\\', $relative_class );
		$class_file     = 'class-' . strtolower( str_replace( '_', '-', array_pop( $parts ) ) ) . '.php';

		$path_parts = array();
		foreach ( $parts as $part ) {
			$path_parts[] = strtolower( str_replace( '_', '-', $part ) );
		}

		$sub_path = empty( $path_parts ) ? '' : implode( DIRECTORY_SEPARATOR, $path_parts ) . DIRECTORY_SEPARATOR;
		$file     = BERALAB_GEO_ENGINE_PATH . 'includes/' . $sub_path . $class_file;

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}
