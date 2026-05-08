<?php
/**
 * AI Meta Tags class.
 *
 * Injects ai-* namespace meta tags in the HTML head for site-level
 * and post-level metadata. No conflicts with OG/Twitter tags.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Meta_Tags {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_meta_tags' ), 99 );
	}

	/**
	 * Output all AI meta tags.
	 */
	public function output_meta_tags() {
		$settings = WPGEO_Settings::get_settings();

		if ( ! $settings['enable_meta_tags'] ) {
			return;
		}

		echo "\n<!-- Arvo GEO - AI Meta Tags -->\n";

		$this->output_site_level_tags( $settings );

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$this->output_post_level_tags( $post );
			}
		}
	}

	/**
	 * Output site-level meta tags (all pages).
	 *
	 * @param array $settings Plugin settings.
	 */
	private function output_site_level_tags( $settings ) {
		$this->meta( 'ai-site-name', get_bloginfo( 'name' ) );

		$description = ! empty( $settings['site_description'] )
			? $settings['site_description']
			: get_bloginfo( 'description' );
		if ( $description ) {
			$this->meta( 'ai-site-description', $description );
		}

		$this->meta( 'ai-entity-type', $settings['site_entity_type'] );
		$this->meta( 'ai-content-language', get_locale() );

		// Link to llms.txt.
		if ( $settings['enable_llms_txt'] ) {
			echo '<link rel="llms-txt" href="' . esc_url( home_url( '/llms.txt' ) ) . '">' . "\n";
		}
	}

	/**
	 * Output post-level meta tags.
	 *
	 * @param WP_Post $post Post object.
	 */
	private function output_post_level_tags( $post ) {
		// Content type (auto-detected or manual override).
		$content_type = $this->detect_content_type( $post );
		$this->meta( 'ai-content-type', $content_type );

		// AI summary (skip if it contains unresolved SEO plugin variables like %%title%%).
		$summary = WPGEO_Settings::get_meta_description( $post->ID );
		if ( $summary && false === strpos( $summary, '%%' ) ) {
			$this->meta( 'ai-summary', $summary );
		}

		// Word count.
		$word_count = str_word_count( wp_strip_all_tags( $post->post_content ) );
		$this->meta( 'ai-word-count', $word_count );

		// Dates (ai-* namespace to avoid conflict with SEO plugins' OG tags).
		$this->meta( 'ai-published-time', get_the_date( 'c', $post ) );
		$this->meta( 'ai-modified-time', get_the_modified_date( 'c', $post ) );

		// Author.
		$author_name = get_the_author_meta( 'display_name', $post->post_author );
		if ( $author_name ) {
			$this->meta( 'ai-author', $author_name );
		}

		// Author expertise (bio, first 30 words).
		$bio = get_the_author_meta( 'description', $post->post_author );
		if ( $bio ) {
			$this->meta( 'ai-author-expertise', wp_trim_words( $bio, 30, '...' ) );
		}

		// Topics (from tags).
		$tags = get_the_tags( $post->ID );
		if ( $tags && ! is_wp_error( $tags ) ) {
			$tag_names = wp_list_pluck( $tags, 'name' );
			$this->meta( 'ai-topics', implode( ', ', $tag_names ) );
		}

		// Categories.
		$categories = get_the_category( $post->ID );
		if ( $categories && ! is_wp_error( $categories ) ) {
			$cat_names = wp_list_pluck( $categories, 'name' );
			$this->meta( 'ai-categories', implode( ', ', $cat_names ) );
		}

		// Custom GEO keywords.
		$keywords = get_post_meta( $post->ID, '_wpgeo_keywords', true );
		if ( $keywords ) {
			$this->meta( 'ai-keywords', $keywords );
		}

		// Citation name.
		$citation = get_post_meta( $post->ID, '_wpgeo_citation_name', true );
		if ( $citation ) {
			$this->meta( 'ai-citation-name', $citation );
		}
	}

	/**
	 * Auto-detect content type for a post.
	 *
	 * Priority: manual override > auto-detection.
	 *
	 * @param WP_Post $post Post object.
	 * @return string Content type slug.
	 */
	public function detect_content_type( $post ) {
		// Manual override.
		$override = get_post_meta( $post->ID, '_wpgeo_content_type', true );
		if ( ! empty( $override ) && 'auto' !== $override ) {
			return $override;
		}

		$content    = wp_strip_all_tags( $post->post_content );
		$word_count = str_word_count( $content );

		// Count questions.
		$questions = preg_match_all( '/\?(\s|$)/', $content );
		if ( $questions >= 3 ) {
			return 'faq';
		}

		// Check for step patterns.
		$steps = preg_match_all( '/(?:step|passo|passaggio)\s*\d+/i', $content );
		if ( $steps >= 3 ) {
			return 'how-to';
		}

		// Page type.
		if ( 'page' === $post->post_type ) {
			return 'informational';
		}

		// Long form.
		if ( $word_count > 2000 ) {
			return 'long-form-article';
		}

		// Standard article.
		if ( $word_count > 800 ) {
			return 'article';
		}

		return 'blog-post';
	}

	/**
	 * Output a single meta tag.
	 *
	 * @param string $name    Meta name attribute.
	 * @param mixed  $content Meta content value.
	 */
	private function meta( $name, $content ) {
		if ( '' === $content || null === $content ) {
			return;
		}
		echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $content ) . '">' . "\n";
	}
}

new WPGEO_Meta_Tags();
