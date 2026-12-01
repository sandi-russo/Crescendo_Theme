<?php
/**
 * Dipendenze dello script editor del blocco indice-partnership.
 *
 * @package Crescendo\Core
 */

return array(
	'dependencies' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => (string) filemtime( __DIR__ . '/editor.js' ),
);
