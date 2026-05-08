<?php
/**
 * Content Analysis class.
 *
 * GEO scoring engine with 11 criteria (0-100 scale) and
 * site-wide analysis checklist.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Content_Analysis {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wpgeo_analyze_post', array( $this, 'ajax_analyze' ) );
	}

	/**
	 * Calculate GEO score for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array Score data with total and per-criterion breakdown.
	 */
	public static function calculate_score( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array( 'total' => 0, 'criteria' => array() );
		}

		$content    = $post->post_content;
		$text       = wp_strip_all_tags( $content );
		$word_count = str_word_count( $text );
		$criteria   = array();

		// 1. Content length (15 pts).
		if ( $word_count >= 1500 ) {
			$criteria['content_length'] = array( 'score' => 15, 'max' => 15, 'status' => 'good' );
		} elseif ( $word_count >= 800 ) {
			$criteria['content_length'] = array( 'score' => 10, 'max' => 15, 'status' => 'ok' );
		} else {
			$criteria['content_length'] = array( 'score' => 3, 'max' => 15, 'status' => 'poor' );
		}

		// 2. Heading structure (10 pts).
		$h2_count = preg_match_all( '/<h2[\s>]/i', $content );
		$h3_count = preg_match_all( '/<h3[\s>]/i', $content );
		if ( $h2_count >= 3 && $h3_count >= 2 ) {
			$criteria['headings'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} elseif ( $h2_count >= 2 ) {
			$criteria['headings'] = array( 'score' => 6, 'max' => 10, 'status' => 'ok' );
		} else {
			$criteria['headings'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 3. Q&A format (10 pts) — questions in content + AI FAQ.
		$questions = preg_match_all( '/\?(\s|$)/', $text );
		$ai_faq    = get_post_meta( $post_id, '_wpgeo_ai_faq', true );
		$faq_count = is_array( $ai_faq ) ? count( $ai_faq ) : 0;
		$qa_total  = $questions + $faq_count;
		if ( $qa_total >= 3 ) {
			$criteria['qa_format'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} elseif ( $qa_total >= 1 ) {
			$criteria['qa_format'] = array( 'score' => 5, 'max' => 10, 'status' => 'ok' );
		} else {
			$criteria['qa_format'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 4. Structured lists (10 pts).
		$list_items = preg_match_all( '/<li[\s>]/i', $content );
		if ( $list_items >= 5 ) {
			$criteria['lists'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} elseif ( $list_items >= 2 ) {
			$criteria['lists'] = array( 'score' => 6, 'max' => 10, 'status' => 'ok' );
		} else {
			$criteria['lists'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 5. Data & statistics (10 pts).
		$has_numbers = preg_match_all( '/\d+[%,.]?\d*/', $text );
		$stat_words  = preg_match_all( '/\b(according to|research|study|survey|data|statistics|percent|report|analysis)\b/i', $text );
		if ( $has_numbers >= 3 && $stat_words >= 1 ) {
			$criteria['statistics'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} elseif ( $has_numbers >= 3 ) {
			$criteria['statistics'] = array( 'score' => 5, 'max' => 10, 'status' => 'ok' );
		} else {
			$criteria['statistics'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 6. Sources & citations (10 pts).
		$ext_links   = preg_match_all( '/<a[^>]+href=["\']https?:\/\/(?!' . preg_quote( wp_parse_url( home_url(), PHP_URL_HOST ), '/' ) . ')/i', $content );
		$source_words = preg_match_all( '/\b(source|according|cited|reference|published|journal)\b/i', $text );
		if ( $ext_links >= 2 && $source_words >= 1 ) {
			$criteria['sources'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} elseif ( $ext_links >= 1 ) {
			$criteria['sources'] = array( 'score' => 5, 'max' => 10, 'status' => 'ok' );
		} else {
			$criteria['sources'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 7. Custom AI summary (10 pts).
		$ai_summary = get_post_meta( $post_id, '_wpgeo_ai_summary', true );
		if ( ! empty( $ai_summary ) ) {
			$criteria['ai_summary'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} else {
			$criteria['ai_summary'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 8. GEO keywords (5 pts).
		$keywords = get_post_meta( $post_id, '_wpgeo_keywords', true );
		if ( ! empty( $keywords ) ) {
			$criteria['keywords'] = array( 'score' => 5, 'max' => 5, 'status' => 'good' );
		} else {
			$criteria['keywords'] = array( 'score' => 0, 'max' => 5, 'status' => 'poor' );
		}

		// 9. Citation name (5 pts).
		$citation = get_post_meta( $post_id, '_wpgeo_citation_name', true );
		if ( ! empty( $citation ) ) {
			$criteria['citation'] = array( 'score' => 5, 'max' => 5, 'status' => 'good' );
		} else {
			$criteria['citation'] = array( 'score' => 0, 'max' => 5, 'status' => 'poor' );
		}

		// 10. Quotable content (10 pts) — short definitive sentences.
		$sentences = preg_split( '/[.!]/', $text, -1, PREG_SPLIT_NO_EMPTY );
		$quotable  = 0;
		foreach ( $sentences as $sentence ) {
			$s = trim( $sentence );
			$w = str_word_count( $s );
			if ( $w >= 5 && $w <= 25 ) {
				$quotable++;
			}
		}
		if ( $quotable >= 5 ) {
			$criteria['quotable'] = array( 'score' => 10, 'max' => 10, 'status' => 'good' );
		} elseif ( $quotable >= 2 ) {
			$criteria['quotable'] = array( 'score' => 5, 'max' => 10, 'status' => 'ok' );
		} else {
			$criteria['quotable'] = array( 'score' => 0, 'max' => 10, 'status' => 'poor' );
		}

		// 11. Recent modification (5 pts).
		$modified  = strtotime( $post->post_modified_gmt );
		$days_ago  = ( time() - $modified ) / DAY_IN_SECONDS;
		if ( $days_ago < 90 ) {
			$criteria['freshness'] = array( 'score' => 5, 'max' => 5, 'status' => 'good' );
		} elseif ( $days_ago < 180 ) {
			$criteria['freshness'] = array( 'score' => 3, 'max' => 5, 'status' => 'ok' );
		} else {
			$criteria['freshness'] = array( 'score' => 0, 'max' => 5, 'status' => 'poor' );
		}

		// Total.
		$total = 0;
		foreach ( $criteria as $c ) {
			$total += $c['score'];
		}

		return array(
			'total'      => $total,
			'criteria'   => $criteria,
			'word_count' => $word_count,
		);
	}

	/**
	 * Get the color for a GEO score.
	 *
	 * @param int $score GEO score (0-100).
	 * @return string CSS color value.
	 */
	public static function score_color( $score ) {
		if ( $score >= 70 ) {
			return '#00a32a';
		}
		if ( $score >= 40 ) {
			return '#dba617';
		}
		return '#d63638';
	}

	/**
	 * AJAX handler for post analysis.
	 */
	public function ajax_analyze() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'arvo-geo' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id ) {
			wp_send_json_error( __( 'Invalid post ID.', 'arvo-geo' ) );
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( __( 'Permission denied.', 'arvo-geo' ) );
		}

		$result = self::calculate_score( $post_id );
		wp_send_json_success( $result );
	}

	/**
	 * Site-wide GEO analysis checklist.
	 *
	 * @return array Array of check results.
	 */
	public static function site_analysis() {
		$settings = WPGEO_Settings::get_settings();
		$checks   = array();

		// 1. llms.txt present.
		$llms_exists = file_exists( ABSPATH . 'llms.txt' );
		$checks['llms_txt'] = array(
			'label'  => __( 'llms.txt file present', 'arvo-geo' ),
			'status' => $llms_exists ? 'pass' : 'fail',
		);

		// 2. Schema active.
		$checks['schema'] = array(
			'label'  => __( 'Schema JSON-LD active', 'arvo-geo' ),
			'status' => $settings['enable_schema'] ? 'pass' : 'fail',
		);

		// 3. AI meta tags active.
		$checks['meta_tags'] = array(
			'label'  => __( 'AI meta tags active', 'arvo-geo' ),
			'status' => $settings['enable_meta_tags'] ? 'pass' : 'fail',
		);

		// 4. Site description configured.
		$checks['site_desc'] = array(
			'label'  => __( 'AI site description configured', 'arvo-geo' ),
			'status' => ! empty( $settings['site_description'] ) ? 'pass' : 'fail',
		);

		// 5. Entity type configured.
		$checks['entity_type'] = array(
			'label'  => __( 'Entity type configured', 'arvo-geo' ),
			'status' => ! empty( $settings['site_entity_type'] ) ? 'pass' : 'fail',
		);

		// 6. At least 10 published posts.
		$post_count = wp_count_posts();
		$checks['post_count'] = array(
			'label'  => __( '10+ published posts', 'arvo-geo' ),
			'status' => ( $post_count->publish >= 10 ) ? 'pass' : 'fail',
		);

		// 7. Recent post (within 30 days).
		$recent = get_posts( array(
			'numberposts'  => 1,
			'post_status'  => 'publish',
			'orderby'      => 'modified',
			'order'        => 'DESC',
			'fields'       => 'ids',
		) );
		$is_recent = false;
		if ( $recent ) {
			$mod_date  = get_post_modified_time( 'U', true, $recent[0] );
			$is_recent = ( time() - $mod_date ) < ( 30 * DAY_IN_SECONDS );
		}
		$checks['recent_content'] = array(
			'label'  => __( 'Content updated within 30 days', 'arvo-geo' ),
			'status' => $is_recent ? 'pass' : 'warning',
		);

		// 8. Categories with descriptions (>=50%).
		$categories = get_categories( array( 'hide_empty' => false ) );
		$with_desc  = 0;
		foreach ( $categories as $cat ) {
			if ( ! empty( $cat->description ) ) {
				$with_desc++;
			}
		}
		$cat_pct = count( $categories ) > 0 ? ( $with_desc / count( $categories ) ) : 0;
		$checks['cat_descriptions'] = array(
			'label'  => __( '50%+ categories have descriptions', 'arvo-geo' ),
			'status' => ( $cat_pct >= 0.5 ) ? 'pass' : 'warning',
		);

		// 9. Authors with bios (>=50%).
		$authors   = get_users( array( 'who' => 'authors', 'fields' => array( 'ID' ) ) );
		$with_bio  = 0;
		foreach ( $authors as $author ) {
			if ( ! empty( get_the_author_meta( 'description', $author->ID ) ) ) {
				$with_bio++;
			}
		}
		$bio_pct = count( $authors ) > 0 ? ( $with_bio / count( $authors ) ) : 0;
		$checks['author_bios'] = array(
			'label'  => __( '50%+ authors have bios', 'arvo-geo' ),
			'status' => ( $bio_pct >= 0.5 ) ? 'pass' : 'warning',
		);

		// 10. SEO plugin detected.
		$seo = WPGEO_Settings::detect_seo_plugin();
		$checks['seo_plugin'] = array(
			'label'  => __( 'SEO plugin detected', 'arvo-geo' ),
			'status' => ( false !== $seo ) ? 'pass' : 'warning',
		);

		return $checks;
	}

	/**
	 * Calculate site-wide GEO score from checklist.
	 *
	 * @return int Score 0-100.
	 */
	public static function site_score() {
		$checks = self::site_analysis();
		$total  = count( $checks );
		$passed = 0;
		foreach ( $checks as $check ) {
			if ( 'pass' === $check['status'] ) {
				$passed++;
			} elseif ( 'warning' === $check['status'] ) {
				$passed += 0.5;
			}
		}
		return $total > 0 ? (int) round( ( $passed / $total ) * 100 ) : 0;
	}
}

new WPGEO_Content_Analysis();
