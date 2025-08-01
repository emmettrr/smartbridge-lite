=== SmartBridge (Lite) ===
Contributors: emmettrushin
Tags: internal linking, SEO, related posts, keywords, WordPress AI
Requires at least: 5.5
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered internal linking suggestions using local keyword extraction. Lightweight, private, and Python-free.

== Description ==

SmartBridge Lite helps improve your website’s SEO by automatically suggesting relevant internal links based on keyword similarity between posts and pages.

- No external APIs or cloud calls
- Works with both posts and pages
- Keywords are auto-generated from content and title
- Fully private — nothing leaves your WordPress site
- Suggestions appear in the block editor sidebar
- Daily automatic updates via cron

Ideal for bloggers, marketers, and SEO professionals who want to improve site structure without extra effort.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/smartbridge-lite`
2. Activate the plugin via the “Plugins” menu
3. Edit a post or page and click the plugin icon in the top-right of the editor to view link suggestions

== Frequently Asked Questions ==

= Does it require OpenAI or HuggingFace? =
No. SmartBridge Lite uses PHP-based keyword extraction and stores everything locally.

= Will it work with custom post types? =
Currently it supports `post` and `page`. Support for custom types may be added in the Pro version.

= Is this plugin free? =
Yes. SmartBridge Lite is fully free. A Pro version with advanced AI and cloud embedding support is in development.

== Changelog ==

= 1.1 =
* Added auto keyword generation
* Added admin settings for exclusions
* Added support for both posts and pages

= 1.0 =
* Initial release

== Upgrade Notice ==

= 1.1 =
Now with automatic keyword generation and improved accuracy for internal link suggestions.