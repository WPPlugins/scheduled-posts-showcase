<?php
/**
 * Editor script dependencies for the block.
 *
 * WordPress looks up this file automatically when registering a block whose
 * editorScript is declared as `file:./block-editor.js` in block.json. Without
 * it, dependencies have to be inferred and `wp-server-side-render` is omitted
 * in contexts like the block-based widgets editor, where it is not pulled in
 * transitively. The result there is `wp.serverSideRender === undefined`,
 * which breaks the block preview with React error #130.
 *
 * Keep the version in sync with SPSCASE_VERSION in the main plugin file.
 *
 * @package Scheduled_Posts_Showcase
 */

return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-block-editor',
		'wp-components',
		'wp-element',
		'wp-i18n',
		'wp-server-side-render',
	),
	'version'      => '1.2.0',
);
