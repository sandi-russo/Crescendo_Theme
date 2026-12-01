<?php
/**
 * Dipendenze dello script editor del blocco countdown.
 *
 * @package Crescendo\Core
 */

return array(
	'dependencies' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => (string) filemtime( __DIR__ . '/editor.js' ),
);
