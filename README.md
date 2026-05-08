# Arvo GEO — AI SEO Toolkit for WordPress

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**Generative Engine Optimization (GEO) for WordPress.** Make your content visible and citable by AI-powered search engines like ChatGPT, Perplexity, Gemini, and Claude.

---

## Why Arvo GEO?

AI search engines are changing how users find information. Traditional SEO isn't enough — you need to optimize for how AI models read, understand, and cite your content. Arvo GEO gives you the tools to:

1. **Optimize** your content for AI comprehension
2. **Control** which AI crawlers can access your site
3. **Track** AI bot activity with real-time analytics

## Features

### Optimize for AI Search

| Feature | Description |
|---------|-------------|
| **GEO Score** | Rate every post 0–100 on AI readiness across 11 criteria with actionable suggestions |
| **llms.txt Generator** | Auto-generate the `/llms.txt` standard file that helps AI understand your site structure |
| **AI Meta Tags** | Add `ai-*` namespace meta tags (ai-title, ai-summary, ai-keywords) for better AI comprehension |
| **Schema JSON-LD** | Generate AI-optimized structured data (FAQPage, HowTo, Article, Speakable) |
| **AI Content Generation** | Generate summaries, FAQs, and keywords via OpenRouter (free tier available) |

### Control AI Access

| Feature | Description |
|---------|-------------|
| **5-Layer Access Control** | Block, allow, or limit AI crawlers by type, post type, taxonomy, URL pattern, or individual post |
| **Robots.txt Suggestions** | Generate copy-paste robots.txt rules for AI crawlers |
| **Per-Post Override** | Fine-grained control with `[wpgeo_noai]` and `[wpgeo_aionly]` shortcodes |

### Track & Prove Results

| Feature | Description |
|---------|-------------|
| **AI Crawler Tracker** | Real-time detection of 16+ AI crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended, and more) |
| **Analytics Dashboard** | Rich dashboard with crawler activity charts, heatmaps, and trends |
| **AI Referral Traffic** | Track visitors coming from ChatGPT, Perplexity, Gemini, Claude, and others |
| **WooCommerce Support** | Product-specific AI optimization with schema and meta tags |

## Screenshots

| Dashboard | GEO Score | Access Control |
|-----------|-----------|----------------|
| ![Dashboard](/.github/screenshots/dashboard.png) | ![GEO Score](/.github/screenshots/geo-score.png) | ![Access Control](/.github/screenshots/access-control.png) |

## Installation

### From WordPress Admin

1. Go to **Plugins > Add New**
2. Search for "Arvo GEO"
3. Click **Install Now**, then **Activate**
4. Follow the setup wizard

### Manual Installation

1. Download the latest release from [Releases](../../releases)
2. Upload the `arvo-geo` folder to `/wp-content/plugins/`
3. Activate the plugin through the **Plugins** menu
4. Follow the setup wizard

### From Source

```bash
git clone https://github.com/mzat-dev/arvo-geo.git
cp -r arvo-geo /path/to/wp-content/plugins/
```

## Setup Wizard

On first activation, a 4-step wizard guides you through configuration:

1. **Site Category** — Select your site type (Blog, E-Commerce, SaaS, etc.) for optimized defaults
2. **Modules** — Choose Simple (preset) or Expert (manual toggle) mode
3. **API Key** *(optional)* — Connect OpenRouter for AI-powered content generation
4. **Done** — You're ready to go

## Requirements

- WordPress 6.0 or higher
- PHP 7.4 or higher

## Compatibility

Works alongside all major SEO plugins without conflicts:

- Yoast SEO
- Rank Math
- AIOSEO
- SEOPress
- The SEO Framework
- Squirrly SEO
- Slim SEO

Arvo GEO uses the `ai-*` namespace for meta tags and only generates schemas that your SEO plugin does not already provide. It never outputs canonical tags, OG tags, or Twitter cards.

## AI Crawlers Detected

GPTBot, ChatGPT-User, ClaudeBot, PerplexityBot, Google-Extended, Gemini, Applebot-Extended, CCBot, cohere-ai, Meta-ExternalAgent, Bytespider, Amazonbot, FacebookBot, anthropic-ai, YouBot, Diffbot.

## Architecture

```
arvo-geo/
├── arvo-geo.php              # Main plugin file (bootstrap)
├── readme.txt                     # WordPress.org readme
├── uninstall.php                  # Cleanup on deletion
├── includes/
│   ├── class-wpgeo-access-control.php   # 5-layer AI access control
│   ├── class-wpgeo-admin-bar.php        # Admin bar indicator
│   ├── class-wpgeo-ai-generator.php     # OpenRouter AI generation
│   ├── class-wpgeo-content-analysis.php # GEO scoring engine (11 criteria)
│   ├── class-wpgeo-dashboard.php        # Analytics dashboard
│   ├── class-wpgeo-llms-txt.php         # llms.txt generator
│   ├── class-wpgeo-meta-tags.php        # AI meta tags in <head>
│   ├── class-wpgeo-metabox.php          # Editor metabox (GEO score + fields)
│   ├── class-wpgeo-onboarding.php       # Setup wizard
│   ├── class-wpgeo-robots.php           # Robots.txt suggestions
│   ├── class-wpgeo-schema.php           # Schema JSON-LD generation
│   ├── class-wpgeo-settings.php         # Admin settings pages
│   ├── class-wpgeo-tracker.php          # AI crawler detection & logging
│   └── class-wpgeo-woocommerce.php      # WooCommerce integration
├── admin/
│   ├── css/admin.css
│   └── js/admin.js
└── languages/
    └── arvo-geo.pot
```

## Performance

The tracker is designed for zero impact on human visitors:

- Hooks at `init` priority 1
- Quick-exit for non-bot requests (< 0.1ms overhead)
- Bot detection via substring match (no regex on every request)
- Rate limiting: 1 log per crawler per URL per hour
- Batch insert on `shutdown` hook (zero DB overhead during page render)
- Total bot request overhead: < 3ms

## Privacy & Data

- **No external connections by default.** All data stays on your server.
- **Optional AI Generation:** If you configure an OpenRouter API key, post content is sent to OpenRouter's API only when you explicitly click "Generate." Nothing is sent automatically.
- **Encrypted storage:** API keys are stored with AES-256-CBC encryption using WordPress auth salts.
- **Clean uninstall:** All options, post meta, custom tables, and cron jobs are removed on plugin deletion.

## FAQ

**Does this plugin conflict with my SEO plugin?**
No. It's designed to coexist with all major SEO plugins without any conflicts.

**Does this slow down my site?**
No. The tracker adds < 0.1ms overhead for human visitors. Bot detection is optimized with substring matching and rate limiting.

**Is the OpenRouter API key required?**
No. The AI generation feature is optional. All other features (tracking, scoring, schema, llms.txt, access control) work without it.

**What AI models are available for content generation?**
Free models include GPT-OSS 20B, Gemma 4 26B, Nemotron Nano, Llama 3.3 70B, and more via OpenRouter.

**Does it support multisite?**
Yes. Each site in the network gets its own settings and data.

## Contributing

Contributions are welcome! Please open an issue first to discuss what you'd like to change.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/my-feature`)
3. Commit your changes
4. Push to the branch (`git push origin feature/my-feature`)
5. Open a Pull Request

## License

This project is licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).

## Links

- [Website](https://arvogeo.com)
- [WordPress.org Plugin Page](https://wordpress.org/plugins/arvo-geo/)
- [Report a Bug](../../issues)

---

Built with care for the AI-first web.
