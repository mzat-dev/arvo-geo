=== Arvo GEO — AI SEO Toolkit (GPTBot, llms.txt, AI schema) ===
Contributors: arvo
Tags: ai, seo, chatgpt, crawlers, geo
Requires at least: 6.2
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optimize your WordPress content for AI search engines. Control AI crawler access. Track bot activity from ChatGPT, Perplexity, Gemini, and Claude.

== Description ==

Arvo GEO makes your WordPress content visible and citable by AI-powered search engines like ChatGPT, Perplexity, Gemini, and Claude. Score your content for AI readiness, control how AI crawlers access your site, and see proof that it works with real-time tracking.

**Key Features:**

= Optimize for AI Search =

* **GEO Score** — Rate every post 0-100 on AI readiness across 11 criteria with actionable improvement suggestions
* **llms.txt Generator** — Auto-generate the /llms.txt standard file that helps AI understand your site structure
* **AI Meta Tags** — Add ai-* namespace meta tags (ai-title, ai-summary, ai-keywords) for better AI comprehension
* **Schema JSON-LD** — Generate AI-optimized structured data (FAQPage, HowTo, Article, Speakable)

= Control AI Access =

* **5-Layer Access Control** — Block, allow, or limit AI crawlers by type, post type, taxonomy, URL pattern, or individual post
* **Robots.txt Suggestions** — Generate copy-paste robots.txt rules for AI crawlers
* **Per-Post Override** — Fine-grained control with shortcodes [wpgeo_noai] and [wpgeo_aionly]

= Track & Prove Results =

* **AI Crawler Tracker** — Real-time detection of 16+ AI crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended, and more)
* **Analytics Dashboard** — Rich dashboard with crawler activity charts, heatmaps, and trends
* **AI Referral Traffic** — Track visitors coming from ChatGPT, Perplexity, Gemini, Claude, and others
* **WooCommerce Support** — Product-specific AI optimization

**Works with all major SEO plugins:** Yoast SEO, Rank Math, AIOSEO, SEOPress, The SEO Framework, Squirrly, and Slim SEO.

== Installation ==

1. Upload the `arvo-geo` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to "Arvo GEO" in the admin menu to configure

== Frequently Asked Questions ==

= Does this plugin conflict with my SEO plugin? =

No. Arvo GEO is designed to work alongside all major SEO plugins. It uses the `ai-*` namespace for meta tags and only generates schemas that your SEO plugin does not already provide.

= Does this plugin send data to external servers? =

By default, no. All crawler tracking and analytics data stays entirely on your server. The only external connection is the optional AI Generation feature: if you enter an OpenRouter API key and use the "Generate" button, your post content is sent to OpenRouter's API for processing. This only happens when you explicitly trigger it — no data is ever sent automatically.

= What PHP version is required? =

PHP 7.4 or higher. The plugin is tested with PHP 7.4 and 8.2+.

== Screenshots ==

1. AI Crawler Dashboard with real-time analytics
2. GEO Score metabox in the post editor
3. AI Access Control configuration
4. llms.txt preview and management

== Changelog ==

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release of Arvo GEO.
