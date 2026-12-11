/* eslint-disable no-console -- CLI script. */
/**
 * Verify the compiled assets after `npm run build`.
 *
 * Checks that every asset the PHP code loads (TemplateTags\asset() / register_style()) was
 * built, that each has an .asset.php file with a version, and that the bundles contain the
 * code and styles the screens rely on. Exits non-zero on any problem.
 */
const fs = require( 'fs' );
const path = require( 'path' );

const root = path.resolve( __dirname, '..' );
const build = path.join( root, 'build' );
const errors = [];

const read = ( file ) => fs.readFileSync( path.join( root, file ), 'utf8' );
const exists = ( file ) => fs.existsSync( path.join( root, file ) );
const fail = ( message ) => errors.push( message );

if ( ! fs.existsSync( build ) ) {
	fail( 'build/ does not exist. Run `npm run build` first.' );
} else {
	// 1. Every entry the PHP code references must exist in build/.
	const phpFiles = [
		'wp101.php',
		...[ 'includes', 'views', 'views/partials' ].flatMap( ( dir ) =>
			fs
				.readdirSync( path.join( root, dir ) )
				.filter( ( file ) => file.endsWith( '.php' ) )
				.map( ( file ) => `${ dir }/${ file }` )
		),
	];
	const php = phpFiles.map( read ).join( '\n' );

	// The old Grunt output in assets/ is no longer built or shipped.
	for ( const file of phpFiles ) {
		if ( /['"/]assets\/(css|js)\//.test( read( file ) ) ) {
			fail( `${ file } loads a file from assets/, which is not built` );
		}
	}
	const scripts = [ ...php.matchAll( /asset\(\s*'([a-z0-9-]+)'\s*\)/g ) ].map(
		( m ) => m[ 1 ]
	);
	const styles = [
		...php.matchAll( /register_style\(\s*'[^']+',\s*'([a-z0-9-]+)'\s*\)/g ),
	].map( ( m ) => m[ 1 ] );

	if ( ! scripts.length || ! styles.length ) {
		fail(
			'Could not find any asset() / register_style() calls in the PHP code.'
		);
	}

	for ( const name of new Set( [ ...scripts, ...styles ] ) ) {
		const meta = `build/${ name }.asset.php`;

		if ( ! exists( meta ) ) {
			fail( `Missing ${ meta }` );
		} else if ( ! /'version'\s*=>\s*'[^']+'/.test( read( meta ) ) ) {
			fail( `${ meta } has no version` );
		}
	}

	for ( const name of new Set( scripts ) ) {
		if ( ! exists( `build/${ name }.js` ) ) {
			fail( `Missing build/${ name }.js (loaded by the PHP code)` );
		}
	}

	for ( const name of new Set( styles ) ) {
		for ( const file of [
			`build/${ name }.css`,
			`build/${ name }-rtl.css`,
		] ) {
			if ( ! exists( file ) ) {
				fail( `Missing ${ file } (loaded by the PHP code)` );
			}
		}
	}

	// 2. The bundles must contain what the screens depend on.
	const expectIn = ( file, needles ) => {
		if ( ! exists( file ) ) {
			return;
		}

		const content = read( file );

		for ( const needle of needles ) {
			if ( ! content.includes( needle ) ) {
				fail( `${ file } does not contain "${ needle }"` );
			}
		}
	};

	expectIn( 'build/admin.js', [
		'wp101_set_watched',
		'wp101Theater',
		'wp101-settings-api-key-form',
	] );
	expectIn( 'build/admin.css', [
		'.wp101-app',
		'.wp101-playlist',
		'.wp101-stage',
		'.is-theater',
		'.wp101-setting',
		'.wp101-player-wrap',
	] );
	expectIn( 'build/frontend.css', [
		'.wp101-player-wrap',
		'.wp101-video-grid-contents',
	] );
	expectIn( 'build/addons.js', [ 'wp101_dismiss_notice' ] );

	// 3. Source maps and dev-only code must not leak into the release.
	for ( const file of fs.readdirSync( build ) ) {
		if (
			file.endsWith( '.js' ) &&
			read( `build/${ file }` ).includes( 'sourceMappingURL=data:' )
		) {
			fail(
				`build/${ file } has an inline source map (was it built with \`npm start\`?)`
			);
		}
	}

	// 4. The release zip must include everything the plugin needs at runtime.
	const files = JSON.parse( read( 'package.json' ) ).files || [];

	for ( const needed of [
		'wp101.php',
		'includes',
		'views',
		'build',
		'languages',
		'readme.txt',
	] ) {
		if ( ! files.includes( needed ) ) {
			fail(
				`package.json "files" is missing "${ needed }" (needed in the plugin zip)`
			);
		}
	}
}

if ( errors.length ) {
	console.error( `Build check failed:\n  - ${ errors.join( '\n  - ' ) }` );
	process.exit( 1 );
}

console.log( 'Build check passed.' );
