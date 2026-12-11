/**
 * Entry point for the WP101 admin screens (Lessons and Settings).
 *
 * @package
 */

import './scss/admin.scss';
import { initPlaylist } from './js/playlist';
import { initSettings } from './js/settings';

initPlaylist();
initSettings();
