=== SmartBridge Lite ===
Contributors: rhetix  
Tags: internal linking, seo, automatic linking, keyword analysis, content optimization  
Requires at least: 5.0  
Tested up to: 6.8  
Stable tag: 1.1  
License: GPLv2 or later  
License URI: https://www.gnu.org/licenses/gpl-2.0.html  

== Description ==

SmartBridge Lite automatically analyzes your post content and suggests internal links based on keyword similarity. Improve on-page SEO, reduce bounce rates, and increase engagement with minimal effort.

== Features ==

* Extracts keywords from each post  
* Matches other posts with high keyword overlap  
* Displays suggestions directly in the WordPress block editor sidebar  
* Does not rely on any third-party APIs or AI services  
* Lightweight and fast

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.  
2. Activate through the "Plugins" screen in WordPress.  
3. Open a post in the block editor and view SmartBridge suggestions in the sidebar.

== Frequently Asked Questions ==

= Does it automatically insert links? =  
No. It only suggests relevant posts. You choose which ones to link.

= Can I use it with custom post types? =  
Not in the Lite version. SmartBridge Pro supports CPTs.

= Will it slow down my site? =  
No. It only runs during post editing in the admin panel.

== Changelog ==

= 1.1 =
* Plugin header and licensing updated
* Code now uses wp_strip_all_tags for compliance
* Safety check added for $_POST['post_id']
* Post__not_in usage optimized

= 1.0 =
* Initial release

== Upgrade Notice ==

= 1.1 =
WordPress.org-ready release with compliance fixes and enhancements.