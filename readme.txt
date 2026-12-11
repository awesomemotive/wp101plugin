=== WP101 Video Tutorial Plugin ===
Contributors: shawndh, markjaquith, mordauk, JustinSainton, wpsmith, bhwebworks, liquidweb, _smartik_
Tags: wp101, tutorials, video, help, learn
Requires at least: 5.7
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 5.5.0
License: GPLv2 or later

Professional video tutorials for WordPress, WooCommerce, Elementor, and more, right in the dashboard of your WordPress site. Perfect for beginners.

== Description ==

The WP101® Video Tutorial Plugin is simply the easiest way to teach your clients WordPress basics, cutting your support costs while providing an invaluable resource for your clients. It delivers a library of professionally-produced, WordPress 101 tutorial videos directly within your client’s own dashboard.

In addition to video tutorials for WordPress (both Gutenberg and Classic Editor), we're continually expanding our library with video tutorials for the most popular WordPress plugins, including WooCommerce, Elementor, Beaver Builder, Ninja Forms, and WPForms.

Simply enter your [WP101Plugin.com](https://wp101plugin.com/) API key to display our WordPress tutorial videos within your client’s WordPress administration panel.

You can choose which tutorial videos to show in the list, or even embed your own custom videos.

Stop wasting your valuable time teaching WordPress to your clients. Let the WP101 Plugin free your time to do what you do best!

== Installation ==

1. Go to [WP101Plugin.com](https://wp101plugin.com/) to get your API key.
2. Copy your API key from your [WP101Plugin.com](https://app.wp101plugin.com/) dashboard.
3. Install and activate the WP101 Plugin in the 'Plugins' panel.
4. Go to the Video Tutorials menu item and click the Settings button to enter your API key.

== Frequently Asked Questions ==

= How do I get an API key? =

Simply go to: [WP101Plugin.com](https://wp101plugin.com/) and follow the instructions to set up an API key in less than a minute.

= Can I choose which video topics are displayed? =

Yes! You can selectively hide or show individual tutorial videos (or entire courses) through the app at [WP101Plugin.com](https://app.wp101plugin.com).

= Can I add my own custom videos? =

Yes! You can add your own custom videos, and they'll appear at the bottom of the list of tutorial videos. Visit the “Custom Videos” page in the [WP101 Plugin app](https://app.wp101plugin.com/custom-topics).

= What if I have the Classic Editor installed? =

If the Classic Editor plugin is also installed and activated on your site, the previous version of our WordPress 101 videos for the Classic Editor in WordPress 4.9 and older will also appear in the list. You can hide or show these videos in the Settings.

= Why aren’t the videos for WooCommerce, WPForms, etc. showing up? =

The tutorial videos for WooCommerce, Ninja Forms, WPForms and other plugins will only appear in the list if the plugin in question is also installed and activated on the same site. No sense showing videos that don’t apply to a particular site, right?

= The plugin was installed by my developer, but their API key has expired. What do I do? =

You can ask your developer to renew their subscription, or you can go to [WP101Plugin.com](https://wp101plugin.com/) to start your own Personal subscription and get access to all of our videos.

= Can I hardcode my API key into the plugin for use across multiple installations?  =

Yes! Simply define the `WP101_API_KEY` constant within your `wp-config` file:

    /**
     * API key for the WP101 plugin.
     *
     * @link https://wp101plugin.com
     */
    define( 'WP101_API_KEY', 'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX' );

== Screenshots ==

1. The video tutorial selection and viewing interface.
2. Add your own custom videos and deploy them to one or more sites.
3. Choose to hide or show individual videos—or an entire series—on a per-domain basis.
4. Manage all your client domains remotely, from one dashboard.
5. With an Agency Plan, you can also embed the 31-part WordPress 101 video series on the front-end of your membership site.
6. Use one API key across all your sites, or generate unique API keys as needed.

== Changelog ==

For a complete list of changes, please see [the plugin's GitHub repository](https://github.com/awesomemotive/wp101plugin/blob/master/CHANGELOG.md).

= 5.5.0 =
* New: Redesigned Video Tutorials screens. The player and the lesson list sit side by side and fill the screen, each scrolling on its own.
* New: Theater mode and full-screen playback.
* New: Mark lessons as watched. Progress is saved for each user.
* New: Search lessons, and move between them with Previous and Next.
* New: A loading indicator while the next lesson loads.
* New: The `wp101_is_relevant_series` and `wp101_series_editor` filters.
* Improved: Notices from other plugins no longer break the Video Tutorials screens.
* Improved: Once an API key is connected, the screens no longer mention the video service.
* Fix: The Classic Editor course now shows whenever the classic editor is in use, not only with the Classic Editor plugin, and the block editor courses are hidden when the block editor is turned off.
* Fix: A PHP warning when the API returns an invalid response.
* Fix: Undefined array key warnings when using the `wp101_excluded_topics` filter.
* Tested and verified for WordPress 7.2.
* WordPress 5.7 or later is now required.

= 5.4.1 =
* Fix: Deprecated notice in PHP 8.1+

= 5.4.0 =
* Tested and verified for WordPress 6.7.1
* Fix: Major performance issues when the plugin is activated. 👈
* Fix: The custom videos not showing up in the list of videos.
* Replaced the old API endpoints with the new ones.
* Code cleanup and other minor bug fixes.

= 5.3.2 =
* Tested and verified for WordPress 6.7.0
* Changing the source of videos (internal)

= 5.3.1 =
* Tested and verified for WordPress 6.0.1
* Resolved warning in PHP 8

= 5.3 =
* Tested and verified for WordPress 5.7.
* Updated name for better discoverability.

= 5.2 =
* Tested and verified for WordPress 5.3.
* Updated screenshots and WP101® branding.

= 5.1.0 =
* Run migrations across a multisite network via a background task.
* Store public API keys based on the site URL, enabling better handling of domain changes.
* Add the `wp101_excluded_topics` filter.

= 5.0.1 =
* Ensure that legacy API keys are exchanged before making any other API requests.

= 5.0.0 =
* Complete rewrite of the plugin and backing APIs to bring even more content to the WP101 plugin.
* Custom videos, course visibility, and permissions are now controlled via [the WP101 Plugin app](https://app.wp101plugin.com).

== Upgrade Notice ==

= 5.5.0 =
* Redesigned Video Tutorials screens with theater mode, search and watched progress. Requires WordPress 5.7 and PHP 7.4.

= 5.3.1 =
* Tested and verified for WordPress 6.0.1
* Resolved warning in PHP 8

= 5.3 =
* Tested and verified for WordPress 5.7, plus some minor housekeeping.

= 5.2 =
* Tested and verified for WordPress 5.3, plus some minor housekeeping.

= 5.1.0 =
* Improves migration behavior on WordPress multisite instances.

= 5.0.1 =
* Resolves an issue some subscribers were seeing during API key migration.

= 5.0.0 =
* We’ve completely redesigned the WP101 Plugin from the ground-up, adding brand new features and improving the entire experience.
