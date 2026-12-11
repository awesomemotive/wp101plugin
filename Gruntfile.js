module.exports = function(grunt) {
	'use strict';

	grunt.initConfig({

		pkg: grunt.file.readJSON('package.json'),

		copy: {
			main: {
				src: [
					'assets/**',
					'!assets/*/scss/**',
					'!assets/*/scss',
					'!assets/*/src/**',
					'!assets/*/src',
					'includes/**',
					'languages/**',
					'views/**',
					'composer.json',
					'readme.txt',
					'wp101.php'
				],
				dest: 'dist/'
			},
		},

		eslint: {
			options: {
				configFile: '.eslintrc'
			},
			target: [
				'assets/js/src/**.js'
			]
		},

		uglify: {
			options: {
				banner: '/*! WP101 - v<%= pkg.version %> */',
				sourceMap: true
			},
			main: {
				files: {
					'assets/js/wp101-addons.min.js': [
						'assets/js/src/addons.js'
					],
					'assets/js/wp101-admin.min.js': [
						'assets/js/src/playlist.js',
						'assets/js/src/settings.js'
					]
				}
			}
		},

		makepot: {
			target: {
				options: {
					domainPath: '/languages',
					exclude: [
						'\.git/*',
						'bin/*',
						'node_modules/*',
						'tests/*'
					],
					mainFile: 'wp101.php',
					potFilename: 'wp101.pot',
					potHeaders: {
						poedit: true,
						'x-poedit-keywordslist': true
					},
					type: 'wp-plugin',
					updateTimestamp: false
				}
			}
		},

		sass: {
			options: {
				implementation: require( 'sass' ),
				outputStyle: 'compressed',
				sourceMap: true
			},
			dist: {
				files: [{
					expand: true,
					cwd: 'assets/css/scss',
					src: ['*.scss'],
					dest: 'assets/css',
					ext: '.css'
				}]
			}
		},

		watch: {
			css: {
				files: [ 'assets/css/scss/**/*.scss' ],
				tasks: [ 'sass' ]
			},
			js: {
				files: [ 'assets/js/src/**/*.js' ],
				tasks: [ 'eslint', 'uglify' ]
			}
		}
	});

	grunt.loadNpmTasks( 'grunt-sass' );
	grunt.loadNpmTasks( 'grunt-contrib-watch' );
	grunt.loadNpmTasks( 'grunt-contrib-copy' );
	grunt.loadNpmTasks( 'grunt-contrib-uglify' );
	grunt.loadNpmTasks( 'grunt-eslint' );
	grunt.loadNpmTasks( 'grunt-wp-i18n' );

	grunt.registerTask( 'build', [ 'eslint', 'i18n', 'sass', 'uglify', 'copy' ] );
	grunt.registerTask( 'i18n', [ 'makepot' ] );
	grunt.registerTask( 'default', [ 'eslint', 'sass', 'uglify' ] );

	grunt.util.linefeed = '\n';
};
