'use strict';

const { defineConfig, globalIgnores } = require( 'eslint/config' );
const wikimedia = require( 'eslint-config-wikimedia/flat' );

module.exports = defineConfig( [
	globalIgnores( [
		// Build
		'vendor/',

		// Language files written automatically by TranslateWiki
		'**/i18n/**/*.json',
		'!**/i18n/**/en.json',
		'!**/i18n/**/qqq.json'
	] ),

	// Gruntfile.js, etc.
	{
		ignores: [ 'modules/**' ],
		extends: [ wikimedia( 'server' ) ]
	},

	// Code which runs in MediaWiki
	{
		files: [ 'modules/**' ],
		extends: [ wikimedia( 'client', 'jquery', 'mediawiki' ) ],
		languageOptions: {
			globals: {
				propertySuggester: 'readonly'
			}
		},
		rules: {
			'no-underscore-dangle': 'off',
			'no-jquery/variable-pattern': 'off',
			'jsdoc/no-undefined-types': 'off',
			'prefer-const': 'warn'
		}
	}
] );
