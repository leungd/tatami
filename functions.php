<?php
/**
 * Tatami Theme
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/lib/Vite.lib.php';
require_once __DIR__ . '/lib/Assets.lib.php';
require_once __DIR__ . '/lib/Queries.lib.php';
require_once __DIR__ . '/lib/SocialProfiles.lib.php';
require_once __DIR__ . '/lib/Menus.lib.php';
require_once __DIR__ . '/lib/Site.lib.php';
require_once __DIR__ . '/lib/Heading.lib.php';
require_once __DIR__ . '/lib/HousePost.lib.php';
require_once __DIR__ . '/lib/Post.lib.php';
require_once __DIR__ . '/lib/Page.lib.php';
require_once __DIR__ . '/lib/Professional.lib.php';
require_once __DIR__ . '/lib/Attribution.lib.php';
require_once __DIR__ . '/lib/Faqs.lib.php';
require_once __DIR__ . '/lib/Schema.lib.php';
require_once __DIR__ . '/lib/Twig.lib.php';

Timber\Timber::init();

// Sets the directories (inside your theme) to find .twig files.
Timber::$dirname = ['views'];

new Tatami\Site();
new Tatami\Schema();
new Tatami\Attribution();
new Tatami\Faqs();
new Tatami\Twig();
new Tatami\Assets();
