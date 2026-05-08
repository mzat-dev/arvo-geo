<?php
/**
 * Schema JSON-LD class.
 *
 * Generates AI-optimized structured data: FAQPage, HowTo,
 * SpeakableSpecification, Article, Organization, WebSite.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Schema {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_schemas' ), 99 );
	}

	/**
	 * Output all applicable schemas on wp_head.
	 */
	public function output_schemas() {
		$settings = WPGEO_Settings::get_settings();

		if ( ! $settings['enable_schema'] ) {
			return;
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof WP_Post ) {
				return;
			}

			$this->output_faq_schema( $post );
			$this->output_howto_schema( $post );

			$seo_plugin = WPGEO_Settings::detect_seo_plugin();

			if ( false === $seo_plugin ) {
				$this->output_article_schema( $post );
			}
		}

		$seo_plugin = WPGEO_Settings::detect_seo_plugin();
		if ( false === $seo_plugin && is_front_page() ) {
			$this->output_organization_schema();
			$this->output_website_schema();
		}
	}

	/**
	 * Output a JSON-LD block with HTML comment marker.
	 *
	 * @param array $schema Schema data array.
	 */
	private function output_json_ld( $schema ) {
		echo "\n<!-- Arvo GEO - Schema JSON-LD -->\n";
		echo '<script type="application/ld+json">';
		echo wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
		echo "</script>\n";
	}

	/**
	 * Extract FAQ pairs from post content.
	 *
	 * Looks for lines ending with ? followed by non-question lines as answers.
	 *
	 * @param WP_Post $post Post object.
	 */
	private function output_faq_schema( $post ) {
		$content = wp_strip_all_tags( $post->post_content );
		$lines   = preg_split( '/\r\n|\r|\n/', $content );
		$faqs    = array();

		for ( $i = 0; $i < count( $lines ); $i++ ) {
			$line = trim( $lines[ $i ] );
			if ( empty( $line ) ) {
				continue;
			}

			// Check if line ends with a question mark.
			if ( '?' === substr( $line, -1 ) && mb_strlen( $line ) > 10 ) {
				// Collect answer lines until next question or empty line.
				$answer = '';
				for ( $j = $i + 1; $j < count( $lines ); $j++ ) {
					$next = trim( $lines[ $j ] );
					if ( empty( $next ) || '?' === substr( $next, -1 ) ) {
						break;
					}
					$answer .= ' ' . $next;
				}
				$answer = trim( $answer );
				if ( ! empty( $answer ) ) {
					$faqs[] = array(
						'question' => $line,
						'answer'   => $answer,
					);
				}
			}
		}

		// Merge with AI-generated FAQ from post meta.
		$ai_faq = get_post_meta( $post->ID, '_wpgeo_ai_faq', true );
		if ( is_array( $ai_faq ) ) {
			foreach ( $ai_faq as $item ) {
				if ( ! empty( $item['question'] ) && ! empty( $item['answer'] ) ) {
					$faqs[] = $item;
				}
			}
		}

		// Need at least 2 FAQs to generate schema.
		if ( count( $faqs ) < 2 ) {
			return;
		}

		// Max 10 FAQs.
		$faqs = array_slice( $faqs, 0, 10 );

		$main_entity = array();
		foreach ( $faqs as $faq ) {
			$main_entity[] = array(
				'@type'          => 'Question',
				'name'           => $faq['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $faq['answer'],
				),
			);
		}

		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $main_entity,
		);

		$this->output_json_ld( $schema );
	}

	/**
	 * Extract HowTo steps from post content.
	 *
	 * Detects patterns like "Step 1:", "Passo 1:", "Passaggio 1:" or numbered lists.
	 *
	 * @param WP_Post $post Post object.
	 */
	private function output_howto_schema( $post ) {
		$content = wp_strip_all_tags( $post->post_content );

		// Match step patterns.
		$pattern = '/(?:step|passo|passaggio)\s*(\d+)\s*[:\.\-–—]\s*(.+)/i';
		preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER );

		if ( count( $matches ) < 3 ) {
			return;
		}

		$steps = array();
		foreach ( $matches as $match ) {
			$step_text = trim( $match[2] );
			if ( ! empty( $step_text ) ) {
				$steps[] = array(
					'@type' => 'HowToStep',
					'text'  => $step_text,
				);
			}
		}

		if ( count( $steps ) < 3 ) {
			return;
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'HowTo',
			'name'     => get_the_title( $post ),
			'step'     => $steps,
		);

		$this->output_json_ld( $schema );
	}

	/**
	 * Output Article schema with SpeakableSpecification.
	 * Only when no SEO plugin is active.
	 *
	 * @param WP_Post $post Post object.
	 */
	private function output_article_schema( $post ) {
		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => get_the_title( $post ),
			'datePublished' => get_the_date( 'c', $post ),
			'dateModified'  => get_the_modified_date( 'c', $post ),
			'wordCount'     => str_word_count( wp_strip_all_tags( $post->post_content ) ),
			'inLanguage'    => get_locale(),
		);

		// Author.
		$author_name = get_the_author_meta( 'display_name', $post->post_author );
		if ( $author_name ) {
			$schema['author'] = array(
				'@type' => 'Person',
				'name'  => $author_name,
			);
		}

		// About — from tags.
		$tags = get_the_tags( $post->ID );
		if ( $tags && ! is_wp_error( $tags ) ) {
			$about = array();
			foreach ( $tags as $tag ) {
				$about[] = array(
					'@type' => 'Thing',
					'name'  => $tag->name,
				);
			}
			$schema['about'] = $about;
		}

		// Article section — from categories.
		$categories = get_the_category( $post->ID );
		if ( $categories && ! is_wp_error( $categories ) ) {
			$sections = array();
			foreach ( $categories as $cat ) {
				$sections[] = $cat->name;
			}
			$schema['articleSection'] = $sections;
		}

		// SpeakableSpecification.
		$schema['speakable'] = array(
			'@type'       => 'SpeakableSpecification',
			'cssSelector' => array( '.entry-title', '.entry-content p:first-of-type' ),
		);

		$this->output_json_ld( $schema );
	}

	/**
	 * Output Organization schema on front page.
	 * Only when no SEO plugin is active.
	 */
	private function output_organization_schema() {
		$settings = WPGEO_Settings::get_settings();

		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => $settings['site_entity_type'],
			'name'        => get_bloginfo( 'name' ),
			'url'         => home_url( '/' ),
			'description' => ! empty( $settings['site_description'] )
				? $settings['site_description']
				: get_bloginfo( 'description' ),
		);

		// Logo.
		$logo = get_site_icon_url();
		if ( $logo ) {
			$schema['logo'] = $logo;
		}

		$this->output_json_ld( $schema );
	}

	/**
	 * Output WebSite schema with SearchAction on front page.
	 * Only when no SEO plugin is active.
	 */
	private function output_website_schema() {
		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'WebSite',
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);

		$this->output_json_ld( $schema );
	}
}

new WPGEO_Schema();
