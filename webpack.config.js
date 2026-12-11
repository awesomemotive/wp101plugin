/**
 * Build config: the `@wordpress/scripts` defaults with the plugin's own entry points.
 *
 * Outputs build/<entry>.js, build/<entry>.css and build/<entry>.asset.php.
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		admin: './src/admin.js',
		addons: './src/addons.js',
		frontend: './src/frontend.js',
	},
};
